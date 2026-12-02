<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;
use Config\Services;

/**
 * Layanan CRM PDB / PPDB (Penerimaan Peserta Didik Baru):
 * mengelola pipeline Lead -> Dihubungi -> Opportunity / Kunjungan -> Pendaftaran -> Pembayaran -> Resmi Jadi Siswa,
 * lengkap dengan log aktivitas follow-up dan konversi atomik menjadi siswa aktif + akun wali + penempatan kelas.
 */
final class AdmissionService
{
    /** @var array<string, array{label:string, short:string, badge:string, order:int}> */
    public const STAGES = [
        'lead'        => ['label' => 'Lead Masuk',             'short' => 'Lead',        'badge' => 'neutral', 'order' => 1],
        'contacted'   => ['label' => 'Sudah Dihubungi',        'short' => 'Dihubungi',   'badge' => 'info',    'order' => 2],
        'opportunity' => ['label' => 'Opportunity & Tur',      'short' => 'Opportunity', 'badge' => 'warning', 'order' => 3],
        'application' => ['label' => 'Formulir & Berkas',      'short' => 'Berkas',      'badge' => 'primary', 'order' => 4],
        'payment'     => ['label' => 'Menunggu Pembayaran',    'short' => 'Pembayaran',  'badge' => 'warning', 'order' => 5],
        'enrolled'    => ['label' => 'Resmi Jadi Siswa',       'short' => 'Siswa Resmi', 'badge' => 'success', 'order' => 6],
        'lost'        => ['label' => 'Batal / Tidak Lanjut',   'short' => 'Batal',       'badge' => 'danger',  'order' => 7],
    ];

    /** @var array<string, string> */
    public const SOURCES = [
        'whatsapp'  => 'WhatsApp',
        'website'   => 'Website / Landing Page',
        'instagram' => 'Instagram / Media Sosial',
        'walk_in'   => 'Datang Langsung (Walk-in)',
        'referral'  => 'Referensi Wali Murid',
        'event'     => 'Open House / Pameran',
        'other'     => 'Lainnya',
    ];

    /** @var array<string, array{label:string, badge:string}> */
    public const TEMPERATURES = [
        'hot'  => ['label' => 'Hot (Siap Daftar)',   'badge' => 'danger'],
        'warm' => ['label' => 'Warm (Tertarik)',     'badge' => 'warning'],
        'cold' => ['label' => 'Cold (Tanya Awal)',   'badge' => 'neutral'],
    ];

    /** @var array<string, string> */
    public const PROGRAMS = [
        'Toddler / Daycare',
        'Kelompok Bermain (KB)',
        'TK A',
        'TK B',
    ];

    /** @var array<string, string> */
    public const ACTIVITY_TYPES = [
        'whatsapp'     => 'Follow-up WhatsApp',
        'call'         => 'Telepon',
        'visit'        => 'Kunjungan / School Tour',
        'trial'        => 'Trial Class',
        'note'         => 'Catatan Internal',
        'stage_change' => 'Perubahan Tahap',
        'converted'    => 'Konversi Jadi Siswa',
    ];

