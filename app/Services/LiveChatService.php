<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;

/**
 * Layanan Live Chat Native PSchool:
 * - Pengunjung publik (Landing Page / PDB Online) memulai & mengirim pesan via `visitor_token`
 * - Admin Cabang & Direktris membalas langsung dari dashboard `/live-chat`
 * - Konversi 1-klik dari sesi Live Chat menjadi Lead CRM di `/pdb`
 */
final class LiveChatService
{
    /**
     * Mulai sesi chat baru dari pengunjung publik (tanpa login).
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    public function startSession(array $input): array
    {
        if (trim((string) ($input['website_hp'] ?? '')) !== '') {
            throw new DomainError('Permintaan tidak valid.');
        }

        $name     = $this->sanitizePlainText((string) ($input['visitor_name'] ?? ''), 120);
        $phone    = preg_replace('/[^0-9+]/', '', trim((string) ($input['visitor_phone'] ?? ''))) ?? '';
        $email    = trim((string) ($input['visitor_email'] ?? ''));
        $message  = $this->sanitizePlainText((string) ($input['message'] ?? ''), 2000, true);
        $schoolId = trim((string) ($input['school_id'] ?? ''));

        if ($name === '') {
            throw new DomainError('Nama Ayah/Bunda wajib diisi.');
        }
        if ($message === '') {
            throw new DomainError('Tuliskan pesan pertama Anda terlebih dahulu.');
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = '';
        }

        $db            = db_connect();
        $validSchoolId = null;
        if ($schoolId !== '' && Uuid::isValid($schoolId)) {
            $exists = $db->table('schools')->select('id')->where('id', $schoolId)->where('deleted_at', null)->get()->getRow('id');
            if ($exists !== null) {
                $validSchoolId = (string) $exists;
            }
        }

        $sessionId = Uuid::v7();
        $token     = bin2hex(random_bytes(24));
        $now       = now_utc();

        $db->transException(true)->transStart();
        $db->table('live_chat_sessions')->insert([
            'id'                   => $sessionId,
            'school_id'            => $validSchoolId,
            'visitor_token'        => $token,
            'visitor_name'         => $name,
            'visitor_phone'        => $phone !== '' ? mb_substr($phone, 0, 30) : null,
            'visitor_email'        => $email !== '' ? mb_strtolower($email) : null,
            'status'               => 'open',
            'unread_admin_count'   => 1,
            'unread_visitor_count' => 0,
            'last_message_preview' => mb_substr($message, 0, 180),
            'last_message_at'      => $now,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);
        $db->table('live_chat_messages')->insert([
            'id'          => Uuid::v7(),
            'session_id'  => $sessionId,
            'sender_type' => 'visitor',
            'sender_id'   => null,
            'sender_name' => $name,
            'body'        => $message,
            'created_at'  => $now,
        ]);
        $db->transComplete();

        return $this->visitorMessages($token);
    }

    /**
     * Ambil daftar pesan untuk widget pengunjung berdasarkan `visitor_token`.
     *
     * @return array<string, mixed>
     */
    public function visitorMessages(string $token): array
    {
        $token = trim($token);
        if (preg_match('/^[a-f0-9]{48}$/', $token) !== 1) {
            throw new DomainError('Sesi chat tidak ditemukan.');
        }

        $db   = db_connect();
        $sess = $db->table('live_chat_sessions s')
            ->select('s.id, s.visitor_token, s.visitor_name, s.status, s.school_id, sc.name AS school_name, sc.code AS school_code')
            ->join('schools sc', 'sc.id = s.school_id', 'left')
            ->where('s.visitor_token', $token)
            ->get()->getRowArray();

        if ($sess === null) {
            throw new DomainError('Sesi chat tidak ditemukan.');
        }

        $db->table('live_chat_sessions')->where('id', $sess['id'])->update(['unread_visitor_count' => 0]);

        $messages = $db->table('live_chat_messages')
            ->select('id, sender_type, sender_name, body, created_at')
            ->where('session_id', $sess['id'])
            ->orderBy('created_at', 'ASC')
            ->get()->getResultArray();

        return [
            'session'  => $sess,
            'messages' => $messages,
        ];
    }

