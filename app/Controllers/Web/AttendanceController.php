<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Auth;
use App\Services\AttendanceService;
use App\Services\SchoolService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class AttendanceController extends BaseController
{
    public function index(): string
    {
        $user      = Auth::require();
        $schoolSvc = new SchoolService();
        $branchId  = $user['role'] === 'owner' ? ($this->request->getGet('school_id') ?: session('owner_branch')) : null;
        $classes   = $schoolSvc->listClasses($user, is_string($branchId) ? $branchId : null);

        $date    = (string) ($this->request->getGet('date') ?: today_local());
        $classId = (string) ($this->request->getGet('class_id') ?: ($classes[0]['id'] ?? ''));

        $sheet = null;
        $error = null;
        if ($classId !== '') {
            try {
                $sheet = (new AttendanceService())->sheet($user, $classId, $date);
            } catch (DomainError|AccessDenied $e) {
                $error = $e->getMessage();
            }
        }

        return $this->page('attendance/index', [
            'pageTitle' => 'Absensi Kelas',
            'activeNav' => 'attendance',
            'classes'   => $classes,
            'branches'  => $user['role'] === 'owner' ? $schoolSvc->listBranches($user) : [],
            'branchId'  => $branchId,
            'classId'   => $classId,
            'date'      => $date,
            'sheet'     => $sheet,
            'loadError' => $error,
        ]);
    }

    public function save(): ResponseInterface|RedirectResponse
    {
        $user = Auth::require();

        // Mendukung pengiriman JSON dari antrean sinkronisasi offline maupun form standar.
        $json = str_contains($this->request->getHeaderLine('Content-Type'), 'application/json')
            ? $this->request->getJSON(true)
            : null;

        if (is_array($json)) {
            $classId = (string) ($json['class_id'] ?? '');
            $date    = (string) ($json['date'] ?? today_local());
            $records = (array) ($json['records'] ?? []);
        } else {
            $classId  = (string) $this->request->getPost('class_id');
            $date     = (string) ($this->request->getPost('date') ?: today_local());
            $statuses = (array) $this->request->getPost('status');
            $notes    = (array) $this->request->getPost('note');
            $clientAt = (string) ($this->request->getPost('client_updated_at') ?: gmdate('c'));
            $records  = [];
            foreach ($statuses as $sid => $st) {
                $records[] = [
                    'student_id'        => (string) $sid,
                    'status'            => (string) $st,
                    'note'              => $notes[$sid] ?? null,
                    'client_updated_at' => $clientAt,
                ];
            }
        }

        try {
            $res = (new AttendanceService())->save($user, $classId, $date, $records);
            if ($this->request->isAJAX() || is_array($json)) {
                return $this->response->setJSON([
                    'ok'      => true,
                    'result'  => $res,
                    'message' => "Absensi tersimpan ({$res['saved']} anak).",
                ]);
            }

            return redirect()->to(site_url('attendance?class_id=' . urlencode($classId) . '&date=' . urlencode($date)))
                ->with('success', "Absensi tersimpan ({$res['saved']} anak).");
        } catch (DomainError|AccessDenied $e) {
            if ($this->request->isAJAX() || is_array($json)) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $e->getMessage()]);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