    /**
     * Ringkasan funnel CRM + daftar prospek dikelompokkan per tahap (Kanban) & tabel.
     *
     * @param array<string, mixed> $user
     * @param array{school_id?:?string, stage?:?string, source?:?string, temperature?:?string, q?:?string} $filter
     *
     * @return array<string, mixed>
     */
    public function dashboard(array $user, array $filter = []): array
    {
        $this->requireOperator($user);

        $db = db_connect();
        $q  = $db->table('admission_leads l')
            ->select('l.*, sc.code AS school_code, sc.name AS school_name, u.full_name AS assigned_name, st.full_name AS student_name')
            ->join('schools sc', 'sc.id = l.school_id')
            ->join('users u', 'u.id = l.assigned_to', 'left')
            ->join('students st', 'st.id = l.converted_student_id', 'left')
            ->orderBy('l.updated_at', 'DESC')
            ->orderBy('l.created_at', 'DESC');

        Access::scopeSchool($q, $user, 'l.school_id', $filter['school_id'] ?? null);

        if (! empty($filter['stage']) && isset(self::STAGES[$filter['stage']])) {
            $q->where('l.stage', $filter['stage']);
        }
        if (! empty($filter['source']) && isset(self::SOURCES[$filter['source']])) {
            $q->where('l.source', $filter['source']);
        }
        if (! empty($filter['temperature']) && isset(self::TEMPERATURES[$filter['temperature']])) {
            $q->where('l.temperature', $filter['temperature']);
        }
        if (! empty($filter['q'])) {
            $term = trim((string) $filter['q']);
            $q->groupStart()
                ->like('l.child_name', $term)
                ->orLike('l.parent_name', $term)
                ->orLike('l.parent_phone', $term)
                ->orLike('l.code', $term)
                ->groupEnd();
        }

        $leads = $q->get()->getResultArray();

        $byStage    = [];
        $stageStats = [];
        foreach (self::STAGES as $key => $meta) {
            $byStage[$key]    = [];
            $stageStats[$key] = ['count' => 0, 'value' => 0];
        }

        $totalLeads       = count($leads);
        $activePipeline   = 0;
        $activeValue      = 0;
        $enrolledCount    = 0;
        $enrolledValue    = 0;
        $dueFollowupCount = 0;
        $today            = today_local();

        foreach ($leads as &$lead) {
            $lead['estimated_fee'] = (int) ($lead['estimated_fee'] ?? 0);
            $st                    = isset(self::STAGES[$lead['stage']]) ? (string) $lead['stage'] : 'lead';
            $byStage[$st][]        = $lead;
            $stageStats[$st]['count']++;
            $stageStats[$st]['value'] += $lead['estimated_fee'];

            if ($st === 'enrolled') {
                $enrolledCount++;
                $enrolledValue += $lead['estimated_fee'];
            } elseif ($st !== 'lost') {
                $activePipeline++;
                $activeValue += $lead['estimated_fee'];
                if (! empty($lead['next_followup_at']) && $lead['next_followup_at'] <= $today) {
                    $dueFollowupCount++;
                }
            }
        }
        unset($lead);

        $conversionRate = $totalLeads > 0 ? round(($enrolledCount / $totalLeads) * 100, 1) : 0.0;

        return [
            'leads'      => $leads,
            'by_stage'   => $byStage,
            'stage_stats'=> $stageStats,
            'kpi'        => [
                'total'           => $totalLeads,
                'active_pipeline' => $activePipeline,
                'active_value'    => $activeValue,
                'enrolled_count'  => $enrolledCount,
                'enrolled_value'  => $enrolledValue,
                'conversion_rate' => $conversionRate,
                'due_followup'    => $dueFollowupCount,
            ],
        ];
    }

