<?php

namespace App\Controllers;

use App\Services\BookingService;
use App\Services\EventAccess;
use App\Services\ReportService;
use App\Services\TicketService;

/**
 * Daftar transaksi dan peserta untuk Super Admin (semua acara) dan Organizer (acara miliknya).
 */
class TransactionController extends BaseController
{
    public function index()
    {
        (new BookingService())->expireDue();
        $access  = new EventAccess();
        $reports = new ReportService($access);
        $filters = $reports->filters($this->request->getGet());
        if ($filters === null) {
            return $this->forbidden('Acara ini bukan milik Anda.');
        }
        $status = (string) $this->request->getGet('status');
        $status = in_array($status, ['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded'], true) ? $status : null;

        return $this->panel('pages/manage/transactions', [
            'title'   => 'Transaksi',
            'report'  => $reports->transactions($filters, $status),
            'filters' => $filters + ['status' => $status],
            'events'  => $access->managedEvents(),
        ]);
    }

    public function show(string $code)
    {
        $booking = (new BookingService())->findByCode($code);
        if (! $booking || ! (new EventAccess())->managedEvent((int) $booking['event_id'])) {
            return $this->forbidden('Transaksi ini bukan milik acara Anda.');
        }

        $db = db_connect();

        return $this->panel('pages/manage/transaction_detail', [
            'title'    => 'Transaksi ' . $code,
            'booking'  => $booking,
            'payments' => $db->table('payments')->where('booking_id', $booking['id'])->orderBy('id')->get()->getResultArray(),
            'logs'     => $db->table('payment_logs pl')->select('pl.*')->join('payments p', 'p.id = pl.payment_id')->where('p.booking_id', $booking['id'])->orderBy('pl.id')->get()->getResultArray(),
            'tickets'  => (new TicketService())->ticketsForBooking((int) $booking['id']),
        ]);
    }

    public function attendees()
    {
        $access  = new EventAccess();
        $reports = new ReportService($access);
        $filters = $reports->filters($this->request->getGet());
        if ($filters === null) {
            return $this->forbidden('Acara ini bukan milik Anda.');
        }

        return $this->panel('pages/manage/attendees', [
            'title'   => 'Peserta',
            'report'  => $reports->attendees($filters),
            'filters' => $filters,
            'events'  => $access->managedEvents(),
        ]);
    }
}
