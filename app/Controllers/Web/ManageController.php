<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Auth;
use App\Services\AttendanceService;
use App\Services\PrivacyService;
use App\Services\SchoolService;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Pengelolaan multi-cabang (Direktris), kelas, siswa, akun staf/wali, dan permintaan privasi UU PDP.
 */
class ManageController extends BaseController
{
    public function branches(): string
    {
        $user = Auth::require();
        $svc  = new SchoolService();

        return $this->page('manage/branches', [
            'pageTitle'       => 'Cabang Yayasan',
            'activeNav'       => 'branches',
            'branches'        => $svc->listBranches($user),
            'deletedBranches' => $svc->listDeletedBranches($user),
        ]);
    }

    public function saveBranch(?string $id = null): RedirectResponse
    {
        try {
            (new SchoolService())->saveBranch(Auth::require(), $this->request->getPost(), $id);

            return redirect()->to(site_url('branches'))->with('success', 'Data cabang disimpan.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function deleteBranch(string $id): RedirectResponse
    {
        try {
            (new SchoolService())->deleteBranch(Auth::require(), $id);
            if (session('owner_branch') === $id) {
                session()->remove('owner_branch');
            }

            return redirect()->to(site_url('branches'))->with('success', 'Cabang berhasil dihapus (arsip soft-delete).');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('branches'))->with('error', $e->getMessage());
        }
    }

    public function restoreBranch(string $id): RedirectResponse
    {
        try {
            (new SchoolService())->restoreBranch(Auth::require(), $id);

            return redirect()->to(site_url('branches'))->with('success', 'Cabang berhasil dipulihkan kembali.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('branches'))->with('error', $e->getMessage());
        }
    }

    public function classes(): string
    {
        $user      = Auth::require();
        $svc       = new SchoolService();
        $branchId  = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : $user['school_id'];
        $teachers  = in_array($user['role'], ['admin', 'owner'], true)
            ? $svc->listUsers($user, 'teacher', $user['role'] === 'owner' ? null : (is_string($branchId) ? $branchId : null))
            : [];

        return $this->page('manage/classes', [
            'pageTitle' => 'Kelas & Guru Wali',
            'activeNav' => 'classes',
            'classes'   => $svc->listClasses($user, is_string($branchId) ? $branchId : null),
            'branches'  => $user['role'] === 'owner' ? $svc->listBranches($user) : [],
            'branchId'  => $branchId,
            'teachers'  => $teachers,
        ]);
    }

    public function saveClass(?string $id = null): RedirectResponse
    {
        try {
            (new SchoolService())->saveClass(Auth::require(), $this->request->getPost(), $id);

            return redirect()->to(site_url('classes'))->with('success', 'Data kelas disimpan.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function students(): string
    {
        $user     = Auth::require();
        $svc      = new SchoolService();
        $branchId = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : null;
        $classId  = $this->request->getGet('class_id') ?: null;
        $q        = $this->request->getGet('q') ?: null;

        return $this->page('manage/students', [
            'pageTitle'       => 'Daftar Siswa',
            'activeNav'       => 'students',
            'students'        => $svc->listStudents($user, ['school_id' => $branchId, 'class_id' => $classId, 'q' => $q]),
            'deletedStudents' => in_array($user['role'], ['admin', 'owner'], true) ? $svc->listDeletedStudents($user, is_string($branchId) ? $branchId : null) : [],
            'classes'         => $svc->listClasses($user, is_string($branchId) ? $branchId : null),
            'allClasses'      => $user['role'] === 'owner' ? $svc->listClasses($user, null) : $svc->listClasses($user, null),
            'branches'        => $user['role'] === 'owner' ? $svc->listBranches($user) : [],
            'parents'         => in_array($user['role'], ['admin', 'owner'], true) ? $svc->listUsers($user, 'parent') : [],
            'filter'          => ['school_id' => $branchId, 'class_id' => $classId, 'q' => $q],
        ]);
    }

    public function showStudent(string $id): RedirectResponse|string
    {
        $user  = Auth::require();
        $month = (string) ($this->request->getGet('month') ?: substr(today_local(), 0, 7));

        try {
            $student = (new SchoolService())->getStudent($user, $id);
            $att     = (new AttendanceService())->studentMonth($user, $id, $month);
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('dashboard'))->with('error', $e->getMessage());
        }

        $svc     = new SchoolService();
        $classes = in_array($user['role'], ['admin', 'owner'], true) ? $svc->listClasses($user, $student['school_id']) : [];
        $parents = in_array($user['role'], ['admin', 'owner'], true) ? $svc->listUsers($user, 'parent') : [];

        return $this->page('manage/student_detail', [
            'pageTitle'  => $student['full_name'],
            'activeNav'  => $user['role'] === 'parent' ? 'dashboard' : 'students',
            'student'    => $student,
            'attendance' => $att,
            'month'      => $month,
            'classes'    => $classes,
            'parents'    => $parents,
        ]);
    }

    public function saveStudent(?string $id = null): RedirectResponse
    {
        try {
            $savedId = (new SchoolService())->saveStudent(Auth::require(), $this->request->getPost(), $id);
            if ($this->request->getPost('redirect_to') === 'students') {
                return redirect()->to(site_url('students'))->with('success', 'Data siswa disimpan.');
            }

            return redirect()->to(site_url('children/' . $savedId))->with('success', 'Data siswa disimpan.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function deleteStudent(string $id): RedirectResponse
    {
        try {
            (new SchoolService())->deleteStudent(Auth::require(), $id);

            return redirect()->to(site_url('students'))->with('success', 'Data siswa berhasil dihapus (arsip soft-delete).');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('students'))->with('error', $e->getMessage());
        }
    }

    public function restoreStudent(string $id): RedirectResponse
    {
        try {
            (new SchoolService())->restoreStudent(Auth::require(), $id);

            return redirect()->to(site_url('students'))->with('success', 'Data siswa berhasil dipulihkan kembali.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('students'))->with('error', $e->getMessage());
        }
    }

    public function users(): string
    {
        $user     = Auth::require();
        $svc      = new SchoolService();
        $role     = $this->request->getGet('role') ?: null;
        $branchId = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : null;

        return $this->page('manage/users', [
            'pageTitle'    => 'Akun Staf & Wali',
            'activeNav'    => 'users',
            'users'        => $svc->listUsers($user, is_string($role) ? $role : null, is_string($branchId) ? $branchId : null),
            'deletedUsers' => $svc->listDeletedUsers($user),
            'branches'     => $user['role'] === 'owner' ? $svc->listBranches($user) : [],
            'role'         => $role,
            'branchId'     => $branchId,
        ]);
    }

    public function storeUser(): RedirectResponse
    {
        try {
            (new SchoolService())->createUser(Auth::require(), $this->request->getPost());

            return redirect()->to(site_url('users'))->with('success', 'Akun pengguna baru berhasil dibuat.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function updateUser(string $id): RedirectResponse
    {
        try {
            (new SchoolService())->updateUser(Auth::require(), $id, $this->request->getPost());

            return redirect()->to(site_url('users'))->with('success', 'Data akun berhasil diperbarui.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function deleteUser(string $id): RedirectResponse
    {
        try {
            (new SchoolService())->deleteUser(Auth::require(), $id);

            return redirect()->to(site_url('users'))->with('success', 'Akun berhasil dihapus (arsip soft-delete).');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('users'))->with('error', $e->getMessage());
        }
    }

    public function restoreUser(string $id): RedirectResponse
    {
        try {
            (new SchoolService())->restoreUser(Auth::require(), $id);

            return redirect()->to(site_url('users'))->with('success', 'Akun berhasil dipulihkan dan diaktifkan kembali.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('users'))->with('error', $e->getMessage());
        }
    }

    public function toggleUserStatus(string $id): RedirectResponse
    {
        try {
            $next = (new SchoolService())->toggleUserStatus(Auth::require(), $id);

            return redirect()->to(site_url('users'))->with('success', $next === 'active' ? 'Akun diaktifkan kembali.' : 'Akun dinonaktifkan dan sesi perangkat dicabut.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('users'))->with('error', $e->getMessage());
        }
    }

    public function reports(): string
    {
        $user     = Auth::require();
        $svc      = new SchoolService();
        $branchId = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : $user['school_id'];
        $today    = today_local();
        $from     = (string) ($this->request->getGet('from') ?: date('Y-m-d', strtotime($today . ' -30 days')));
        $to       = (string) ($this->request->getGet('to') ?: $today);

        return $this->page('manage/reports', [
            'pageTitle' => 'Rekonsiliasi Kas & Ekspor Laporan',
            'activeNav' => 'reports',
            'report'    => (new \App\Services\ReportService())->summary($user, is_string($branchId) ? $branchId : null, $from, $to),
            'branches'  => $user['role'] === 'owner' ? $svc->listBranches($user) : [],
        ]);
    }

    public function exportReport(): \CodeIgniter\HTTP\ResponseInterface
    {
        $user     = Auth::require();
        $type     = (string) ($this->request->getGet('type') ?: 'ledger');
        $branchId = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : $user['school_id'];
        $today    = today_local();
        $from     = (string) ($this->request->getGet('from') ?: date('Y-m-d', strtotime($today . ' -30 days')));
        $to       = (string) ($this->request->getGet('to') ?: $today);

        $export = (new \App\Services\ReportService())->exportCsv($user, $type, is_string($branchId) ? $branchId : null, $from, $to);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $export['filename'] . '"')
            ->setBody($export['csv']);
    }

    public function pivotData(): \CodeIgniter\HTTP\ResponseInterface
    {
        $user     = Auth::require();
        $dataset  = (string) ($this->request->getGet('dataset') ?: 'ledger');
        $branchId = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : $user['school_id'];
        $today    = today_local();
        $from     = (string) ($this->request->getGet('from') ?: date('Y-m-d', strtotime($today . ' -30 days')));
        $to       = (string) ($this->request->getGet('to') ?: $today);

        try {
            $data = (new \App\Services\ReportService())->pivotDataset($user, $dataset, is_string($branchId) ? $branchId : null, $from, $to);

            return $this->response->setJSON(['ok' => true, 'data' => $data]);
        } catch (DomainError|AccessDenied $e) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function themes(): string
    {
        $user     = Auth::require();
        $themeSvc = new \App\Services\ThemeService();
        $branchId = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: null) : $user['school_id'];

        return $this->page('manage/themes', [
            'pageTitle'          => 'Tema Template Hari Nasional',
            'activeNav'          => 'themes',
            'nationalDays'       => $themeSvc->listNationalDays($user, is_string($branchId) ? $branchId : null),
            'override'           => $themeSvc->getOverrideSetting($user, is_string($branchId) ? $branchId : null),
            'palettes'           => $themeSvc->listPalettes(),
            'defaultPaletteSlug' => $themeSvc->getDefaultPaletteSlug(),
            'motifs'             => \App\Services\ThemeService::MOTIFS,
            'editPaletteSlug'    => $this->request->getGet('edit_palette') ?: null,
            'editDayId'          => $this->request->getGet('edit_day') ?: null,
            'branches'           => $user['role'] === 'owner' ? (new SchoolService())->listBranches($user) : [],
            'branchId'           => $branchId,
        ]);
    }

    public function savePalette(?string $slug = null): RedirectResponse
    {
        try {
            $bgFile    = $this->request->getFile('bg_image');
            $savedSlug = (new \App\Services\ThemeService())->savePalette(Auth::require(), $this->request->getPost(), $slug, $bgFile);

            return redirect()->to(site_url('themes'))
                ->with('success', "Palet tema '{$savedSlug}' berhasil disimpan.");
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function resetPalette(string $slug): RedirectResponse
    {
        try {
            $action = (new \App\Services\ThemeService())->resetOrDeletePalette(Auth::require(), $slug);

            return redirect()->to(site_url('themes'))
                ->with('success', $action === 'deleted' ? 'Palet kustom dihapus.' : 'Palet dikembalikan ke warna & latar bawaan.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('themes'))->with('error', $e->getMessage());
        }
    }

    public function setDefaultPalette(string $slug): RedirectResponse
    {
        try {
            $label = (new \App\Services\ThemeService())->setDefaultPalette(Auth::require(), $slug);
            session()->remove('preview_theme');

            return redirect()->to(site_url('themes'))
                ->with('success', "Palet '{$label}' berhasil ditetapkan sebagai Tema Default.");
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('themes'))->with('error', $e->getMessage());
        }
    }

    public function saveThemeOverride(): RedirectResponse
    {
        try {
            (new \App\Services\ThemeService())->saveOverride(Auth::require(), $this->request->getPost());
            session()->remove('preview_theme');

            return redirect()->to(site_url('themes'))->with('success', 'Pengaturan mode tema Hari Nasional disimpan.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function saveNationalDay(?string $id = null): RedirectResponse
    {
        try {
            $bgFile = $this->request->getFile('bg_image');
            (new \App\Services\ThemeService())->saveNationalDay(Auth::require(), $this->request->getPost(), $id, $bgFile);

            return redirect()->to(site_url('themes'))->with('success', 'Kalender & gambar latar Hari Nasional berhasil disimpan.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function deleteNationalDay(string $id): RedirectResponse
    {
        try {
            (new \App\Services\ThemeService())->deleteNationalDay(Auth::require(), $id);

            return redirect()->to(site_url('themes'))->with('success', 'Jadwal peringatan telah dihapus.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('themes'))->with('error', $e->getMessage());
        }
    }

    public function settings(): string
    {
        Auth::require();
        $landing = (new \App\Services\CmsService())->getLandingData();

        return $this->page('manage/settings', [
            'pageTitle'   => 'Pengaturan Sistem & Logo',
            'activeNav'   => 'settings',
            'contactMeta' => $landing['sections']['contact']['meta'] ?? [],
        ]);
    }

    public function saveSettings(): RedirectResponse
    {
        try {
            $actor    = Auth::require();
            $post     = $this->request->getPost();
            $logoFile = $this->request->getFile('logo');
            (new \App\Services\SettingService())->save($actor, $post, $logoFile);

            if (array_key_exists('visit_whatsapp', $post) || array_key_exists('visit_whatsapp_message', $post)) {
                $cms     = new \App\Services\CmsService();
                $contact = $cms->getLandingData()['sections']['contact'];
                $cms->saveSection($actor, 'contact', [
                    'title'      => $contact['title'] ?: 'Jadwalkan Kunjungan Sekolah',
                    'subtitle'   => $contact['subtitle'],
                    'body'       => $contact['body'],
                    'is_visible' => $contact['is_visible'] ? '1' : null,
                    'meta'       => [
                        'whatsapp'         => (string) ($post['visit_whatsapp'] ?? ($contact['meta']['whatsapp'] ?? '')),
                        'whatsapp_message' => (string) ($post['visit_whatsapp_message'] ?? ($contact['meta']['whatsapp_message'] ?? '')),
                    ],
                ]);
            }

            return redirect()->to(site_url('settings'))->with('success', 'Pengaturan sistem, logo, dan WhatsApp kunjungan berhasil diperbarui.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function privacyRequests(): string
    {
        $user     = Auth::require();
        $branchId = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : null;

        return $this->page('manage/privacy', [
            'pageTitle' => 'Permintaan Privasi (UU PDP)',
            'activeNav' => 'privacy',
            'requests'  => (new PrivacyService())->listRequests($user, is_string($branchId) ? $branchId : null),
        ]);
    }

    public function processPrivacyRequest(string $id): RedirectResponse
    {
        $approve = $this->request->getPost('decision') === 'approve';

        try {
            (new PrivacyService())->processRequest(Auth::require(), $id, $approve);

            return redirect()->to(site_url('privacy-requests'))
                ->with('success', $approve ? 'Data anak telah dianonimisasi dan media terkait dihapus.' : 'Permintaan ditolak.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
