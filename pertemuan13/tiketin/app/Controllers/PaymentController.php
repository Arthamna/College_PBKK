<?php

namespace App\Controllers;

use App\Services\BookingException;
use App\Services\BookingService;
use App\Services\PaymentService;
use Throwable;

/**
 * Pembayaran Midtrans Snap Sandbox dan webhook notifikasi.
 */
class PaymentController extends BaseController
{
    /** Buat percobaan pembayaran dan kembalikan snap token (JSON) atau redirect. */
    public function pay(string $code)
    {
        $booking = (new BookingService())->findByCode($code, $this->currentUserId());
        if (! $booking) {
            $this->notFound();
        }

        try {
            $payment = (new PaymentService())->start($booking);
        } catch (BookingException $e) {
            return $this->payError($code, $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Gagal membuat transaksi Midtrans: {msg}', ['msg' => $e->getMessage()]);

            return $this->payError($code, 'Gagal menghubungi payment gateway: ' . $e->getMessage());
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok'           => true,
                'gateway'      => $payment['gateway'],
                'token'        => $payment['snap_token'],
                'redirect_url' => $payment['redirect_url'],
                'reference'    => $payment['payment_reference'],
                'csrf'         => csrf_hash(),
            ]);
        }

        return redirect()->to('my-bookings/' . $code)->with('notif_success', 'Percobaan pembayaran ' . $payment['payment_reference'] . ' siap.');
    }

    private function payError(string $code, string $message)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $message, 'csrf' => csrf_hash()]);
        }

        return redirect()->to('my-bookings/' . $code)->with('notif_error', $message);
    }

    /** Cek status ke Midtrans Status API, misalnya setelah popup Snap ditutup. */
    public function sync(string $code)
    {
        $booking = (new BookingService())->findByCode($code, $this->currentUserId());
        if (! $booking) {
            $this->notFound();
        }

        $payments = db_connect()->table('payments')->where(['booking_id' => $booking['id'], 'gateway' => 'midtrans'])->orderBy('id', 'DESC')->get()->getResultArray();
        $messages = [];
        foreach ($payments as $payment) {
            try {
                $result     = (new PaymentService())->syncFromGateway($payment);
                $messages[] = $payment['payment_reference'] . ': ' . $result['message'];
            } catch (Throwable $e) {
                $messages[] = $payment['payment_reference'] . ': gagal cek status (' . $e->getMessage() . ')';
            }
        }

        return redirect()->to('my-bookings/' . $code)->with('notif_primary', $messages ? implode(' ', $messages) : 'Belum ada transaksi Midtrans.');
    }

    /** Simulator pembayaran (hanya development, tanpa key Midtrans). */
    public function simulate(string $code)
    {
        $booking = (new BookingService())->findByCode($code, $this->currentUserId());
        if (! $booking) {
            $this->notFound();
        }

        $payment = db_connect()->table('payments')
            ->where(['booking_id' => $booking['id'], 'gateway' => 'simulator', 'payment_status' => 'pending'])
            ->orderBy('id', 'DESC')->get()->getRowArray();
        if (! $payment) {
            return redirect()->to('my-bookings/' . $code)->with('notif_error', 'Tidak ada percobaan pembayaran simulator yang menunggu.');
        }

        try {
            $result = (new PaymentService())->simulate($payment, (string) $this->request->getPost('outcome'));
        } catch (Throwable $e) {
            return redirect()->to('my-bookings/' . $code)->with('notif_error', $e->getMessage());
        }

        return redirect()->to('my-bookings/' . $code)->with($result['result'] === 'paid' ? 'notif_success' : 'notif_primary', $result['message']);
    }

    /**
     * Webhook HTTP Notification Midtrans.
     * Atur Payment Notification URL di dashboard sandbox ke https://<host>/webhooks/midtrans.
     */
    public function webhook()
    {
        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Payload JSON tidak valid.']);
        }

        $result = (new PaymentService())->handleNotification($payload, 'webhook');

        // Midtrans mengulang notifikasi bila respons bukan 2xx. Error internal dibalas 500 agar dicoba lagi.
        $status = match ($result['result']) {
            'rejected_signature' => 401,
            'error'              => 500,
            default              => 200,
        };

        return $this->response->setStatusCode($status)->setJSON(['ok' => $status === 200] + $result);
    }
}
