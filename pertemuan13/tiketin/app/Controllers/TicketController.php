<?php

namespace App\Controllers;

use App\Services\BookingService;
use App\Services\TicketService;

/**
 * E-ticket milik Customer: daftar, QR, dan unduhan PDF.
 */
class TicketController extends BaseController
{
    public function index()
    {
        $service = new TicketService();
        $tickets = $service->ticketsForUser($this->currentUserId());
        foreach ($tickets as &$ticket) {
            $ticket['qr'] = $service->qrDataUri($ticket['qr_token']);
        }

        return $this->panel('pages/customer/tickets', ['title' => 'Tiket Saya', 'tickets' => $tickets]);
    }

    public function pdf(string $code)
    {
        $service = new TicketService();
        $ticket  = $service->ticketForUser($code, $this->currentUserId());
        if (! $ticket) {
            $this->notFound();
        }

        return $this->download($service->pdf([$ticket]), 'e-ticket-' . $ticket['ticket_code'] . '.pdf');
    }

    public function bookingPdf(string $bookingCode)
    {
        $booking = (new BookingService())->findByCode($bookingCode, $this->currentUserId());
        if (! $booking) {
            $this->notFound();
        }

        $service = new TicketService();
        $tickets = $service->ticketsForBooking((int) $booking['id']);
        if ($tickets === []) {
            return redirect()->to('my-bookings/' . $bookingCode)->with('notif_error', 'E-ticket belum diterbitkan.');
        }

        return $this->download($service->pdf($tickets), 'e-ticket-' . $bookingCode . '.pdf');
    }

    private function download(string $pdf, string $filename)
    {
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($pdf);
    }
}
