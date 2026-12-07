<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Tiketin;
use RuntimeException;
use Throwable;

/**
 * Pembayaran: membuat percobaan pembayaran, memverifikasi notifikasi gateway,
 * dan mengubah reservasi menjadi penjualan secara atomik dan idempoten.
 */
class PaymentService
{
    private BaseConnection $db;
    private Tiketin $config;

    public function __construct(?BaseConnection $db = null, private ?MidtransClient $midtrans = null)
    {
        $this->db       = $db ?? db_connect();
        $this->config   = config(Tiketin::class);
        $this->midtrans ??= new MidtransClient($this->config);
    }

    public function gatewayMode(): ?string
    {
        if ($this->config->midtransConfigured()) {
            return 'midtrans';
        }

        return $this->config->simulatorEnabled() ? 'simulator' : null;
    }

    /**
     * Buat atau pakai ulang percobaan pembayaran untuk booking Pending.
     *
     * @throws BookingException
     */
    public function start(array $booking): array
    {
        (new BookingService($this->db))->expireDue((int) $booking['id']);
        $booking = $this->db->table('bookings')->where('id', $booking['id'])->get()->getRowArray();

        if ($booking['status'] !== 'Pending') {
            throw new BookingException(["Booking berstatus {$booking['status']} dan tidak bisa dibayar."]);
        }

        $mode = $this->gatewayMode();
        if ($mode === null) {
            throw new BookingException(['Pembayaran belum dikonfigurasi. Isi key Midtrans Sandbox di .env.']);
        }

        // Pakai ulang percobaan yang masih pending agar customer tidak membuat transaksi ganda.
        $existing = $this->db->table('payments')
            ->where(['booking_id' => $booking['id'], 'payment_status' => 'pending', 'gateway' => $mode])
            ->orderBy('id', 'DESC')->get()->getRowArray();
        if ($existing) {
            return $existing;
        }

        $attempt   = $this->db->table('payments')->where('booking_id', $booking['id'])->countAllResults() + 1;
        $reference = $booking['booking_code'] . '-P' . $attempt;
        $now       = date('Y-m-d H:i:s');
        $row       = [
            'booking_id'        => $booking['id'],
            'payment_reference' => $reference,
            'gateway'           => $mode,
            'amount'            => (int) $booking['total_amount'],
            'payment_status'    => 'pending',
            'created_at'        => $now,
            'updated_at'        => $now,
        ];

        if ($mode === 'midtrans') {
            $snap = $this->midtrans->createSnapTransaction($this->snapParams($booking, $reference));

            $row['snap_token']   = $snap['token'];
            $row['redirect_url'] = $snap['redirect_url'];
        }

        $this->db->table('payments')->insert($row);
        log_activity('payment.created', "Percobaan pembayaran {$reference} ({$mode})", (int) $booking['user_id']);

        return $this->db->table('payments')->where('payment_reference', $reference)->get()->getRowArray();
    }

    private function snapParams(array $booking, string $reference): array
    {
        $items = [];
        foreach ($this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getResultArray() as $item) {
            $items[] = ['id' => 'TC' . $item['ticket_category_id'], 'price' => (int) $item['unit_price'], 'quantity' => (int) $item['quantity'], 'name' => mb_substr($item['ticket_name'], 0, 50)];
        }
        if ((int) $booking['admin_fee'] > 0) {
            $items[] = ['id' => 'ADMIN', 'price' => (int) $booking['admin_fee'], 'quantity' => 1, 'name' => 'Biaya admin'];
        }

        $minutesLeft = max(1, (int) ceil((strtotime($booking['expired_at']) - time()) / 60));

        return [
            'transaction_details' => ['order_id' => $reference, 'gross_amount' => (int) $booking['total_amount']],
            'item_details'        => $items,
            'customer_details'    => [
                'first_name' => mb_substr($booking['customer_name'], 0, 50),
                'email'      => $booking['customer_email'],
                'phone'      => $booking['customer_phone'],
            ],
            'expiry'    => ['unit' => 'minute', 'duration' => $minutesLeft],
            'callbacks' => ['finish' => base_url('my-bookings/' . $booking['booking_code'])],
        ];
    }

