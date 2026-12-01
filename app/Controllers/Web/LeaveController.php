<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Auth;
use App\Services\LeaveService;
use App\Services\SchoolService;
use CodeIgniter\HTTP\RedirectResponse;

class LeaveController extends BaseController
{
    public function index(): string
    {
        $user     = Auth::require();
        $status   = $this->request->getGet('status');
        $leaves   = (new LeaveService())->list($user, is_string($status) ? $status : null);
        $children = $user['role'] === 'parent' ? (new SchoolService())->listStudents($user) : [];

        return $this->page('leaves/index', [
            'pageTitle' => 'Pengajuan Izin & Sakit',
            'activeNav' => 'leaves',
            'leaves'    => $leaves,
            'children'  => $children,
            'status'    => $status,
        ]);
    }

    public function store(): RedirectResponse
    {
        try {
            (new LeaveService())->create(Auth::require(), $this->request->getPost());

            return redirect()->to(site_url('leave-requests'))->with('success', 'Pengajuan izin terkirim ke guru kelas.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function review(string $id): RedirectResponse
    {
        $decision = (string) $this->request->getPost('decision');

        try {
            (new LeaveService())->review(Auth::require(), $id, $decision === 'approve');

            return redirect()->back()->with('success', $decision === 'approve' ? 'Izin disetujui.' : 'Pengajuan izin ditolak.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
