<?php

namespace App\Controllers;

use App\Services\EventAccess;

/**
 * Kategori tiket per acara: harga, kuota, batas pembelian, periode penjualan, status.
 */
class TicketCategoryController extends BaseController
{
    private function rules(): array
    {
        return [
            'ticket_name'   => ['label' => 'Nama kategori', 'rules' => 'required|max_length[100]'],
            'price'         => ['label' => 'Harga', 'rules' => 'required|is_natural|less_than_equal_to[100000000]'],
            'quota'         => ['label' => 'Kuota', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[100000]'],
            'max_per_order' => ['label' => 'Batas pembelian', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[20]'],
            'sale_start'    => ['label' => 'Mulai penjualan', 'rules' => 'required|valid_date'],
            'sale_end'      => ['label' => 'Akhir penjualan', 'rules' => 'required|valid_date|datetime_after[sale_start]'],
            'status'        => ['label' => 'Status', 'rules' => 'required|in_list[active,inactive]'],
            'description'   => ['label' => 'Keterangan', 'rules' => 'permit_empty|max_length[255]'],
        ];
    }

    private function payload(): array
    {
        return [
            'ticket_name'   => trim((string) $this->request->getPost('ticket_name')),
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
            'price'         => (int) $this->request->getPost('price'),
            'max_per_order' => (int) $this->request->getPost('max_per_order'),
            'sale_start'    => date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('sale_start'))),
            'sale_end'      => date('Y-m-d H:i:s', strtotime((string) $this->request->getPost('sale_end'))),
            'status'        => (string) $this->request->getPost('status'),
        ];
    }

    public function store(int $eventId)
    {
        $event = (new EventAccess())->managedEvent($eventId);
        if (! $event) {
            return $this->forbidden('Acara ini bukan milik Anda atau tidak ditemukan.');
        }
        if ($event['status'] === 'archived') {
            return redirect()->to('manage-events/' . $eventId)->with('notif_error', 'Acara arsip tidak dapat diubah.');
        }
        if (! $this->validate($this->rules())) {
            return redirect()->to('manage-events/' . $eventId . '#tiket')->withInput()->with('errors', $this->validator->getErrors());
        }

        $now = date('Y-m-d H:i:s');
        db_connect()->table('ticket_categories')->insert($this->payload() + [
            'event_id' => $eventId, 'quota' => (int) $this->request->getPost('quota'),
            'reserved_qty' => 0, 'sold_qty' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        log_activity('ticket_category.created', "Kategori tiket baru untuk acara #{$eventId}");

        return redirect()->to('manage-events/' . $eventId . '#tiket')->with('notif_success', 'Kategori tiket ditambahkan.');
    }

    public function update(int $eventId, int $ticketId)
    {
        $event = (new EventAccess())->managedEvent($eventId);
        if (! $event) {
            return $this->forbidden('Acara ini bukan milik Anda atau tidak ditemukan.');
        }
        $db     = db_connect();
        $ticket = $db->table('ticket_categories')->where(['id' => $ticketId, 'event_id' => $eventId])->get()->getRowArray();
        if (! $ticket) {
            return $this->forbidden('Kategori tiket tidak ditemukan pada acara ini.');
        }
        if (! $this->validate($this->rules())) {
            return redirect()->to('manage-events/' . $eventId . '#tiket')->withInput()->with('errors', $this->validator->getErrors());
        }

        $quota = (int) $this->request->getPost('quota');
        $data  = $this->payload();
        $set   = [];
        foreach ($data as $col => $val) {
            $set[] = "{$col} = " . $db->escape($val);
        }

        // Kuota baru hanya diterima bila tidak lebih kecil dari tiket terjual ditambah yang sedang direservasi.
        // Syarat dicek di dalam UPDATE yang sama agar tidak bertabrakan dengan checkout yang berjalan.
        $db->query(
            'UPDATE ticket_categories SET quota = ?, ' . implode(', ', $set) . ', updated_at = ? WHERE id = ? AND event_id = ? AND ? >= reserved_qty + sold_qty',
            [$quota, date('Y-m-d H:i:s'), $ticketId, $eventId, $quota],
        );

        if ($db->affectedRows() !== 1) {
            $fresh = $db->table('ticket_categories')->select('reserved_qty, sold_qty')->where('id', $ticketId)->get()->getRowArray();
            $min   = (int) $fresh['reserved_qty'] + (int) $fresh['sold_qty'];

            return redirect()->to('manage-events/' . $eventId . '#tiket')->with('notif_error', "Kuota minimal {$min}, yaitu {$fresh['sold_qty']} terjual dan {$fresh['reserved_qty']} sedang direservasi.");
        }
        log_activity('ticket_category.updated', "Kategori tiket #{$ticketId} diubah, kuota {$quota}");

        return redirect()->to('manage-events/' . $eventId . '#tiket')->with('notif_success', 'Kategori tiket diperbarui.');
    }
}