    /**
     * Kirim pesan lanjutan dari pengunjung publik.
     *
     * @return array<string, mixed>
     */
    public function visitorSend(string $token, string $body): array
    {
        $token = trim($token);
        if (preg_match('/^[a-f0-9]{48}$/', $token) !== 1) {
            throw new DomainError('Sesi chat tidak ditemukan.');
        }
        $body = $this->sanitizePlainText($body, 2000, true);
        if ($body === '') {
            throw new DomainError('Pesan tidak boleh kosong (maks. 2000 karakter).');
        }

        $db   = db_connect();
        $sess = $db->table('live_chat_sessions')->where('visitor_token', $token)->get()->getRowArray();
        if ($sess === null) {
            throw new DomainError('Sesi chat tidak ditemukan.');
        }

        $now = now_utc();
        $db->transException(true)->transStart();
        $db->table('live_chat_messages')->insert([
            'id'          => Uuid::v7(),
            'session_id'  => $sess['id'],
            'sender_type' => 'visitor',
            'sender_id'   => null,
            'sender_name' => $sess['visitor_name'],
            'body'        => $body,
            'created_at'  => $now,
        ]);
        $db->table('live_chat_sessions')->where('id', $sess['id'])->update([
            'status'               => 'open',
            'unread_admin_count'   => ((int) $sess['unread_admin_count']) + 1,
            'last_message_preview' => mb_substr($body, 0, 180),
            'last_message_at'      => $now,
            'updated_at'           => $now,
        ]);
        $db->transComplete();

        return $this->visitorMessages($token);
    }

    /**
     * Daftar sesi Live Chat untuk Admin Cabang / Direktris (isolasi multi-cabang).
     *
     * @param array<string, mixed> $user
     * @param array{school_id?:?string, status?:?string, q?:?string} $filter
     *
     * @return list<array<string, mixed>>
     */
    public function listSessions(array $user, array $filter = []): array
    {
        $this->requireOperator($user);

        $db = db_connect();
        $q  = $db->table('live_chat_sessions s')
            ->select('s.*, sc.code AS school_code, sc.name AS school_name, l.code AS lead_code')
            ->join('schools sc', 'sc.id = s.school_id', 'left')
            ->join('admission_leads l', 'l.id = s.converted_lead_id', 'left')
            ->orderBy('s.unread_admin_count', 'DESC')
            ->orderBy('s.last_message_at', 'DESC')
            ->orderBy('s.created_at', 'DESC')
            ->limit(100);

        if ($user['role'] === 'admin') {
            $q->groupStart()
                ->where('s.school_id', $user['school_id'])
                ->orWhere('s.school_id', null)
            ->groupEnd();
        } elseif (! empty($filter['school_id'])) {
            $q->where('s.school_id', $filter['school_id']);
        }

        if (! empty($filter['status']) && in_array($filter['status'], ['open', 'closed'], true)) {
            $q->where('s.status', $filter['status']);
        }
        if (! empty($filter['q'])) {
            $term = trim((string) $filter['q']);
            $q->groupStart()
                ->like('s.visitor_name', $term)
                ->orLike('s.visitor_phone', $term)
                ->orLike('s.last_message_preview', $term)
            ->groupEnd();
        }

        return $q->get()->getResultArray();
    }

