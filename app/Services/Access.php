<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use CodeIgniter\Database\BaseBuilder;

/**
 * Isolasi data per cabang & per relasi (pengganti RLS PostgreSQL di database.md).
 *
 * Aturan:
 *  - owner (Direktris): semua cabang.
 *  - admin: hanya cabang miliknya (users.school_id).
 *  - teacher: hanya kelas yang ia ampu (class_teachers) dan siswa yang terdaftar aktif di kelas itu.
 *  - parent (Wali): hanya anak yang terhubung lewat guardianships, lintas cabang.
 *
 * Setiap service WAJIB memanggil salah satu metode di sini sebelum membaca/menulis data tenant.
 */
final class Access
{
    /** @var array<string, list<string>> memo per request */
    private static array $memo = [];

    /**
     * @param array<string, mixed> $user
     *
     * @return list<string>|null null = semua cabang
     */
    public static function schoolIds(array $user): ?array
    {
        return match ($user['role']) {
            'owner'  => null,
            'admin', 'teacher' => [(string) $user['school_id']],
            'parent' => self::memo('ps:' . $user['id'], static fn () => array_column(
                db_connect()->table('students s')->distinct()->select('s.school_id')
                    ->join('guardianships g', 'g.student_id = s.id')
                    ->where('g.user_id', $user['id'])->where('s.deleted_at', null)
                    ->get()->getResultArray(),
                'school_id'
            )),
            default => [],
        };
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return list<string>|null null = semua kelas di cabang yang terjangkau schoolIds()
     */
    public static function classIds(array $user): ?array
    {
        return match ($user['role']) {
            'owner', 'admin' => null,
            'teacher' => self::memo('tc:' . $user['id'], static fn () => array_column(
                db_connect()->table('class_teachers ct')->select('ct.class_id')
                    ->join('classes c', 'c.id = ct.class_id')
                    ->where('ct.user_id', $user['id'])->where('c.deleted_at', null)
                    ->get()->getResultArray(),
                'class_id'
            )),
            'parent' => self::memo('pc:' . $user['id'], static fn () => array_column(
                db_connect()->table('enrollments e')->distinct()->select('e.class_id')
                    ->join('guardianships g', 'g.student_id = e.student_id')
                    ->where('g.user_id', $user['id'])->where('e.ends_on', null)
                    ->get()->getResultArray(),
                'class_id'
            )),
            default => [],
        };
    }

    /**
     * Siswa yang boleh diakses. null = semua siswa dalam schoolIds().
     *
     * @param array<string, mixed> $user
     *
     * @return list<string>|null
     */
    public static function studentIds(array $user): ?array
    {
        return match ($user['role']) {
            'owner', 'admin' => null,
            'teacher' => self::memo('ts:' . $user['id'], static function () use ($user) {
                $classIds = self::classIds($user);
                if ($classIds === []) {
                    return [];
                }

                return array_column(
                    db_connect()->table('enrollments')->distinct()->select('student_id')
                        ->whereIn('class_id', $classIds)->where('ends_on', null)
                        ->get()->getResultArray(),
                    'student_id'
                );
            }),
            'parent' => self::memo('pst:' . $user['id'], static fn () => array_column(
                db_connect()->table('guardianships g')->select('g.student_id')
                    ->join('students s', 's.id = g.student_id')
                    ->where('g.user_id', $user['id'])->where('s.deleted_at', null)
                    ->get()->getResultArray(),
                'student_id'
            )),
            default => [],
        };
    }

    /** @param array<string, mixed> $user */
    public static function canSchool(array $user, ?string $schoolId): bool
    {
        if ($schoolId === null) {
            return false;
        }
        $ids = self::schoolIds($user);

        return $ids === null || in_array($schoolId, $ids, true);
    }

    /** @param array<string, mixed> $user */
    public static function canStudent(array $user, string $studentId): bool
    {
        $schoolId = db_connect()->table('students')->select('school_id')
            ->where('id', $studentId)->where('deleted_at', null)->get()->getRow('school_id');
        if ($schoolId === null || ! self::canSchool($user, $schoolId)) {
            return false;
        }
        $ids = self::studentIds($user);

        return $ids === null || in_array($studentId, $ids, true);
    }

    /** @param array<string, mixed> $user */
    public static function canClass(array $user, string $classId): bool
    {
        $schoolId = db_connect()->table('classes')->select('school_id')
            ->where('id', $classId)->where('deleted_at', null)->get()->getRow('school_id');
        if ($schoolId === null || ! self::canSchool($user, $schoolId)) {
            return false;
        }
        $ids = self::classIds($user);

        return $ids === null || in_array($classId, $ids, true);
    }

    /** @param array<string, mixed> $user */
    public static function assertStudent(array $user, string $studentId): void
    {
        if (! self::canStudent($user, $studentId)) {
            throw new AccessDenied('Anda tidak memiliki akses ke data siswa ini.');
        }
    }

    /** @param array<string, mixed> $user */
    public static function assertClass(array $user, string $classId): void
    {
        if (! self::canClass($user, $classId)) {
            throw new AccessDenied('Anda tidak memiliki akses ke kelas ini.');
        }
    }

    /** @param array<string, mixed> $user */
    public static function assertSchool(array $user, ?string $schoolId): void
    {
        if (! self::canSchool($user, $schoolId)) {
            throw new AccessDenied('Anda tidak memiliki akses ke cabang ini.');
        }
    }

    /**
     * Terapkan filter cabang ke query. $only (opsional) mempersempit ke satu cabang
     * (dipakai direktris saat memilih cabang di dasbor).
     *
     * @param array<string, mixed> $user
     */
    public static function scopeSchool(BaseBuilder $builder, array $user, string $column, ?string $only = null): BaseBuilder
    {
        $ids = self::schoolIds($user);
        if ($only !== null && $only !== '') {
            self::assertSchool($user, $only);
            $ids = [$only];
        }
        if ($ids === null) {
            return $builder;
        }

        return $ids === [] ? $builder->where('1 = 0', null, false) : $builder->whereIn($column, $ids);
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function scopeStudents(BaseBuilder $builder, array $user, string $column): BaseBuilder
    {
        $ids = self::studentIds($user);
        if ($ids === null) {
            return $builder;
        }

        return $ids === [] ? $builder->where('1 = 0', null, false) : $builder->whereIn($column, $ids);
    }

    public static function forget(): void
    {
        self::$memo = [];
    }

    /** @return list<string> */
    private static function memo(string $key, callable $fn): array
    {
        return self::$memo[$key] ??= array_values($fn());
    }
}
