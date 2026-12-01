<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;

/**
 * Kepatuhan UU No. 27/2022 (PDP) (prd.md US-5 & database.md line 262):
 *  - Wali mengelola izin foto/video per anak (`photo_consent`).
 *  - Wali mengajukan penghapusan data anak; admin/direktris memproses anonimisasi + hapus media,
 *    sedangkan `ledger_entries` tetap disimpan sesuai kewajiban akuntansi.
 */
final class PrivacyService
{
    /** @param array<string, mixed> $user */
    public function updatePhotoConsent(array $user, string $studentId, bool $consent): void
    {
        if (! in_array($user['role'], ['parent', 'admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan mengubah persetujuan foto.');
        }
        Access::assertStudent($user, $studentId);

        $db       = db_connect();
        $schoolId = (string) $db->table('students')->select('school_id')->where('id', $studentId)->get()->getRow('school_id');
        $db->table('students')->where('id', $studentId)->update([
            'photo_consent' => $consent ? 1 : 0,
            'updated_at'    => now_utc(),
        ]);

        audit('privacy.photo_consent', 'student', $studentId, ['consent' => $consent], $schoolId);
    }

    /** @param array<string, mixed> $user */
    public function requestDeletion(array $user, string $studentId, string $reason): string
    {
        if ($user['role'] !== 'parent') {
            throw new AccessDenied('Permintaan penghapusan data diajukan oleh wali.');
        }
        Access::assertStudent($user, $studentId);

        $reason = trim($reason);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
            throw new DomainError('Tuliskan alasan singkat permintaan (5–255 karakter).', ['reason' => 'Wajib diisi.']);
        }

        $db       = db_connect();
        $existing = $db->table('data_deletion_requests')->select('id')
            ->where('student_id', $studentId)
            ->whereIn('status', ['received', 'processing'])
            ->get()->getRow('id');
        if ($existing !== null) {
            throw new DomainError('Permintaan penghapusan untuk anak ini sedang dalam antrean pemrosesan.');
        }

        $schoolId = (string) $db->table('students')->select('school_id')->where('id', $studentId)->get()->getRow('school_id');
        $id       = Uuid::v7();
        $db->table('data_deletion_requests')->insert([
            'id'           => $id,
            'school_id'    => $schoolId,
            'requested_by' => $user['id'],
            'student_id'   => $studentId,
            'reason'       => $reason,
            'status'       => 'received',
            'requested_at' => now_utc(),
        ]);

        (new NotificationService())->notify(
            NotificationService::adminsOf($schoolId),
            'privacy_deletion',
            'Permintaan penghapusan data',
            'Seorang wali mengajukan penghapusan data siswa (UU PDP). Tinjau dalam ≤30 hari.',
            'privacy-requests'
        );
        audit('privacy.deletion_requested', 'data_deletion_request', $id, [], $schoolId);

        return $id;
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    public function listRequests(array $user, ?string $schoolId = null): array
    {
        $db = db_connect();
        $q  = $db->table('data_deletion_requests r')
            ->select('r.*, st.full_name AS student_name, u.full_name AS requester_name, sc.name AS school_name')
            ->join('students st', 'st.id = r.student_id', 'left')
            ->join('users u', 'u.id = r.requested_by')
            ->join('schools sc', 'sc.id = r.school_id')
            ->orderBy('r.requested_at', 'DESC');

        Access::scopeSchool($q, $user, 'r.school_id', $schoolId);
        if ($user['role'] === 'parent') {
            $q->where('r.requested_by', $user['id']);
        }

        return $q->get()->getResultArray();
    }

    /**
     * Eksekusi penghapusan data (anonimisasi PII + hapus file media anak) oleh Admin/Direktris.
     *
     * @param array<string, mixed> $user
     */
    public function processRequest(array $user, string $requestId, bool $approve): void
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin atau direktris yang dapat memproses penghapusan data.');
        }

        $db  = db_connect();
        $req = $db->table('data_deletion_requests')->where('id', $requestId)->get()->getRowArray();
        if ($req === null) {
            throw new DomainError('Permintaan tidak ditemukan.');
        }
        Access::assertSchool($user, $req['school_id']);
        if (in_array($req['status'], ['completed', 'rejected'], true)) {
            throw new DomainError('Permintaan ini sudah selesai diproses.');
        }

        if (! $approve) {
            $db->table('data_deletion_requests')->where('id', $requestId)->update([
                'status'       => 'rejected',
                'processed_by' => $user['id'],
                'completed_at' => now_utc(),
            ]);
            audit('privacy.deletion_rejected', 'data_deletion_request', $requestId, [], $req['school_id']);

            return;
        }

        $studentId = $req['student_id'];
        $mediaSvc  = new MediaService();

        // Hapus media pada posting khusus yang hanya menandai anak ini, dan lepaskan tag.
        if ($studentId !== null) {
            $taggedPosts = array_column(
                $db->table('post_students')->select('post_id')->where('student_id', $studentId)->get()->getResultArray(),
                'post_id'
            );
            foreach ($taggedPosts as $pid) {
                $otherCount = $db->table('post_students')->where('post_id', $pid)->where('student_id !=', $studentId)->countAllResults();
                if ($otherCount === 0) {
                    foreach ($db->table('post_media')->where('post_id', $pid)->get()->getResultArray() as $m) {
                        $mediaSvc->delete($m['storage_key']);
                        $mediaSvc->delete($m['thumb_key']);
                    }
                    $db->table('post_media')->where('post_id', $pid)->delete();
                    $db->table('posts')->where('id', $pid)->update(['deleted_at' => now_utc()]);
                }
            }
        }

        $db->transException(true)->transStart();
        if ($studentId !== null) {
            $db->table('post_students')->where('student_id', $studentId)->delete();
            $db->table('enrollments')->where('student_id', $studentId)->where('ends_on', null)->update(['ends_on' => today_local()]);
            $db->table('students')->where('id', $studentId)->update([
                'full_name'       => 'Siswa Teranonimisasi #' . strtoupper(substr($studentId, -6)),
                'nickname'        => null,
                'birth_date'      => null,
                'photo_consent'   => 0,
                'notes_encrypted' => null,
                'deleted_at'      => now_utc(),
                'updated_at'      => now_utc(),
            ]);
        }
        $db->table('data_deletion_requests')->where('id', $requestId)->update([
            'status'       => 'completed',
            'processed_by' => $user['id'],
            'completed_at' => now_utc(),
        ]);
        $db->transComplete();

        Access::forget();
        (new NotificationService())->notify(
            [$req['requested_by']],
            'privacy_deletion_done',
            'Penghapusan data selesai',
            'Data pribadi anak telah dianonimisasi dan media terkait telah dihapus sesuai UU PDP.',
            'profile'
        );
        audit('privacy.deletion_completed', 'data_deletion_request', $requestId, [], $req['school_id']);
    }
}
