<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;

/**
 * Komunikasi dua arah pribadi antara Wali dan Guru Kelas / Admin Cabang,
 * terikat ketat pada masing-masing siswa (prd.md P1).
 */
final class MessageService
{
    /**
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    public function listThreads(array $user, ?string $schoolId = null): array
    {
        $db = db_connect();
        $q  = $db->table('message_threads t')
            ->select('t.*, st.full_name AS student_name, st.nickname AS student_nickname, sc.code AS school_code,
                      tr.last_read_at,
                      (SELECT m.body FROM messages m WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_body,
                      (SELECT u.full_name FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_sender')
            ->join('students st', 'st.id = t.student_id')
            ->join('schools sc', 'sc.id = t.school_id')
            ->join('thread_reads tr', 'tr.thread_id = t.id AND tr.user_id = ' . $db->escape($user['id']), 'left')
            ->where('st.deleted_at', null)
            ->orderBy('t.last_message_at', 'DESC')
            ->limit(60);

        Access::scopeSchool($q, $user, 't.school_id', $schoolId);
        Access::scopeStudents($q, $user, 't.student_id');

        $rows = $q->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['unread'] = $r['last_read_at'] === null || $r['last_read_at'] < $r['last_message_at'];
        }
        unset($r);

        return $rows;
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function getThread(array $user, string $threadId): array
    {
        $db     = db_connect();
        $thread = $db->table('message_threads t')
            ->select('t.*, st.full_name AS student_name, sc.name AS school_name')
            ->join('students st', 'st.id = t.student_id')
            ->join('schools sc', 'sc.id = t.school_id')
            ->where('t.id', $threadId)->where('st.deleted_at', null)
            ->get()->getRowArray();

        if ($thread === null) {
            throw new DomainError('Percakapan tidak ditemukan.');
        }
        Access::assertSchool($user, $thread['school_id']);
        Access::assertStudent($user, $thread['student_id']);

        $now = now_utc();
        $db->query(
            'INSERT INTO thread_reads (thread_id, user_id, last_read_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE last_read_at = VALUES(last_read_at)',
            [$threadId, $user['id'], $now]
        );

        $thread['messages'] = $db->table('messages m')
            ->select('m.id, m.sender_id, m.body, m.created_at, u.full_name AS sender_name, u.role AS sender_role')
            ->join('users u', 'u.id = m.sender_id')
            ->where('m.thread_id', $threadId)
            ->orderBy('m.id', 'ASC')
            ->get()->getResultArray();

        return $thread;
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     */
    public function startThread(array $user, array $input): string
    {
        if (! in_array($user['role'], ['parent', 'teacher', 'admin'], true)) {
            throw new AccessDenied('Peran ini tidak dapat memulai percakapan.');
        }

        $studentId = (string) ($input['student_id'] ?? '');
        Access::assertStudent($user, $studentId);

        $subject = trim((string) ($input['subject'] ?? ''));
        $body    = trim((string) ($input['body'] ?? ''));
        if ($subject === '' || mb_strlen($subject) > 150) {
            throw new DomainError('Topik pesan wajib diisi (maks. 150 karakter).', ['subject' => 'Wajib diisi.']);
        }
        if ($body === '' || mb_strlen($body) > 3000) {
            throw new DomainError('Isi pesan wajib diisi (maks. 3.000 karakter).', ['body' => 'Wajib diisi.']);
        }

        $db       = db_connect();
        $schoolId = (string) $db->table('students')->select('school_id')->where('id', $studentId)->get()->getRow('school_id');
        $now      = now_utc();
        $threadId = Uuid::v7();

        $db->transException(true)->transStart();
        $db->table('message_threads')->insert([
            'id'              => $threadId,
            'school_id'       => $schoolId,
            'student_id'      => $studentId,
            'subject'         => $subject,
            'created_by'      => $user['id'],
            'last_message_at' => $now,
            'created_at'      => $now,
        ]);
        $db->table('messages')->insert([
            'id'         => Uuid::v7(),
            'thread_id'  => $threadId,
            'sender_id'  => $user['id'],
            'body'       => $body,
            'created_at' => $now,
        ]);
        $db->table('thread_reads')->insert([
            'thread_id'    => $threadId,
            'user_id'      => $user['id'],
            'last_read_at' => $now,
        ]);
        $db->transComplete();

        $this->notifyRecipients($user, $studentId, $schoolId, $threadId, $subject);

        return $threadId;
    }

    /** @param array<string, mixed> $user */
    public function reply(array $user, string $threadId, string $body): string
    {
        if (! in_array($user['role'], ['parent', 'teacher', 'admin'], true)) {
            throw new AccessDenied('Peran ini tidak dapat mengirim balasan.');
        }
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 3000) {
            throw new DomainError('Tulis isi balasan (maks. 3.000 karakter).');
        }

        $db     = db_connect();
        $thread = $db->table('message_threads')->where('id', $threadId)->get()->getRowArray();
        if ($thread === null) {
            throw new DomainError('Percakapan tidak ditemukan.');
        }
        Access::assertSchool($user, $thread['school_id']);
        Access::assertStudent($user, $thread['student_id']);

        $now   = now_utc();
        $msgId = Uuid::v7();

        $db->transException(true)->transStart();
        $db->table('messages')->insert([
            'id'         => $msgId,
            'thread_id'  => $threadId,
            'sender_id'  => $user['id'],
            'body'       => $body,
            'created_at' => $now,
        ]);
        $db->table('message_threads')->where('id', $threadId)->update(['last_message_at' => $now]);
        $db->query(
            'INSERT INTO thread_reads (thread_id, user_id, last_read_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE last_read_at = VALUES(last_read_at)',
            [$threadId, $user['id'], $now]
        );
        $db->transComplete();

        $this->notifyRecipients($user, $thread['student_id'], $thread['school_id'], $threadId, $thread['subject']);

        return $msgId;
    }

    /** @param array<string, mixed> $sender */
    private function notifyRecipients(array $sender, string $studentId, string $schoolId, string $threadId, string $subject): void
    {
        $targets = $sender['role'] === 'parent'
            ? array_merge(NotificationService::teachersOfStudent($studentId), NotificationService::adminsOf($schoolId))
            : NotificationService::guardiansOf($studentId);
        $targets = array_values(array_diff($targets, [$sender['id']]));

        (new NotificationService())->notify(
            $targets,
            'message',
            'Pesan baru dari ' . $sender['full_name'],
            $subject,
            'messages/' . $threadId,
            ['thread_id' => $threadId]
        );
    }
}
