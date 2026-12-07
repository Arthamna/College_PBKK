<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Menolak pengunjung yang belum login atau akunnya sudah dinonaktifkan.
 */
class Authentication implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('isLoggedIn') !== true) {
            session()->set('redirect_after_login', current_url(true)->getPath() . ($request->getUri()->getQuery() ? '?' . $request->getUri()->getQuery() : ''));

            return redirect()->to(base_url('login'))->with('notif_error', 'Silakan login terlebih dahulu.');
        }

        $user = db_connect()->table('users')->select('status, role')->where('id', session()->get('user_id'))->get()->getRowArray();
        if (! $user || $user['status'] !== 'active') {
            session()->destroy();

            return redirect()->to(base_url('login'))->with('notif_error', 'Akun tidak aktif.');
        }

        // Peran bisa diubah Super Admin selama sesi berjalan, jadi selalu pakai nilai terbaru.
        session()->set('role', (int) $user['role']);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
