<?php

namespace App\Controllers;

use App\Libraries\Roles;
use App\Services\EventAccess;

/**
 * Penugasan Ticket Officer ke acara.
 */
class OfficerAssignmentController extends BaseController
{
    public function store(int $eventId)
    {
        if (! (new EventAccess())->managedEvent($eventId)) {
            return $this->forbidden('Acara ini bukan milik Anda atau tidak ditemukan.');
        }

        $officerId = (int) $this->request->getPost('officer_id');
        $db        = db_connect();
        $isOfficer = $db->table('users')->where(['id' => $officerId, 'role' => Roles::OFFICER, 'status' => 'active'])->countAllResults() > 0;
        if (! $isOfficer) {
            return redirect()->to('manage-events/' . $eventId . '#petugas')->with('notif_error', 'Pilih akun Ticket Officer yang aktif.');
        }

        $db->table('event_officers')->ignore(true)->insert([
            'event_id' => $eventId, 'officer_id' => $officerId, 'assigned_by' => $this->currentUserId(), 'assigned_at' => date('Y-m-d H:i:s'),
        ]);
        log_activity('officer.assigned', "Petugas #{$officerId} ditugaskan ke acara #{$eventId}");

        return redirect()->to('manage-events/' . $eventId . '#petugas')->with('notif_success', 'Petugas ditugaskan.');
    }

    public function delete(int $eventId, int $officerId)
    {
        if (! (new EventAccess())->managedEvent($eventId)) {
            return $this->forbidden('Acara ini bukan milik Anda atau tidak ditemukan.');
        }

        db_connect()->table('event_officers')->where(['event_id' => $eventId, 'officer_id' => $officerId])->delete();
        log_activity('officer.unassigned', "Petugas #{$officerId} dilepas dari acara #{$eventId}");

        return redirect()->to('manage-events/' . $eventId . '#petugas')->with('notif_success', 'Penugasan petugas dihapus.');
    }
}