    /**
     * Detail prospek beserta kronologi aktivitas CRM.
     *
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function get(array $user, string $leadId): array
    {
        $this->requireOperator($user);

        $db  = db_connect();
        $row = $db->table('admission_leads l')
            ->select('l.*, sc.code AS school_code, sc.name AS school_name, u.full_name AS assigned_name,
                      st.full_name AS converted_student_name, gu.full_name AS converted_guardian_name, gu.email AS converted_guardian_email, gu.phone AS converted_guardian_phone')
            ->join('schools sc', 'sc.id = l.school_id')
            ->join('users u', 'u.id = l.assigned_to', 'left')
            ->join('students st', 'st.id = l.converted_student_id', 'left')
            ->join('users gu', 'gu.id = l.converted_guardian_id', 'left')
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        if ($row === null) {
            throw new DomainError('Data prospek PDB tidak ditemukan.');
        }
        Access::assertSchool($user, (string) $row['school_id']);

        $row['estimated_fee'] = (int) ($row['estimated_fee'] ?? 0);
        $row['activities']    = $db->table('admission_activities a')
            ->select('a.*, u.full_name AS actor_name')
            ->join('users u', 'u.id = a.actor_id', 'left')
            ->where('a.lead_id', $leadId)
            ->orderBy('a.created_at', 'DESC')
            ->get()->getResultArray();

        return $row;
    }

    /**
     * Buat atau perbarui prospek / opportunity PDB.
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     */
    public function save(array $user, array $input, ?string $id = null): string
    {
        $this->requireOperator($user);

        $db       = db_connect();
        $existing = null;
        if ($id !== null) {
            $existing = $db->table('admission_leads')->where('id', $id)->get()->getRowArray();
            if ($existing === null) {
                throw new DomainError('Data prospek PDB tidak ditemukan.');
            }
            $schoolId = (string) $existing['school_id'];
        } else {
            $schoolId = $user['role'] === 'owner'
                ? trim((string) ($input['school_id'] ?? ''))
                : (string) $user['school_id'];
        }
        Access::assertSchool($user, $schoolId);

        $childName   = trim((string) ($input['child_name'] ?? ''));
        $parentName  = trim((string) ($input['parent_name'] ?? ''));
        $parentPhone = preg_replace('/[^0-9+]/', '', trim((string) ($input['parent_phone'] ?? ''))) ?? '';
        $parentEmail = trim((string) ($input['parent_email'] ?? ''));

        if ($childName === '' || mb_strlen($childName) > 150) {
            throw new DomainError('Nama calon siswa wajib diisi (maks. 150 karakter).');
        }
        if ($parentName === '' || mb_strlen($parentName) > 150) {
            throw new DomainError('Nama orang tua / wali wajib diisi.');
        }
        if ($parentPhone === '' || mb_strlen($parentPhone) < 8) {
            throw new DomainError('Nomor WhatsApp / HP orang tua wajib diisi minimal 8 digit.');
        }
        if ($parentEmail !== '' && ! filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
            throw new DomainError('Format email orang tua tidak valid.');
        }

        $stage = (string) ($input['stage'] ?? ($existing['stage'] ?? 'lead'));
        if (! isset(self::STAGES[$stage])) {
            $stage = 'lead';
        }
        if ($stage === 'enrolled' && ($existing === null || $existing['stage'] !== 'enrolled')) {
            throw new DomainError('Gunakan tombol "Resmikan Jadi Siswa" untuk mengonversi prospek menjadi siswa aktif.');
        }

        $source = (string) ($input['source'] ?? ($existing['source'] ?? 'whatsapp'));
        if (! isset(self::SOURCES[$source])) {
            $source = 'whatsapp';
        }

        $temp = (string) ($input['temperature'] ?? ($existing['temperature'] ?? 'warm'));
        if (! isset(self::TEMPERATURES[$temp])) {
            $temp = 'warm';
        }

        $gender       = in_array($input['child_gender'] ?? '', ['L', 'P'], true) ? (string) $input['child_gender'] : null;
        $birthDate    = trim((string) ($input['child_birth_date'] ?? ''));
        $birthDate    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate) === 1 ? $birthDate : null;
        $followup     = trim((string) ($input['next_followup_at'] ?? ''));
        $followup     = preg_match('/^\d{4}-\d{2}-\d{2}$/', $followup) === 1 ? $followup : null;
        $visitRaw     = trim((string) ($input['visit_scheduled_at'] ?? ''));
        $visitAt      = $visitRaw !== '' ? str_replace('T', ' ', substr($visitRaw, 0, 16)) . ':00' : null;
        $estimatedFee = max(0, (int) preg_replace('/[^0-9]/', '', (string) ($input['estimated_fee'] ?? '0')));
        $assignedTo   = trim((string) ($input['assigned_to'] ?? ''));
        if ($assignedTo === '') {
            $assignedTo = null;
        }