    /** Kunci tanda tangan: server key Midtrans, atau kunci lokal untuk simulator development. */
    private function signingKey(string $source): ?string
    {
        if ($this->config->midtransServerKey !== '') {
            return $this->config->midtransServerKey;
        }

        if ($this->config->simulatorEnabled()) {
            return 'tiketin-local-simulator-' . substr(hash('sha256', (string) config('Encryption')->key), 0, 32);
        }

        return null;
    }

    public static function signature(string $orderId, string $statusCode, string $grossAmount, string $key): string
    {
        return hash('sha512', $orderId . $statusCode . $grossAmount . $key);
    }

    /**
     * Proses notifikasi pembayaran (webhook, Status API, atau simulator).
     *
     * @return array{result: string, message: string}
     */
    public function handleNotification(array $payload, string $source = 'webhook'): array
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $status  = (string) ($payload['transaction_status'] ?? '');
        $gross   = (string) ($payload['gross_amount'] ?? '');
        $payment = $orderId !== '' ? $this->db->table('payments')->where('payment_reference', $orderId)->get()->getRowArray() : null;

        $log = function (string $result, string $message, bool $signatureValid) use ($payload, $payment, $orderId, $status, $gross, $source): array {
            $this->db->table('payment_logs')->insert([
                'payment_id'         => $payment['id'] ?? null,
                'order_id'           => $orderId !== '' ? mb_substr($orderId, 0, 50) : null,
                'source'             => $source,
                'gateway_event_id'   => isset($payload['transaction_id']) ? mb_substr((string) $payload['transaction_id'], 0, 100) : null,
                'transaction_status' => $status !== '' ? mb_substr($status, 0, 30) : null,
                'gross_amount'       => $gross !== '' ? mb_substr($gross, 0, 30) : null,
                'payload'            => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR),
                'signature_valid'    => $signatureValid ? 1 : 0,
                'result'             => $result,
                'message'            => mb_substr($message, 0, 255),
                'processed_at'       => date('Y-m-d H:i:s'),
            ]);

