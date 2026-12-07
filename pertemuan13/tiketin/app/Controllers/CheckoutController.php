<?php

namespace App\Controllers;

use App\Services\BookingException;
use App\Services\BookingService;

/**
 * Checkout: Customer memilih tiket, mengisi data peserta, lalu booking dibuat.
 * Total selalu dihitung ulang di server dari harga di database.
 */
class CheckoutController extends BaseController
{
    public function show(string $slug)
    {
        $service = new BookingService();
        $event   = $service->bookableEvent($slug);
        if (! $event) {
            $this->notFound();
        }

        $quantities = (array) $this->request->getGet('qty');
        $quote      = $service->quote($event, $quantities, $this->currentUserId());
        if ($quote['errors'] !== []) {
            return redirect()->to('events/' . $slug . '#tiket')->with('errors', $quote['errors']);
        }

        return view('pages/public/checkout', [
            'event' => $event,
            'quote' => $quote,
            'buyer' => $this->data['user'],
        ]);
    }

    public function store(string $slug)
    {
        $service = new BookingService();
        $event   = $service->bookableEvent($slug);
        if (! $event) {
            $this->notFound();
        }

        $rules = [
            'buyer_name'  => ['label' => 'Nama pemesan', 'rules' => 'required|min_length[3]|max_length[150]'],
            'buyer_email' => ['label' => 'Email pemesan', 'rules' => 'required|valid_email|max_length[191]'],
            'buyer_phone' => ['label' => 'Nomor HP', 'rules' => 'required|regex_match[/^[0-9+]{9,15}$/]', 'errors' => ['regex_match' => 'Nomor HP hanya angka, 9 sampai 15 digit.']],
            'attendees.*.*.name'  => ['label' => 'Nama peserta', 'rules' => 'required|min_length[2]|max_length[150]'],
            'attendees.*.*.email' => ['label' => 'Email peserta', 'rules' => 'permit_empty|valid_email|max_length[191]'],
        ];
        $back = 'checkout/' . $slug . '?' . http_build_query(['qty' => (array) $this->request->getPost('qty')]);

        if (! $this->validate($rules)) {
            return redirect()->to($back)->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $booking = $service->create(
                $this->currentUserId(),
                $event,
                (array) $this->request->getPost('qty'),
                [
                    'name'  => trim((string) $this->request->getPost('buyer_name')),
                    'email' => strtolower(trim((string) $this->request->getPost('buyer_email'))),
                    'phone' => (string) $this->request->getPost('buyer_phone'),
                ],
                (array) $this->request->getPost('attendees'),
            );
        } catch (BookingException $e) {
            return redirect()->to('events/' . $slug . '#tiket')->with('errors', $e->errors());
        }

        return redirect()->to('my-bookings/' . $booking['booking_code'])
            ->with('notif_success', 'Booking dibuat. Selesaikan pembayaran sebelum ' . date('H:i', strtotime($booking['expired_at'])) . '.');
    }
}
