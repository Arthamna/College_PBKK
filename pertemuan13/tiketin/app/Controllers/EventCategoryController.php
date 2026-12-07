<?php

namespace App\Controllers;

/**
 * Kategori acara (Seminar, Konser, dan lainnya), dikelola Super Admin.
 */
class EventCategoryController extends BaseController
{
    public function index()
    {
        $categories = db_connect()->table('event_categories c')
            ->select('c.*, (SELECT COUNT(*) FROM events WHERE category_id = c.id) AS events')
            ->orderBy('c.id')->get()->getResultArray();

        return $this->panel('pages/admin/event_categories', ['title' => 'Kategori Acara', 'categories' => $categories]);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        return $this->save($id);
    }

    private function save(?int $id)
    {
        if (! $this->validate([
            'category_name' => ['label' => 'Nama kategori', 'rules' => 'required|max_length[100]'],
            'description'   => ['label' => 'Deskripsi', 'rules' => 'permit_empty|max_length[255]'],
        ])) {
            return redirect()->to('event-categories')->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('category_name'));
        $slug = url_title($name, '-', true);
        $db   = db_connect();
        $dup  = $db->table('event_categories')->where('slug', $slug);
        if ($id) {
            $dup->where('id !=', $id);
        }
        if ($dup->countAllResults() > 0) {
            return redirect()->to('event-categories')->with('notif_error', 'Nama kategori sudah dipakai.');
        }

        $data = ['category_name' => $name, 'slug' => $slug, 'description' => $this->request->getPost('description') ?: null];
        $id ? $db->table('event_categories')->where('id', $id)->update($data) : $db->table('event_categories')->insert($data);

        return redirect()->to('event-categories')->with('notif_success', 'Kategori acara disimpan.');
    }
}
