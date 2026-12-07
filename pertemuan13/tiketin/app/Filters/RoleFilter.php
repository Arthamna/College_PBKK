<?php

namespace App\Filters;

use App\Libraries\Roles;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter grup peran. Contoh pemakaian pada rute: 'role:admin,organizer'.
 * Jalankan setelah filter isLoggedIn.
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $allowed = array_map(static fn ($slug) => Roles::idFromSlug(trim($slug)), $arguments ?? []);

        if (! in_array((int) session()->get('role'), $allowed, true)) {
            $response = service('response')->setStatusCode(403);

            if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                return $response->setJSON(['ok' => false, 'message' => 'Akses ditolak untuk peran Anda.']);
            }

            return $response->setBody(view('pages/commons/forbidden_page'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
