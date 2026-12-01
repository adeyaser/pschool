<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Auth;
use App\Services\LiveChatService;
use App\Services\SchoolService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Controller Live Chat Native PSchool:
 * - Endpoint publik untuk floating widget pengunjung (Landing Page & PDB Online)
 * - Dashboard Inbox & Balasan Langsung untuk Admin Cabang & Direktris
 */
class LiveChatController extends BaseController
{
    // ---- Endpoint Publik Widget Pengunjung ----

    public function publicStart(): ResponseInterface
    {
        $rateKey = 'lc_start_' . md5((string) $this->request->getIPAddress());
        $hits    = (int) (cache($rateKey) ?? 0);
        if ($hits >= 8) {
            return $this->response->setStatusCode(429)->setJSON([
                'ok'      => false,
                'message' => 'Terlalu banyak sesi chat baru dari jaringan Anda. Coba lagi beberapa menit lagi.',
            ]);
        }

        try {
            $payload = $this->request->getJSON(true);
            $input   = is_array($payload) ? $payload : $this->request->getPost();
            $data    = (new LiveChatService())->startSession($input);
            cache()->save($rateKey, $hits + 1, 600);

            return $this->response->setJSON(['ok' => true, 'data' => $data]);
        } catch (DomainError $e) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function publicMessages(): ResponseInterface
    {
        try {
            $token = (string) ($this->request->getGet('token') ?? '');
            $data  = (new LiveChatService())->visitorMessages($token);

            return $this->response->setJSON(['ok' => true, 'data' => $data]);
        } catch (DomainError $e) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function publicSend(): ResponseInterface
    {
        $rateKey = 'lc_send_' . md5((string) $this->request->getIPAddress());
        $hits    = (int) (cache($rateKey) ?? 0);
        if ($hits >= 30) {
            return $this->response->setStatusCode(429)->setJSON([
                'ok'      => false,
                'message' => 'Pengiriman pesan terlalu cepat. Tunggu sebentar lalu coba lagi.',
            ]);
        }

        try {
            $payload = $this->request->getJSON(true);
            $input   = is_array($payload) ? $payload : $this->request->getPost();
            $data    = (new LiveChatService())->visitorSend(
                (string) ($input['token'] ?? ''),
                (string) ($input['body'] ?? '')
            );
            cache()->save($rateKey, $hits + 1, 60);

            return $this->response->setJSON(['ok' => true, 'data' => $data]);
        } catch (DomainError $e) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    // ---- Dashboard Admin / Direktris ----

    public function index(): string
    {
        $user     = Auth::require();
        $svc      = new LiveChatService();
        $schoolSv = new SchoolService();
        $branchId = $user['role'] === 'owner'
            ? ($this->request->getGet('school_id') ?: session('owner_branch'))
            : $user['school_id'];

        $filter = [
            'school_id' => is_string($branchId) && $branchId !== '' ? $branchId : null,
            'status'    => $this->request->getGet('status') ?: null,
            'q'         => $this->request->getGet('q') ?: null,
        ];
        $sessions = $svc->listSessions($user, $filter);
        $activeId = (string) ($this->request->getGet('session') ?: ($sessions[0]['id'] ?? ''));

        $activeSession = null;
        if ($activeId !== '') {
            try {
                $activeSession = $svc->getSession($user, $activeId, true);
            } catch (DomainError|AccessDenied $e) {
                $activeSession = null;
            }
        }

        return $this->page('manage/live_chat', [
            'pageTitle'     => 'Live Chat Pengunjung',
            'activeNav'     => 'live-chat',
            'sessions'      => $sessions,
            'activeSession' => $activeSession,
            'filter'        => $filter,
            'branches'      => $user['role'] === 'owner' ? $schoolSv->listBranches($user) : [],
        ]);
    }

    public function poll(string $id): ResponseInterface
    {
        try {
            $data = (new LiveChatService())->getSession(Auth::require(), $id, true);

            return $this->response->setJSON(['ok' => true, 'data' => $data]);
        } catch (DomainError|AccessDenied $e) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function reply(string $id): RedirectResponse|ResponseInterface
    {
        try {
            $body = (string) $this->request->getPost('body');
            $data = (new LiveChatService())->adminReply(Auth::require(), $id, $body);

            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['ok' => true, 'data' => $data, 'csrf' => csrf_hash()]);
            }

            return redirect()->to(site_url('live-chat?session=' . $id));
        } catch (DomainError|AccessDenied $e) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $e->getMessage(), 'csrf' => csrf_hash()]);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function setStatus(string $id): RedirectResponse
    {
        try {
            $status = (string) $this->request->getPost('status');
            (new LiveChatService())->setStatus(Auth::require(), $id, $status);

            return redirect()->to(site_url('live-chat?session=' . $id))
                ->with('success', $status === 'closed' ? 'Sesi Live Chat ditandai selesai.' : 'Sesi Live Chat dibuka kembali.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function toLead(string $id): RedirectResponse
    {
        try {
            $leadId = (new LiveChatService())->convertToLead(Auth::require(), $id, $this->request->getPost());

            return redirect()->to(site_url('pdb/' . $leadId))
                ->with('success', 'Pengunjung Live Chat berhasil dimasukkan ke Pipeline CRM PDB.');
        } catch (DomainError|AccessDenied $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
