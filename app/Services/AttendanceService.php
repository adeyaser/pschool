<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;

/**
 * Absensi per kelas per hari (US-1): semua anak default "hadir", guru cukup mengubah yang berbeda.
 * Mendukung sinkronisasi offline: rekaman dengan client_updated_at lebih lama tidak menimpa yang lebih baru.
 */
final class AttendanceService
{
    public const STATUSES = ['present', 'excused', 'sick', 'absent'];

    /**
     * @param array<string, mixed> $user
     *
     * @return array{class: array<string, mixed>, date: string, saved: bool, students: list<array<string, mixed>>}
     */
    public function sheet(array $user, string $classId, string $date): array
    {
        Access::assertClass($user, $classId);
        $date = $this->validDate($date);
        $db   = db_connect();

        $class = $db->table('classes c')->select('c.id, c.name, c.school_id, s.name AS school_name')
            ->join('schools s', 's.id = c.school_id')->where('c.id', $classId)->get()->getRowArray();

        $students = $db->table('enrollments e')
            ->select('st.id, st.full_name, st.nickname')
            ->join('students st', 'st.id = e.student_id')
            ->where('e.class_id', $classId)->where('e.ends_on', null)->where('st.deleted_at', null)
            ->orderBy('st.full_name')->get()->getResultArray();

        $session = $db->table('attendance_sessions')->where('class_id', $classId)->where('date', $date)->get()->getRowArray();
        $records = [];
        if ($session !== null) {
            foreach ($db->table('attendance_records')->where('session_id', $session['id'])->get()->getResultArray() as $r) {
                $records[$r['student_id']] = $r;
            }
        }

        $leaves = [];
        if ($students !== []) {
            foreach ($db->table('leave_requests')->select('student_id, type')
                ->whereIn('student_id', array_column($students, 'id'))
                ->where('status', 'approved')->where('date_from <=', $date)->where('date_to >=', $date)
                ->get()->getResultArray() as $l) {
                $leaves[$l['student_id']] = $l['type'];
            }
        }

        foreach ($students as &$s) {
            $rec          = $records[$s['id']] ?? null;
            $s['status']  = $rec['status'] ?? ($leaves[$s['id']] ?? 'present');
            $s['note']    = $rec['note'] ?? null;
            $s['source']  = $rec !== null ? 'saved' : (isset($leaves[$s['id']]) ? 'leave' : 'default');
        }
        unset($s);

        return ['class' => $class, 'date' => $date, 'saved' => $session !== null, 'students' => $students];
    }

