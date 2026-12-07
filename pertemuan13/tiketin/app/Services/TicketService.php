<?php

namespace App\Services;

use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use CodeIgniter\Database\BaseConnection;
use Dompdf\Dompdf;
use Dompdf\Options;
use Throwable;

/**
 * Penerbitan e-ticket, QR, dan PDF.
 *
 * Setiap unit tiket punya baris unik (booking_item_id, unit_no). Penerbitan memakai
 * INSERT IGNORE sehingga bisa diulang tanpa membuat duplikat. QR hanya berisi token
 * acak, tanpa data pribadi.
 */
class TicketService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /** Terbitkan semua e-ticket untuk booking Paid. Aman dipanggil berulang. */
    public function issueForBooking(int $bookingId): bool
    {
        $booking = $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        if (! $booking || $booking['status'] !== 'Paid') {
            return false;
        }

        try {
            $items    = $this->db->table('booking_items')->where('booking_id', $bookingId)->get()->getResultArray();
            $expected = array_sum(array_column($items, 'quantity'));

            for ($attempt = 0; $attempt < 3; $attempt++) {
                foreach ($items as $item) {
                    $attendees = json_decode($item['attendees'], true) ?: [];
                    for ($unit = 1; $unit <= (int) $item['quantity']; $unit++) {
                        $person = $attendees[$unit - 1] ?? ['name' => $booking['customer_name'], 'email' => $booking['customer_email']];
                        $this->db->table('e_tickets')->ignore(true)->insert([
                            'booking_id'         => $bookingId,
                            'booking_item_id'    => $item['id'],
                            'unit_no'            => $unit,
                            'event_id'           => $booking['event_id'],
                            'ticket_category_id' => $item['ticket_category_id'],
                            'ticket_code'        => 'TKT-' . strtoupper(bin2hex(random_bytes(4))),
                            'attendee_name'      => $person['name'],
                            'attendee_email'     => $person['email'] ?? null,
                            'qr_token'           => bin2hex(random_bytes(20)),
                            'status'             => 'Valid',
                            'issued_at'          => date('Y-m-d H:i:s'),
                        ]);
                    }
                }

                // INSERT IGNORE juga melewati tabrakan kode acak yang sangat jarang. Ulangi bila ada unit yang terlewat.
                if ($this->db->table('e_tickets')->where('booking_id', $bookingId)->countAllResults() >= $expected) {
                    $this->db->table('bookings')->where('id', $bookingId)->update(['ticket_status' => 'issued']);
                    log_activity('ticket.issued', "{$expected} e-ticket untuk booking {$booking['booking_code']}", null);

                    return true;
                }
            }
        } catch (Throwable $e) {
            log_message('error', 'Penerbitan tiket booking {id} gagal: {msg}', ['id' => $bookingId, 'msg' => $e->getMessage()]);
        }

        $this->db->table('bookings')->where('id', $bookingId)->update(['ticket_status' => 'failed']);

        return false;
    }

    public function ticketsForBooking(int $bookingId): array
    {
        return $this->baseQuery()->where('t.booking_id', $bookingId)->orderBy('t.id')->get()->getResultArray();
    }

    public function ticketsForUser(int $userId): array
    {
        return $this->baseQuery()->where('b.user_id', $userId)->orderBy('e.event_date', 'ASC')->orderBy('t.id')->get()->getResultArray();
    }

    /** Tiket milik customer berdasarkan kode, atau null bila bukan miliknya. */
    public function ticketForUser(string $code, int $userId): ?array
    {
        return $this->baseQuery()->where(['t.ticket_code' => $code, 'b.user_id' => $userId])->get()->getRowArray();
    }

    private function baseQuery()
    {
        return $this->db->table('e_tickets t')
            ->select('t.*, b.booking_code, b.user_id, b.status AS booking_status, tc.ticket_name, e.event_name, e.slug AS event_slug, e.event_date, e.start_time, e.end_time, e.venue, e.address, e.poster')
            ->join('bookings b', 'b.id = t.booking_id')
            ->join('ticket_categories tc', 'tc.id = t.ticket_category_id')
            ->join('events e', 'e.id = t.event_id');
    }

    /** QR berformat SVG sebagai data URI. Tidak butuh ekstensi GD. */
    public function qrDataUri(string $token): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64'    => true,
            'eccLevel'        => \chillerlan\QRCode\Common\EccLevel::M,
            'addQuietzone'    => true,
            'quietzoneSize'   => 2,
            'drawLightModules' => false,
            'svgAddXmlHeader' => true,
            'moduleValues'    => [
                \chillerlan\QRCode\Data\QRMatrix::M_DATA_DARK   => '#0F172A',
                \chillerlan\QRCode\Data\QRMatrix::M_FINDER_DARK => '#123B72',
                \chillerlan\QRCode\Data\QRMatrix::M_FINDER_DOT  => '#123B72',
            ],
        ]);

        return (new QRCode($options))->render($token);
    }

    /** Render PDF satu atau beberapa tiket. */
    public function pdf(array $tickets): string
    {
        foreach ($tickets as &$ticket) {
            $ticket['qr'] = $this->qrDataUri($ticket['qr_token']);
        }

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->setChroot([FCPATH]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('pdf/eticket', ['tickets' => $tickets]));
        $dompdf->setPaper('A4');
        $dompdf->render();

        return $dompdf->output();
    }
}
