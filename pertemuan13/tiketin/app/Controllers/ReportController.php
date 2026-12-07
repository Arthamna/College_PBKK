<?php

namespace App\Controllers;

use App\Services\EventAccess;
use App\Services\ReportService;

/**
 * Laporan penjualan, kehadiran, transaksi, dan peserta dengan ekspor PDF dan Excel.
 */
class ReportController extends BaseController
{
    public function index()
    {
        $access  = new EventAccess();
        $reports = new ReportService($access);
        $filters = $reports->filters($this->request->getGet());
        if ($filters === null) {
            return $this->forbidden('Anda tidak bisa membaca laporan acara milik orang lain.');
        }
        $type = (string) $this->request->getGet('type');
        $type = array_key_exists($type, ReportService::TYPES) ? $type : 'sales';

        return $this->panel('pages/manage/reports', [
            'title'   => 'Laporan',
            'type'    => $type,
            'types'   => ReportService::TYPES,
            'summary' => $reports->summary($filters),
            'report'  => $reports->data($type, $filters),
            'filters' => $filters,
            'events'  => $access->managedEvents(),
            'label'   => $reports->filterLabel($filters),
        ]);
    }

    public function export(string $type, string $format)
    {
        if (! array_key_exists($type, ReportService::TYPES) || ! in_array($format, ['pdf', 'xlsx'], true)) {
            $this->notFound();
        }

        $reports = new ReportService(new EventAccess());
        $filters = $reports->filters($this->request->getGet());
        if ($filters === null) {
            return $this->forbidden('Anda tidak bisa mengekspor data acara milik orang lain.');
        }

        $name = 'tiketin-' . $type . '-' . date('Ymd-His') . '.' . $format;
        log_activity('report.export', "{$type} {$format} " . json_encode($filters));

        $body = $format === 'pdf' ? $reports->pdf($type, $filters) : $reports->xlsx($type, $filters);
        $mime = $format === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($body);
    }
}
