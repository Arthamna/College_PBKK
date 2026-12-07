<?php

namespace App\Controllers;

use App\Libraries\Roles;
use App\Models\EventModel;
use App\Services\EventAccess;
use Config\Tiketin;

/**
 * Pengelolaan acara oleh Organizer (acara miliknya) dan Super Admin (semua acara).
 */
class ManageEventController extends BaseController
{
    private function access(): EventAccess
    {
        return new EventAccess();
    }

    public function index()
    {
        $status  = (string) $this->request->getGet('status');
        $builder = db_connect()->table('events e')
            ->select("e.*, c.category_name, u.fullname AS organizer_name,
                (SELECT COALESCE(SUM(sold_qty), 0) FROM ticket_categories WHERE event_id = e.id) AS sold,
                (SELECT COALESCE(SUM(quota), 0) FROM ticket_categories WHERE event_id = e.id) AS quota", false)
            ->join('event_categories c', 'c.id = e.category_id')
            ->join('users u', 'u.id = e.organizer_id')
            ->orderBy('e.event_date', 'DESC');
        $this->access()->scopeManaged($builder, 'e');
        if (in_array($status, ['draft', 'published', 'archived'], true)) {
            $builder->where('e.status', $status);
        }

        return $this->panel('pages/manage/events', ['title' => 'Acara', 'events' => $builder->get()->getResultArray(), 'status' => $status]);
    }

    public function create()
    {
        return $this->panel('pages/manage/event_form', [
            'title'      => 'Buat Acara',
            'event'      => null,
            'categories' => (new EventModel())->categories(),
            'organizers' => $this->organizers(),
        ]);
    }

    public function store()
    {
        if (! $this->validate($this->rules(true))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = $this->payload();
        $data['organizer_id'] = Roles::is(Roles::ADMIN) && $this->request->getPost('organizer_id')
            ? (int) $this->request->getPost('organizer_id')
            : $this->currentUserId();
        if (! $this->isOrganizer($data['organizer_id'])) {
            return redirect()->back()->withInput()->with('notif_error', 'Pemilik acara harus akun Organizer.');
        }
        $data['slug']   = $this->uniqueSlug($data['event_name']);
        $data['status'] = 'draft';
        $data['poster'] = $this->storePoster() ?? 'assets/posters/default.svg';

        $model = new EventModel();
        $id    = $model->insert($data, true);
        log_activity('event.created', "Acara #{$id} {$data['event_name']} dibuat");

        return redirect()->to('manage-events/' . $id)->with('notif_success', 'Acara dibuat sebagai draft. Tambahkan kategori tiket lalu terbitkan.');
    }

    public function show(int $id)
    {
        $event = $this->access()->managedEvent($id);
        if (! $event) {
            return $this->forbidden('Acara ini bukan milik Anda atau tidak ditemukan.');
        }

        $db = db_connect();

        return $this->panel('pages/manage/event_detail', [
            'title'     => $event['event_name'],
            'event'     => $event + ['category_name' => $db->table('event_categories')->select('category_name')->where('id', $event['category_id'])->get()->getRow('category_name')],
            'tickets'   => (new EventModel())->ticketsWithAvailability($id, true),
            'officers'  => $db->table('event_officers eo')->select('eo.*, u.fullname, u.username')->join('users u', 'u.id = eo.officer_id')->where('eo.event_id', $id)->get()->getResultArray(),
            'available' => $db->table('users')->select('id, fullname, username')->where(['role' => Roles::OFFICER, 'status' => 'active'])
                ->where("id NOT IN (SELECT officer_id FROM event_officers WHERE event_id = {$id})", null, false)->orderBy('fullname')->get()->getResultArray(),
        ]);
    }

    public function edit(int $id)
    {
        $event = $this->access()->managedEvent($id);
        if (! $event) {
            return $this->forbidden('Acara ini bukan milik Anda atau tidak ditemukan.');
        }

        return $this->panel('pages/manage/event_form', [
            'title'      => 'Ubah Acara',
            'event'      => $event,
            'categories' => (new EventModel())->categories(),
            'organizers' => $this->organizers(),
        ]);
    }

    public function update(int $id)
    {
        $event = $this->access()->managedEvent($id);
        if (! $event) {
            return $this->forbidden('Acara ini bukan milik Anda atau tidak ditemukan.');
        }
        if ($event['status'] === 'archived') {
            return redirect()->to('manage-events/' . $id)->with('notif_error', 'Acara arsip tidak dapat diubah.');
        }
        if (! $this->validate($this->rules(false))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = $this->payload();
        if ($data['event_name'] !== $event['event_name'] && $event['status'] === 'draft') {
            $data['slug'] = $this->uniqueSlug($data['event_name'], $id);
        }
        if (Roles::is(Roles::ADMIN) && $this->request->getPost('organizer_id')) {
            $organizerId = (int) $this->request->getPost('organizer_id');
            if ($this->isOrganizer($organizerId)) {
                $data['organizer_id'] = $organizerId;
            }
        }
        if ($poster = $this->storePoster()) {
            $data['poster'] = $poster;
            $this->deleteUploadedPoster($event['poster']);
        }

        (new EventModel())->update($id, $data);
        log_activity('event.updated', "Acara #{$id} diubah");

        return redirect()->to('manage-events/' . $id)->with('notif_success', 'Acara diperbarui.');
    }

    /** Terbitkan, kembalikan ke draft, atau arsipkan acara. */
    public function status(int $id)
    {
        $event = $this->access()->managedEvent($id);
        if (! $event) {
            return $this->forbidden('Acara ini bukan milik Anda atau tidak ditemukan.');
        }

        $target  = (string) $this->request->getPost('status');
        $allowed = [
            'draft'     => ['published', 'archived'],
            'published' => ['draft', 'archived'],
            'archived'  => [],
        ];
        if (! in_array($target, $allowed[$event['status']] ?? [], true)) {
            return redirect()->to('manage-events/' . $id)->with('notif_error', 'Perubahan status tidak diizinkan.');
        }

        $db = db_connect();
        if ($target === 'published') {
            $active = $db->table('ticket_categories')->where(['event_id' => $id, 'status' => 'active'])->countAllResults();
            if ($active === 0) {
                return redirect()->to('manage-events/' . $id)->with('notif_error', 'Tambahkan minimal satu kategori tiket aktif sebelum menerbitkan.');
            }
            if ($event['event_date'] < date('Y-m-d')) {
                return redirect()->to('manage-events/' . $id)->with('notif_error', 'Tanggal acara sudah lewat.');
            }
        }
        if ($target === 'draft') {
            $sold = $db->table('bookings')->where('event_id', $id)->whereIn('status', ['Pending', 'Paid'])->countAllResults();
            if ($sold > 0) {
                return redirect()->to('manage-events/' . $id)->with('notif_error', 'Acara yang sudah memiliki pesanan tidak bisa dikembalikan ke draft. Arsipkan bila perlu.');
            }
        }

        $db->table('events')->where('id', $id)->update([
            'status'       => $target,
            'published_at' => $target === 'published' ? date('Y-m-d H:i:s') : $event['published_at'],
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
        log_activity('event.status', "Acara #{$id} menjadi {$target}");

        $labels = ['published' => 'diterbitkan', 'draft' => 'dikembalikan ke draft', 'archived' => 'diarsipkan'];

        return redirect()->to('manage-events/' . $id)->with('notif_success', 'Acara ' . $labels[$target] . '.');
    }

    private function rules(bool $creating): array
    {
        $maxKb = config(Tiketin::class)->posterMaxKb;
        $file  = $this->request->getFile('poster');

        $rules = [
            'event_name'  => ['label' => 'Nama acara', 'rules' => 'required|min_length[5]|max_length[200]'],
            'category_id' => ['label' => 'Kategori', 'rules' => 'required|is_not_unique[event_categories.id]'],
            'event_date'  => ['label' => 'Tanggal', 'rules' => 'required|valid_date[Y-m-d]' . ($creating ? '|after_today' : '')],
            'start_time'  => ['label' => 'Jam mulai', 'rules' => 'required|regex_match[/^\d{2}:\d{2}$/]'],
            'end_time'    => ['label' => 'Jam selesai', 'rules' => 'required|regex_match[/^\d{2}:\d{2}$/]|time_after[start_time]'],
            'venue'       => ['label' => 'Nama lokasi', 'rules' => 'required|max_length[150]'],
            'address'     => ['label' => 'Alamat', 'rules' => 'required|max_length[255]'],
            'description' => ['label' => 'Deskripsi', 'rules' => 'required|min_length[20]'],
        ];

        // permit_empty membaca POST, bukan file, sehingga akan melewati semua aturan file.
        // Aturan poster hanya ditambahkan bila pengguna memilih file, dan saat itu wajib lolos semuanya.
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['poster'] = ['label' => 'Poster', 'rules' => "uploaded[poster]|is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|ext_in[poster,jpg,jpeg,png,webp]|max_size[poster,{$maxKb}]"];
        }

        return $rules;
    }

    private function payload(): array
    {
        return [
            'event_name'  => trim((string) $this->request->getPost('event_name')),
            'category_id' => (int) $this->request->getPost('category_id'),
            'event_date'  => (string) $this->request->getPost('event_date'),
            'start_time'  => $this->request->getPost('start_time') . ':00',
            'end_time'    => $this->request->getPost('end_time') . ':00',
            'venue'       => trim((string) $this->request->getPost('venue')),
            'address'     => trim((string) $this->request->getPost('address')),
            'description' => trim((string) $this->request->getPost('description')),
        ];
    }

    /** Simpan poster dengan nama acak di public/uploads/posters. */
    private function storePoster(): ?string
    {
        $file = $this->request->getFile('poster');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }

        // Ekstensi ditentukan dari tipe gambar yang terdeteksi, bukan dari nama file kiriman.
        $info = @getimagesize($file->getTempName());
        $ext  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
        if ($ext === null) {
            return null;
        }

        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        $file->move(FCPATH . 'uploads/posters', $name);

        return 'uploads/posters/' . $name;
    }

    private function deleteUploadedPoster(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/posters/') && is_file(FCPATH . $path)) {
            @unlink(FCPATH . $path);
        }
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = url_title($name, '-', true) ?: 'acara';
        $slug = $base;
        $i    = 2;
        while (true) {
            $builder = db_connect()->table('events')->where('slug', $slug);
            if ($ignoreId) {
                $builder->where('id !=', $ignoreId);
            }
            if ($builder->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }

    private function organizers(): array
    {
        if (! Roles::is(Roles::ADMIN)) {
            return [];
        }

        return db_connect()->table('users')->select('id, fullname')->where(['role' => Roles::ORGANIZER, 'status' => 'active'])->orderBy('fullname')->get()->getResultArray();
    }

    private function isOrganizer(int $userId): bool
    {
        return db_connect()->table('users')->where(['id' => $userId, 'role' => Roles::ORGANIZER])->countAllResults() > 0;
    }
}
