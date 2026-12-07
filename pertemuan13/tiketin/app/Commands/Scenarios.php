<?php

namespace App\Commands;

use App\Database\Seeds\DatabaseSeeder;
use App\Libraries\Roles;
use App\Models\EventModel;
use App\Services\BookingException;
use App\Services\BookingService;
use App\Services\CheckinService;
use App\Services\EventAccess;
use App\Services\PaymentService;
use App\Services\ReportService;
use App\Services\TicketService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;
use Config\Tiketin;

/**
 * Menjalankan skenario gagal dari PRD tahap 9 pada database terpisah `tiketin_scenarios`.
 * Database demo `tiketin` tidak disentuh.
 *
 *   php spark tiketin:scenarios
 */
class Scenarios extends BaseCommand
{
    protected $group       = 'Tiketin';
    protected $name        = 'tiketin:scenarios';
    protected $description = 'Uji skenario rebutan tiket, kedaluwarsa, callback, pembayaran terlambat, scan ganda, dan akses lintas akun.';

    private const DB = 'tiketin_scenarios';

    private int $pass = 0;
    private int $fail = 0;

    public function run(array $params)
    {
        $this->prepareDatabase();

        // Paksa simulator agar skenario tidak memanggil Midtrans sungguhan.
        $config                    = config(Tiketin::class);
        $config->midtransServerKey = '';
        $config->midtransClientKey = '';
        $config->paymentSimulator  = true;

        $db       = db_connect();
        $bookings = new BookingService();
        $payments = new PaymentService();
        $tickets  = new TicketService();
        $checkin  = new CheckinService();

        $customer  = 6;
        $customer2 = 7;
        $officer   = 4;
        $officer2  = 5;
        $devfest   = $db->table('events')->where('id', 1)->get()->getRowArray();
        $vip       = 3;

        CLI::write("\n1. Dua customer berebut satu tiket VIP terakhir", 'cyan');
        $out    = $this->parallel([
            ['reserve', $customer, $devfest['slug'], $vip],
            ['reserve', $customer2, $devfest['slug'], $vip],
        ]);
        $okRuns = array_values(array_filter($out, static fn ($o) => str_starts_with($o, 'OK')));
        $this->check(count($okRuns) === 1, 'Tepat satu booking berhasil: ' . implode(' | ', $out));
        $vipRow = $db->table('ticket_categories')->where('id', $vip)->get()->getRowArray();
        $this->check((int) $vipRow['reserved_qty'] === 1, "reserved_qty VIP = {$vipRow['reserved_qty']}");
        $winnerCode = trim(substr($okRuns[0] ?? 'OK -', 3));
        $winner     = $db->table('bookings')->where('booking_code', $winnerCode)->get()->getRowArray();
        $loserId    = (int) $winner['user_id'] === $customer ? $customer2 : $customer;

        CLI::write("\n2. Booking kedaluwarsa melepas stok tepat sekali", 'cyan');
        $db->table('bookings')->where('id', $winner['id'])->update(['expired_at' => date('Y-m-d H:i:s', time() - 60)]);
        $first  = $bookings->expireDue();
        $second = $bookings->expireDue();
        $vipRow = $db->table('ticket_categories')->where('id', $vip)->get()->getRowArray();
        $this->check($first === 1 && $second === 0, "Proses pertama mengedaluwarsakan {$first}, proses kedua {$second}");
        $this->check((int) $vipRow['reserved_qty'] === 0, 'Reservasi VIP dilepas, reserved_qty = ' . $vipRow['reserved_qty']);
        $loserBooking = $bookings->create($loserId, $devfest, [$vip => 1], $this->buyer(), []);
        $this->check($loserBooking['status'] === 'Pending', "Customer lain berhasil membeli VIP: {$loserBooking['booking_code']}");

        CLI::write("\n3. Pembayaran sukses mengubah booking menjadi Paid tepat sekali", 'cyan');
        $pay    = $payments->start($loserBooking);
        $result = $payments->simulate($pay, 'success');
        $vipRow = $db->table('ticket_categories')->where('id', $vip)->get()->getRowArray();
        $this->check($result['result'] === 'paid', 'Notifikasi settlement: ' . $result['message']);
        $this->check((int) $vipRow['sold_qty'] === 1 && (int) $vipRow['reserved_qty'] === 0, "sold_qty = {$vipRow['sold_qty']}, reserved_qty = {$vipRow['reserved_qty']}");
        $lastLog = $db->table('payment_logs')->where('payment_id', $pay['id'])->orderBy('id', 'DESC')->get()->getRowArray();
        $again   = $payments->handleNotification(json_decode($lastLog['payload'], true), 'webhook');
        $vipRow  = $db->table('ticket_categories')->where('id', $vip)->get()->getRowArray();
        $this->check($again['result'] === 'duplicate' && (int) $vipRow['sold_qty'] === 1, "Callback berulang: {$again['result']}, sold_qty tetap {$vipRow['sold_qty']}");
        $this->check($db->table('e_tickets')->where('booking_id', $loserBooking['id'])->countAllResults() === 1, 'Callback berulang tidak menambah tiket');

        CLI::write("\n4. Nominal berbeda dan signature palsu ditolak", 'cyan');
        $regular = $bookings->create($customer, $devfest, [2 => 2], $this->buyer(), [2 => [['name' => 'Peserta Satu'], ['name' => 'Peserta Dua', 'email' => 'dua@tiketin.test']]]);
        $pay2    = $payments->start($regular);
        $soldBefore = (int) $db->table('ticket_categories')->select('sold_qty')->where('id', 2)->get()->getRow('sold_qty');
        $mismatch   = $payments->simulate($pay2, 'success', (int) $pay2['amount'] + 1000);
        $soldAfter  = (int) $db->table('ticket_categories')->select('sold_qty')->where('id', 2)->get()->getRow('sold_qty');
        $this->check($mismatch['result'] === 'amount_mismatch' && $soldBefore === $soldAfter, "Nominal berbeda: {$mismatch['result']}, stok tidak berubah");
        $fake = $payments->handleNotification([
            'order_id' => $pay2['payment_reference'], 'status_code' => '200', 'gross_amount' => $pay2['amount'] . '.00',
            'transaction_status' => 'settlement', 'signature_key' => str_repeat('a', 128),
        ], 'webhook');
        $this->check($fake['result'] === 'rejected_signature', "Signature palsu: {$fake['result']}");
        $status = $db->table('bookings')->select('status')->where('id', $regular['id'])->get()->getRow('status');
        $this->check($status === 'Pending', "Booking tetap {$status}");

        CLI::write("\n5. Pesanan dua tiket menghasilkan dua kode dan QR berbeda", 'cyan');
        $payments->simulate($pay2, 'success');
        $issued = $tickets->ticketsForBooking((int) $regular['id']);
        $this->check(count($issued) === 2, 'Jumlah e-ticket = ' . count($issued));
        $this->check(count(array_unique(array_column($issued, 'ticket_code'))) === 2 && count(array_unique(array_column($issued, 'qr_token'))) === 2, 'Kode tiket dan token QR unik');
        $this->check($issued[0]['attendee_name'] === 'Peserta Satu' && $issued[1]['attendee_name'] === 'Peserta Dua', 'Nama peserta sesuai input checkout');
        $tickets->issueForBooking((int) $regular['id']);
        $this->check($db->table('e_tickets')->where('booking_id', $regular['id'])->countAllResults() === 2, 'Penerbitan ulang tidak membuat duplikat');
        $this->check(! str_contains(base64_decode(explode(',', $tickets->qrDataUri($issued[0]['qr_token']))[1]), 'Peserta'), 'QR hanya berisi token, tanpa nama peserta');
        $pdf = $tickets->pdf($issued);
        $this->check(str_starts_with($pdf, '%PDF'), 'PDF e-ticket berhasil dibuat (' . strlen($pdf) . ' byte)');
        $this->check($tickets->ticketForUser($issued[0]['ticket_code'], $customer2) === null, 'Customer lain tidak bisa mengakses tiket ini');
        $this->check($bookings->findByCode($regular['booking_code'], $customer2) === null, 'Customer lain tidak bisa membuka booking ini');

        CLI::write("\n6. Pembayaran gagal tidak menghasilkan tiket", 'cyan');
        $uiux   = $db->table('events')->where('id', 3)->get()->getRowArray();
        $failed = $bookings->create($customer2, $uiux, [6 => 1], $this->buyer(), []);
        $pay3   = $payments->start($failed);
        $res    = $payments->simulate($pay3, 'failed');
        $this->check($res['result'] === 'failed' && $db->table('e_tickets')->where('booking_id', $failed['id'])->countAllResults() === 0, "Pembayaran gagal: {$res['result']}, tanpa tiket");

        CLI::write("\n7. Pembayaran sukses setelah booking kedaluwarsa ditahan untuk Admin", 'cyan');
        $akustik = $db->table('events')->where('id', 2)->get()->getRowArray();
        $late    = $bookings->create($customer2, $akustik, [4 => 1], $this->buyer(), []);
        $pay4    = $payments->start($late);
        $db->table('bookings')->where('id', $late['id'])->update(['expired_at' => date('Y-m-d H:i:s', time() - 5)]);
        $bookings->expireDue();
        $pay4 = $db->table('payments')->where('id', $pay4['id'])->get()->getRowArray();
        $res  = $payments->simulate($pay4, 'success');
        $this->check($res['result'] === 'review_required', "Hasil: {$res['result']}");
        $this->check($db->table('e_tickets')->where('booking_id', $late['id'])->countAllResults() === 0, 'Tiket tidak diterbitkan sebelum ditinjau');
        $review = $db->table('payment_reviews')->where('booking_id', $late['id'])->get()->getRowArray();
        $this->check($review && $review['status'] === 'open', 'Tinjauan pembayaran terbuka untuk Admin');
        $payments->resolveReview((int) $review['id'], 'approve', 1, 'Stok masih tersedia');
        $this->check($db->table('e_tickets')->where('booking_id', $late['id'])->countAllResults() === 1, 'Setelah disetujui Admin, tiket terbit');

        CLI::write("\n8. Validasi QR dan check-in", 'cyan');
        $first  = $checkin->validate(1, $officer, $issued[0]['qr_token']);
        $repeat = $checkin->validate(1, $officer, $issued[0]['qr_token']);
        $this->check($first['ok'] && ! $repeat['ok'] && $repeat['code'] === 'already_used', "Scan pertama {$first['code']}, scan ulang {$repeat['code']}");
        $db->table('event_officers')->insert(['event_id' => 1, 'officer_id' => $officer2, 'assigned_at' => date('Y-m-d H:i:s')]);
        $out = $this->parallel([
            ['checkin', $officer, 1, $issued[1]['qr_token']],
            ['checkin', $officer2, 1, $issued[1]['qr_token']],
        ]);
        $this->check(count(array_filter($out, static fn ($o) => str_starts_with($o, 'OK'))) === 1, 'Dua petugas memindai bersamaan, satu diterima: ' . implode(' | ', $out));
        $wrong = $checkin->validate(3, $officer, $issued[0]['qr_token']);
        $this->check($wrong['code'] === 'wrong_event', "Tiket acara lain: {$wrong['code']}");
        $unknown = $checkin->validate(1, $officer, bin2hex(random_bytes(20)));
        $this->check($unknown['code'] === 'unknown', "Tiket tidak dikenal: {$unknown['code']}");
        $vipTicket  = $tickets->ticketsForBooking((int) $loserBooking['id'])[0];
        $unassigned = $checkin->validate(4, $officer, $vipTicket['qr_token']);
        $this->check($unassigned['code'] === 'not_assigned', "Petugas tanpa penugasan: {$unassigned['code']}");
        $unpaid = $db->table('bookings')->where('id', $failed['id'])->get()->getRowArray();
        $this->check($unpaid['status'] === 'Pending', 'Booking gagal bayar tidak punya tiket untuk dipindai');

        CLI::write("\n9. Akses lintas akun dan acara", 'cyan');
        $org2 = new EventAccess(3, Roles::ORGANIZER);
        $this->check($org2->managedEvent(1) === null, 'Organizer lain tidak bisa mengelola DevFest');
        $this->check((new ReportService($org2))->filters(['event_id' => 1]) === null, 'Organizer lain tidak bisa membaca laporan DevFest');
        $this->check((new EventAccess(2, Roles::ORGANIZER))->managedEvent(1) !== null, 'Pemilik acara bisa mengelola DevFest');
        $this->check((new EventAccess(6, Roles::CUSTOMER))->managedEvent(1) === null, 'Customer tidak bisa mengelola acara');
        $org2Summary = (new ReportService($org2))->summary(['event_id' => null, 'from' => null, 'to' => null]);
        $this->check($org2Summary['tickets_sold'] === 0, 'Ringkasan Organizer lain tidak memuat penjualan DevFest');

        CLI::write("\n10. Katalog dan angka laporan", 'cyan');
        $catalog = array_column((new EventModel())->catalog(), 'status');
        $this->check(! array_diff($catalog, ['published']), 'Katalog hanya memuat acara published');
        $this->check($bookings->bookableEvent('kelas-data-science-dasar') === null && $bookings->bookableEvent('konser-nostalgia-2025') === null, 'Acara draft dan arsip tidak dapat dipesan');
        $summary = (new ReportService(new EventAccess(1, Roles::ADMIN)))->summary(['event_id' => null, 'from' => null, 'to' => null]);
        $soldSum = (int) $db->query('SELECT SUM(sold_qty) s FROM ticket_categories')->getRow('s');
        $revenue = (int) $db->query("SELECT SUM(total_amount) s FROM bookings WHERE status = 'Paid'")->getRow('s');
        $used    = (int) $db->query("SELECT COUNT(*) s FROM check_ins WHERE status = 'accepted'")->getRow('s');
        $this->check($summary['tickets_sold'] === $soldSum, "Tiket terjual laporan {$summary['tickets_sold']} = sold_qty {$soldSum}");
        $this->check($summary['revenue'] === $revenue, 'Pendapatan laporan ' . rupiah($summary['revenue']) . ' = total booking Paid ' . rupiah($revenue));
        $this->check($summary['checked_in'] === $used, "Check-in laporan {$summary['checked_in']} = check-in diterima {$used}");
        $xlsx = (new ReportService(new EventAccess(2, Roles::ORGANIZER)))->xlsx('sales', ['event_id' => 1, 'from' => null, 'to' => null]);
        $this->check(str_starts_with($xlsx, 'PK'), 'Ekspor Excel berhasil (' . strlen($xlsx) . ' byte)');
        $reportPdf = (new ReportService(new EventAccess(2, Roles::ORGANIZER)))->pdf('attendance', ['event_id' => 1, 'from' => null, 'to' => null]);
        $this->check(str_starts_with($reportPdf, '%PDF'), 'Ekspor PDF berhasil (' . strlen($reportPdf) . ' byte)');

        CLI::newLine();
        CLI::write("Hasil: {$this->pass} lolos, {$this->fail} gagal. Data uji ada di database " . self::DB . '.', $this->fail ? 'red' : 'green');

        return $this->fail ? EXIT_ERROR : EXIT_SUCCESS;
    }

