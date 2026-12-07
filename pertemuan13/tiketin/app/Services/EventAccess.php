<?php

namespace App\Services;

use App\Libraries\Roles;
use CodeIgniter\Database\BaseBuilder;

/**
 * Pemeriksaan kepemilikan dan penugasan acara.
 * Super Admin melihat semua acara, Organizer hanya acara miliknya,
 * dan Ticket Officer hanya acara yang ditugaskan kepadanya.
 */
class EventAccess
{
    public function __construct(private ?int $userId = null, private ?int $role = null)
    {
        $this->userId ??= (int) session()->get('user_id');
        $this->role   ??= (int) session()->get('role');
    }

    public function isAdmin(): bool
    {
        return $this->role === Roles::ADMIN;
    }

    /** Batasi query yang memiliki alias tabel events menjadi acara milik pengguna. */
    public function scopeManaged(BaseBuilder $builder, string $eventAlias = 'events'): BaseBuilder
    {
        if (! $this->isAdmin()) {
            $builder->where($eventAlias . '.organizer_id', $this->userId);
        }

        return $builder;
    }

    /** Acara yang boleh dikelola, atau null bila tidak ada atau bukan milik pengguna. */
    public function managedEvent(int $eventId): ?array
    {
        if (! in_array($this->role, [Roles::ADMIN, Roles::ORGANIZER], true)) {
            return null;
        }

        $builder = db_connect()->table('events')->where('events.id', $eventId);

        return $this->scopeManaged($builder)->get()->getRowArray();
    }

    /** Daftar id acara yang dikelola pengguna. */
    public function managedEventIds(): array
    {
        $builder = db_connect()->table('events')->select('id');

        return array_map('intval', array_column($this->scopeManaged($builder)->get()->getResultArray(), 'id'));
    }

    public function managedEvents(): array
    {
        $builder = db_connect()->table('events')->select('id, event_name, event_date, status')->orderBy('event_date', 'DESC');

        return $this->scopeManaged($builder)->get()->getResultArray();
    }

    public function isOfficerAssigned(int $eventId, ?int $officerId = null): bool
    {
        return db_connect()->table('event_officers')
            ->where(['event_id' => $eventId, 'officer_id' => $officerId ?? $this->userId])
            ->countAllResults() > 0;
    }

    public function assignedEvents(?int $officerId = null): array
    {
        return db_connect()->table('event_officers')
            ->select('events.id, events.event_name, events.event_date, events.start_time, events.venue, events.status')
            ->join('events', 'events.id = event_officers.event_id')
            ->where('event_officers.officer_id', $officerId ?? $this->userId)
            ->where('events.status', 'published')
            ->orderBy('events.event_date', 'ASC')
            ->get()->getResultArray();
    }
}