        $now     = now_utc();
        $payload = [
            'stage'                => $existing !== null && $existing['stage'] === 'enrolled' ? 'enrolled' : $stage,
            'source'               => $source,
            'temperature'          => $temp,
            'child_name'           => $childName,
            'child_nickname'       => trim((string) ($input['child_nickname'] ?? '')) ?: null,
            'child_gender'         => $gender,
            'child_birth_date'     => $birthDate,
            'program_interest'     => trim((string) ($input['program_interest'] ?? '')) ?: null,
            'target_academic_year' => trim((string) ($input['target_academic_year'] ?? '2026/2027')) ?: '2026/2027',
            'parent_name'          => $parentName,
            'parent_relation'      => trim((string) ($input['parent_relation'] ?? 'Ibu')) ?: 'Ibu',
            'parent_phone'         => mb_substr($parentPhone, 0, 30),
            'parent_email'         => $parentEmail !== '' ? mb_strtolower($parentEmail) : null,
            'estimated_fee'        => $estimatedFee,
            'visit_scheduled_at'   => $visitAt,
            'next_followup_at'     => $followup,
            'assigned_to'          => $assignedTo,
            'notes'                => trim((string) ($input['notes'] ?? '')) ?: null,
            'lost_reason'          => $stage === 'lost' ? (trim((string) ($input['lost_reason'] ?? '')) ?: null) : null,
            'updated_at'           => $now,
        ];

        $db->transException(true)->transStart();
        if ($existing === null) {
            $id   = Uuid::v7();
            $code = $this->nextCode($schoolId);
            $db->table('admission_leads')->insert($payload + [
                'id'         => $id,
                'school_id'  => $schoolId,
                'code'       => $code,
                'created_by' => $user['id'],
                'created_at' => $now,
            ]);
            $db->table('admission_activities')->insert([
                'id'            => Uuid::v7(),
                'lead_id'       => $id,
                'school_id'     => $schoolId,
                'activity_type' => 'note',
                'summary'       => 'Prospek PDB baru ditambahkan (' . self::SOURCES[$source] . ')',
                'details'       => $payload['notes'],
                'actor_id'      => $user['id'],
                'created_at'    => $now,
            ]);
        } else {
            $db->table('admission_leads')->where('id', $id)->update($payload);
            if ($existing['stage'] !== $payload['stage']) {
                $fromLbl = self::STAGES[$existing['stage']]['label'] ?? $existing['stage'];
                $toLbl   = self::STAGES[$payload['stage']]['label'] ?? $payload['stage'];
                $db->table('admission_activities')->insert([
                    'id'            => Uuid::v7(),
                    'lead_id'       => $id,
                    'school_id'     => $schoolId,
                    'activity_type' => 'stage_change',
                    'summary'       => "Tahap dipindahkan: {$fromLbl} → {$toLbl}",
                    'details'       => $payload['lost_reason'] ?: null,
                    'actor_id'      => $user['id'],
                    'created_at'    => $now,
                ]);
            }
        }
        $db->transComplete();

        audit($existing === null ? 'pdb.create' : 'pdb.update', 'admission_lead', $id, ['stage' => $payload['stage']], $schoolId);

