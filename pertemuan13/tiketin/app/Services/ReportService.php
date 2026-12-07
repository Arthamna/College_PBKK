<?php

namespace App\Services;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Ringkasan dashboard, laporan, dan ekspor PDF/Excel.
 * Semua query dibatasi ke acara yang boleh dilihat pengguna lewat EventAccess.
 * Pendapatan hanya dihitung dari booking Paid, yaitu booking dengan pembayaran terverifikasi.
 */
class ReportService
{
    public const TYPES = [
        'sales'        => 'Laporan Penjualan',
        'attendance'   => 'Laporan Kehadiran',
        'transactions' => 'Daftar Transaksi',
        'attendees'    => 'Daftar Peserta',
    ];

    private BaseConnection $db;

    public function __construct(private EventAccess $access, ?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Normalisasi filter. event_id di luar cakupan pengguna menghasilkan null (ditolak).
     *
     * @return array{event_id: int|null, from: string|null, to: string|null}|null
     */
    public function filters(array $input): ?array
    {
        $eventId = (int) ($input['event_id'] ?? 0) ?: null;
        if ($eventId !== null && ! in_array($eventId, $this->access->managedEventIds(), true)) {
            return null;
        }

        $date = static fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;

        return ['event_id' => $eventId, 'from' => $date($input['from'] ?? null), 'to' => $date($input['to'] ?? null)];
    }

    private function scope(BaseBuilder $builder, array $f, string $eventAlias = 'e'): BaseBuilder
    {
        $this->access->scopeManaged($builder, $eventAlias);
        if ($f['event_id']) {
            $builder->where($eventAlias . '.id', $f['event_id']);
        }

        return $builder;
    }

    private function period(BaseBuilder $builder, array $f, string $column): BaseBuilder
    {
        if ($f['from']) {
            $builder->where($column . ' >=', $f['from'] . ' 00:00:00');
        }
        if ($f['to']) {
            $builder->where($column . ' <=', $f['to'] . ' 23:59:59');
        }

        return $builder;
    }

    public function summary(array $f): array
    {
        $sold = $this->period($this->scope($this->db->table('booking_items bi')
            ->selectSum('bi.quantity', 'qty')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->join('events e', 'e.id = b.event_id')
            ->where('b.status', 'Paid'), $f), $f, 'b.paid_at')->get()->getRow('qty');

        $revenue = $this->period($this->scope($this->db->table('bookings b')
            ->select('COALESCE(SUM(b.total_amount), 0) AS total, COUNT(*) AS trx')
            ->join('events e', 'e.id = b.event_id')
            ->where('b.status', 'Paid'), $f), $f, 'b.paid_at')->get()->getRowArray();

        $checkins = $this->scope($this->db->table('e_tickets t')
            ->select("COUNT(*) AS issued, COALESCE(SUM(t.status = 'Used'), 0) AS used")
            ->join('events e', 'e.id = t.event_id')
            ->where('t.status !=', 'Cancelled'), $f)->get()->getRowArray();

        $pending = $this->scope($this->db->table('bookings b')->join('events e', 'e.id = b.event_id')->where('b.status', 'Pending'), $f)->countAllResults();

        $events = $this->scope($this->db->table('events e')->select("COUNT(*) AS total, COALESCE(SUM(e.status = 'published'), 0) AS published"), $f)->get()->getRowArray();

        return [
            'tickets_sold'     => (int) $sold,
            'revenue'          => (int) $revenue['total'],
            'paid_bookings'    => (int) $revenue['trx'],
            'pending_bookings' => $pending,
            'tickets_issued'   => (int) $checkins['issued'],
            'checked_in'       => (int) $checkins['used'],
            'events_total'     => (int) $events['total'],
            'events_published' => (int) $events['published'],
        ];
    }

    /** Penjualan 14 hari terakhir untuk grafik dashboard. */
    public function dailySales(array $f, int $days = 14): array
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $rows = $this->scope($this->db->table('bookings b')
            ->select('DATE(b.paid_at) AS d, SUM(b.total_amount) AS revenue')
            ->join('events e', 'e.id = b.event_id')
            ->where('b.status', 'Paid')->where('b.paid_at >=', $from . ' 00:00:00')
            ->groupBy('DATE(b.paid_at)'), $f)->get()->getResultArray();
        $map = array_column($rows, 'revenue', 'd');

        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $d     = date('Y-m-d', strtotime($from . " +{$i} days"));
            $out[] = ['date' => $d, 'revenue' => (int) ($map[$d] ?? 0)];
        }

