<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;

/**
 * Laporan perkembangan terstruktur & milestone anak usia dini (prd.md P1).
 */
final class MilestoneService
{
    public const DOMAINS = [
        'motorik'          => 'Motorik Kasar & Halus',
        'kognitif'         => 'Kognitif & Eksplorasi',
        'bahasa'           => 'Bahasa & Komunikasi',
        'sosial_emosional' => 'Sosial & Emosional',
        'kemandirian'      => 'Kemandirian & Karakter',
    ];

    public const SCALES = [
        'emerging'   => ['Mulai Terlihat', 'neutral', 'clock'],
        'developing' => ['Berkembang', 'warning', 'check'],
        'achieved'   => ['Berkembang Sesuai Harapan', 'success', 'check'],
    ];

    /**
     * @param array<string, mixed> $user
     * @param array{school_id?:?string, student_id?:?string, domain?:?string} $filter
     *
     * @return list<array<string, mixed>>
     */
    public function list(array $user, array $filter = [], int $limit = 60): array
    {
        $q = db_connect()->table('student_milestones m')
            ->select('m.*, st.full_name AS student_name, st.nickname AS student_nickname,
                      u.full_name AS author_name, sc.name AS school_name, sc.code AS school_code')
            ->join('students st', 'st.id = m.student_id')
            ->join('users u', 'u.id = m.recorded_by')
            ->join('schools sc', 'sc.id = m.school_id')
            ->where('st.deleted_at', null)
            ->orderBy('m.observed_on', 'DESC')
            ->orderBy('m.id', 'DESC')
            ->limit($limit);

        Access::scopeSchool($q, $user, 'm.school_id', $filter['school_id'] ?? null);
        Access::scopeStudents($q, $user, 'm.student_id');

        if (! empty($filter['student_id'])) {
            Access::assertStudent($user, $filter['student_id']);
            $q->where('m.student_id', $filter['student_id']);
        }
        if (! empty($filter['domain']) && isset(self::DOMAINS[$filter['domain']])) {
            $q->where('m.domain', $filter['domain']);
        }

        return $q->get()->getResultArray();
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     */
    public function create(array $user, array $input): string
    {
        if (! in_array($user['role'], ['teacher', 'admin'], true)) {
            throw new AccessDenied('Hanya guru atau admin yang dapat mencatat capaian perkembangan.');
        }

        $studentId   = (string) ($input['student_id'] ?? '');
        Access::assertStudent($user, $studentId);

        $domain      = (string) ($input['domain'] ?? '');
        $scale       = (string) ($input['scale'] ?? '');
        $title       = trim((string) ($input['title'] ?? ''));
        $observation = trim((string) ($input['observation'] ?? ''));
        $observedOn  = (string) ($input['observed_on'] ?? today_local());

        $errors = [];
        if (! isset(self::DOMAINS[$domain])) {
            $errors['domain'] = 'Pilih aspek perkembangan.';
        }
        if (! isset(self::SCALES[$scale])) {
            $errors['scale'] = 'Pilih tingkat capaian.';
        }
        if ($title === '' || mb_strlen($title) > 150) {
            $errors['title'] = 'Indikator capaian wajib diisi (maks. 150 karakter).';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $observedOn) !== 1 || $observedOn > today_local()) {
            $errors['observed_on'] = 'Tanggal observasi tidak valid.';
        }
        if ($errors !== []) {
            throw new DomainError('Periksa kembali catatan perkembangan.', $errors);
        }

        $db      = db_connect();
        $student = $db->table('students')->select('school_id, full_name, nickname')->where('id', $studentId)->get()->getRowArray();
        $id      = Uuid::v7();

        $db->table('student_milestones')->insert([
            'id'          => $id,
            'school_id'   => $student['school_id'],
            'student_id'  => $studentId,
            'recorded_by' => $user['id'],
            'domain'      => $domain,
            'title'       => $title,
            'scale'       => $scale,
            'observation' => $observation !== '' ? mb_substr($observation, 0, 2000) : null,
            'observed_on' => $observedOn,
            'created_at'  => now_utc(),
        ]);

        $childName = $student['nickname'] ?: strtok($student['full_name'], ' ');
        (new NotificationService())->notify(
            NotificationService::guardiansOf($studentId),
            'milestone',
            'Catatan perkembangan ' . $childName,
            self::DOMAINS[$domain] . ': ' . $title,
            'milestones?student_id=' . $studentId,
            ['milestone_id' => $id]
        );
        audit('milestone.create', 'student_milestone', $id, ['domain' => $domain, 'scale' => $scale], $student['school_id']);

        return $id;
    }

    /** @param array<string, mixed> $user */
    public function delete(array $user, string $id): void
    {
        $db  = db_connect();
        $row = $db->table('student_milestones')->where('id', $id)->get()->getRowArray();
        if ($row === null) {
            throw new DomainError('Catatan tidak ditemukan.');
        }
        Access::assertStudent($user, $row['student_id']);
        if ($row['recorded_by'] !== $user['id'] && ! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Anda tidak dapat menghapus catatan ini.');
        }
        $db->table('student_milestones')->where('id', $id)->delete();
        audit('milestone.delete', 'student_milestone', $id, [], $row['school_id']);
    }
}