            return ['result' => $result, 'message' => $message];
        };

        // 1. Verifikasi signature dengan server key.
        $key = $this->signingKey($source);
        if ($key === null || ! isset($payload['signature_key'], $payload['status_code'])) {
            return $log('rejected_signature', 'Signature atau kunci verifikasi tidak tersedia.', false);
        }
        $expected = self::signature($orderId, (string) $payload['status_code'], $gross, $key);
        if (! hash_equals($expected, (string) $payload['signature_key'])) {
            return $log('rejected_signature', 'Signature tidak cocok.', false);
        }

        // 2. Cocokkan referensi transaksi.
        if (! $payment) {
            return $log('unknown_order', 'Referensi transaksi tidak dikenal.', true);
        }

        // 3. Cocokkan nominal dengan percobaan pembayaran dan total booking.
        $booking = $this->db->table('bookings')->where('id', $payment['booking_id'])->get()->getRowArray();
        $amount  = (int) round((float) $gross);
        if ($amount !== (int) $payment['amount'] || $amount !== (int) $booking['total_amount'] || ! is_numeric($gross)) {
            return $log('amount_mismatch', "Nominal {$gross} tidak sama dengan tagihan {$payment['amount']}.", true);
        }

        $fraud = (string) ($payload['fraud_status'] ?? 'accept');

        return match (true) {
            $status === 'settlement', $status === 'capture' && $fraud === 'accept' => $log(...$this->markPaid($payment, $payload), signatureValid: true),
            in_array($status, ['deny', 'cancel', 'failure'], true) => $log(...$this->markClosed($payment, 'failed'), signatureValid: true),
            $status === 'expire'                                  => $log(...$this->markClosed($payment, 'expired'), signatureValid: true),
            default                                               => $log('ignored', "Status {$status} dicatat tanpa perubahan.", true),
        };
    }

    /**
     * Ubah booking menjadi Paid dan pindahkan reservasi menjadi penjualan dalam satu transaksi.
     *
     * @return array{0: string, 1: string} [result, message]
     */
    private function markPaid(array $payment, array $payload): array
    {
        $now       = date('Y-m-d H:i:s');
        $issueFor  = null;
        $outcome   = null;

        $this->db->transBegin();

        try {
            // Kunci booking agar callback paralel diproses berurutan.
            $booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$payment['booking_id']])->getRowArray();
            $current = $this->db->query('SELECT payment_status FROM payments WHERE id = ? FOR UPDATE', [$payment['id']])->getRow('payment_status');

            if ($current === 'paid') {
                $this->db->transCommit();

                return ['duplicate', 'Callback berulang. Pembayaran sudah tercatat, tidak ada perubahan.'];
            }

            $this->db->table('payments')->where('id', $payment['id'])->update([
                'payment_status'         => 'paid',
                'paid_at'                => $now,
                'payment_method'         => mb_substr((string) ($payload['payment_type'] ?? $payment['gateway']), 0, 50),
                'gateway_transaction_id' => isset($payload['transaction_id']) ? mb_substr((string) $payload['transaction_id'], 0, 100) : null,
                'updated_at'             => $now,
            ]);

            if ($booking['status'] === 'Pending') {
                $this->db->query("UPDATE bookings SET status = 'Paid', paid_at = ?, updated_at = ? WHERE id = ? AND status = 'Pending'", [$now, $now, $booking['id']]);

                foreach ($this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getResultArray() as $item) {
                    $this->db->query(
                        'UPDATE ticket_categories SET reserved_qty = reserved_qty - ?, sold_qty = sold_qty + ?, updated_at = ? WHERE id = ? AND reserved_qty >= ?',
                        [$item['quantity'], $item['quantity'], $now, $item['ticket_category_id'], $item['quantity']],
                    );
                    if ($this->db->affectedRows() !== 1) {
                        throw new RuntimeException('Reservasi tidak ditemukan untuk kategori ' . $item['ticket_category_id']);
                    }
                }

                $issueFor = (int) $booking['id'];
                $outcome  = ['paid', "Booking {$booking['booking_code']} lunas."];
            } else {
                // Pembayaran sukses datang setelah booking kedaluwarsa, dibatalkan, atau sudah dibayar lewat percobaan lain.
                $reason = $booking['status'] === 'Paid'
                    ? 'Pembayaran ganda: booking sudah lunas lewat percobaan lain.'
                    : "Pembayaran sukses diterima saat booking berstatus {$booking['status']}. Stok sudah dilepas.";
                $this->db->table('payment_reviews')->ignore(true)->insert([
                    'booking_id' => $booking['id'], 'payment_id' => $payment['id'], 'reason' => $reason,
                    'status'     => 'open', 'created_at' => $now,
                ]);
                $outcome = ['review_required', $reason . ' Penerbitan tiket ditahan untuk ditinjau Admin.'];
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'markPaid gagal: {msg}', ['msg' => $e->getMessage()]);

            return ['error', 'Gagal memproses pembayaran: ' . $e->getMessage()];
        }

        if ($issueFor) {
            log_activity('payment.paid', $outcome[1], null);
            // Penerbitan di luar transaksi pembayaran. Bila gagal, status tiket "failed" dan dapat dicoba ulang.
            (new TicketService($this->db))->issueForBooking($issueFor);
        }

        return $outcome;
    }

    private function markClosed(array $payment, string $status): array
    {
        $this->db->table('payments')
            ->where('id', $payment['id'])->where('payment_status', 'pending')
            ->update(['payment_status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);

        $changed = $this->db->affectedRows() === 1;

        return [$status, $changed ? "Percobaan pembayaran ditandai {$status}. Tidak ada tiket yang diterbitkan." : 'Status sudah final, tidak ada perubahan.'];
    }

    /** Sinkronkan status dari Midtrans Status API, berguna bila webhook tidak bisa menjangkau localhost. */
    public function syncFromGateway(array $payment): array
    {
        if ($payment['gateway'] !== 'midtrans') {
            return ['result' => 'ignored', 'message' => 'Percobaan ini bukan transaksi Midtrans.'];
        }

        $status = $this->midtrans->status($payment['payment_reference']);
        if (($status['status_code'] ?? '') === '404') {
            return ['result' => 'ignored', 'message' => 'Transaksi belum dibuat di Midtrans. Selesaikan pembayaran di popup Snap terlebih dahulu.'];
        }

        return $this->handleNotification($status, 'status-api');
    }

    /**
     * Simulator development: membuat notifikasi bertanda tangan seperti Midtrans
     * lalu memprosesnya lewat jalur yang sama dengan webhook.
     */
    public function simulate(array $payment, string $outcome, ?int $amountOverride = null): array
    {
        if (! $this->config->simulatorEnabled()) {
            throw new RuntimeException('Simulator hanya tersedia di environment development.');
        }

        [$status, $code] = match ($outcome) {
            'success' => ['settlement', '200'],
            'failed'  => ['deny', '202'],
            'expire'  => ['expire', '202'],
            default   => throw new RuntimeException('Outcome simulator tidak dikenal.'),
        };

        $gross   = number_format($amountOverride ?? (int) $payment['amount'], 2, '.', '');
        $payload = [
            'transaction_time'   => date('Y-m-d H:i:s'),
            'transaction_status' => $status,
            'transaction_id'     => 'SIM-' . bin2hex(random_bytes(8)),
            'status_code'        => $code,
            'payment_type'       => 'simulator',
            'order_id'           => $payment['payment_reference'],
            'gross_amount'       => $gross,
            'fraud_status'       => 'accept',
            'currency'           => 'IDR',
        ];
        $payload['signature_key'] = self::signature($payload['order_id'], $code, $gross, $this->signingKey('simulator'));

        return $this->handleNotification($payload, 'simulator');
    }

    /** Payload bertanda tangan untuk pengujian webhook (dipakai perintah skenario). */
    public function signedPayload(array $payload): array
    {
        $payload['signature_key'] = self::signature((string) $payload['order_id'], (string) $payload['status_code'], (string) $payload['gross_amount'], (string) $this->signingKey('test'));

        return $payload;
    }

    /**
     * Super Admin menyelesaikan tinjauan pembayaran terlambat.
     * approve: terbitkan tiket bila stok masih cukup. refund: tandai booking Refunded (refund dilakukan manual).
     */
    public function resolveReview(int $reviewId, string $action, int $adminId, string $note = ''): array
    {
        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $review = $this->db->query("SELECT * FROM payment_reviews WHERE id = ? AND status = 'open' FOR UPDATE", [$reviewId])->getRowArray();
            if (! $review) {
                throw new BookingException(['Tinjauan tidak ditemukan atau sudah diselesaikan.']);
            }
            $booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$review['booking_id']])->getRowArray();

            if ($action === 'approve') {
                if (! in_array($booking['status'], ['Expired', 'Cancelled'], true)) {
                    throw new BookingException(["Booking berstatus {$booking['status']}, tiket tidak bisa diterbitkan dari tinjauan ini."]);
                }
                foreach ($this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getResultArray() as $item) {
                    $this->db->query(
                        'UPDATE ticket_categories SET sold_qty = sold_qty + ?, updated_at = ? WHERE id = ? AND quota - reserved_qty - sold_qty >= ?',
                        [$item['quantity'], $now, $item['ticket_category_id'], $item['quantity']],
                    );
                    if ($this->db->affectedRows() !== 1) {
                        throw new BookingException(["Stok {$item['ticket_name']} sudah tidak cukup. Pilih refund."]);
                    }
                }
                $this->db->table('bookings')->where('id', $booking['id'])->update(['status' => 'Paid', 'paid_at' => $now, 'updated_at' => $now]);
            } elseif ($action === 'refund') {
                if ($booking['status'] !== 'Paid') {
                    $this->db->table('bookings')->where('id', $booking['id'])->update(['status' => 'Refunded', 'updated_at' => $now]);
                }
            } else {
                throw new BookingException(['Aksi tidak dikenal.']);
            }

            $this->db->table('payment_reviews')->where('id', $reviewId)->update([
                'status'          => $action === 'approve' ? 'approved' : 'refunded',
                'resolution_note' => mb_substr($note, 0, 255) ?: null,
                'resolved_by'     => $adminId,
                'resolved_at'     => $now,
            ]);
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            if ($e instanceof BookingException) {
                throw $e;
            }

            throw new BookingException(['Gagal menyelesaikan tinjauan: ' . $e->getMessage()], 0, $e);
        }

        log_activity('payment.review_' . $action, "Tinjauan #{$reviewId} untuk booking {$booking['booking_code']}", $adminId);
        if ($action === 'approve') {
            (new TicketService($this->db))->issueForBooking((int) $booking['id']);
        }

        return $booking;
    }
}
