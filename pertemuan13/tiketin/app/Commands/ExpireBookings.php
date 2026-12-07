<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Jadwalkan perintah ini tiap menit (Task Scheduler Windows atau cron):
 *   php spark bookings:expire
 */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'Tiketin';
    protected $name        = 'bookings:expire';
    protected $description = 'Menandai booking Pending yang lewat batas waktu sebagai Expired dan melepas stoknya.';

    public function run(array $params)
    {
        $count = (new BookingService())->expireDue();
        CLI::write(date('Y-m-d H:i:s') . " - {$count} booking dikedaluwarsakan.", $count ? 'yellow' : 'green');
    }
}
