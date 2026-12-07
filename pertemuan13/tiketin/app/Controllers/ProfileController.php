<?php

namespace App\Controllers;

class ProfileController extends BaseController
{
    public function index()
    {
        $activities = db_connect()->table('activity_logs')->where('user_id', $this->currentUserId())->orderBy('id', 'DESC')->limit(15)->get()->getResultArray();

        return $this->panel('pages/profile', ['title' => 'Profil', 'activities' => $activities]);
    }

    public function update()
    {
        if (! $this->validate([
            'fullname' => ['label' => 'Nama', 'rules' => 'required|min_length[3]|max_length[150]'],
            'phone'    => ['label' => 'Nomor HP', 'rules' => 'permit_empty|regex_match[/^[0-9+]{9,15}$/]'],
        ])) {
            return redirect()->to('profile')->with('errors', $this->validator->getErrors());
        }

        db_connect()->table('users')->where('id', $this->currentUserId())->update([
            'fullname' => trim((string) $this->request->getPost('fullname')), 'phone' => $this->request->getPost('phone') ?: null, 'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('profile')->with('notif_success', 'Profil diperbarui.');
    }

    public function password()
    {
        if (! $this->validate([
            'current_password' => ['label' => 'Password lama', 'rules' => 'required'],
            'new_password'     => ['label' => 'Password baru', 'rules' => 'required|min_length[8]'],
            'confirm_password' => ['label' => 'Konfirmasi', 'rules' => 'required|matches[new_password]'],
        ])) {
            return redirect()->to('profile')->with('errors', $this->validator->getErrors());
        }

        $user = $this->data['user'];
        if (! password_verify((string) $this->request->getPost('current_password'), $user['password'])) {
            return redirect()->to('profile')->with('notif_error', 'Password lama salah.');
        }

        db_connect()->table('users')->where('id', $this->currentUserId())->update(['password' => password_hash((string) $this->request->getPost('new_password'), PASSWORD_DEFAULT)]);
        log_activity('auth.password', 'Password diubah');

        return redirect()->to('profile')->with('notif_success', 'Password diubah.');
    }
}
