<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;
use Config\Services;

/**
 * Pengelolaan cabang (multi-branch), kelas, staf/wali, siswa, dan relasi wali–anak (PRD F2).
 * Catatan kesehatan/alergi anak selalu dienkripsi dengan kunci aplikasi sebelum disimpan.
 */
final class SchoolService
{
    /**
     * Daftar cabang yang dapat diakses pengguna, dilengkapi ringkasan jumlah siswa & kelas.
     *
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    public function listBranches(array $user): array
    {
        $db = db_connect();
        $q  = $db->table('schools s')
            ->select('s.*,
                (SELECT COUNT(*) FROM classes c WHERE c.school_id = s.id AND c.deleted_at IS NULL) AS class_count,
                (SELECT COUNT(*) FROM students st WHERE st.school_id = s.id AND st.deleted_at IS NULL) AS student_count,
                (SELECT COUNT(*) FROM users u WHERE u.school_id = s.id AND u.role IN (\'admin\',\'teacher\') AND u.deleted_at IS NULL) AS staff_count')
            ->where('s.deleted_at', null)
            ->orderBy('s.name');

        Access::scopeSchool($q, $user, 's.id');

        return $q->get()->getResultArray();
    }

    /**
     * Buat atau perbarui cabang (khusus Direktris / owner).
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     */
    public function saveBranch(array $user, array $input, ?string $id = null): string
    {
        if ($user['role'] !== 'owner') {
            throw new AccessDenied('Hanya direktris yang dapat menambah atau mengubah cabang.');
        }

        $code    = strtoupper(trim((string) ($input['code'] ?? '')));
        $name    = trim((string) ($input['name'] ?? ''));
        $address = trim((string) ($input['address'] ?? ''));
        $phone   = trim((string) ($input['phone'] ?? ''));
        $payRef  = trim((string) ($input['payment_account_ref'] ?? ''));
        $tz      = in_array($input['timezone'] ?? '', ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'], true)
            ? (string) $input['timezone']
            : 'Asia/Jakarta';

        $errors = [];
        if (preg_match('/^[A-Z0-9]{2,10}$/', $code) !== 1) {
            $errors['code'] = 'Kode cabang harus 2–10 huruf/angka (contoh: KBT, BSD).';
        }
        if ($name === '' || mb_strlen($name) > 150) {
            $errors['name'] = 'Nama cabang wajib diisi.';
        }

        $db  = db_connect();
        $dup = $db->table('schools')->select('id')->where('code', $code);
        if ($id !== null) {
            $dup->where('id !=', $id);
        }
        if ($dup->get()->getRow('id') !== null) {
            $errors['code'] = 'Kode cabang sudah digunakan.';
        }
        if ($errors !== []) {
            throw new DomainError('Periksa kembali data cabang.', $errors);
        }

        $data = [
            'code'                => $code,
            'name'                => $name,
            'address'             => $address !== '' ? mb_substr($address, 0, 255) : null,
            'phone'               => $phone !== '' ? mb_substr($phone, 0, 30) : null,
            'payment_account_ref' => $payRef !== '' ? mb_substr($payRef, 0, 100) : null,
            'timezone'            => $tz,
            'updated_at'          => now_utc(),
        ];

        if ($id === null) {
            $id = Uuid::v7();
            $db->table('schools')->insert($data + ['id' => $id, 'created_at' => now_utc()]);
            audit('branch.create', 'school', $id, ['code' => $code], $id);
        } else {
            $db->table('schools')->where('id', $id)->update($data);
            audit('branch.update', 'school', $id, ['code' => $code], $id);
        }

        Access::forget();

        return $id;
    }

    /**
     * Soft-delete cabang (khusus Direktris / owner). Data historis tetap terjaga di database.
     *
     * @param array<string, mixed> $user
     */
    public function deleteBranch(array $user, string $id): void
    {
        if ($user['role'] !== 'owner') {
            throw new AccessDenied('Hanya direktris yang dapat menghapus cabang.');
        }

        $db  = db_connect();
        $row = $db->table('schools')
            ->where('id', $id)
            ->where('deleted_at', null)
            ->get()->getRowArray();

        if ($row === null) {
            throw new DomainError('Cabang tidak ditemukan atau sudah dihapus.');
        }

        $activeCount = (int) $db->table('schools')->where('deleted_at', null)->countAllResults();
        if ($activeCount <= 1) {
            throw new DomainError('Minimal harus ada 1 cabang aktif di yayasan.');
        }

        $now = now_utc();
        $db->table('schools')->where('id', $id)->update([
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);

        audit('branch.delete', 'school', $id, ['code' => $row['code'], 'name' => $row['name']], $id);
        Access::forget();
    }

    /**
     * Daftar cabang yang telah di-soft-delete (khusus Direktris / owner).
     *
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    public function listDeletedBranches(array $user): array
    {
        if ($user['role'] !== 'owner') {
            return [];
        }

        return db_connect()->table('schools')
            ->where('deleted_at IS NOT NULL', null, false)
            ->orderBy('deleted_at', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Pulihkan cabang yang pernah di-soft-delete (khusus Direktris / owner).
     *
     * @param array<string, mixed> $user
     */
    public function restoreBranch(array $user, string $id): void
    {
        if ($user['role'] !== 'owner') {
            throw new AccessDenied('Hanya direktris yang dapat memulihkan cabang.');
        }

        $db  = db_connect();
        $row = $db->table('schools')
            ->where('id', $id)
            ->where('deleted_at IS NOT NULL', null, false)
            ->get()->getRowArray();

        if ($row === null) {
            throw new DomainError('Cabang terhapus tidak ditemukan.');
        }

        $db->table('schools')->where('id', $id)->update([
            'deleted_at' => null,
            'updated_at' => now_utc(),
        ]);

        audit('branch.restore', 'school', $id, ['code' => $row['code'], 'name' => $row['name']], $id);
        Access::forget();
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    public function listClasses(array $user, ?string $schoolId = null): array
    {
        $db = db_connect();
        $q  = $db->table('classes c')
            ->select('c.*, sc.name AS school_name, sc.code AS school_code,
                (SELECT COUNT(*) FROM enrollments e JOIN students st ON st.id = e.student_id
                 WHERE e.class_id = c.id AND e.ends_on IS NULL AND st.deleted_at IS NULL) AS student_count')
            ->join('schools sc', 'sc.id = c.school_id')
            ->where('c.deleted_at', null)
            ->where('sc.deleted_at', null)
            ->orderBy('sc.name')->orderBy('c.name');

        Access::scopeSchool($q, $user, 'c.school_id', $schoolId);
        $classIds = Access::classIds($user);
        if ($classIds !== null) {
            if ($classIds === []) {
                return [];
            }
            $q->whereIn('c.id', $classIds);
        }

        $classes = $q->get()->getResultArray();
        if ($classes === []) {
            return [];
        }

        $teachers = [];
        foreach ($db->table('class_teachers ct')
            ->select('ct.class_id, u.id, u.full_name')
            ->join('users u', 'u.id = ct.user_id')
            ->whereIn('ct.class_id', array_column($classes, 'id'))
            ->where('u.deleted_at', null)
            ->get()->getResultArray() as $t) {
            $teachers[$t['class_id']][] = ['id' => $t['id'], 'name' => $t['full_name']];
        }

        foreach ($classes as &$c) {
            $c['student_count'] = (int) $c['student_count'];
            $c['teachers']      = $teachers[$c['id']] ?? [];
        }
        unset($c);

        return $classes;
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     */
    public function saveClass(array $user, array $input, ?string $id = null): string
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin atau direktris yang dapat mengelola kelas.');
        }

        $schoolId = $user['role'] === 'owner'
            ? (string) ($input['school_id'] ?? '')
            : (string) $user['school_id'];
        Access::assertSchool($user, $schoolId);

        $name       = trim((string) ($input['name'] ?? ''));
        $year       = trim((string) ($input['academic_year'] ?? '2026/2027'));
        $teacherIds = array_values(array_unique(array_filter((array) ($input['teacher_ids'] ?? []), 'is_string')));

        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainError('Nama kelas wajib diisi.', ['name' => 'Nama kelas wajib diisi.']);
        }
        if (preg_match('/^\d{4}\/\d{4}$/', $year) !== 1) {
            throw new DomainError('Tahun ajaran gunakan format 2026/2027.', ['academic_year' => 'Format 2026/2027.']);
        }

        $db = db_connect();
        $db->transException(true)->transStart();

        if ($id === null) {
            $id = Uuid::v7();
            $db->table('classes')->insert([
                'id'            => $id,
                'school_id'     => $schoolId,
                'name'          => $name,
                'academic_year' => $year,
                'created_at'    => now_utc(),
            ]);
        } else {
            Access::assertClass($user, $id);
            $db->table('classes')->where('id', $id)->update([
                'name'          => $name,
                'academic_year' => $year,
                'updated_at'    => now_utc(),
            ]);
            $db->table('class_teachers')->where('class_id', $id)->delete();
        }

        if ($teacherIds !== []) {
            $validTeachers = array_column(
                $db->table('users')->select('id')
                    ->where('school_id', $schoolId)->where('role', 'teacher')
                    ->where('deleted_at', null)->whereIn('id', $teacherIds)
                    ->get()->getResultArray(),
                'id'
            );
            foreach ($validTeachers as $tid) {
                $db->table('class_teachers')->insert(['class_id' => $id, 'user_id' => $tid]);
            }
        }

        $db->transComplete();
        Access::forget();
        audit('class.save', 'class', $id, [], $schoolId);

        return $id;
    }

    /**
     * @param array<string, mixed> $user
     * @param array{school_id?:?string, class_id?:?string, q?:?string} $filter
     *
     * @return list<array<string, mixed>>
     */
    public function listStudents(array $user, array $filter = []): array
    {
        $db = db_connect();
        $q  = $db->table('students s')
            ->select('s.id, s.school_id, s.full_name, s.nickname, s.gender, s.birth_date, s.photo_consent,
                      sc.name AS school_name, sc.code AS school_code,
                      c.id AS class_id, c.name AS class_name')
            ->join('schools sc', 'sc.id = s.school_id')
            ->join('enrollments e', 'e.student_id = s.id AND e.ends_on IS NULL', 'left')
            ->join('classes c', 'c.id = e.class_id', 'left')
            ->where('s.deleted_at', null)
            ->orderBy('s.full_name');

        Access::scopeSchool($q, $user, 's.school_id', $filter['school_id'] ?? null);
        Access::scopeStudents($q, $user, 's.id');

        if (! empty($filter['class_id'])) {
            Access::assertClass($user, $filter['class_id']);
            $q->where('e.class_id', $filter['class_id']);
        }
        if (! empty($filter['q'])) {
            $term = trim((string) $filter['q']);
            $q->groupStart()->like('s.full_name', $term)->orLike('s.nickname', $term)->groupEnd();
        }

        $students = $q->get()->getResultArray();
        if ($students === []) {
            return [];
        }

        $guardians = [];
        foreach ($db->table('guardianships g')
            ->select('g.student_id, g.relation, g.is_billing_contact, u.id AS user_id, u.full_name, u.phone')
            ->join('users u', 'u.id = g.user_id')
            ->whereIn('g.student_id', array_column($students, 'id'))
            ->where('u.deleted_at', null)
            ->get()->getResultArray() as $g) {
            $guardians[$g['student_id']][] = $g;
        }

        foreach ($students as &$s) {
            $s['photo_consent'] = (int) $s['photo_consent'] === 1;
            $s['guardians']     = $guardians[$s['id']] ?? [];
        }
        unset($s);

        return $students;
    }

    /**
     * Detail siswa beserta catatan kesehatan terdekripsi (hanya bagi peran berwenang).
     *
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function getStudent(array $user, string $studentId): array
    {
        Access::assertStudent($user, $studentId);
        $db  = db_connect();
        $row = $db->table('students s')
            ->select('s.*, sc.name AS school_name, sc.code AS school_code, c.id AS class_id, c.name AS class_name')
            ->join('schools sc', 'sc.id = s.school_id')
            ->join('enrollments e', 'e.student_id = s.id AND e.ends_on IS NULL', 'left')
            ->join('classes c', 'c.id = e.class_id', 'left')
            ->where('s.id', $studentId)->where('s.deleted_at', null)
            ->get()->getRowArray();

        if ($row === null) {
            throw new DomainError('Data siswa tidak ditemukan.');
        }

        $row['photo_consent'] = (int) $row['photo_consent'] === 1;
        $row['health_notes']  = $this->decryptNotes($row['notes_encrypted']);
        unset($row['notes_encrypted']);

        $row['guardians'] = $db->table('guardianships g')
            ->select('g.relation, g.is_billing_contact, u.id AS user_id, u.full_name, u.phone, u.email')
            ->join('users u', 'u.id = g.user_id')
            ->where('g.student_id', $studentId)->where('u.deleted_at', null)
            ->get()->getResultArray();

        return $row;
    }

    /**
     * Tambah atau ubah siswa + penempatan kelas + relasi wali.
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     */
    public function saveStudent(array $user, array $input, ?string $id = null): string
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin atau direktris yang dapat mengelola data siswa.');
        }

        $db       = db_connect();
        $schoolId = $user['role'] === 'owner'
            ? (string) ($input['school_id'] ?? '')
            : (string) $user['school_id'];
        if ($id !== null) {
            $existing = $db->table('students')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
            if ($existing === null) {
                throw new DomainError('Siswa tidak ditemukan.');
            }
            $schoolId = $existing['school_id'];
        }
        Access::assertSchool($user, $schoolId);

        $fullName  = trim((string) ($input['full_name'] ?? ''));
        $nickname  = trim((string) ($input['nickname'] ?? ''));
        $gender    = in_array($input['gender'] ?? '', ['L', 'P'], true) ? (string) $input['gender'] : null;
        $birthDate = trim((string) ($input['birth_date'] ?? ''));
        $consent   = ! empty($input['photo_consent']) ? 1 : 0;
        $notes     = trim((string) ($input['health_notes'] ?? ''));
        $classId   = trim((string) ($input['class_id'] ?? ''));

        if ($fullName === '' || mb_strlen($fullName) > 150) {
            throw new DomainError('Nama lengkap anak wajib diisi.', ['full_name' => 'Wajib diisi.']);
        }
        if ($birthDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate) !== 1) {
            throw new DomainError('Tanggal lahir tidak valid.', ['birth_date' => 'Format YYYY-MM-DD.']);
        }
        if ($classId !== '') {
            $classSchool = $db->table('classes')->select('school_id')->where('id', $classId)->where('deleted_at', null)->get()->getRow('school_id');
            if ($classSchool !== $schoolId) {
                throw new DomainError('Kelas yang dipilih bukan milik cabang ini.');
            }
        }

        $payload = [
            'full_name'     => $fullName,
            'nickname'      => $nickname !== '' ? mb_substr($nickname, 0, 50) : null,
            'gender'        => $gender,
            'birth_date'    => $birthDate !== '' ? $birthDate : null,
            'photo_consent' => $consent,
            'updated_at'    => now_utc(),
        ];
        if (array_key_exists('health_notes', $input)) {
            $payload['notes_encrypted'] = $notes !== '' ? Services::encrypter()->encrypt($notes) : null;
        }

        $db->transException(true)->transStart();
        if ($id === null) {
            $id = Uuid::v7();
            $db->table('students')->insert($payload + [
                'id'         => $id,
                'school_id'  => $schoolId,
                'created_at' => now_utc(),
            ]);
        } else {
            $db->table('students')->where('id', $id)->update($payload);
        }

        if ($classId !== '') {
            $activeClass = $db->table('enrollments')->select('id, class_id')
                ->where('student_id', $id)->where('ends_on', null)->get()->getRowArray();
            if ($activeClass === null || $activeClass['class_id'] !== $classId) {
                if ($activeClass !== null) {
                    $db->table('enrollments')->where('id', $activeClass['id'])->update(['ends_on' => today_local()]);
                }
                $db->table('enrollments')->insert([
                    'id'         => Uuid::v7(),
                    'student_id' => $id,
                    'class_id'   => $classId,
                    'starts_on'  => today_local(),
                ]);
            }
        }

        if (! empty($input['guardian_user_id']) && is_string($input['guardian_user_id'])) {
            $gid = $input['guardian_user_id'];
            $rel = trim((string) ($input['guardian_relation'] ?? 'Wali')) ?: 'Wali';
            $gUser = $db->table('users')->select('id')->where('id', $gid)->where('role', 'parent')->where('deleted_at', null)->get()->getRow('id');
            if ($gUser !== null) {
                $db->query(
                    'INSERT INTO guardianships (student_id, user_id, relation, is_billing_contact) VALUES (?, ?, ?, 1)
                     ON DUPLICATE KEY UPDATE relation = VALUES(relation), is_billing_contact = 1',
                    [$id, $gid, mb_substr($rel, 0, 30)]
                );
            }
        }

        $db->transComplete();
        Access::forget();
        audit('student.save', 'student', $id, ['photo_consent' => $consent], $schoolId);

        return $id;
    }

