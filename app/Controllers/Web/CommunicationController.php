<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Auth;
use App\Services\MessageService;
use App\Services\MilestoneService;
use App\Services\SchoolService;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Modul perkembangan anak terstruktur (milestone) dan pesan dua arah wali–guru.
 */
class CommunicationController extends BaseController
{
    public function milestones(): string
    {
        $user      = Auth::require();
        $schoolSvc = new SchoolService();
        $branchId  = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : null;
        $filter    = [
            'school_id'  => is_string($branchId) ? $branchId : null,
            'student_id' => $this->request->getGet('student_id') ?: null,
            'domain'     => $this->request->getGet('domain') ?: null,
        ];

        return $this->page('milestones/index', [
            'pageTitle'  => 'Perkembangan & Milestone Anak',
            'activeNav'  => 'milestones',
            'milestones' => (new MilestoneService())->list($user, $filter),
            'students'   => $schoolSvc->listStudents($user, ['school_id' => $filter['school_id']]),
            'branches'   => $user['role'] === 'owner' ? $schoolSvc->listBranches($user) : [],
            'filter'     => $filter,
            'domains'    => MilestoneService::DOMAINS,
            'scales'     => MilestoneService::SCALES,
        ]);
    }

    public function storeMilestone(): RedirectResponse
    {
        try {
            (new MilestoneService())->create(Auth::require(), $this->request->getPost());

            return redirect()->to(site_url('milestones'))->with('success', 'Capaian perkembangan anak berhasil dicatat.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function deleteMilestone(string $id): RedirectResponse
    {
        try {
            (new MilestoneService())->delete(Auth::require(), $id);

            return redirect()->back()->with('success', 'Catatan perkembangan dihapus.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function messages(): string
    {
        $user      = Auth::require();
        $schoolSvc = new SchoolService();
        $branchId  = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : null;

        return $this->page('messages/index', [
            'pageTitle' => 'Pesan Wali & Guru',
            'activeNav' => 'messages',
            'threads'   => (new MessageService())->listThreads($user, is_string($branchId) ? $branchId : null),
            'students'  => in_array($user['role'], ['parent', 'teacher', 'admin'], true) ? $schoolSvc->listStudents($user) : [],
            'branches'  => $user['role'] === 'owner' ? $schoolSvc->listBranches($user) : [],
            'branchId'  => $branchId,
        ]);
    }

    public function showThread(string $id): RedirectResponse|string
    {
        try {
            $thread = (new MessageService())->getThread(Auth::require(), $id);
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('messages'))->with('error', $e->getMessage());
        }

        return $this->page('messages/show', [
            'pageTitle' => $thread['subject'],
            'activeNav' => 'messages',
            'thread'    => $thread,
        ]);
    }

    public function startThread(): RedirectResponse
    {
        try {
            $id = (new MessageService())->startThread(Auth::require(), $this->request->getPost());

            return redirect()->to(site_url('messages/' . $id))->with('success', 'Pesan terkirim.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function replyThread(string $id): RedirectResponse
    {
        try {
            (new MessageService())->reply(Auth::require(), $id, (string) $this->request->getPost('body'));

            return redirect()->to(site_url('messages/' . $id));
        } catch (DomainError|AccessDenied $e) {
            return redirect()->to(site_url('messages/' . $id))->with('error', $e->getMessage());
        }
    }
}