    /**
     * Detail sesi & riwayat pesan untuk dashboard Admin/Direktris.
     *
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function getSession(array $user, string $sessionId, bool $markRead = true): array
    {
        $this->requireOperator($user);

        $db   = db_connect();
        $sess = $db->table('live_chat_sessions s')
            ->select('s.*, sc.code AS school_code, sc.name AS school_name, l.code AS lead_code')
            ->join('schools sc', 'sc.id = s.school_id', 'left')
            ->join('admission_leads l', 'l.id = s.converted_lead_id', 'left')
            ->where('s.id', $sessionId)
            ->get()->getRowArray();

        if ($sess === null) {
            throw new DomainError('Sesi Live Chat tidak ditemukan.');
        }
        $this->assertSessionAccess($user, $sess);

        if ($markRead && (int) $sess['unread_admin_count'] > 0) {
            $db->table('live_chat_sessions')->where('id', $sessionId)->update(['unread_admin_count' => 0]);
            $sess['unread_admin_count'] = 0;
        }

        $sess['messages'] = $db->table('live_chat_messages')
            ->select('id, sender_type, sender_name, body, created_at')
            ->where('session_id', $sessionId)
            ->orderBy('created_at', 'ASC')
            ->get()->getResultArray();

        return $sess;
    }

    /**
     * Admin / Direktris membalas pesan pengunjung langsung dari dashboard PSchool.
     *
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function adminReply(array $user, string $sessionId, string $body): array
    {
        $this->requireOperator($user);
        if (! Uuid::isValid($sessionId)) {
            throw new DomainError('Sesi Live Chat tidak ditemukan.');
        }
        $body = $this->sanitizePlainText($body, 2000, true);
        if ($body === '') {
            throw new DomainError('Balasan tidak boleh kosong.');
        }

        $db   = db_connect();
        $sess = $db->table('live_chat_sessions')->where('id', $sessionId)->get()->getRowArray();
        if ($sess === null) {
            throw new DomainError('Sesi Live Chat tidak ditemukan.');
        }
        $this->assertSessionAccess($user, $sess);

        $now = now_utc();
        $db->transException(true)->transStart();
        $db->table('live_chat_messages')->insert([
            'id'          => Uuid::v7(),
            'session_id'  => $sessionId,
            'sender_type' => 'admin',
            'sender_id'   => $user['id'],
            'sender_name' => (string) ($user['full_name'] ?: 'Admin Sekolah'),
            'body'        => $body,
            'created_at'  => $now,
        ]);
        $db->table('live_chat_sessions')->where('id', $sessionId)->update([
            'status'               => 'open',
            'unread_admin_count'   => 0,
            'unread_visitor_count' => ((int) $sess['unread_visitor_count']) + 1,
            'last_message_preview' => mb_substr($body, 0, 180),
            'last_message_at'      => $now,
            'updated_at'           => $now,
        ]);
        $db->transComplete();

        return $this->getSession($user, $sessionId, false);
    }

    /**
     * Ubah status sesi (open / closed).
     *
     * @param array<string, mixed> $user
     */
    public function setStatus(array $user, string $sessionId, string $status): void
    {
        $this->requireOperator($user);
        if (! in_array($status, ['open', 'closed'], true)) {
            throw new DomainError('Status tidak valid.');
        }
        $db   = db_connect();
        $sess = $db->table('live_chat_sessions')->where('id', $sessionId)->get()->getRowArray();
        if ($sess === null) {
            throw new DomainError('Sesi Live Chat tidak ditemukan.');
        }
        $this->assertSessionAccess($user, $sess);

        $db->table('live_chat_sessions')->where('id', $sessionId)->update([
            'status'     => $status,
            'updated_at' => now_utc(),
        ]);
    }