    /**
     * Soft-delete data siswa (data historis absensi, tagihan, & feed tetap terjaga).
     *
     * @param array<string, mixed> $user
     */
    public function deleteStudent(array $user, string $id): void
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin atau direktris yang dapat menghapus data siswa.');
        }

        $db  = db_connect();
        $row = $db->table('students')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($row === null) {
            throw new DomainError('Data siswa tidak ditemukan atau sudah dihapus.');
        }
        Access::assertSchool($user, (string) $row['school_id']);

        $now = now_utc();
        $db->table('students')->where('id', $id)->update([
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);

        audit('student.delete', 'student', $id, ['full_name' => $row['full_name']], (string) $row['school_id']);
        Access::forget();
    }

    /**
     * Daftar siswa yang di-soft-delete sesuai cakupan cabang.
     *
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    public function listDeletedStudents(array $user, ?string $schoolId = null): array
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            return [];
        }

        $q = db_connect()->table('students s')
            ->select('s.id, s.school_id, s.full_name, s.nickname, s.deleted_at, sc.name AS school_name, sc.code AS school_code')
            ->join('schools sc', 'sc.id = s.school_id')
            ->where('s.deleted_at IS NOT NULL', null, false)
            ->orderBy('s.deleted_at', 'DESC')
            ->limit(50);

        Access::scopeSchool($q, $user, 's.school_id', $schoolId);

        return $q->get()->getResultArray();
    }

    /**
     * Pulihkan data siswa yang pernah di-soft-delete.
     *
     * @param array<string, mixed> $user
     */
    public function restoreStudent(array $user, string $id): void
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin atau direktris yang dapat memulihkan data siswa.');
        }

        $db  = db_connect();
        $row = $db->table('students')->where('id', $id)->where('deleted_at IS NOT NULL', null, false)->get()->getRowArray();
        if ($row === null) {
            throw new DomainError('Data siswa terhapus tidak ditemukan.');
        }
        Access::assertSchool($user, (string) $row['school_id']);

        $db->table('students')->where('id', $id)->update([
            'deleted_at' => null,
            'updated_at' => now_utc(),
        ]);

        audit('student.restore', 'student', $id, ['full_name' => $row['full_name']], (string) $row['school_id']);
        Access::forget();
    }

    /**
     * Daftar akun staf atau wali.
     *
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    public function listUsers(array $user, ?string $role = null, ?string $schoolId = null): array
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan melihat daftar akun.');
        }

        $db = db_connect();
        $q  = $db->table('users u')
            ->select('u.id, u.school_id, u.role, u.full_name, u.phone, u.email, u.status, u.last_login_at, sc.name AS school_name, sc.code AS school_code')
            ->join('schools sc', 'sc.id = u.school_id', 'left')
            ->where('u.deleted_at', null)
            ->orderBy('u.role')->orderBy('u.full_name');

        if ($role !== null && in_array($role, ['owner', 'admin', 'teacher', 'parent'], true)) {
            $q->where('u.role', $role);
        }
        if ($user['role'] === 'admin') {
            // Admin cabang melihat staf cabangnya + akun wali (school_id NULL atau cabangnya).
            $q->groupStart()
                ->where('u.school_id', $user['school_id'])
                ->orWhere('u.role', 'parent')
                ->groupEnd();
        } elseif ($schoolId !== null && $schoolId !== '') {
            $q->groupStart()->where('u.school_id', $schoolId)->orWhere('u.role', 'parent')->groupEnd();
        }

        return $q->get()->getResultArray();
    }

    /**
     * Buat akun baru (admin oleh direktris; guru & wali oleh admin/direktris).
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function createUser(array $actor, array $input): string
    {
        if (! in_array($actor['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan menambah pengguna.');
        }

        $role = (string) ($input['role'] ?? '');
        $allowedRoles = $actor['role'] === 'owner' ? ['admin', 'teacher', 'parent'] : ['teacher', 'parent'];
        if (! in_array($role, $allowedRoles, true)) {
            throw new AccessDenied('Peran akun yang dipilih tidak diizinkan.');
        }

        $schoolId = null;
        if (in_array($role, ['admin', 'teacher'], true)) {
            $schoolId = $actor['role'] === 'owner' ? (string) ($input['school_id'] ?? '') : (string) $actor['school_id'];
            Access::assertSchool($actor, $schoolId);
        }

        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email    = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $phone    = AuthService::normalizePhone((string) ($input['phone'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) > 150) {
            $errors['full_name'] = 'Nama lengkap wajib diisi.';
        }
        if ($email === '' && $phone === '') {
            $errors['contact'] = 'Isi email atau nomor HP.';
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Format email tidak valid.';
        }
        if ($phone !== '' && (strlen($phone) < 9 || strlen($phone) > 16)) {
            $errors['phone'] = 'Nomor HP tidak valid.';
        }
        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Kata sandi minimal 8 karakter.';
        }

        $db = db_connect();
        if ($email !== '' && $db->table('users')->select('id')->where('email', $email)->get()->getRow('id') !== null) {
            $errors['email'] = 'Email sudah terdaftar.';
        }
        if ($phone !== '' && $db->table('users')->select('id')->where('phone', $phone)->get()->getRow('id') !== null) {
            $errors['phone'] = 'Nomor HP sudah terdaftar.';
        }
        if ($errors !== []) {
            throw new DomainError('Periksa kembali data akun.', $errors);
        }

        $id = Uuid::v7();
        $db->table('users')->insert([
            'id'            => $id,
            'school_id'     => $schoolId,
            'role'          => $role,
            'full_name'     => $fullName,
            'phone'         => $phone !== '' ? $phone : null,
            'email'         => $email !== '' ? $email : null,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'status'        => 'active',
            'created_at'    => now_utc(),
        ]);

        audit('user.create', 'user', $id, ['role' => $role], $schoolId);

        return $id;
    }

    /**
     * Aktifkan / nonaktifkan akun pengguna (dan cabut token API bila dinonaktifkan).
     *
     * @param array<string, mixed> $actor
     */
    public function toggleUserStatus(array $actor, string $targetId): string
    {
        if (! in_array($actor['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan mengubah status akun.');
        }
        if ($actor['id'] === $targetId) {
            throw new DomainError('Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $db     = db_connect();
        $target = $db->table('users')->where('id', $targetId)->where('deleted_at', null)->get()->getRowArray();
        if ($target === null) {
            throw new DomainError('Akun tidak ditemukan.');
        }
        if ($target['role'] === 'owner') {
            throw new AccessDenied('Akun direktris tidak dapat dinonaktifkan dari menu ini.');
        }
        if ($actor['role'] === 'admin') {
            if ($target['role'] === 'admin' || ($target['school_id'] !== null && $target['school_id'] !== $actor['school_id'])) {
                throw new AccessDenied('Anda hanya dapat mengelola akun guru/wali di cabang Anda.');
            }
        }

        $next = $target['status'] === 'active' ? 'inactive' : 'active';
        $db->table('users')->where('id', $targetId)->update(['status' => $next, 'updated_at' => now_utc()]);
        if ($next === 'inactive') {
            $db->table('api_tokens')->where('user_id', $targetId)->where('revoked_at', null)->update(['revoked_at' => now_utc()]);
        }
        audit('user.status_' . $next, 'user', $targetId, ['role' => $target['role']], $target['school_id']);

        return $next;
    }

    /**
     * Perbarui data akun staf atau wali (kata sandi opsional).
     *
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function updateUser(array $actor, string $targetId, array $input): void
    {
        if (! in_array($actor['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan mengubah data akun.');
        }

        $db     = db_connect();
        $target = $db->table('users')->where('id', $targetId)->where('deleted_at', null)->get()->getRowArray();
        if ($target === null) {
            throw new DomainError('Akun tidak ditemukan.');
        }
        if ($target['role'] === 'owner' && $actor['id'] !== $targetId) {
            throw new AccessDenied('Akun direktris tidak dapat diubah dari menu ini.');
        }
        if ($actor['role'] === 'admin') {
            if ($target['role'] === 'admin' || ($target['school_id'] !== null && $target['school_id'] !== $actor['school_id'])) {
                throw new AccessDenied('Anda hanya dapat mengelola akun guru/wali di cabang Anda.');
            }
        }

        $role = (string) ($target['role']);
        if ($target['role'] !== 'owner' && $actor['id'] !== $targetId && ! empty($input['role'])) {
            $requestedRole = (string) $input['role'];
            $allowedRoles  = $actor['role'] === 'owner' ? ['admin', 'teacher', 'parent'] : ['teacher', 'parent'];
            if (! in_array($requestedRole, $allowedRoles, true)) {
                throw new AccessDenied('Peran akun yang dipilih tidak diizinkan.');
            }
            $role = $requestedRole;
        }

        $schoolId = $target['school_id'];
        if (in_array($role, ['admin', 'teacher'], true)) {
            $schoolId = $actor['role'] === 'owner'
                ? (string) ($input['school_id'] ?? $target['school_id'] ?? '')
                : (string) $actor['school_id'];
            Access::assertSchool($actor, $schoolId);
        } elseif ($role === 'parent') {
            $schoolId = null;
        }

        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email    = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $phone    = AuthService::normalizePhone((string) ($input['phone'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) > 150) {
            $errors['full_name'] = 'Nama lengkap wajib diisi.';
        }
        if ($email === '' && $phone === '') {
            $errors['contact'] = 'Isi email atau nomor HP.';
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Format email tidak valid.';
        }
        if ($phone !== '' && (strlen($phone) < 9 || strlen($phone) > 16)) {
            $errors['phone'] = 'Nomor HP tidak valid.';
        }
        if ($password !== '' && mb_strlen($password) < 8) {
            $errors['password'] = 'Kata sandi baru minimal 8 karakter.';
        }

        if ($email !== '' && $db->table('users')->select('id')->where('email', $email)->where('id !=', $targetId)->get()->getRow('id') !== null) {
            $errors['email'] = 'Email sudah digunakan akun lain.';
        }
        if ($phone !== '' && $db->table('users')->select('id')->where('phone', $phone)->where('id !=', $targetId)->get()->getRow('id') !== null) {
            $errors['phone'] = 'Nomor HP sudah digunakan akun lain.';
        }
        if ($errors !== []) {
            throw new DomainError('Periksa kembali data akun.', $errors);
        }

        $data = [
            'role'       => $role,
            'school_id'  => $schoolId,
            'full_name'  => $fullName,
            'email'      => $email !== '' ? $email : null,
            'phone'      => $phone !== '' ? $phone : null,
            'updated_at' => now_utc(),
        ];
        if ($password !== '') {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $db->table('users')->where('id', $targetId)->update($data);
        audit('user.update', 'user', $targetId, ['role' => $role], $schoolId);
        Access::forget();
    }

    /**
     * Soft-delete akun pengguna, nonaktifkan status, serta cabut token API & perangkat FCM.
     *
     * @param array<string, mixed> $actor
     */
    public function deleteUser(array $actor, string $targetId): void
    {
        if (! in_array($actor['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan menghapus akun.');
        }
        if ($actor['id'] === $targetId) {
            throw new DomainError('Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $db     = db_connect();
        $target = $db->table('users')->where('id', $targetId)->where('deleted_at', null)->get()->getRowArray();
        if ($target === null) {
            throw new DomainError('Akun tidak ditemukan atau sudah dihapus.');
        }
        if ($target['role'] === 'owner') {
            throw new AccessDenied('Akun direktris tidak dapat dihapus.');
        }
        if ($actor['role'] === 'admin') {
            if ($target['role'] === 'admin' || ($target['school_id'] !== null && $target['school_id'] !== $actor['school_id'])) {
                throw new AccessDenied('Anda hanya dapat menghapus akun guru/wali di cabang Anda.');
            }
        }

        $now = now_utc();
        $db->table('users')->where('id', $targetId)->update([
            'status'     => 'inactive',
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
        $db->table('api_tokens')->where('user_id', $targetId)->where('revoked_at', null)->update(['revoked_at' => $now]);
        $db->table('devices')->where('user_id', $targetId)->delete();

        audit('user.delete', 'user', $targetId, ['role' => $target['role'], 'full_name' => $target['full_name']], $target['school_id']);
        Access::forget();
    }

    /**
     * Daftar akun yang di-soft-delete sesuai cakupan RBAC.
     *
     * @param array<string, mixed> $actor
     *
     * @return list<array<string, mixed>>
     */
    public function listDeletedUsers(array $actor): array
    {
        if (! in_array($actor['role'], ['admin', 'owner'], true)) {
            return [];
        }

        $q = db_connect()->table('users u')
            ->select('u.id, u.school_id, u.role, u.full_name, u.phone, u.email, u.deleted_at, sc.name AS school_name')
            ->join('schools sc', 'sc.id = u.school_id', 'left')
            ->where('u.deleted_at IS NOT NULL', null, false)
            ->orderBy('u.deleted_at', 'DESC')
            ->limit(50);

        if ($actor['role'] === 'admin') {
            $q->where('u.role !=', 'admin')
              ->where('u.role !=', 'owner')
              ->groupStart()
                ->where('u.school_id', $actor['school_id'])
                ->orWhere('u.role', 'parent')
              ->groupEnd();
        }

        return $q->get()->getResultArray();
    }

    /**
     * Pulihkan akun yang pernah di-soft-delete.
     *
     * @param array<string, mixed> $actor
     */
    public function restoreUser(array $actor, string $targetId): void
    {
        if (! in_array($actor['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan memulihkan akun.');
        }

        $db     = db_connect();
        $target = $db->table('users')->where('id', $targetId)->where('deleted_at IS NOT NULL', null, false)->get()->getRowArray();
        if ($target === null) {
            throw new DomainError('Akun terhapus tidak ditemukan.');
        }
        if ($actor['role'] === 'admin') {
            if ($target['role'] === 'admin' || $target['role'] === 'owner' || ($target['school_id'] !== null && $target['school_id'] !== $actor['school_id'])) {
                throw new AccessDenied('Anda hanya dapat memulihkan akun guru/wali di cabang Anda.');
            }
        }

        $db->table('users')->where('id', $targetId)->update([
            'deleted_at' => null,
            'status'     => 'active',
            'updated_at' => now_utc(),
        ]);
        audit('user.restore', 'user', $targetId, ['role' => $target['role'], 'full_name' => $target['full_name']], $target['school_id']);
        Access::forget();
    }

    private function decryptNotes(mixed $cipher): ?string
    {
        if (! is_string($cipher) || $cipher === '') {
            return null;
        }

        try {
            return Services::encrypter()->decrypt($cipher);
        } catch (\Throwable) {
            return null;
        }
    }
}
