<?php

namespace App\Filters;

use App\Libraries\Auth;
use App\Services\AuthService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Autentikasi sesi web + RBAC. Pemakaian di route: 'auth' atau 'auth:admin,owner'.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userId = session('uid');
        $user   = is_string($userId) ? (new AuthService())->findActiveUser($userId) : null;

        if ($user === null) {
            session()->remove('uid');
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(401)->setJSON(['message' => 'Sesi berakhir. Silakan masuk lagi.']);
            }
            session()->setFlashdata('intended', current_url());

            return redirect()->to(site_url('login'));
        }

        Auth::set($user);

        if (! empty($arguments) && ! in_array($user['role'], $arguments, true)) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(403)->setJSON(['message' => 'Anda tidak memiliki akses ke halaman ini.']);
            }

            return service('response')->setStatusCode(403)->setBody(view('errors/forbidden'));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Halaman berisi data pribadi tidak boleh disimpan cache bersama/proxy.
        $response->setHeader('Cache-Control', 'private, no-store');

        return $response;
    }
}
