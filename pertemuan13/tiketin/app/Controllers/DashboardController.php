<?php

namespace App\Controllers;

use App\Libraries\Roles;
use App\Services\BookingService;
use App\Services\CheckinService;
use App\Services\EventAccess;
use App\Services\ReportService;

/**
 * Dashboard sesuai peran.
 */
class DashboardController extends BaseController
{
    public function index()
    {
        (new BookingService())->expireDue();
        $role = Roles::current();
        $db   = db_connect();

        if (in_array($role, [Roles::ADMIN, Roles::ORGANIZER], true)) {
            $access  = new EventAccess();
            $reports = new ReportService($access);
            $f       = ['event_id' => null, 'from' => null, 'to' => null];

            $recent = $access->scopeManaged($db->table('bookings b')
                ->select('b.booking_code, b.customer_name, b.total_amount, b.status, b.booking_date, e.event_name')
                ->join('events e', 'e.id = b.event_id')
                ->orderBy('b.id', 'DESC')->limit(8), 'e')->get()->getResultArray();

            $events = $access->scopeManaged($db->table('events e')
                ->select('e.id, e.event_name, e.event_date, e.status,
                    (SELECT COALESCE(SUM(quota), 0) FROM ticket_categories WHERE event_id = e.id) AS quota,
                    (SELECT COALESCE(SUM(sold_qty), 0) FROM ticket_categories WHERE event_id = e.id) AS sold,
                    (SELECT COUNT(*) FROM e_tickets WHERE event_id = e.id AND status = \'Used\') AS checked_in', false)
                ->where('e.status', 'published')->orderBy('sold', 'DESC')->limit(6), 'e')->get()->getResultArray();

            return $this->panel('pages/dashboard/manager', [
                'title'   => 'Dashboard',
                'summary' => $reports->summary($f),
                'daily'   => $reports->dailySales($f),
                'recent'  => $recent,
                'events'  => $events,
                'reviews' => $role === Roles::ADMIN ? $db->table('payment_reviews')->where('status', 'open')->countAllResults() : 0,
            ]);
        }

        if ($role === Roles::OFFICER) {
            $events  = (new EventAccess())->assignedEvents();
            $service = new CheckinService();
            foreach ($events as &$event) {
                $event['stats'] = $service->stats((int) $event['id']);
            }

            return $this->panel('pages/dashboard/officer', ['title' => 'Dashboard', 'events' => $events]);
        }

        $userId = $this->currentUserId();

        return $this->panel('pages/dashboard/customer', [
            'title'   => 'Dashboard',
            'pending' => $db->table('bookings b')->select('b.*, e.event_name')->join('events e', 'e.id = b.event_id')
                ->where(['b.user_id' => $userId, 'b.status' => 'Pending'])->orderBy('b.expired_at')->get()->getResultArray(),
            'upcoming' => $db->table('e_tickets t')->select('t.ticket_code, t.attendee_name, t.status, e.event_name, e.event_date, e.start_time, e.venue')
                ->join('bookings b', 'b.id = t.booking_id')->join('events e', 'e.id = t.event_id')
                ->where('b.user_id', $userId)->where('e.event_date >=', date('Y-m-d'))->orderBy('e.event_date')->limit(6)->get()->getResultArray(),
        ]);
    }
}
