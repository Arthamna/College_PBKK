<?php

namespace App\Controllers;

use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\TicketService;
use Config\Tiketin;

/**
 * Riwayat dan detail pesanan milik Customer yang sedang login.
 */
class BookingController extends BaseController
{
    public function index()
    {
        $service = new BookingService();
        $service->expireDue();

        $bookings = db_connect()->table('bookings b')
            ->select('b.*, e.event_name, e.event_date, e.venue, e.poster, (SELECT SUM(quantity) FROM booking_items WHERE booking_id = b.id) AS qty')
            ->join('events e', 'e.id = b.event_id')
            ->where('b.user_id', $this->currentUserId())
            ->orderBy('b.id', 'DESC')
            ->get()->getResultArray();

        return $this->panel('pages/customer/bookings', ['title' => 'Pesanan Saya', 'bookings' => $bookings]);
    }

    public function show(string $code)
    {
        $service = new BookingService();
        $booking = $service->findByCode($code, $this->currentUserId());
        if (! $booking) {
            $this->notFound();
        }

        if ($service->expireDue((int) $booking['id']) > 0) {
            $booking = $service->findByCode($code, $this->currentUserId());
        }

        $config = config(Tiketin::class);

        return $this->panel('pages/customer/booking_detail', [
            'title'     => 'Pesanan ' . $booking['booking_code'],
            'booking'   => $booking,
            'payments'  => db_connect()->table('payments')->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->get()->getResultArray(),
            'tickets'   => (new TicketService())->ticketsForBooking((int) $booking['id']),
            'review'    => db_connect()->table('payment_reviews')->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->get()->getRowArray(),
            'gateway'   => (new PaymentService())->gatewayMode(),
            'clientKey' => $config->midtransClientKey,
            'snapJs'    => $config->snapBaseUrl() . '/snap/snap.js',
        ]);
    }

    public function cancel(string $code)
    {
        $booking = (new BookingService())->findByCode($code, $this->currentUserId());
        if (! $booking) {
            $this->notFound();
        }

        $ok = (new BookingService())->cancel((int) $booking['id'], $this->currentUserId());

        return redirect()->to('my-bookings/' . $code)->with($ok ? 'notif_success' : 'notif_error', $ok ? 'Booking dibatalkan dan stok dikembalikan.' : 'Booking tidak dapat dibatalkan.');
    }

    /** Coba ulang penerbitan e-ticket bila sebelumnya gagal. Tidak membuat duplikat. */
    public function retryIssue(string $code)
    {
        $booking = (new BookingService())->findByCode($code, $this->currentUserId());
        if (! $booking) {
            $this->notFound();
        }

        $ok = (new TicketService())->issueForBooking((int) $booking['id']);

        return redirect()->to('my-bookings/' . $code)->with($ok ? 'notif_success' : 'notif_error', $ok ? 'E-ticket sudah diterbitkan.' : 'E-ticket belum bisa diterbitkan untuk booking ini.');
    }
}
