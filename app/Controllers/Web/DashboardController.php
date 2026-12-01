<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Libraries\Auth;
use App\Services\DashboardService;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $user = Auth::require();
        $svc  = new DashboardService();

        return match ($user['role']) {
            'owner' => $this->renderOwner($svc),
            'admin' => $this->page('dashboard/admin', [
                'pageTitle' => 'Dasbor Cabang',
                'activeNav' => 'dashboard',
                'dash'      => $svc->admin($user),
            ]),
            'teacher' => $this->page('dashboard/teacher', [
                'pageTitle' => 'Kelas Saya',
                'activeNav' => 'dashboard',
                'dash'      => $svc->teacher($user),
            ]),
            default => $this->renderParent($svc, $user),
        };
    }

    private function renderOwner(DashboardService $svc): string
    {
        $branch = $this->request->getGet('branch');
        if ($branch !== null) {
            session()->set('owner_branch', $branch === 'all' ? null : (string) $branch);
        }
        $selected = session('owner_branch');

        return $this->page('dashboard/owner', [
            'pageTitle' => 'Dasbor Direktris — Lintas Cabang',
            'activeNav' => 'dashboard',
            'dash'      => $svc->owner(is_string($selected) ? $selected : null),
        ]);
    }

    /** @param array<string, mixed> $user */
    private function renderParent(DashboardService $svc, array $user): string
    {
        $child = $this->request->getGet('child');
        if (is_string($child) && $child !== '') {
            session()->set('active_child', $child);
        }
        $selected = session('active_child');
        $dash     = $svc->parent($user, is_string($selected) ? $selected : null);
        if ($dash['active_child'] !== null) {
            session()->set('active_child', $dash['active_child']['id']);
        }

        return $this->page('dashboard/parent', [
            'pageTitle' => 'Beranda',
            'activeNav' => 'dashboard',
            'dash'      => $dash,
        ]);
    }
}