    /**
     * @param array<string, mixed>              $user
     * @param list<array<string, mixed>>        $records [{student_id, status, note?, client_updated_at?}]
     *
     * @return array{saved:int, skipped:int, notified:int}
     */
    public function save(array $user, string $classId, string $date, array $records): array
    {
        if (! in_array($user['role'], ['teacher', 'admin'], true)) {
            throw new AccessDenied('Hanya guru atau admin yang dapat mengisi absensi.');
        }
        Access::assertClass($user, $classId);
        $date = $this->validDate($date);

        $db       = db_connect();
        $schoolId = $db->table('classes')->select('school_id')->where('id', $classId)->get()->getRow('school_id');
        $enrolled = array_column(
            $db->table('enrollments')->select('student_id')->where('class_id', $classId)->where('ends_on', null)->get()->getResultArray(),
            'student_id'
        );

        $saved = $skipped = 0;
        $toNotify = [];

        $db->transException(true)->transStart();

        $db->query(
            'INSERT IGNORE INTO attendance_sessions (id, school_id, class_id, date, taken_by, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [Uuid::v7(), $schoolId, $classId, $date, $user['id'], now_utc()]
        );
        $sessionId = $db->table('attendance_sessions')->select('id')->where('class_id', $classId)->where('date', $date)->get()->getRow('id');
        $db->table('attendance_sessions')->where('id', $sessionId)->update(['taken_by' => $user['id'], 'updated_at' => now_utc()]);

        $existing = [];
        foreach ($db->table('attendance_records')->where('session_id', $sessionId)->get()->getResultArray() as $r) {
            $existing[$r['student_id']] = $r;
        }

        foreach ($records as $rec) {
            $studentId = (string) ($rec['student_id'] ?? '');
            $status    = (string) ($rec['status'] ?? '');
            if (! in_array($studentId, $enrolled, true) || ! in_array($status, self::STATUSES, true)) {
                $skipped++;

                continue;
            }
            $clientAt = $this->parseClientTime($rec['client_updated_at'] ?? null);
            $prev     = $existing[$studentId] ?? null;

            if ($prev !== null && $clientAt !== null && $prev['client_updated_at'] !== null && $prev['client_updated_at'] > $clientAt) {
                $skipped++;

                continue;
            }

            $row = [
                'status'            => $status,
                'note'              => isset($rec['note']) && $rec['note'] !== '' ? mb_substr((string) $rec['note'], 0, 255) : null,
                'client_updated_at' => $clientAt,
                'updated_at'        => now_utc(),
            ];
            if ($prev === null) {
                $db->table('attendance_records')->insert($row + ['session_id' => $sessionId, 'student_id' => $studentId]);
            } else {
                $db->table('attendance_records')->where('session_id', $sessionId)->where('student_id', $studentId)->update($row);
            }
            $saved++;

            $notified = $prev['notified_status'] ?? null;
            if ($status !== 'present' && $notified !== $status) {
                $toNotify[$studentId] = $status;
            }
        }

        foreach ($toNotify as $studentId => $status) {
            $db->table('attendance_records')->where('session_id', $sessionId)->where('student_id', $studentId)
                ->update(['notified_status' => $status]);
        }

        $db->transComplete();

        // Notifikasi di luar transaksi agar kegagalan push tidak membatalkan absensi.
        $notifier = new NotificationService();
        $names    = $toNotify === [] ? [] : array_column(
            $db->table('students')->select('id, full_name, nickname')->whereIn('id', array_keys($toNotify))->get()->getResultArray(),
            null,
            'id'
        );
        foreach ($toNotify as $studentId => $status) {
            $name  = $names[$studentId]['nickname'] ?: strtok((string) $names[$studentId]['full_name'], ' ');
            $label = attendance_label($status)[0];
            $notifier->notify(
                NotificationService::guardiansOf($studentId),
                'attendance',
                'Absensi ' . tgl($date),
                "{$name} tercatat {$label} hari ini.",
                'children/' . $studentId
            );
        }

        audit('attendance.save', 'attendance_session', $sessionId, ['saved' => $saved, 'skipped' => $skipped], $schoolId);

        return ['saved' => $saved, 'skipped' => $skipped, 'notified' => count($toNotify)];
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array{summary: array<string, int>, days: list<array<string, mixed>>}
     */
    public function studentMonth(array $user, string $studentId, string $month): array
    {
        Access::assertStudent($user, $studentId);
        if (preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            $month = substr(today_local(), 0, 7);
        }

        $days = db_connect()->table('attendance_records r')
            ->select('s.date, r.status, r.note')
            ->join('attendance_sessions s', 's.id = r.session_id')
            ->where('r.student_id', $studentId)
            ->where('s.date >=', $month . '-01')->where('s.date <=', date('Y-m-t', strtotime($month . '-01')))
            ->orderBy('s.date', 'DESC')->get()->getResultArray();

        $summary = array_fill_keys(self::STATUSES, 0);
        foreach ($days as $d) {
            $summary[$d['status']]++;
        }

        return ['summary' => $summary, 'days' => $days];
    }

    /** Status hari ini per siswa: [student_id => status|null]. @param list<string> $studentIds */
    public function todayStatuses(array $studentIds, string $date): array
    {
        if ($studentIds === []) {
            return [];
        }
        $out = array_fill_keys($studentIds, null);
        foreach (db_connect()->table('attendance_records r')->select('r.student_id, r.status')
            ->join('attendance_sessions s', 's.id = r.session_id')
            ->whereIn('r.student_id', $studentIds)->where('s.date', $date)
            ->get()->getResultArray() as $r) {
            $out[$r['student_id']] = $r['status'];
        }

        return $out;
    }

    private function validDate(string $date): string
    {
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($dt === false || $dt->format('Y-m-d') !== $date) {
            throw new DomainError('Format tanggal tidak valid.');
        }
        if ($date > today_local()) {
            throw new DomainError('Absensi tidak dapat diisi untuk tanggal yang akan datang.');
        }

        return $date;
    }

    private function parseClientTime(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        $ts = strtotime($value);

        return $ts === false ? null : gmdate('Y-m-d H:i:s', min($ts, time()));
    }
}
