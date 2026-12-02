<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Auth;
use App\Services\InvoiceService;
use App\Services\MidtransGateway;
use App\Services\SchoolService;
use CodeIgniter\HTTP\RedirectResponse;

class InvoiceController extends BaseController
{
    public function index(): string
    {
        $user      = Auth::require();
        $schoolSvc = new SchoolService();
        $filter    = [
            'school_id'  => $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : null,
            'status'     => $this->request->getGet('status') ?: null,
            'student_id' => $this->request->getGet('student_id') ?: null,
            'class_id'   => $this->request->getGet('class_id') ?: null,
            'q'          => $this->request->getGet('q') ?: null,
        ];

        $invoices = (new InvoiceService())->list($user, $filter);

        return $this->page('invoices/index', [
            'pageTitle' => 'Tagihan & Pembayaran',
            'activeNav' => 'invoices',
            'invoices'  => $invoices,
            'filter'    => $filter,
            'branches'  => $user['role'] === 'owner' ? $schoolSvc->listBranches($user) : [],
            'classes'   => in_array($user['role'], ['admin', 'owner'], true) ? $schoolSvc->listClasses($user, $filter['school_id']) : [],
            'children'  => $user['role'] === 'parent' ? $schoolSvc->listStudents($user) : [],
        ]);
    }

    public function create(): string
    {
        $user      = Auth::require();
        $schoolSvc = new SchoolService();
        $branchId  = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : $user['school_id'];

        return $this->page('invoices/create', [
            'pageTitle' => 'Terbitkan Tagihan',
            'activeNav' => 'invoices',
            'branches'  => $user['role'] === 'owner' ? $schoolSvc->listBranches($user) : [],
            'branchId'  => $branchId,
            'classes'   => $schoolSvc->listClasses($user, is_string($branchId) ? $branchId : null),
            'students'  => $schoolSvc->listStudents($user, ['school_id' => is_string($branchId) ? $branchId : null]),
        ]);
    }

    public function store(): RedirectResponse
    {
        $descriptions = (array) $this->request->getPost('item_desc');
        $amounts      = (array) $this->request->getPost('item_amount');
        $items        = [];
        foreach ($descriptions as $i => $desc) {
            $items[] = ['description' => $desc, 'amount' => $amounts[$i] ?? 0];
        }

        try {
            $res = (new InvoiceService())->createBatch(Auth::require(), [
                'target'          => (string) $this->request->getPost('target'),
                'class_id'        => (string) $this->request->getPost('class_id'),
                'student_id'      => (string) $this->request->getPost('student_id'),
                'title'           => (string) $this->request->getPost('title'),
                'due_date'        => (string) $this->request->getPost('due_date'),
                'idempotency_key' => (string) $this->request->getPost('idempotency_key'),
                'items'           => $items,
            ]);

            $msg = "Tagihan diterbitkan: {$res['created']} baru" . ($res['skipped'] > 0 ? ", {$res['skipped']} dilewati (sudah ada)." : '.');

            return redirect()->to(site_url('invoices'))->with('success', $msg);
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(string $id): RedirectResponse|string
    {
        try {
            $inv = (new InvoiceService())->detail(Auth::require(), $id);
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('invoices'))->with('error', $e->getMessage());
        }

        return $this->page('invoices/show', [
            'pageTitle'       => $inv['number'],
            'activeNav'       => 'invoices',
            'invoice'         => $inv,
            'midtransEnabled' => (new MidtransGateway())->isEnabled(),
        ]);
    }

    public function checkout(string $id): RedirectResponse
    {
        try {
            $res = (new InvoiceService())->initiateCheckout(
                Auth::require(),
                $id,
                (string) ($this->request->getPost('method') ?: 'qris')
            );

            return redirect()->to($res['checkout_url']);
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('invoices/' . $id))->with('error', $e->getMessage());
        }
    }

    public function verifyManual(string $id): RedirectResponse
    {
        try {
            (new InvoiceService())->recordManualPayment(Auth::require(), $id, $this->request->getPost());

            return redirect()->to(site_url('invoices/' . $id))->with('success', 'Pembayaran berhasil diverifikasi dan kuitansi telah terbit.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('invoices/' . $id))->with('error', $e->getMessage());
        }
    }

    public function void(string $id): RedirectResponse
    {
        try {
            (new InvoiceService())->void(Auth::require(), $id);

            return redirect()->to(site_url('invoices/' . $id))->with('success', 'Tagihan telah dibatalkan.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('invoices/' . $id))->with('error', $e->getMessage());
        }
    }

    public function delete(string $id): RedirectResponse
    {
        try {
            (new InvoiceService())->delete(Auth::require(), $id);

            return redirect()->to(site_url('invoices'))->with('success', 'Tagihan berhasil dihapus.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('invoices'))->with('error', $e->getMessage());
        }
    }

    public function receipt(string $id): RedirectResponse|string
    {
        try {
            $inv = (new InvoiceService())->detail(Auth::require(), $id);
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('invoices'))->with('error', $e->getMessage());
        }

        if ($inv['paid_amount'] <= 0) {
            return redirect()->to(site_url('invoices/' . $id))->with('error', 'Kuitansi tersedia setelah pembayaran tercatat.');
        }

        return view('invoices/receipt', [
            'pageTitle' => 'Kuitansi ' . $inv['number'],
            'invoice'   => $inv,
        ]);
    }
}
