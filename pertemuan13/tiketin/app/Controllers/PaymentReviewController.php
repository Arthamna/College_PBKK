<?php

namespace App\Controllers;

use App\Services\BookingException;
use App\Services\PaymentService;

/**
 * Super Admin meninjau pembayaran sukses yang datang setelah booking kedaluwarsa atau pembayaran ganda.
 */
class PaymentReviewController extends BaseController
{
    public function index()
    {
        $reviews = db_connect()->table('payment_reviews r')
            ->select('r.*, b.booking_code, b.status AS booking_status, b.total_amount, b.customer_name, e.event_name, p.payment_reference, p.paid_at, u.fullname AS resolver')
            ->join('bookings b', 'b.id = r.booking_id')
            ->join('events e', 'e.id = b.event_id')
            ->join('payments p', 'p.id = r.payment_id')
            ->join('users u', 'u.id = r.resolved_by', 'left')
            ->orderBy("r.status = 'open'", 'DESC', false)->orderBy('r.id', 'DESC')
            ->get()->getResultArray();

        return $this->panel('pages/admin/payment_reviews', ['title' => 'Tinjauan Pembayaran', 'reviews' => $reviews]);
    }

    public function resolve(int $id)
    {
        $action = (string) $this->request->getPost('action');

        try {
            (new PaymentService())->resolveReview($id, $action, $this->currentUserId(), (string) $this->request->getPost('note'));
        } catch (BookingException $e) {
            return redirect()->to('payment-reviews')->with('notif_error', $e->getMessage());
        }

        return redirect()->to('payment-reviews')->with('notif_success', $action === 'approve' ? 'Tiket diterbitkan untuk booking ini.' : 'Booking ditandai Refunded. Lakukan refund manual di dashboard Midtrans.');
    }
}
