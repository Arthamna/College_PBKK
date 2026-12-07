<?php

namespace App\Controllers;

use App\Libraries\Roles;

/**
 * Super Admin mengelola akun dan peran (pengganti halaman Users CI4-StarterPanel).
 */
class UserController extends BaseController
{
    public function index()
    {
        $role    = (int) $this->request->getGet('role');
        $q       = trim((string) $this->request->getGet('q'));
        $builder = db_connect()->table('users u')->select('u.*, r.role_name')->join('user_role r', 'r.id = u.role')->orderBy('u.role')->orderBy('u.fullname');
        if ($role) {
            $builder->where('u.role', $role);
        }
        if ($q !== '') {
            $builder->groupStart()->like('u.fullname', $q)->orLike('u.username', $q)->groupEnd();
        }

        return $this->panel('pages/admin/users', [
            'title' => 'Pengguna',
            'users' => $builder->get()->getResultArray(),
            'roles' => $this->ApplicationModel->getUserRole(),
            'role'  => $role,
            'q'     => $q,
        ]);
    }

    public function store()
    {
        $rules = [
            'fullname' => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[150]'],
            'email'    => ['label' => 'Email', 'rules' => 'required|valid_email|is_unique[users.username]', 'errors' => ['is_unique' => 'Email sudah terdaftar.']],
            'phone'    => ['label' => 'Nomor HP', 'rules' => 'permit_empty|regex_match[/^[0-9+]{9,15}$/]'],
            'role'     => ['label' => 'Peran', 'rules' => 'required|in_list[1,2,3,4]'],
            'password' => ['label' => 'Password', 'rules' => 'required|min_length[8]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('users')->withInput()->with('errors', $this->validator->getErrors());
        }

        $now = date('Y-m-d H:i:s');
        db_connect()->table('users')->insert([
            'fullname'   => trim((string) $this->request->getPost('fullname')),
            'username'   => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'      => $this->request->getPost('phone') ?: null,
            'password'   => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role'       => (int) $this->request->getPost('role'),
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        log_activity('user.created', 'Akun ' . $this->request->getPost('email') . ' dibuat sebagai ' . Roles::label((int) $this->request->getPost('role')));

        return redirect()->to('users')->with('notif_success', 'Akun dibuat.');
    }

    public function update(int $id)
    {
        $user = db_connect()->table('users')->where('id', $id)->get()->getRowArray();
        if (! $user) {
            $this->notFound();
        }

        $rules = [
            'fullname' => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[150]'],
            'role'     => ['label' => 'Peran', 'rules' => 'required|in_list[1,2,3,4]'],
            'status'   => ['label' => 'Status', 'rules' => 'required|in_list[active,inactive]'],
            'password' => ['label' => 'Password baru', 'rules' => 'permit_empty|min_length[8]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('users')->with('errors', $this->validator->getErrors());
        }

        $role   = (int) $this->request->getPost('role');
        $status = (string) $this->request->getPost('status');
        if ($id === $this->currentUserId() && ($role !== Roles::ADMIN || $status !== 'active')) {
            return redirect()->to('users')->with('notif_error', 'Anda tidak bisa menurunkan peran atau menonaktifkan akun sendiri.');
        }

        $data = ['fullname' => trim((string) $this->request->getPost('fullname')), 'role' => $role, 'status' => $status, 'updated_at' => date('Y-m-d H:i:s')];
        if ($password = (string) $this->request->getPost('password')) {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        db_connect()->table('users')->where('id', $id)->update($data);
        log_activity('user.updated', "Akun #{$id}: peran " . Roles::label($role) . ", status {$status}");

        return redirect()->to('users')->with('notif_success', 'Akun diperbarui.');
    }
}
