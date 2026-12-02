<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;

/** Pengajuan izin/sakit oleh wali (PRD F3). */
final class LeaveService
{
    /** @param array<string, mixed> $user @param array<string, mixed> $input */
    public function create(array $user, array $input): string
    {
        if ($user['role'] !== 'parent') {
            throw new AccessDenied('Hanya wali yang dapat mengajukan izin.');
        }
        $studentId = (string) ($input['student_id'] ?? '');
        Access::assertStudent($user, $studentId);

        $type   = (string) ($input['type'] ?? '');
        $from   = (string) ($input['date_from'] ?? '');
        $to     = (string) ($input['date_to'] ?? $from);
        $reason = trim((string) ($input['reason'] ?? ''));

        $errors = [];
        if (! in_array($type, ['excused', 'sick'], true)) {
            $errors['type'] = 'Pilih jenis izin.';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) !== 1 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) !== 1 || $to < $from) {
            $errors['date_from'] = 'Rentang tanggal tidak valid.';
        } elseif ($from < date('Y-m-d', strtotime(today_local() . ' -3 days'))) {
            $errors['date_from'] = 'Izin hanya dapat diajukan paling lambat 3 hari ke belakang.';
        }
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
            $errors['reason'] = 'Tulis alasan singkat (3–255 karakter).';
        }
        if ($errors !== []) {
            throw new DomainError('Periksa kembali isian izin.', $errors);
        }

        $db       = db_connect();
        $student  = $db->table('students')->select('school_id, full_name, nickname')->where('id', $studentId)->get()->getRowArray();
        $id       = Uuid::v7();
        $db->table('leave_requests')->insert([
            'id'           => $id,
            'school_id'    => $student['school_id'],
            'student_id'   => $studentId,
            'requested_by' => $user['id'],
            'type'         => $type,
            'date_from'    => $from,
            'date_to'      => $to,
            'reason'       => $reason,
            'created_at'   => now_utc(),
        ]);

        $name       = $student['nickname'] ?: strtok($student['full_name'], ' ');
        $typeLabel  = $type === 'sick' ? 'Sakit' : 'Izin';
        $dateRange  = tgl($from) . ($to !== $from ? ' – ' . tgl($to) : '');
        $shortNote  = mb_strlen($reason) > 120 ? (mb_substr($reason, 0, 117) . '...') : $reason;
        (new NotificationService())->notify(
            array_merge(NotificationService::teachersOfStudent($studentId), NotificationService::adminsOf($student['school_id'])),
            'leave_request',
            "Pengajuan {$typeLabel}: {$name}",
            "{$name} ({$dateRange}) — {$shortNote}",
            'leave-requests',
            ['leave_id' => $id, 'student_id' => $studentId]
        );
        audit('leave.create', 'leave_request', $id, [], $student['school_id']);

        return $id;
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    public function list(array $user, ?string $status = null, int $limit = 50): array
    {
        $q = db_connect()->table('leave_requests l')
            ->select('l.*, st.full_name AS student_name, u.full_name AS requester_name')
            ->join('students st', 'st.id = l.student_id')
            ->join('users u', 'u.id = l.requested_by')
            ->orderBy('l.created_at', 'DESC')->limit($limit);
        Access::scopeSchool($q, $user, 'l.school_id');
        Access::scopeStudents($q, $user, 'l.student_id');
        if ($status !== null && in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $q->where('l.status', $status);
        }

        return $q->get()->getResultArray();
    }

    /** @param array<string, mixed> $user */
    public function review(array $user, string $id, bool $approve): void
    {
        if (! in_array($user['role'], ['teacher', 'admin'], true)) {
            throw new AccessDenied('Hanya guru atau admin yang dapat memproses izin.');
        }
        $db    = db_connect();
        $leave = $db->table('leave_requests')->where('id', $id)->get()->getRowArray();
        if ($leave === null) {
            throw new DomainError('Pengajuan tidak ditemukan.');
        }
        Access::assertStudent($user, $leave['student_id']);
        if ($leave['status'] !== 'pending') {
            throw new DomainError('Pengajuan ini sudah diproses.');
        }

        $status = $approve ? 'approved' : 'rejected';
        $db->transException(true)->transStart();
        $db->table('leave_requests')->where('id', $id)->update([
            'status'      => $status,
            'reviewed_by' => $user['id'],
            'reviewed_at' => now_utc(),
        ]);
        if ($approve) {
            // Absensi yang sudah terisi pada rentang izin ikut disesuaikan.
            $db->query(
                'UPDATE attendance_records r JOIN attendance_sessions s ON s.id = r.session_id
                 SET r.status = ?, r.notified_status = ?, r.updated_at = ?
                 WHERE r.student_id = ? AND s.date BETWEEN ? AND ? AND r.status IN (\'present\', \'absent\')',
                [$leave['type'], $leave['type'], now_utc(), $leave['student_id'], $leave['date_from'], $leave['date_to']]
            );
        }
        $db->transComplete();

        $student   = $db->table('students')->select('full_name, nickname')->where('id', $leave['student_id'])->get()->getRowArray();
        $childName = $student ? ($student['nickname'] ?: strtok((string) $student['full_name'], ' ')) : 'Anak Anda';
        $typeLabel = ($leave['type'] ?? '') === 'sick' ? 'sakit' : 'izin';
        $dateRange = tgl($leave['date_from']) . (($leave['date_to'] ?? $leave['date_from']) !== $leave['date_from'] ? ' – ' . tgl($leave['date_to']) : '');

        (new NotificationService())->notify(
            [$leave['requested_by']],
            'leave_reviewed',
            $approve ? "Pengajuan {$typeLabel} {$childName} disetujui" : "Pengajuan {$typeLabel} {$childName} ditolak",
            "Pengajuan {$typeLabel} {$childName} ({$dateRange}) " . ($approve ? 'telah disetujui sekolah.' : 'tidak disetujui. Hubungi sekolah untuk info lanjut.'),
            'leave-requests',
            ['leave_id' => $id, 'student_id' => $leave['student_id']]
        );
        audit('leave.' . $status, 'leave_request', $id, [], $leave['school_id']);
    }
}
