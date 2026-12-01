<?php

namespace App\Filters;

use App\Libraries\Auth;
use App\Services\AuthService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Autentikasi Bearer token REST API + RBAC. Pemakaian: 'apiauth' atau 'apiauth:teacher,admin'.
 */
class ApiAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $header = $request->getHeaderLine('Authorization');
        $token  = preg_match('/^Bearer\s+([a-f0-9]{64})$/i', $header, $m) === 1 ? $m[1] : null;
        $user   = $token !== null ? (new AuthService())->userFromAccessToken($token) : null;

        if ($user === null) {
            return service('response')->setStatusCode(401)->setJSON([
                'error' => ['code' => 'unauthenticated', 'message' => 'Token tidak valid atau kedaluwarsa.'],
            ]);
        }

        Auth::set($user);

        if (! empty($arguments) && ! in_array($user['role'], $arguments, true)) {
            return service('response')->setStatusCode(403)->setJSON([
                'error' => ['code' => 'forbidden', 'message' => 'Peran Anda tidak diizinkan mengakses endpoint ini.'],
            ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'private, no-store');

        return $response;
    }
}
