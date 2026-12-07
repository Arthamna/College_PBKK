<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Validasi QR saat check-in.
 *
 * Status tiket diubah dengan UPDATE bersyarat status = 'Valid' di dalam transaksi.
 * Bila dua petugas memindai tiket yang sama bersamaan, hanya satu UPDATE yang
 * mengubah baris, dan yang lain ditolak sebagai "sudah digunakan".
 */
class CheckinService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @return array{ok: bool, code: string, message: string, ticket?: array}
     */
    public function validate(int $eventId, int $officerId, string $scanned): array
    {
        $scanned = trim($scanned);
        $now     = date('Y-m-d H:i:s');

        $reject = function (string $code, string $message, ?array $ticket = null) use ($eventId, $officerId, $scanned, $now): array {
            $this->db->table('check_ins')->insert([
                'e_ticket_id'   => $ticket['id'] ?? null,
                'event_id'      => $eventId,
                'officer_id'    => $officerId,
                'checkin_time'  => $now,
                'status'        => 'rejected',
                'reason'        => $code,
                'scanned_value' => mb_substr($scanned, 0, 100),
            ]);

            return ['ok' => false, 'code' => $code, 'message' => $message, 'ticket' => $ticket ? $this->publicTicket($ticket) : null];
        };

        if (! (new EventAccess($officerId))->isOfficerAssigned($eventId, $officerId)) {
            // Petugas tanpa penugasan tidak dicatat ke acara tersebut.
            return ['ok' => false, 'code' => 'not_assigned', 'message' => 'Anda tidak ditugaskan pada acara ini.'];
        }

        if ($scanned === '') {
            return $reject('empty', 'QR kosong.');
        }

        // QR berisi token. Input manual boleh memakai kode tiket.
        $ticket = $this->db->table('e_tickets t')
            ->select('t.*, b.status AS booking_status, tc.ticket_name, e.event_name')
            ->join('bookings b', 'b.id = t.booking_id')
            ->join('ticket_categories tc', 'tc.id = t.ticket_category_id')
            ->join('events e', 'e.id = t.event_id')
            ->groupStart()->where('t.qr_token', $scanned)->orWhere('t.ticket_code', strtoupper($scanned))->groupEnd()
            ->get()->getRowArray();

        if (! $ticket) {
            return $reject('unknown', 'Tiket tidak dikenal.');
        }
        if ((int) $ticket['event_id'] !== $eventId) {
            return $reject('wrong_event', "Tiket ini untuk acara lain ({$ticket['event_name']}).", $ticket);
        }
        if ($ticket['booking_status'] !== 'Paid') {
            return $reject('unpaid', 'Booking tiket ini belum dibayar.', $ticket);
        }
        if ($ticket['status'] === 'Cancelled') {
            return $reject('cancelled', 'Tiket sudah dibatalkan.', $ticket);
        }

        $this->db->transBegin();

        try {
            $this->db->query(
                "UPDATE e_tickets SET status = 'Used', used_at = ? WHERE id = ? AND status = 'Valid'",
                [$now, $ticket['id']],
            );
            $won = $this->db->affectedRows() === 1;

            if ($won) {
                $this->db->table('check_ins')->insert([
                    'e_ticket_id'   => $ticket['id'],
                    'event_id'      => $eventId,
                    'officer_id'    => $officerId,
                    'checkin_time'  => $now,
                    'status'        => 'accepted',
                    'scanned_value' => mb_substr($scanned, 0, 100),
                ]);
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Check-in gagal: {msg}', ['msg' => $e->getMessage()]);

            return ['ok' => false, 'code' => 'error', 'message' => 'Terjadi kesalahan. Pindai ulang.'];
        }

        if (! $won) {
            $used = $this->db->table('check_ins c')->select('c.checkin_time, u.fullname')
                ->join('users u', 'u.id = c.officer_id')
                ->where(['c.e_ticket_id' => $ticket['id'], 'c.status' => 'accepted'])
                ->get()->getRowArray();
            $info = $used ? ' pada ' . tgl_jam($used['checkin_time']) . ' oleh ' . $used['fullname'] : '';

            return $reject('already_used', 'Tiket sudah digunakan' . $info . '.', $ticket);
        }

        $ticket['status']  = 'Used';
        $ticket['used_at'] = $now;

        return ['ok' => true, 'code' => 'accepted', 'message' => 'Check-in berhasil.', 'ticket' => $this->publicTicket($ticket)];
    }

    private function publicTicket(array $t): array
    {
        return [
            'ticket_code'   => $t['ticket_code'],
            'attendee_name' => $t['attendee_name'],
            'ticket_name'   => $t['ticket_name'],
            'event_name'    => $t['event_name'],
            'status'        => $t['status'],
        ];
    }

    public function history(int $eventId, ?int $officerId = null, int $limit = 50): array
    {
        $builder = $this->db->table('check_ins c')
            ->select('c.*, t.ticket_code, t.attendee_name, tc.ticket_name, u.fullname AS officer_name')
            ->join('e_tickets t', 't.id = c.e_ticket_id', 'left')
            ->join('ticket_categories tc', 'tc.id = t.ticket_category_id', 'left')
            ->join('users u', 'u.id = c.officer_id')
            ->where('c.event_id', $eventId)
            ->orderBy('c.id', 'DESC')
            ->limit($limit);
        if ($officerId) {
            $builder->where('c.officer_id', $officerId);
        }

        return $builder->get()->getResultArray();
    }

    public function stats(int $eventId): array
    {
        $row = $this->db->table('e_tickets')
            ->select("COUNT(*) AS issued, SUM(status = 'Used') AS used")
            ->where('event_id', $eventId)->where('status !=', 'Cancelled')
            ->get()->getRowArray();

        return ['issued' => (int) $row['issued'], 'used' => (int) $row['used']];
    }
}