    /**
     * Konversi 1-klik dari sesi Live Chat menjadi Lead CRM di modul PDB (`/pdb`).
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     */
    public function convertToLead(array $user, string $sessionId, array $input = []): string
    {
        $this->requireOperator($user);
        $db   = db_connect();
        $sess = $db->table('live_chat_sessions')->where('id', $sessionId)->get()->getRowArray();
        if ($sess === null) {
            throw new DomainError('Sesi Live Chat tidak ditemukan.');
        }
        $this->assertSessionAccess($user, $sess);

        if (! empty($sess['converted_lead_id'])) {
            return (string) $sess['converted_lead_id'];
        }

        $schoolId = trim((string) ($input['school_id'] ?? $sess['school_id'] ?? ''));
        if ($user['role'] === 'admin') {
            $schoolId = (string) $user['school_id'];
        }
        if ($schoolId === '') {
            $schoolId = (string) ($db->table('schools')->select('id')->where('deleted_at', null)->get()->getRow('id') ?: '');
        }
        if ($schoolId === '') {
            throw new DomainError('Pilih cabang tujuan untuk membuat Lead PDB.');
        }

        $childName = trim((string) ($input['child_name'] ?? '')) ?: ('Calon Siswa (' . $sess['visitor_name'] . ')');
        $phone     = trim((string) ($input['parent_phone'] ?? $sess['visitor_phone'] ?? '')) ?: '0800000000';

        $leadId = (new AdmissionService())->save($user, [
            'school_id'        => $schoolId,
            'child_name'       => $childName,
            'parent_name'      => $sess['visitor_name'],
            'parent_relation'  => 'Ibu',
            'parent_phone'     => $phone,
            'parent_email'     => $sess['visitor_email'] ?? '',
            'program_interest' => trim((string) ($input['program_interest'] ?? 'Kelompok Bermain (KB)')),
            'source'           => 'website',
            'temperature'      => 'hot',
            'stage'            => 'contacted',
            'notes'            => 'Berasal dari Live Chat Native: ' . ($sess['last_message_preview'] ?? ''),
            'next_followup_at' => today_local(),
        ]);

        $now = now_utc();
        $db->table('live_chat_sessions')->where('id', $sessionId)->update([
            'school_id'         => $schoolId,
            'converted_lead_id' => $leadId,
            'updated_at'        => $now,
        ]);
        $db->table('live_chat_messages')->insert([
            'id'          => Uuid::v7(),
            'session_id'  => $sessionId,
            'sender_type' => 'system',
            'sender_id'   => $user['id'],
            'sender_name' => 'Sistem PSchool',
            'body'        => 'Percakapan ini telah ditambahkan ke Pipeline CRM PDB.',
            'created_at'  => $now,
        ]);

        return $leadId;
    }

    /** @param array<string, mixed> $user */
    private function requireOperator(array $user): void
    {
        if (! in_array($user['role'] ?? '', ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin cabang atau direktris yang dapat mengakses Live Chat.');
        }
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $sess
     */
    private function assertSessionAccess(array $user, array $sess): void
    {
        if ($user['role'] === 'admin' && ! empty($sess['school_id']) && $sess['school_id'] !== $user['school_id']) {
            throw new AccessDenied('Sesi Live Chat ini milik cabang lain.');
        }
    }

    /**
     * Bersihkan seluruh tag HTML/script, karakter kontrol tak terlihat, dan skema URI berbahaya.
     */
    private function sanitizePlainText(string $raw, int $maxLen, bool $allowNewlines = false): string
    {
        // Hapus blok <script>...</script> dan <style>...</style> beserta isinya sebelum strip_tags
        $clean = preg_replace('#<(script|style|iframe|object|embed)\b[^>]*>.*?</\1>#is', '', $raw) ?? '';
        $clean = strip_tags($clean);
        // Netralisir skema URI berbahaya (javascript:, vbscript:, data:text/html)
        $clean = preg_replace('/\b(?:javascript|vbscript|data\s*:\s*text\/html)\s*:/i', '', $clean) ?? '';
        // Hapus karakter kontrol ASCII berbahaya
        $clean = $allowNewlines
            ? (preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $clean) ?? '')
            : (preg_replace('/[\x00-\x1F\x7F]/u', ' ', $clean) ?? '');
        $clean = trim($clean);

        return mb_substr($clean, 0, $maxLen);
    }
}
