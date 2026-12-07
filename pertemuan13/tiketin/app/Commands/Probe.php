<?php

namespace App\Commands;

use App\Services\BookingException;
use App\Services\BookingService;
use App\Services\CheckinService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Proses pembantu untuk uji konkurensi. Dijalankan paralel oleh tiketin:scenarios.
 *   php spark tiketin:probe reserve <userId> <eventSlug> <categoryId> <startAt> tiketin_scenarios
 *   php spark tiketin:probe checkin <officerId> <eventId> <token> <startAt> tiketin_scenarios
 */
class Probe extends BaseCommand
{
    protected $group       = 'Tiketin';
    protected $name        = 'tiketin:probe';
    protected $description = 'Pembantu uji konkurensi (dipakai tiketin:scenarios).';

    public function run(array $params)
    {
        [$action, $a, $b, $c, $startAt, $database] = $params + [null, null, null, null, null, null];

        // Hanya database uji yang boleh dipakai probe.
        if ($database !== 'tiketin_scenarios') {
            CLI::error('Probe hanya berjalan pada database tiketin_scenarios.');

            return EXIT_ERROR;
        }
        config(\Config\Database::class)->default['database'] = $database;

        // Tunggu titik start yang sama agar kedua proses benar-benar berjalan bersamaan.
        $wait = (float) $startAt - microtime(true);
        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }

        if ($action === 'reserve') {
            $service = new BookingService();
            $event   = $service->bookableEvent((string) $b);

            try {
                $booking = $service->create((int) $a, $event, [(int) $c => 1], ['name' => 'Probe', 'email' => 'probe@tiketin.test', 'phone' => '081200000000'], []);
                CLI::write('OK ' . $booking['booking_code']);
            } catch (BookingException $e) {
                CLI::write('REJECTED ' . $e->getMessage());
            }

            return;
        }

        if ($action === 'checkin') {
            $result = (new CheckinService())->validate((int) $b, (int) $a, (string) $c);
            CLI::write(($result['ok'] ? 'OK ' : 'REJECTED ') . $result['code']);
        }
    }
}
