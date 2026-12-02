<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Auth;
use App\Services\AdmissionService;
use App\Services\SchoolService;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Controller Web CRM PDB / PPDB (Penerimaan Peserta Didik Baru).
 */
class AdmissionController extends BaseController
{
    public function index(): string
    {
        $user     = Auth::require();
        $schoolSv = new SchoolService();
        $branchId = $user['role'] === 'owner'
            ? ($this->request->getGet('school_id') ?: session('owner_branch'))
            : $user['school_id'];

        $filter = [
            'school_id'   => is_string($branchId) && $branchId !== '' ? $branchId : null,
            'stage'       => $this->request->getGet('stage') ?: null,
            'source'      => $this->request->getGet('source') ?: null,
            'temperature' => $this->request->getGet('temperature') ?: null,
            'q'           => $this->request->getGet('q') ?: null,
        ];
        $viewMode = $this->request->getGet('view') === 'table' ? 'table' : 'kanban';

        $data = (new AdmissionService())->dashboard($user, $filter);

        return $this->page('manage/pdb', [
            'pageTitle' => 'PDB — Pendaftaran Siswa Baru (CRM)',
            'activeNav' => 'pdb',
            'crm'       => $data,
            'filter'    => $filter,
            'viewMode'  => $viewMode,
            'branches'  => $user['role'] === 'owner' ? $schoolSv->listBranches($user) : [],
            'staff'     => $schoolSv->listUsers($user, 'admin', $filter['school_id']),
        ]);
    }

    public function store(): RedirectResponse
    {
        try {
            $id = (new AdmissionService())->save(Auth::require(), $this->request->getPost());

            return redirect()->to(site_url('pdb/' . $id))
                ->with('success', 'Prospek PDB baru berhasil ditambahkan ke pipeline.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(string $id): RedirectResponse|string
    {
        $user     = Auth::require();
        $schoolSv = new SchoolService();

        try {
            $lead = (new AdmissionService())->get($user, $id);
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('pdb'))->with('error', $e->getMessage());
        }

        return $this->page('manage/pdb_detail', [
            'pageTitle' => 'Prospek PDB · ' . $lead['child_name'],
            'activeNav' => 'pdb',
            'lead'      => $lead,
            'classes'   => $schoolSv->listClasses($user, (string) $lead['school_id']),
            'staff'     => $schoolSv->listUsers($user, 'admin', (string) $lead['school_id']),
        ]);
    }

    public function update(string $id): RedirectResponse
    {
        try {
            (new AdmissionService())->save(Auth::require(), $this->request->getPost(), $id);

            return redirect()->to(site_url('pdb/' . $id))
                ->with('success', 'Data prospek PDB berhasil diperbarui.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function changeStage(string $id): RedirectResponse
    {
        try {
            (new AdmissionService())->changeStage(
                Auth::require(),
                $id,
                (string) $this->request->getPost('stage'),
                $this->request->getPost('note') ? (string) $this->request->getPost('note') : null,
                $this->request->getPost('lost_reason') ? (string) $this->request->getPost('lost_reason') : null
            );

            return redirect()->back()->with('success', 'Tahap pipeline prospek berhasil diperbarui.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function addActivity(string $id): RedirectResponse
    {
        try {
            (new AdmissionService())->addActivity(Auth::require(), $id, $this->request->getPost());

            return redirect()->to(site_url('pdb/' . $id))
                ->with('success', 'Aktivitas follow-up berhasil dicatat.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function convert(string $id): RedirectResponse
    {
        try {
            $res = (new AdmissionService())->convertToStudent(Auth::require(), $id, $this->request->getPost());
            $msg = 'Selamat! Calon siswa resmi terdaftar sebagai Siswa Aktif.';
            if ($res['guardian_created'] && $res['temp_password'] !== null) {
                $msg .= ' Akun Wali dibuat otomatis (sandi awal: ' . $res['temp_password'] . ').';
            }
            if ($res['invoice_id'] !== null) {
                $msg .= ' Tagihan uang pangkal telah diterbitkan.';
            }

            return redirect()->to(site_url('pdb/' . $id))->with('success', $msg);
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function delete(string $id): RedirectResponse
    {
        try {
            (new AdmissionService())->delete(Auth::require(), $id);

            return redirect()->to(site_url('pdb'))->with('success', 'Data prospek PDB berhasil dihapus.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('pdb'))->with('error', $e->getMessage());
        }
    }

    /**
     * Formulir publik PDB Online (dapat diakses orang tua calon siswa tanpa login).
     */
    public function publicForm(): string
    {
        $svc = new AdmissionService();

        return view('auth/pdb_online', [
            'appBrand'    => app_brand(),
            'activeTheme' => (new \App\Services\ThemeService())->resolve(null),
            'branches'    => $svc->listPublicBranches(),
            'programs'    => AdmissionService::PROGRAMS,
            'captchaUri'  => \App\Libraries\Captcha::generate('pdb')['data_uri'],
        ]);
    }

    /**
     * Proses pengiriman formulir publik PDB Online -> masuk otomatis ke CRM PDB.
     */
    public function publicSubmit(): RedirectResponse
    {
        if (! \App\Libraries\Captcha::verify('pdb', (string) $this->request->getPost('captcha'))) {
            return redirect()->back()->withInput()->with('error', 'Jawaban CAPTCHA belum sesuai atau sudah kedaluwarsa. Silakan coba lagi.');
        }

        try {
            $res = (new AdmissionService())->publicRegister($this->request->getPost());

            return redirect()->to(site_url('pdb-online'))
                ->with('pdb_success', $res);
        } catch (DomainError $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
