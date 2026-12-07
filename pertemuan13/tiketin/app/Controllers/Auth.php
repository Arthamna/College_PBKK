<?php

namespace App\Controllers;

use App\Libraries\Roles;

/**
 * Login, registrasi, dan logout. Diadaptasi dari controller Auth CI4-StarterPanel.
 */
class Auth extends BaseController
{
    public function index()
    {
        if (session()->get('isLoggedIn') === true) {
            return redirect()->to('dashboard');
        }

        return view('pages/auth/login');
    }

    public function login()
    {
        $throttler = service('throttler');
        if (! $throttler->check('login-' . md5($this->request->getIPAddress()), 10, MINUTE)) {
            return redirect()->back()->with('notif_error', 'Terlalu banyak percobaan login. Coba lagi dalam satu menit.');
        }

        if (! $this->validate([
            'email'    => 'required|valid_email',
            'password' => 'required',
        ])) {
            return redirect()->back()->withInput()->with('notif_error', 'Email dan password wajib diisi.');
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $user  = $this->ApplicationModel->getUser(username: $email);

        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password'])) {
            log_activity('auth.failed', 'Login gagal untuk ' . $email, null);

            return redirect()->back()->withInput()->with('notif_error', 'Email atau password salah.');
        }

        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('notif_error', 'Akun Anda dinonaktifkan. Hubungi Super Admin.');
        }

        $intended = session()->get('redirect_after_login');
        session()->regenerate(true);
        session()->set([
            'user_id'    => (int) $user['id'],
            'username'   => $user['username'],
            'role'       => (int) $user['role'],
            'isLoggedIn' => true,
        ]);
        session()->remove('redirect_after_login');
        log_activity('auth.login', 'Login berhasil', (int) $user['id']);

        // Hanya izinkan redirect ke path internal.
        if (is_string($intended) && str_starts_with($intended, '/') && ! str_starts_with($intended, '//')) {
            return redirect()->to(base_url(ltrim($intended, '/')));
        }

        return redirect()->to((int) $user['role'] === Roles::CUSTOMER ? 'events' : 'dashboard');
    }

    public function register()
    {
        if (session()->get('isLoggedIn') === true) {
            return redirect()->to('dashboard');
        }

        return view('pages/auth/register');
    }

    public function registration()
    {
        $rules = [
            'fullname'         => ['label' => 'Nama lengkap', 'rules' => 'required|min_length[3]|max_length[150]'],
            'email'            => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[191]|is_unique[users.username]', 'errors' => ['is_unique' => 'Email sudah terdaftar.']],
            'phone'            => ['label' => 'Nomor HP', 'rules' => 'required|regex_match[/^[0-9+]{9,15}$/]', 'errors' => ['regex_match' => 'Nomor HP hanya angka, 9 sampai 15 digit.']],
            'password'         => ['label' => 'Password', 'rules' => 'required|min_length[8]', 'errors' => ['min_length' => 'Password minimal 8 karakter.']],
            'password_confirm' => ['label' => 'Konfirmasi password', 'rules' => 'required|matches[password]', 'errors' => ['matches' => 'Konfirmasi password tidak sama.']],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $now = date('Y-m-d H:i:s');
        // Registrasi publik selalu membuat akun Customer. Peran lain diatur Super Admin.
        db_connect()->table('users')->insert([
            'fullname'   => trim((string) $this->request->getPost('fullname')),
            'username'   => strtolower(trim((string) $this->request->getPost('email'))),
            'password'   => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'phone'      => (string) $this->request->getPost('phone'),
            'role'       => Roles::CUSTOMER,
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        log_activity('auth.register', 'Registrasi customer baru', (int) db_connect()->insertID());

        return redirect()->to('login')->with('notif_success', 'Registrasi berhasil. Silakan login.');
    }

    public function logout()
    {
        log_activity('auth.logout', 'Logout');
        session()->destroy();

        return redirect()->to('/');
    }
}
