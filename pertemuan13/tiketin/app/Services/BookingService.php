<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Tiketin;
use RuntimeException;
use Throwable;

/**
 * Logika pemesanan: hitung ulang harga, reservasi stok, kedaluwarsa, dan pembatalan.
 *
 * Stok tersedia = quota - reserved_qty - sold_qty. Reservasi memakai UPDATE bersyarat
 * di dalam transaksi, sehingga dua pembeli yang berebut unit terakhir tidak bisa
 * sama-sama berhasil. Constraint CHECK di tabel menjadi pengaman kedua.
 */
class BookingService
{
    private BaseConnection $db;
    private Tiketin $config;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db     = $db ?? db_connect();
        $this->config = config(Tiketin::class);
    }

    /** Acara terbit yang dapat dipesan berdasarkan slug. */
    public function bookableEvent(string $slug): ?array
    {
        return $this->db->table('events')
            ->where(['slug' => $slug, 'status' => 'published'])
            ->where('event_date >=', date('Y-m-d'))
            ->get()->getRowArray();
    }

    /**
     * Hitung ringkasan biaya dari harga di database, bukan dari input pengguna.
     *
     * @param array<int|string, int|string> $quantities [ticket_category_id => jumlah]
     *
     * @return array{lines: list<array>, subtotal: int, admin_fee: int, discount: int, total: int, errors: list<string>}
     */
    public function quote(array $event, array $quantities, ?int $userId = null): array
    {
        $now    = date('Y-m-d H:i:s');
        $lines  = [];
        $errors = [];

        $quantities = array_filter(array_map('intval', $quantities), static fn ($q) => $q > 0);
        if ($quantities === []) {
            return ['lines' => [], 'subtotal' => 0, 'admin_fee' => 0, 'discount' => 0, 'total' => 0, 'errors' => ['Pilih minimal satu tiket.']];
        }

        $categories = $this->db->table('ticket_categories')
            ->where('event_id', $event['id'])
            ->whereIn('id', array_keys($quantities))
            ->get()->getResultArray();
        $byId = array_column($categories, null, 'id');

        foreach ($quantities as $categoryId => $qty) {
            $cat = $byId[$categoryId] ?? null;
            if (! $cat) {
                $errors[] = 'Kategori tiket tidak ditemukan pada acara ini.';

                continue;
            }

            $name      = $cat['ticket_name'];
            $available = (int) $cat['quota'] - (int) $cat['reserved_qty'] - (int) $cat['sold_qty'];

            if ($cat['status'] !== 'active') {
                $errors[] = "Tiket {$name} tidak aktif.";
            } elseif ($now < $cat['sale_start']) {
                $errors[] = "Penjualan tiket {$name} belum dibuka.";
            } elseif ($now > $cat['sale_end']) {
                $errors[] = "Penjualan tiket {$name} sudah ditutup.";
            } elseif ($qty > (int) $cat['max_per_order']) {
                $errors[] = "Maksimal {$cat['max_per_order']} tiket {$name} per akun.";
            } elseif ($qty > $available) {
                $errors[] = $available > 0 ? "Sisa tiket {$name} hanya {$available}." : "Tiket {$name} habis.";
            }

            if ($userId) {
                $owned = $this->activeQuantity($userId, (int) $categoryId);
                if ($owned + $qty > (int) $cat['max_per_order']) {
                    $errors[] = "Batas pembelian {$name} adalah {$cat['max_per_order']} tiket per akun. Anda sudah memiliki {$owned} tiket aktif atau menunggu pembayaran.";
                }
            }

            $lines[] = [
                'ticket_category_id' => (int) $cat['id'],
                'ticket_name'        => $name,
                'quantity'           => $qty,
                'unit_price'         => (int) $cat['price'],
                'subtotal'           => (int) $cat['price'] * $qty,
            ];
        }

        $subtotal = array_sum(array_column($lines, 'subtotal'));
        $fee      = $lines === [] ? 0 : $this->config->adminFee;
        $discount = 0;

        return [
            'lines'     => $lines,
            'subtotal'  => $subtotal,
            'admin_fee' => $fee,
            'discount'  => $discount,
            'total'     => $subtotal + $fee - $discount,
            'errors'    => array_values(array_unique($errors)),
        ];
    }

    /** Jumlah tiket kategori ini yang sudah dibayar atau masih menunggu pembayaran oleh akun. */
    public function activeQuantity(int $userId, int $categoryId): int
    {
        $row = $this->db->table('booking_items bi')
            ->selectSum('bi.quantity', 'qty')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->where(['b.user_id' => $userId, 'bi.ticket_category_id' => $categoryId])
            ->whereIn('b.status', ['Pending', 'Paid'])
            ->get()->getRowArray();

        return (int) ($row['qty'] ?? 0);
    }

    /**
     * Buat booking Pending dan reservasi stok dalam satu transaksi.
     *
     * @param array{name: string, email: string, phone: string}     $buyer
     * @param array<int, list<array{name: string, email?: string}>> $attendees [ticket_category_id => peserta per unit]
     *
     * @throws BookingException bila validasi atau stok gagal
     */
    public function create(int $userId, array $event, array $quantities, array $buyer, array $attendees): array
    {
        // Lepas reservasi yang sudah lewat batas waktu agar stoknya bisa dibeli lagi.
        $this->expireDue();

        $quote = $this->quote($event, $quantities, $userId);
        if ($quote['errors'] !== []) {
            throw new BookingException($quote['errors']);
        }

        $now     = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + $this->config->paymentWindowMinutes * 60);

        $this->db->transBegin();

        try {
            // Kunci baris pengguna agar dua permintaan paralel dari akun yang sama diproses berurutan.
            $this->db->query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);

            foreach ($quote['lines'] as $line) {
                $owned = $this->activeQuantity($userId, $line['ticket_category_id']);
                $limit = (int) $this->db->table('ticket_categories')->select('max_per_order')->where('id', $line['ticket_category_id'])->get()->getRow('max_per_order');
                if ($owned + $line['quantity'] > $limit) {
                    throw new BookingException(["Batas pembelian {$line['ticket_name']} adalah {$limit} tiket per akun."]);
                }

                // Reservasi atomik: hanya berhasil bila sisa stok masih cukup saat baris dikunci.
                $this->db->query(
                    "UPDATE ticket_categories
                        SET reserved_qty = reserved_qty + ?, updated_at = ?
                      WHERE id = ? AND event_id = ? AND status = 'active'
                        AND sale_start <= ? AND sale_end >= ?
                        AND quota - reserved_qty - sold_qty >= ?",
                    [$line['quantity'], $now, $line['ticket_category_id'], $event['id'], $now, $now, $line['quantity']],
                );
                if ($this->db->affectedRows() !== 1) {
                    throw new BookingException(["Tiket {$line['ticket_name']} tidak lagi tersedia dalam jumlah yang diminta."]);
                }
            }

            $code = $this->newBookingCode();
            $this->db->table('bookings')->insert([
                'booking_code'   => $code,
                'user_id'        => $userId,
                'event_id'       => $event['id'],
                'customer_name'  => $buyer['name'],
                'customer_email' => $buyer['email'],
                'customer_phone' => $buyer['phone'],
                'booking_date'   => $now,
                'subtotal'       => $quote['subtotal'],
                'admin_fee'      => $quote['admin_fee'],
                'discount'       => $quote['discount'],
                'total_amount'   => $quote['total'],
                'status'         => 'Pending',
                'expired_at'     => $expires,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $bookingId = (int) $this->db->insertID();

            foreach ($quote['lines'] as $line) {
                $people = array_values($attendees[$line['ticket_category_id']] ?? []);
                $list   = [];
                for ($i = 0; $i < $line['quantity']; $i++) {
                    $list[] = [
                        'name'  => trim($people[$i]['name'] ?? '') ?: $buyer['name'],
                        'email' => trim($people[$i]['email'] ?? '') ?: $buyer['email'],
                    ];
                }

                $this->db->table('booking_items')->insert([
                    'booking_id'         => $bookingId,
                    'ticket_category_id' => $line['ticket_category_id'],
                    'ticket_name'        => $line['ticket_name'],
                    'quantity'           => $line['quantity'],
                    'unit_price'         => $line['unit_price'],
                    'subtotal'           => $line['subtotal'],
                    'attendees'          => json_encode($list, JSON_UNESCAPED_UNICODE),
                ]);
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            if ($e instanceof BookingException) {
                throw $e;
            }

            log_message('error', 'Booking gagal: {msg}', ['msg' => $e->getMessage()]);

            throw new BookingException(['Pemesanan gagal diproses. Silakan coba lagi.'], 0, $e);
        }

        log_activity('booking.created', "Booking {$code} dibuat, total {$quote['total']}", $userId);

        return $this->findByCode($code);
    }

    /**
     * Tandai booking Pending yang lewat batas waktu sebagai Expired dan lepaskan stoknya.
     * UPDATE bersyarat status = 'Pending' menjamin stok hanya dilepas satu kali,
     * walaupun scheduler dan permintaan web berjalan bersamaan.
     *
     * @return int jumlah booking yang dikedaluwarsakan
     */
    public function expireDue(?int $onlyBookingId = null): int
    {
        $now     = date('Y-m-d H:i:s');
        $builder = $this->db->table('bookings')->select('id, booking_code')
            ->where('status', 'Pending')->where('expired_at <', $now);
        if ($onlyBookingId) {
            $builder->where('id', $onlyBookingId);
        }

        $count = 0;
        foreach ($builder->get()->getResultArray() as $booking) {
            if ($this->releaseBooking((int) $booking['id'], 'Expired', "expired_at < '{$now}'")) {
                $count++;
                log_activity('booking.expired', "Booking {$booking['booking_code']} kedaluwarsa, stok dilepas", null);
            }
        }

        return $count;
    }

    /** Customer membatalkan booking Pending miliknya. */
    public function cancel(int $bookingId, int $userId): bool
    {
        $owned = $this->db->table('bookings')->where(['id' => $bookingId, 'user_id' => $userId, 'status' => 'Pending'])->countAllResults();
        if (! $owned) {
            return false;
        }

        $done = $this->releaseBooking($bookingId, 'Cancelled');
        if ($done) {
            log_activity('booking.cancelled', "Booking #{$bookingId} dibatalkan customer", $userId);
        }

        return $done;
    }

    /** Ubah status Pending menjadi $status dan lepaskan reservasi, tepat satu kali. */
    private function releaseBooking(int $bookingId, string $status, ?string $extraWhere = null): bool
    {
        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        try {
            $sql = "UPDATE bookings SET status = ?, updated_at = ? WHERE id = ? AND status = 'Pending'" . ($extraWhere ? " AND {$extraWhere}" : '');
            $this->db->query($sql, [$status, $now, $bookingId]);
            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();

                return false;
            }

            $items = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
            foreach ($items as $item) {
                $this->db->query(
                    'UPDATE ticket_categories SET reserved_qty = reserved_qty - ?, updated_at = ? WHERE id = ? AND reserved_qty >= ?',
                    [$item['quantity'], $now, $item['ticket_category_id'], $item['quantity']],
                );
                if ($this->db->affectedRows() !== 1) {
                    throw new RuntimeException("Reservasi kategori {$item['ticket_category_id']} tidak konsisten");
                }
            }

            $this->db->table('payments')
                ->where(['booking_id' => $bookingId, 'payment_status' => 'pending'])
                ->update(['payment_status' => 'expired', 'updated_at' => $now]);

            $this->db->transCommit();

            return true;
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Gagal melepas booking {id}: {msg}', ['id' => $bookingId, 'msg' => $e->getMessage()]);

            return false;
        }
    }

    public function findByCode(string $code, ?int $userId = null): ?array
    {
        $builder = $this->db->table('bookings b')
            ->select('b.*, e.event_name, e.slug AS event_slug, e.event_date, e.start_time, e.end_time, e.venue, e.address, e.poster, e.organizer_id')
            ->join('events e', 'e.id = b.event_id')
            ->where('b.booking_code', $code);
        if ($userId !== null) {
            $builder->where('b.user_id', $userId);
        }

        $booking = $builder->get()->getRowArray();
        if (! $booking) {
            return null;
        }

        $booking['items'] = $this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getResultArray();
        foreach ($booking['items'] as &$item) {
            $item['attendees'] = json_decode($item['attendees'], true) ?: [];
        }

        return $booking;
    }

    private function newBookingCode(): string
    {
        do {
            $code = 'TKN' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while ($this->db->table('bookings')->where('booking_code', $code)->countAllResults() > 0);

        return $code;
    }
}
