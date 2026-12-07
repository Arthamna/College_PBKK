<?php

use App\Libraries\Roles;

if (! function_exists('rupiah')) {
    function rupiah(int|string|null $amount): string
    {
        return 'Rp' . number_format((int) $amount, 0, ',', '.');
    }
}

if (! function_exists('tgl')) {
    /** Format tanggal Indonesia singkat, misalnya "Sab, 12 Des 2026". */
    function tgl(?string $date, bool $withDay = true): string
    {
        if (! $date) {
            return '-';
        }
        $days   = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $t      = strtotime($date);

        return ($withDay ? $days[(int) date('w', $t)] . ', ' : '') . date('j', $t) . ' ' . $months[(int) date('n', $t)] . ' ' . date('Y', $t);
    }
}

if (! function_exists('tgl_jam')) {
    function tgl_jam(?string $datetime): string
    {
        return $datetime ? tgl($datetime, false) . ' ' . date('H:i', strtotime($datetime)) : '-';
    }
}

if (! function_exists('jam')) {
    function jam(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '-';
    }
}

if (! function_exists('poster_url')) {
    function poster_url(?string $poster): string
    {
        return base_url($poster ?: 'assets/posters/default.svg');
    }
}

if (! function_exists('status_badge')) {
    /** Badge status dengan warna konsisten untuk booking, pembayaran, tiket, dan acara. */
    function status_badge(string $status): string
    {
        $map = [
            'pending' => 'warning', 'paid' => 'success', 'expired' => 'secondary', 'failed' => 'danger',
            'cancelled' => 'secondary', 'refunded' => 'info', 'valid' => 'primary', 'used' => 'success',
            'draft' => 'secondary', 'published' => 'success', 'archived' => 'dark', 'active' => 'success',
            'inactive' => 'secondary', 'open' => 'warning', 'approved' => 'success', 'accepted' => 'success',
            'rejected' => 'danger', 'issued' => 'success', 'none' => 'secondary',
        ];
        $tone = $map[strtolower($status)] ?? 'secondary';

        return '<span class="tk-badge tk-badge-' . $tone . '">' . esc(ucfirst($status)) . '</span>';
    }
}

if (! function_exists('current_user_id')) {
    function current_user_id(): int
    {
        return (int) session()->get('user_id');
    }
}

if (! function_exists('is_role')) {
    function is_role(string ...$slugs): bool
    {
        return Roles::is(...array_map(Roles::idFromSlug(...), $slugs));
    }
}

if (! function_exists('log_activity')) {
    function log_activity(string $activity, string $description = '', ?int $userId = null): void
    {
        db_connect()->table('activity_logs')->insert([
            'user_id'     => $userId ?? (current_user_id() ?: null),
            'activity'    => $activity,
            'description' => mb_substr($description, 0, 255),
            'ip_address'  => is_cli() ? 'cli' : service('request')->getIPAddress(),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}

if (! function_exists('category_icon')) {
    /** Ikon ilustratif (emoji berwarna) untuk tab kategori, pengganti ikon 3D Airbnb. */
    function category_icon(?string $slug): string
    {
        return [
            'seminar'    => '🎤',
            'konser'     => '🎸',
            'pendidikan' => '🎓',
            'festival'   => '🎪',
            'komunitas'  => '🏃',
        ][$slug] ?? '🎟️';
    }
}

if (! function_exists('public_categories')) {
    /** Kategori acara untuk navigasi publik, disimpan per request. */
    function public_categories(): array
    {
        static $cache = null;

        return $cache ??= db_connect()->table('event_categories')->orderBy('id')->get()->getResultArray();
    }
}