    private function buyer(): array
    {
        return ['name' => 'Pemesan Uji', 'email' => 'uji@tiketin.test', 'phone' => '081234567890'];
    }

    private function check(bool $ok, string $label): void
    {
        $ok ? $this->pass++ : $this->fail++;
        CLI::write(($ok ? '  [LOLOS] ' : '  [GAGAL] ') . $label, $ok ? 'green' : 'red');
    }

    /** Buat ulang database uji dari migrasi dan seeder, lalu arahkan koneksi default ke sana. */
    private function prepareDatabase(): void
    {
        $config = config(Database::class);
        $admin  = Database::connect(array_merge($config->default, ['database' => '']), false);
        $admin->query('DROP DATABASE IF EXISTS ' . self::DB);
        $admin->query('CREATE DATABASE ' . self::DB . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $admin->close();

        $config->default['database'] = self::DB;

        service('migrations')->setNamespace('App')->latest();
        \Config\Database::seeder()->setSilent(true)->call(DatabaseSeeder::class);
        CLI::write('Database ' . self::DB . ' disiapkan dari migrasi dan seeder.', 'yellow');
    }

    /**
     * Jalankan beberapa proses tiketin:probe bersamaan dan kembalikan keluarannya.
     *
     * @param list<list<int|string>> $jobs
     *
     * @return list<string>
     */
    private function parallel(array $jobs): array
    {
        $startAt = microtime(true) + 1.5;
        $procs   = [];

        foreach ($jobs as $i => $job) {
            $cmd = array_merge([PHP_BINARY, ROOTPATH . 'spark', 'tiketin:probe'], array_map('strval', $job), [sprintf('%.6f', $startAt), self::DB]);
            $procs[$i] = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i], ROOTPATH);
        }

        $out = [];
        foreach ($procs as $i => $proc) {
            $stdout = stream_get_contents($pipes[$i][1]);
            $stderr = stream_get_contents($pipes[$i][2]);
            proc_close($proc);
            $lines   = array_values(array_filter(array_map('trim', explode("\n", $stdout)), static fn ($l) => str_starts_with($l, 'OK') || str_starts_with($l, 'REJECTED')));
            $out[$i] = $lines[0] ?? ('ERROR ' . trim($stdout . ' ' . $stderr));
        }

        return $out;
    }
}
