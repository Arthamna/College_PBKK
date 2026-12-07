<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Query katalog publik dan data kategori tiket.
 */
class EventModel extends Model
{
    protected $table         = 'events';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster', 'event_date',
        'start_time', 'end_time', 'venue', 'address', 'status', 'published_at',
    ];

    public function categories(): array
    {
        return $this->db->table('event_categories')->orderBy('id')->get()->getResultArray();
    }

    private function publicBuilder()
    {
        $now = $this->db->escape(date('Y-m-d H:i:s'));

        return $this->db->table('events e')
            ->select("e.*, c.category_name, c.slug AS category_slug,
                (SELECT MIN(tc.price) FROM ticket_categories tc WHERE tc.event_id = e.id AND tc.status = 'active' AND tc.sale_end >= {$now}) AS min_price,
                (SELECT COALESCE(SUM(tc.quota - tc.reserved_qty - tc.sold_qty), 0) FROM ticket_categories tc WHERE tc.event_id = e.id AND tc.status = 'active' AND tc.sale_end >= {$now}) AS available", false)
            ->join('event_categories c', 'c.id = e.category_id')
            ->where('e.status', 'published')
            ->where('e.event_date >=', date('Y-m-d'));
    }

    /** @param array{q?: string, category?: string, when?: string, exclude?: int, limit?: int} $f */
    public function catalog(array $f = []): array
    {
        $builder = $this->publicBuilder();

        if (! empty($f['q'])) {
            $builder->groupStart()->like('e.event_name', $f['q'])->orLike('e.venue', $f['q'])->groupEnd();
        }
        if (! empty($f['category'])) {
            $builder->where('c.slug', $f['category']);
        }
        if (($f['when'] ?? '') === 'week') {
            $builder->where('e.event_date <=', date('Y-m-d', strtotime('+7 days')));
        } elseif (($f['when'] ?? '') === 'month') {
            $builder->where('e.event_date <=', date('Y-m-d', strtotime('+30 days')));
        }
        if (! empty($f['exclude'])) {
            $builder->where('e.id !=', (int) $f['exclude']);
        }

        $builder->orderBy('e.event_date', 'ASC')->orderBy('e.start_time', 'ASC');
        if (! empty($f['limit'])) {
            $builder->limit((int) $f['limit']);
        }

        return $builder->get()->getResultArray();
    }

    /** Acara dengan tiket terjual terbanyak. */
    public function popular(int $limit): array
    {
        return $this->publicBuilder()
            ->select('(SELECT COALESCE(SUM(tc.sold_qty), 0) FROM ticket_categories tc WHERE tc.event_id = e.id) AS sold', false)
            ->orderBy('sold', 'DESC')->orderBy('e.event_date', 'ASC')
            ->limit($limit)->get()->getResultArray();
    }

    public function publishedBySlug(string $slug): ?array
    {
        return $this->db->table('events e')
            ->select('e.*, c.category_name, c.slug AS category_slug, u.fullname AS organizer_name')
            ->join('event_categories c', 'c.id = e.category_id')
            ->join('users u', 'u.id = e.organizer_id')
            ->where(['e.slug' => $slug, 'e.status' => 'published'])
            ->get()->getRowArray();
    }

    /**
     * Kategori tiket aktif beserta sisa stok dan status penjualan.
     * state: available, sold_out, not_started, ended.
     */
    public function ticketsWithAvailability(int $eventId, bool $includeInactive = false): array
    {
        $builder = $this->db->table('ticket_categories')->where('event_id', $eventId)->orderBy('price', 'ASC');
        if (! $includeInactive) {
            $builder->where('status', 'active');
        }

        $now  = date('Y-m-d H:i:s');
        $rows = $builder->get()->getResultArray();
        foreach ($rows as &$t) {
            $t['available'] = max(0, (int) $t['quota'] - (int) $t['reserved_qty'] - (int) $t['sold_qty']);
            $t['state']     = match (true) {
                $t['status'] !== 'active' => 'inactive',
                $now < $t['sale_start']   => 'not_started',
                $now > $t['sale_end']     => 'ended',
                $t['available'] === 0     => 'sold_out',
                default                   => 'available',
            };
        }

        return $rows;
    }
}