        return $id;
    }

    /**
     * Pindah tahap pipeline secara cepat (quick-move Kanban / detail).
     *
     * @param array<string, mixed> $user
     */
    public function changeStage(array $user, string $leadId, string $nextStage, ?string $note = null, ?string $lostReason = null): void
    {
        $this->requireOperator($user);
        if (! isset(self::STAGES[$nextStage])) {
            throw new DomainError('Tahap pipeline tidak valid.');
        }
        if ($nextStage === 'enrolled') {
            throw new DomainError('Gunakan formulir "Resmikan Jadi Siswa" agar data siswa, kelas, dan wali tercatat resmi.');
        }

        $db   = db_connect();
        $lead = $db->table('admission_leads')->where('id', $leadId)->get()->getRowArray();
        if ($lead === null) {
            throw new DomainError('Data prospek PDB tidak ditemukan.');
        }
        Access::assertSchool($user, (string) $lead['school_id']);
        if ($lead['stage'] === 'enrolled') {
            throw new DomainError('Prospek yang sudah resmi menjadi siswa tidak dapat dipindahkan kembali.');
        }

        $now     = now_utc();
        $fromLbl = self::STAGES[$lead['stage']]['label'] ?? $lead['stage'];
        $toLbl   = self::STAGES[$nextStage]['label'];

        $db->transException(true)->transStart();
        $db->table('admission_leads')->where('id', $leadId)->update([
            'stage'       => $nextStage,
            'lost_reason' => $nextStage === 'lost' ? (trim((string) $lostReason) ?: null) : null,
            'updated_at'  => $now,
        ]);
        $db->table('admission_activities')->insert([
            'id'            => Uuid::v7(),
            'lead_id'       => $leadId,
            'school_id'     => $lead['school_id'],
            'activity_type' => 'stage_change',
            'summary'       => "Tahap dipindahkan: {$fromLbl} → {$toLbl}",
            'details'       => trim((string) ($lostReason ?: $note)) ?: null,
            'actor_id'      => $user['id'],
            'created_at'    => $now,
        ]);
        $db->transComplete();

        audit('pdb.stage', 'admission_lead', $leadId, ['from' => $lead['stage'], 'to' => $nextStage], (string) $lead['school_id']);
    }

    /**
     * Catat aktivitas follow-up CRM (WhatsApp, Telepon, Kunjungan, Trial Class, Catatan).
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     */
    public function addActivity(array $user, string $leadId, array $input): void
    {
        $this->requireOperator($user);
        $db   = db_connect();
        $lead = $db->table('admission_leads')->where('id', $leadId)->get()->getRowArray();
        if ($lead === null) {
            throw new DomainError('Data prospek PDB tidak ditemukan.');
        }
        Access::assertSchool($user, (string) $lead['school_id']);

        $type    = (string) ($input['activity_type'] ?? 'note');
        if (! in_array($type, ['whatsapp', 'call', 'visit', 'trial', 'note'], true)) {
            $type = 'note';
        }
        $summary = trim((string) ($input['summary'] ?? ''));
        if ($summary === '') {
            throw new DomainError('Ringkasan aktivitas wajib diisi.');
        }
        $details  = trim((string) ($input['details'] ?? '')) ?: null;
        $followup = trim((string) ($input['next_followup_at'] ?? ''));
        $now      = now_utc();

        $db->transException(true)->transStart();
        $db->table('admission_activities')->insert([
            'id'            => Uuid::v7(),
            'lead_id'       => $leadId,
            'school_id'     => $lead['school_id'],
            'activity_type' => $type,
            'summary'       => mb_substr($summary, 0, 255),
            'details'       => $details,
            'actor_id'      => $user['id'],
            'created_at'    => $now,
        ]);
        $leadUpd = ['updated_at' => $now];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $followup) === 1) {
            $leadUpd['next_followup_at'] = $followup;
        }
        $db->table('admission_leads')->where('id', $leadId)->update($leadUpd);
        $db->transComplete();
    }

    /**
     * Konversi resmi prospek PDB menjadi Siswa Aktif + Akun Wali + Penempatan Kelas (+ opsional Tagihan Pendaftaran).
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     *
     * @return array{student_id:string, guardian_id:string, invoice_id:?string, guardian_created:bool, temp_password:?string}
     */
    public function convertToStudent(array $user, string $leadId, array $input): array
    {
        $this->requireOperator($user);
        $db   = db_connect();
        $lead = $db->table('admission_leads')->where('id', $leadId)->get()->getRowArray();
        if ($lead === null) {
            throw new DomainError('Data prospek PDB tidak ditemukan.');
        }
        $schoolId = (string) $lead['school_id'];
        Access::assertSchool($user, $schoolId);

        if ($lead['stage'] === 'enrolled' && ! empty($lead['converted_student_id'])) {
            throw new DomainError('Prospek ini sudah resmi dikonversi menjadi siswa.');
        }

        $classId = trim((string) ($input['class_id'] ?? ''));
        if ($classId !== '') {
            $classSchool = $db->table('classes')->select('school_id')->where('id', $classId)->where('deleted_at', null)->get()->getRow('school_id');
            if ($classSchool !== $schoolId) {
                throw new DomainError('Kelas yang dipilih bukan milik cabang prospek ini.');
            }
        }

        $photoConsent  = ! empty($input['photo_consent']) ? 1 : 0;
        $healthNotes   = trim((string) ($input['health_notes'] ?? ''));
        $createInvoice = ! empty($input['create_invoice']);
        $regFee        = max(0, (int) preg_replace('/[^0-9]/', '', (string) ($input['registration_fee'] ?? $lead['estimated_fee'] ?? '0')));
        $tempPass      = trim((string) ($input['guardian_password'] ?? '')) ?: 'Pschool2026!';
        $now           = now_utc();

        $db->transException(true)->transStart();

        // 1. Cari atau buat akun Wali Murid (role = parent)
        $guardian = $db->table('users')
            ->where('role', 'parent')
            ->where('deleted_at', null)
            ->groupStart()
                ->where('phone', $lead['parent_phone'])
                ->orWhere('email', $lead['parent_email'] ?: '__none__')
            ->groupEnd()
            ->get()->getRowArray();

        $guardianCreated = false;
        if ($guardian !== null) {
            $guardianId = (string) $guardian['id'];
            $tempPass   = null;
        } else {
            $guardianId      = Uuid::v7();
            $guardianCreated = true;
            $email           = $lead['parent_email'] ?: ('wali.' . preg_replace('/[^0-9]/', '', (string) $lead['parent_phone']) . '@pschool.local');
            // Pastikan email unik
            if ($db->table('users')->where('email', $email)->countAllResults() > 0) {
                $email = 'wali.' . substr(str_replace('-', '', $guardianId), 0, 8) . '@pschool.local';
            }
            $db->table('users')->insert([
                'id'            => $guardianId,
                'school_id'     => $schoolId,
                'role'          => 'parent',
                'full_name'     => $lead['parent_name'],
                'phone'         => $lead['parent_phone'],
                'email'         => $email,
                'password_hash' => password_hash($tempPass, PASSWORD_BCRYPT),
                'status'        => 'active',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        // 2. Buat data Siswa resmi
        $studentId = Uuid::v7();
        $db->table('students')->insert([
            'id'              => $studentId,
            'school_id'       => $schoolId,
            'full_name'       => $lead['child_name'],
            'nickname'        => $lead['child_nickname'] ?: null,
            'gender'          => $lead['child_gender'] ?: null,
            'birth_date'      => $lead['child_birth_date'] ?: null,
            'photo_consent'   => $photoConsent,
            'notes_encrypted' => $healthNotes !== '' ? Services::encrypter()->encrypt($healthNotes) : null,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        // 3. Tautkan relasi wali (guardianships)
        $db->query(
            'INSERT INTO guardianships (student_id, user_id, relation, is_billing_contact) VALUES (?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE relation = VALUES(relation), is_billing_contact = 1',
            [$studentId, $guardianId, mb_substr((string) ($lead['parent_relation'] ?: 'Wali'), 0, 30)]
        );

        // 4. Penempatan kelas (enrollments) jika kelas dipilih
        if ($classId !== '') {
            $db->table('enrollments')->insert([
                'id'         => Uuid::v7(),
                'student_id' => $studentId,
                'class_id'   => $classId,
                'starts_on'  => today_local(),
            ]);
        }

        // 5. Opsional: terbitkan tagihan Uang Pangkal / Pendaftaran otomatis
        $invoiceId = null;
        if ($createInvoice && $regFee > 0) {
            $scCode  = (string) ($db->table('schools')->select('code')->where('id', $schoolId)->get()->getRow('code') ?: 'SCH');
            $ym      = date('Ym');
            $seq     = $db->table('invoices')->where('school_id', $schoolId)->like('number', "INV/{$scCode}/{$ym}/", 'after')->countAllResults() + 1;
            $invNum  = sprintf('INV/%s/%s/%04d', $scCode, $ym, $seq);
            $invoiceId = Uuid::v7();
            $invTitle  = 'Uang Pangkal & Pendaftaran PDB — ' . ($lead['program_interest'] ?: 'Siswa Baru');

            $db->table('invoices')->insert([
                'id'           => $invoiceId,
                'school_id'    => $schoolId,
                'student_id'   => $studentId,
                'number'       => $invNum,
                'title'        => $invTitle,
                'due_date'     => date('Y-m-d', strtotime(today_local() . ' +7 days')),
                'total_amount' => $regFee,
                'paid_amount'  => 0,
                'status'       => 'issued',
                'created_by'   => $user['id'],
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
            $db->table('invoice_items')->insert([
                'id'          => Uuid::v7(),
                'invoice_id'  => $invoiceId,
                'description' => 'Biaya Pendaftaran & Uang Pangkal (' . ($lead['program_interest'] ?: 'PDB') . ')',
                'amount'      => $regFee,
            ]);
            $db->table('ledger_entries')->insert([
                'id'         => Uuid::v7(),
                'school_id'  => $schoolId,
                'invoice_id' => $invoiceId,
                'payment_id' => null,
                'entry_type' => 'charge',
                'amount'     => $regFee,
                'created_at' => $now,
            ]);
        }

        // 6. Perbarui prospek menjadi Resmi Jadi Siswa (enrolled)
        $db->table('admission_leads')->where('id', $leadId)->update([
            'stage'                 => 'enrolled',
            'converted_student_id'  => $studentId,
            'converted_guardian_id' => $guardianId,
            'converted_at'          => $now,
            'updated_at'            => $now,
        ]);

        $summary = 'Resmi dikonversi menjadi siswa aktif';
        if ($invoiceId !== null) {
            $summary .= ' + tagihan uang pangkal diterbitkan';
        }
        $db->table('admission_activities')->insert([
            'id'            => Uuid::v7(),
            'lead_id'       => $leadId,
            'school_id'     => $schoolId,
            'activity_type' => 'converted',
            'summary'       => $summary,
            'details'       => $guardianCreated ? 'Akun wali baru dibuat otomatis.' : 'Ditautkan ke akun wali yang sudah ada.',
            'actor_id'      => $user['id'],
            'created_at'    => $now,
        ]);

        $db->transComplete();
        Access::forget();

        audit('pdb.convert', 'admission_lead', $leadId, [
            'student_id'  => $studentId,
            'guardian_id' => $guardianId,
            'invoice_id'  => $invoiceId,
        ], $schoolId);

        return [
            'student_id'       => $studentId,
            'guardian_id'      => $guardianId,
            'invoice_id'       => $invoiceId,
            'guardian_created' => $guardianCreated,
            'temp_password'    => $tempPass,
        ];
    }

    /**
     * Daftar cabang aktif untuk formulir publik PDB Online (tanpa login).
     *
     * @return list<array<string, mixed>>
     */
    public function listPublicBranches(): array
    {
        return db_connect()->table('schools')
            ->select('id, code, name, address, phone')
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Pendaftaran publik PDB Online (tanpa login) -> langsung masuk ke pipeline CRM tahap "Lead Masuk".
     *
     * @param array<string, mixed> $input
     *
     * @return array{code:string, child_name:string, school_name:string, school_code:string}
     */
    public function publicRegister(array $input): array
    {
        // Honeypot anti-bot sederhana
        if (trim((string) ($input['website_hp'] ?? '')) !== '') {
            throw new DomainError('Permintaan tidak valid.');
        }

        $db       = db_connect();
        $schoolId = trim((string) ($input['school_id'] ?? ''));
        $school   = $db->table('schools')
            ->select('id, code, name')
            ->where('id', $schoolId)
            ->where('deleted_at', null)
            ->get()->getRowArray();

        if ($school === null) {
            throw new DomainError('Silakan pilih cabang sekolah tujuan.');
        }

        $childName   = trim((string) ($input['child_name'] ?? ''));
        $parentName  = trim((string) ($input['parent_name'] ?? ''));
        $parentPhone = preg_replace('/[^0-9+]/', '', trim((string) ($input['parent_phone'] ?? ''))) ?? '';
        $parentEmail = trim((string) ($input['parent_email'] ?? ''));

        if ($childName === '' || mb_strlen($childName) > 150) {
            throw new DomainError('Nama lengkap calon siswa wajib diisi.');
        }
        if ($parentName === '' || mb_strlen($parentName) > 150) {
            throw new DomainError('Nama orang tua / wali wajib diisi.');
        }
        if ($parentPhone === '' || mb_strlen($parentPhone) < 8) {
            throw new DomainError('Nomor WhatsApp / HP aktif wajib diisi (minimal 8 digit).');
        }
        if ($parentEmail !== '' && ! filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
            throw new DomainError('Format alamat email tidak valid.');
        }

        $gender    = in_array($input['child_gender'] ?? '', ['L', 'P'], true) ? (string) $input['child_gender'] : null;
        $birthDate = trim((string) ($input['child_birth_date'] ?? ''));
        $birthDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate) === 1 ? $birthDate : null;
        $program   = trim((string) ($input['program_interest'] ?? '')) ?: 'Kelompok Bermain (KB)';
        $relation  = trim((string) ($input['parent_relation'] ?? 'Ibu')) ?: 'Ibu';
        $notes     = trim((string) ($input['notes'] ?? '')) ?: null;

        $id   = Uuid::v7();
        $code = $this->nextCode((string) $school['id']);
        $now  = now_utc();

        $db->transException(true)->transStart();
        $db->table('admission_leads')->insert([
            'id'                   => $id,
            'school_id'            => $school['id'],
            'code'                 => $code,
            'stage'                => 'lead',
            'source'               => 'website',
            'temperature'          => 'hot',
            'child_name'           => $childName,
            'child_nickname'       => trim((string) ($input['child_nickname'] ?? '')) ?: null,
            'child_gender'         => $gender,
            'child_birth_date'     => $birthDate,
            'program_interest'     => mb_substr($program, 0, 80),
            'target_academic_year' => '2026/2027',
            'parent_name'          => $parentName,
            'parent_relation'      => mb_substr($relation, 0, 30),
            'parent_phone'         => mb_substr($parentPhone, 0, 30),
            'parent_email'         => $parentEmail !== '' ? mb_strtolower($parentEmail) : null,
            'estimated_fee'        => 0,
            'next_followup_at'     => today_local(),
            'notes'                => $notes,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);
        $db->table('admission_activities')->insert([
            'id'            => Uuid::v7(),
            'lead_id'       => $id,
            'school_id'     => $school['id'],
            'activity_type' => 'note',
            'summary'       => 'Pendaftaran baru masuk via formulir PDB Online',
            'details'       => $notes,
            'created_at'    => $now,
        ]);
        $db->transComplete();

        return [
            'code'        => $code,
            'child_name'  => $childName,
            'school_name' => (string) $school['name'],
            'school_code' => (string) $school['code'],
        ];
    }

    /**
     * Hapus data prospek PDB beserta log aktivitas follow-up (tidak menghapus siswa aktif bila sudah dikonversi).
     *
     * @param array<string, mixed> $user
     */
    public function delete(array $user, string $id): void
    {
        $this->requireOperator($user);

        $db   = db_connect();
        $lead = $db->table('admission_leads')->where('id', $id)->get()->getRowArray();
        if ($lead === null) {
            throw new DomainError('Data prospek PDB tidak ditemukan.');
        }

        Access::assertSchool($user, (string) $lead['school_id']);

        $db->transException(true)->transStart();
        if ($db->tableExists('live_chat_sessions') && $db->fieldExists('converted_lead_id', 'live_chat_sessions')) {
            $db->table('live_chat_sessions')
                ->where('converted_lead_id', $id)
                ->update(['converted_lead_id' => null]);
        }
        $db->table('admission_activities')->where('lead_id', $id)->delete();
        $db->table('admission_leads')->where('id', $id)->delete();
        $db->transComplete();

        audit('admission.delete', 'admission_lead', $id, [
            'code'       => $lead['code'],
            'child_name' => $lead['child_name'],
        ], (string) $lead['school_id']);
    }

    /** @param array<string, mixed> $user */
    private function requireOperator(array $user): void
    {
        if (! in_array($user['role'] ?? '', ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin cabang atau direktris yang dapat mengakses modul PDB.');
        }
    }

    private function nextCode(string $schoolId): string
    {
        $db     = db_connect();
        $scCode = (string) ($db->table('schools')->select('code')->where('id', $schoolId)->get()->getRow('code') ?: 'SCH');
        $ym     = date('Ym');
        $prefix = "PDB-{$scCode}-{$ym}-";
        $seq    = $db->table('admission_leads')->like('code', $prefix, 'after')->countAllResults() + 1;

        return sprintf('%s%03d', $prefix, $seq);
    }
}