        return $out;
    }

    public function data(string $type, array $f): array
    {
        return match ($type) {
            'sales'        => $this->sales($f),
            'attendance'   => $this->attendance($f),
            'transactions' => $this->transactions($f),
            'attendees'    => $this->attendees($f),
        };
    }

    /** Penjualan per kategori tiket. Periode memakai waktu pembayaran (paid_at). */
    public function sales(array $f): array
    {
        $paid = $this->db->table('booking_items bi')
            ->select('bi.ticket_category_id, SUM(bi.quantity) AS sold, SUM(bi.subtotal) AS revenue')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->where('b.status', 'Paid')
            ->groupBy('bi.ticket_category_id');
        $paid = array_column($this->period($paid, $f, 'b.paid_at')->get()->getResultArray(), null, 'ticket_category_id');

        $rows = $this->scope($this->db->table('ticket_categories tc')
            ->select('tc.id, e.event_name, e.event_date, tc.ticket_name, tc.price, tc.quota')
            ->join('events e', 'e.id = tc.event_id')
            ->orderBy('e.event_date')->orderBy('tc.id'), $f)->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['sold']    = (int) ($paid[$r['id']]['sold'] ?? 0);
            $r['revenue'] = (int) ($paid[$r['id']]['revenue'] ?? 0);
        }
        unset($r);

        return [
            'columns' => ['Acara', 'Tanggal', 'Kategori', 'Harga', 'Kuota', 'Terjual', 'Pendapatan Tiket'],
            'rows'    => array_map(static fn ($r) => [$r['event_name'], $r['event_date'], $r['ticket_name'], (int) $r['price'], (int) $r['quota'], (int) $r['sold'], (int) $r['revenue']], $rows),
            'money'   => [3, 6],
            'totals'  => ['Terjual' => array_sum(array_column($rows, 'sold')), 'Pendapatan Tiket' => array_sum(array_column($rows, 'revenue'))],
        ];
    }

    /** Kehadiran per kategori tiket. Periode memakai tanggal acara. */
    public function attendance(array $f): array
    {
        $rows = $this->period($this->scope($this->db->table('ticket_categories tc')
            ->select("e.event_name, e.event_date, tc.ticket_name, COUNT(t.id) AS issued, COALESCE(SUM(t.status = 'Used'), 0) AS used")
            ->join('events e', 'e.id = tc.event_id')
            ->join('e_tickets t', "t.ticket_category_id = tc.id AND t.status <> 'Cancelled'", 'left', false)
            ->groupBy('tc.id')->orderBy('e.event_date')->orderBy('tc.id'), $f), $f, 'e.event_date')->get()->getResultArray();

        return [
            'columns' => ['Acara', 'Tanggal', 'Kategori', 'Tiket Terbit', 'Hadir', 'Belum Hadir', 'Kehadiran'],
            'rows'    => array_map(static fn ($r) => [
                $r['event_name'], $r['event_date'], $r['ticket_name'], (int) $r['issued'], (int) $r['used'],
                (int) $r['issued'] - (int) $r['used'], $r['issued'] ? round($r['used'] / $r['issued'] * 100, 1) . '%' : '-',
            ], $rows),
            'money'  => [],
            'totals' => ['Tiket Terbit' => array_sum(array_column($rows, 'issued')), 'Hadir' => array_sum(array_column($rows, 'used'))],
        ];
    }

    /** Daftar booking. Periode memakai tanggal booking. */
    public function transactions(array $f, ?string $status = null): array
    {
        $builder = $this->period($this->scope($this->db->table('bookings b')
            ->select("b.booking_code, b.booking_date, e.event_name, b.customer_name, b.customer_email, b.total_amount, b.status, b.paid_at,
                (SELECT GROUP_CONCAT(CONCAT(p.payment_reference, ' (', p.payment_status, ')') SEPARATOR ', ') FROM payments p WHERE p.booking_id = b.id) AS payments")
            ->join('events e', 'e.id = b.event_id')
            ->orderBy('b.id', 'DESC'), $f), $f, 'b.booking_date');
        if ($status) {
            $builder->where('b.status', $status);
        }
        $rows = $builder->get()->getResultArray();

        return [
            'columns' => ['Kode Booking', 'Tanggal', 'Acara', 'Pemesan', 'Email', 'Total', 'Status', 'Dibayar', 'Pembayaran'],
            'rows'    => array_map(static fn ($r) => [$r['booking_code'], $r['booking_date'], $r['event_name'], $r['customer_name'], $r['customer_email'], (int) $r['total_amount'], $r['status'], $r['paid_at'] ?? '-', $r['payments'] ?? '-'], $rows),
            'money'   => [5],
            'totals'  => ['Total Lunas' => array_sum(array_map(static fn ($r) => $r['status'] === 'Paid' ? (int) $r['total_amount'] : 0, $rows))],
        ];
    }

    /** Daftar peserta (e-ticket terbit). Periode memakai tanggal acara. */
    public function attendees(array $f): array
    {
        $rows = $this->period($this->scope($this->db->table('e_tickets t')
            ->select('t.ticket_code, t.attendee_name, t.attendee_email, tc.ticket_name, e.event_name, e.event_date, b.booking_code, t.status, t.used_at')
            ->join('bookings b', 'b.id = t.booking_id')
            ->join('ticket_categories tc', 'tc.id = t.ticket_category_id')
            ->join('events e', 'e.id = t.event_id')
            ->orderBy('e.event_date')->orderBy('t.id'), $f), $f, 'e.event_date')->get()->getResultArray();

        return [
            'columns' => ['Kode Tiket', 'Peserta', 'Email', 'Kategori', 'Acara', 'Tanggal Acara', 'Kode Booking', 'Status', 'Check-in'],
            'rows'    => array_map(static fn ($r) => [$r['ticket_code'], $r['attendee_name'], $r['attendee_email'], $r['ticket_name'], $r['event_name'], $r['event_date'], $r['booking_code'], $r['status'], $r['used_at'] ?? '-'], $rows),
            'money'   => [],
            'totals'  => ['Peserta' => count($rows), 'Hadir' => count(array_filter($rows, static fn ($r) => $r['status'] === 'Used'))],
        ];
    }

    public function filterLabel(array $f): string
    {
        $event = $f['event_id'] ? $this->db->table('events')->select('event_name')->where('id', $f['event_id'])->get()->getRow('event_name') : 'Semua acara';

        return $event . ' | Periode: ' . ($f['from'] ? tgl($f['from'], false) : 'awal') . ' s.d. ' . ($f['to'] ? tgl($f['to'], false) : 'sekarang');
    }

    public function pdf(string $type, array $f): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('pdf/report', [
            'title'  => self::TYPES[$type],
            'filter' => $this->filterLabel($f),
            'report' => $this->data($type, $f),
        ]));
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    public function xlsx(string $type, array $f): string
    {
        $report = $this->data($type, $f);
        $book   = new Spreadsheet();
        $sheet  = $book->getActiveSheet();
        $sheet->setTitle(mb_substr(self::TYPES[$type], 0, 31));

        $sheet->setCellValue('A1', 'Tiketin - ' . self::TYPES[$type]);
        $sheet->setCellValue('A2', $this->filterLabel($f));
        $sheet->setCellValue('A3', 'Dibuat: ' . date('Y-m-d H:i'));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->fromArray($report['columns'], null, 'A5');
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($report['columns']));
        $sheet->getStyle("A5:{$lastCol}5")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A5:{$lastCol}5")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('123B72');

        $row = 6;
        foreach ($report['rows'] as $data) {
            $sheet->fromArray($data, null, 'A' . $row, true);
            $row++;
        }
        foreach ($report['money'] as $idx) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->getStyle("{$col}6:{$col}{$row}")->getNumberFormat()->setFormatCode('"Rp"#,##0');
        }

        $row++;
        foreach ($report['totals'] as $label => $value) {
            $sheet->setCellValue('A' . $row, $label);
            $sheet->setCellValue('B' . $row, $value);
            $sheet->getStyle('A' . $row)->getFont()->setBold(true);
            $row++;
        }

        foreach (range(1, count($report['columns'])) as $i) {
            $sheet->getColumnDimensionByColumn($i)->setWidth(20);
        }

        ob_start();
        (new Xlsx($book))->save('php://output');

        return (string) ob_get_clean();
    }
}
