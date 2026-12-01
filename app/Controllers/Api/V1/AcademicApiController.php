<?php

namespace App\Controllers\Api\V1;

use App\Libraries\Auth;
use App\Services\AttendanceService;
use App\Services\DashboardService;
use App\Services\LeaveService;
use App\Services\SchoolService;
use CodeIgniter\HTTP\ResponseInterface;

class AcademicApiController extends ApiController
{
    public function dashboard(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $user = Auth::require();
            $svc  = new DashboardService();

            $payload = match ($user['role']) {
                'owner'   => $svc->owner($this->request->getGet('branch') ?: null),
                'admin'   => $svc->admin($user),
                'teacher' => $svc->teacher($user),
                default   => $svc->parent($user, $this->request->getGet('child') ?: null),
            };

            return $this->ok($payload);
        });
    }

    public function branches(): ResponseInterface
    {
        return $this->handle(fn () => $this->ok((new SchoolService())->listBranches(Auth::require())));
    }

    public function createBranch(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $id = (new SchoolService())->saveBranch(Auth::require(), $this->body());

            return $this->ok(['id' => $id], 201);
        });
    }

    public function classes(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $schoolId = $this->request->getGet('school_id') ?: null;

            return $this->ok((new SchoolService())->listClasses(Auth::require(), is_string($schoolId) ? $schoolId : null));
        });
    }

    public function students(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $filter = [
                'school_id' => $this->request->getGet('school_id') ?: null,
                'class_id'  => $this->request->getGet('class_id') ?: null,
                'q'         => $this->request->getGet('q') ?: null,
            ];

            return $this->ok((new SchoolService())->listStudents(Auth::require(), $filter));
        });
    }

    public function studentDetail(string $id): ResponseInterface
    {
        return $this->handle(fn () => $this->ok((new SchoolService())->getStudent(Auth::require(), $id)));
    }

    public function studentAttendance(string $id): ResponseInterface
    {
        return $this->handle(function () use ($id): ResponseInterface {
            $month = (string) ($this->request->getGet('month') ?: substr(today_local(), 0, 7));

            return $this->ok((new AttendanceService())->studentMonth(Auth::require(), $id, $month));
        });
    }

    public function attendanceSheet(string $classId): ResponseInterface
    {
        return $this->handle(function () use ($classId): ResponseInterface {
            $date = (string) ($this->request->getGet('date') ?: today_local());

            return $this->ok((new AttendanceService())->sheet(Auth::require(), $classId, $date));
        });
    }

    public function saveAttendance(string $classId): ResponseInterface
    {
        return $this->handle(function () use ($classId): ResponseInterface {
            $in      = $this->body();
            $date    = (string) ($in['date'] ?? today_local());
            $records = (array) ($in['records'] ?? []);

            return $this->ok((new AttendanceService())->save(Auth::require(), $classId, $date, $records));
        });
    }

    public function leaves(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $status = $this->request->getGet('status') ?: null;

            return $this->ok((new LeaveService())->list(Auth::require(), is_string($status) ? $status : null));
        });
    }

    public function createLeave(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $id = (new LeaveService())->create(Auth::require(), $this->body());

            return $this->ok(['id' => $id], 201);
        });
    }

    public function reviewLeave(string $id): ResponseInterface
    {
        return $this->handle(function () use ($id): ResponseInterface {
            $in      = $this->body();
            $approve = ($in['decision'] ?? '') === 'approve';
            (new LeaveService())->review(Auth::require(), $id, $approve);

            return $this->ok(['id' => $id, 'status' => $approve ? 'approved' : 'rejected']);
        });
    }
}
