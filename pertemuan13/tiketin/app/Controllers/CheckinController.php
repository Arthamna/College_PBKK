<?php

namespace App\Controllers;

use App\Services\CheckinService;
use App\Services\EventAccess;

/**
 * Halaman mobile Ticket Officer: pilih acara yang ditugaskan, pindai QR, lihat riwayat.
 */
class CheckinController extends BaseController
{
    public function index()
    {
        $events  = (new EventAccess())->assignedEvents();
        $service = new CheckinService();
        foreach ($events as &$event) {
            $event['stats'] = $service->stats((int) $event['id']);
        }

        return $this->panel('pages/officer/events', ['title' => 'Check-in', 'events' => $events]);
    }

    public function scanner(int $eventId)
    {
        $access = new EventAccess();
        if (! $access->isOfficerAssigned($eventId)) {
            return $this->forbidden('Anda tidak ditugaskan pada acara ini.');
        }

        $service = new CheckinService();

        return $this->panel('pages/officer/scanner', [
            'title'   => 'Pindai Tiket',
            'event'   => db_connect()->table('events')->where('id', $eventId)->get()->getRowArray(),
            'stats'   => $service->stats($eventId),
            'history' => $service->history($eventId, null, 20),
        ]);
    }

    public function validateTicket(int $eventId)
    {
        $value  = (string) ($this->request->getJSON(true)['token'] ?? $this->request->getPost('token') ?? '');
        $result = (new CheckinService())->validate($eventId, $this->currentUserId(), $value);
        $status = match ($result['code']) {
            'accepted'     => 200,
            'not_assigned' => 403,
            'error'        => 500,
            default        => 409,
        };

        if ($this->request->isAJAX() || str_contains($this->request->getHeaderLine('Content-Type'), 'json')) {
            return $this->response->setStatusCode($status)->setJSON($result + ['csrf' => csrf_hash(), 'stats' => (new CheckinService())->stats($eventId)]);
        }

        if ($status === 403) {
            return $this->forbidden($result['message']);
        }

        return redirect()->to('checkin/' . $eventId)->with($result['ok'] ? 'notif_success' : 'notif_error', $result['message']);
    }

    public function history(int $eventId)
    {
        if (! (new EventAccess())->isOfficerAssigned($eventId)) {
            return $this->forbidden('Anda tidak ditugaskan pada acara ini.');
        }

        return $this->response->setJSON(['history' => (new CheckinService())->history($eventId, null, 20)]);
    }
}
