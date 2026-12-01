<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Pschool;
use Throwable;

/**
 * Feed aktivitas (PRD F4, US-2): buat, tampilkan, edit/update, dan hapus posting
 * dengan isolasi ketat per cabang/kelas/wali serta penegakan `photo_consent`.
 */
final class FeedService
{
    /**
     * @param array<string, mixed> $user
     * @param array{cursor?:?string, class_id?:?string, student_id?:?string, school_id?:?string} $filter
     *
     * @return array{items: list<array<string, mixed>>, next_cursor: ?string}
     */
    public function list(array $user, array $filter = [], ?int $limit = null): array
    {
        $limit ??= config(Pschool::class)->feedPageSize;
        $db = db_connect();
        $q  = $db->table('posts p')
            ->select('p.id, p.school_id, p.class_id, p.author_id, p.body, p.visibility, p.view_count, p.created_at, p.updated_at,
                      u.full_name AS author_name, u.role AS author_role, c.name AS class_name, sc.name AS school_name')
            ->join('users u', 'u.id = p.author_id')
            ->join('classes c', 'c.id = p.class_id', 'left')
            ->join('schools sc', 'sc.id = p.school_id')
            ->where('p.deleted_at', null)
            ->orderBy('p.id', 'DESC')
            ->limit($limit + 1);

        if (! empty($filter['cursor']) && Uuid::isValid($filter['cursor'])) {
            $q->where('p.id <', $filter['cursor']);
        }

        Access::scopeSchool($q, $user, 'p.school_id', $filter['school_id'] ?? null);

        if (! empty($filter['student_id'])) {
            Access::assertStudent($user, $filter['student_id']);
            $this->scopeToStudents($q, [$filter['student_id']]);
        } elseif ($user['role'] === 'parent') {
            $this->scopeToStudents($q, Access::studentIds($user) ?? []);
        } elseif ($user['role'] === 'teacher') {
            $classIds = Access::classIds($user) ?? [];
            $q->groupStart()
                ->where('p.class_id', null)
                ->orWhere('p.author_id', $user['id']);
            if ($classIds !== []) {
                $q->orWhereIn('p.class_id', $classIds);
            }
            $q->groupEnd();
        }

        if (! empty($filter['class_id'])) {
            Access::assertClass($user, $filter['class_id']);
            $q->where('p.class_id', $filter['class_id']);
        }

        $posts = $q->get()->getResultArray();
        $next  = null;
        if (count($posts) > $limit) {
            array_pop($posts);
            $next = end($posts)['id'];
        }

        return ['items' => $this->hydrate($user, $posts), 'next_cursor' => $next];
    }

    /**
     * Ambil satu posting untuk diedit oleh penulisnya, admin cabang, atau direktris.
     *
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function getForEdit(array $user, string $postId): array
    {
        $db  = db_connect();
        $row = $db->table('posts p')
            ->select('p.id, p.school_id, p.class_id, p.author_id, p.body, p.visibility, p.created_at, p.updated_at,
                      u.full_name AS author_name, u.role AS author_role, c.name AS class_name, sc.name AS school_name')
            ->join('users u', 'u.id = p.author_id')
            ->join('classes c', 'c.id = p.class_id', 'left')
            ->join('schools sc', 'sc.id = p.school_id')
            ->where('p.id', $postId)
            ->where('p.deleted_at', null)
            ->get()->getRowArray();

        if ($row === null) {
            throw new DomainError('Posting tidak ditemukan.');
        }

        Access::assertSchool($user, $row['school_id']);
        if ($row['author_id'] !== $user['id'] && ! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Anda tidak memiliki izin mengubah posting ini.');
        }

        $hydrated = $this->hydrate($user, [$row])[0];
        $hydrated['school_id']   = $row['school_id'];
        $hydrated['class_id']    = $row['class_id'];
        $hydrated['student_ids'] = array_column($hydrated['tagged'], 'id');

        return $hydrated;
    }

    /**
     * Ambil detail satu posting aktivitas (mematuhi isolasi cabang/kelas/wali),
     * menambah `view_count` saat dibuka, dan menyertakan daftar komentarnya.
     *
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function getDetail(array $user, string $postId, bool $incrementView = true): array
    {
        if (! Uuid::isValid($postId)) {
            throw new DomainError('Posting aktivitas tidak ditemukan.');
        }

        $db = db_connect();
        $q  = $db->table('posts p')
            ->select('p.id, p.school_id, p.class_id, p.author_id, p.body, p.visibility, p.view_count, p.created_at, p.updated_at,
                      u.full_name AS author_name, u.role AS author_role, c.name AS class_name, sc.name AS school_name')
            ->join('users u', 'u.id = p.author_id')
            ->join('classes c', 'c.id = p.class_id', 'left')
            ->join('schools sc', 'sc.id = p.school_id')
            ->where('p.id', $postId)
            ->where('p.deleted_at', null);

        Access::scopeSchool($q, $user, 'p.school_id', null);
        if ($user['role'] === 'parent') {
            $this->scopeToStudents($q, Access::studentIds($user) ?? []);
        } elseif ($user['role'] === 'teacher') {
            $classIds = Access::classIds($user) ?? [];
            $q->groupStart()
                ->where('p.class_id', null)
                ->orWhere('p.author_id', $user['id']);
            if ($classIds !== []) {
                $q->orWhereIn('p.class_id', $classIds);
            }
            $q->groupEnd();
        }

        $row = $q->get()->getRowArray();
        if ($row === null) {
            throw new DomainError('Posting aktivitas tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if ($incrementView) {
            $db->query('UPDATE posts SET view_count = view_count + 1 WHERE id = ?', [$postId]);
            $row['view_count'] = ((int) ($row['view_count'] ?? 0)) + 1;
        }

        $post              = $this->hydrate($user, [$row])[0];
        $post['school_id'] = $row['school_id'];

        $comments = $db->table('post_comments pc')
            ->select('pc.id, pc.post_id, pc.author_id, pc.body, pc.created_at, u.full_name AS author_name, u.role AS author_role')
            ->join('users u', 'u.id = pc.author_id')
            ->where('pc.post_id', $postId)
            ->where('pc.deleted_at', null)
            ->orderBy('pc.created_at', 'ASC')
            ->get()->getResultArray();

        $commentIds      = array_column($comments, 'id');
        $cLikeCounts     = [];
        $cLikedByMe      = [];
        if ($commentIds !== []) {
            foreach ($db->table('post_comment_likes')
                ->select('comment_id, COUNT(*) AS cnt')
                ->whereIn('comment_id', $commentIds)
                ->groupBy('comment_id')
                ->get()->getResultArray() as $cl) {
                $cLikeCounts[$cl['comment_id']] = (int) $cl['cnt'];
            }
            foreach ($db->table('post_comment_likes')
                ->select('comment_id')
                ->whereIn('comment_id', $commentIds)
                ->where('user_id', $user['id'])
                ->get()->getResultArray() as $clm) {
                $cLikedByMe[$clm['comment_id']] = true;
            }
        }

        foreach ($comments as &$c) {
            $c['can_delete']  = $c['author_id'] === $user['id'] || in_array($user['role'], ['admin', 'owner'], true);
            $c['like_count']  = $cLikeCounts[$c['id']] ?? 0;
            $c['liked_by_me'] = isset($cLikedByMe[$c['id']]);
        }
        unset($c);

        $post['comments']      = $comments;
        $post['comment_count'] = count($comments);

        return $post;
    }

    /**
     * Tambahkan komentar pada posting aktivitas yang berhak dilihat pengguna.
     *
     * @param array<string, mixed> $user
     */
    public function addComment(array $user, string $postId, string $body): string
    {
        $post = $this->getDetail($user, $postId, false);
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 1500) {
            throw new DomainError('Komentar wajib diisi (maks. 1.500 karakter).');
        }

        $id = Uuid::v7();
        db_connect()->table('post_comments')->insert([
            'id'         => $id,
            'post_id'    => $postId,
            'school_id'  => $post['school_id'],
            'author_id'  => $user['id'],
            'body'       => $body,
            'created_at' => now_utc(),
        ]);

        audit('post.comment', 'post', $postId, ['comment_id' => $id], (string) $post['school_id']);

        return $id;
    }

    /**
     * Hapus komentar (penulis sendiri, admin cabang, atau direktris).
     *
     * @param array<string, mixed> $user
     */
    public function deleteComment(array $user, string $postId, string $commentId): void
    {
        $post = $this->getDetail($user, $postId, false);
        $db   = db_connect();
        $row  = $db->table('post_comments')
            ->where('id', $commentId)
            ->where('post_id', $postId)
            ->where('deleted_at', null)
            ->get()->getRowArray();

        if ($row === null) {
            throw new DomainError('Komentar tidak ditemukan.');
        }
        if ($row['author_id'] !== $user['id'] && ! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Anda tidak memiliki izin menghapus komentar ini.');
        }

        $db->table('post_comments')->where('id', $commentId)->update(['deleted_at' => now_utc()]);
        audit('post.comment_delete', 'post', $postId, ['comment_id' => $commentId], (string) $post['school_id']);
    }

    /**
     * Toggle reaksi Love / Like pada posting aktivitas (mematuhi isolasi akses posting).
     *
     * @param array<string, mixed> $user
     *
     * @return array{liked:bool, like_count:int}
     */
    public function toggleLike(array $user, string $postId): array
    {
        $post   = $this->getDetail($user, $postId, false);
        $db     = db_connect();
        $exists = $db->table('post_likes')
            ->where('post_id', $postId)
            ->where('user_id', $user['id'])
            ->countAllResults() > 0;

        if ($exists) {
            $db->table('post_likes')->where('post_id', $postId)->where('user_id', $user['id'])->delete();
            $liked = false;
        } else {
            $db->query(
                'INSERT IGNORE INTO post_likes (post_id, user_id, created_at) VALUES (?, ?, ?)',
                [$postId, $user['id'], now_utc()]
            );
            $liked = true;

            // Kirim notifikasi dalam aplikasi + push FCM ke pemosting jika bukan menyukai posting sendiri
            $authorId = (string) ($post['author']['id'] ?? '');
            if ($authorId !== '' && $authorId !== (string) $user['id']) {
                try {
                    (new NotificationService())->notify(
                        [$authorId],
                        'feed.like',
                        'Aktivitas Disukai',
                        ($user['full_name'] ?: 'Seseorang') . ' menyukai postingan aktivitas Anda.',
                        site_url('feed/' . $postId),
                        ['post_id' => $postId]
                    );
                } catch (Throwable) {
                    // Jangan gagalkan aksi like bila push notification gagal
                }
            }
        }

        $count = (int) $db->table('post_likes')->where('post_id', $postId)->countAllResults();

        return ['liked' => $liked, 'like_count' => $count];
    }

    /**
     * Daftar pengguna yang menyukai (Love/Like) sebuah posting aktivitas.
     *
     * @param array<string, mixed> $user
     *
     * @return list<array{id:string, name:string, initials:string, role_label:string, time_ago:string}>
     */
    public function listLikes(array $user, string $postId): array
    {
        $this->getDetail($user, $postId, false);
        $rows = db_connect()->table('post_likes pl')
            ->select('u.id, u.full_name, u.role, pl.created_at')
            ->join('users u', 'u.id = pl.user_id')
            ->where('pl.post_id', $postId)
            ->where('u.deleted_at', null)
            ->orderBy('pl.created_at', 'DESC')
            ->limit(100)
            ->get()->getResultArray();

        $roleMap = [
            'owner'   => 'Direktris',
            'admin'   => 'Admin',
            'teacher' => 'Guru',
            'parent'  => 'Wali',
        ];

        $out = [];
        foreach ($rows as $r) {
            $name  = (string) ($r['full_name'] ?: 'Pengguna');
            $out[] = [
                'id'         => (string) $r['id'],
                'name'       => $name,
                'initials'   => initials($name),
                'role_label' => $roleMap[$r['role']] ?? ucfirst((string) $r['role']),
                'time_ago'   => relative_time((string) $r['created_at']),
            ];
        }

        return $out;
    }

    /**
     * Toggle reaksi Love / Like pada komentar tertentu.
     *
     * @param array<string, mixed> $user
     *
     * @return array{liked:bool, like_count:int}
     */
    public function toggleCommentLike(array $user, string $postId, string $commentId): array
    {
        $this->getDetail($user, $postId, false);
        $db      = db_connect();
        $comment = $db->table('post_comments')
            ->select('id, author_id')
            ->where('id', $commentId)
            ->where('post_id', $postId)
            ->where('deleted_at', null)
            ->get()->getRowArray();

        if ($comment === null) {
            throw new DomainError('Komentar tidak ditemukan.');
        }

        $exists = $db->table('post_comment_likes')
            ->where('comment_id', $commentId)
            ->where('user_id', $user['id'])
            ->countAllResults() > 0;

        if ($exists) {
            $db->table('post_comment_likes')->where('comment_id', $commentId)->where('user_id', $user['id'])->delete();
            $liked = false;
        } else {
            $db->query(
                'INSERT IGNORE INTO post_comment_likes (comment_id, user_id, created_at) VALUES (?, ?, ?)',
                [$commentId, $user['id'], now_utc()]
            );
            $liked = true;

            $authorId = (string) ($comment['author_id'] ?? '');
            if ($authorId !== '' && $authorId !== (string) $user['id']) {
                try {
                    (new NotificationService())->notify(
                        [$authorId],
                        'feed.comment_like',
                        'Komentar Disukai',
                        ($user['full_name'] ?: 'Seseorang') . ' menyukai komentar Anda.',
                        site_url('feed/' . $postId . '#comments'),
                        ['post_id' => $postId, 'comment_id' => $commentId]
                    );
                } catch (Throwable) {
                }
            }
        }

        $count = (int) $db->table('post_comment_likes')->where('comment_id', $commentId)->countAllResults();

        return ['liked' => $liked, 'like_count' => $count];
    }

    /**
     * Daftar pengguna yang menyukai komentar tertentu.
     *
     * @param array<string, mixed> $user
     *
     * @return list<array{id:string, name:string, initials:string, role_label:string, time_ago:string}>
     */
    public function listCommentLikes(array $user, string $postId, string $commentId): array
    {
        $this->getDetail($user, $postId, false);
        $rows = db_connect()->table('post_comment_likes pcl')
            ->select('u.id, u.full_name, u.role, pcl.created_at')
            ->join('users u', 'u.id = pcl.user_id')
            ->where('pcl.comment_id', $commentId)
            ->where('u.deleted_at', null)
            ->orderBy('pcl.created_at', 'DESC')
            ->limit(100)
            ->get()->getResultArray();

        $roleMap = ['owner' => 'Direktris', 'admin' => 'Admin', 'teacher' => 'Guru', 'parent' => 'Wali'];
        $out     = [];
        foreach ($rows as $r) {
            $name  = (string) ($r['full_name'] ?: 'Pengguna');
            $out[] = [
                'id'         => (string) $r['id'],
                'name'       => $name,
                'initials'   => initials($name),
                'role_label' => $roleMap[$r['role']] ?? ucfirst((string) $r['role']),
                'time_ago'   => relative_time((string) $r['created_at']),
            ];
        }

        return $out;
    }

    /**
     * @param list<string> $studentIds
     */
    private function scopeToStudents(BaseBuilder $q, array $studentIds): void
    {
        if ($studentIds === []) {
            $q->where('1 = 0', null, false);

            return;
        }
        $db        = db_connect();
        $classIds  = array_column($db->table('enrollments')->distinct()->select('class_id')
            ->whereIn('student_id', $studentIds)->where('ends_on', null)->get()->getResultArray(), 'class_id');
        $schoolIds = array_column($db->table('students')->distinct()->select('school_id')
            ->whereIn('id', $studentIds)->get()->getResultArray(), 'school_id');

        $q->groupStart()
            ->whereIn('p.id', static fn (BaseBuilder $b) => $b->select('post_id')->from('post_students')->whereIn('student_id', $studentIds))
            ->orGroupStart()->where('p.class_id', null)->whereIn('p.school_id', $schoolIds)->groupEnd();
        if ($classIds !== []) {
            $q->orGroupStart()->whereIn('p.class_id', $classIds)->where('p.visibility', 'class')->groupEnd();
        }
        $q->groupEnd();
    }

    /**
     * @param array<string, mixed>       $user
     * @param list<array<string, mixed>> $posts
     *
     * @return list<array<string, mixed>>
     */
    private function hydrate(array $user, array $posts): array
    {
        if ($posts === []) {
            return [];
        }
        $db    = db_connect();
        $ids   = array_column($posts, 'id');
        $media = [];
        $tags  = [];
        $svc   = new MediaService();

        foreach ($db->table('post_media')->whereIn('post_id', $ids)->orderBy('position')->get()->getResultArray() as $m) {
            $kind = match (true) {
                str_starts_with($m['mime_type'], 'video/') => 'video',
                $m['mime_type'] === 'application/pdf'      => 'document',
                default                                    => 'image',
            };
            $media[$m['post_id']][] = [
                'id'          => $m['id'],
                'type'        => $kind,
                'mime_type'   => $m['mime_type'],
                'size_kb'     => (int) ceil(((int) $m['size_bytes']) / 1024),
                'url'         => $svc->signedUrl($m['storage_key']),
                'thumb_url'   => $svc->signedUrl($m['thumb_key']),
                'width'       => $m['width'] !== null ? (int) $m['width'] : null,
                'height'      => $m['height'] !== null ? (int) $m['height'] : null,
                'duration_ms' => $m['duration_ms'] !== null ? (int) $m['duration_ms'] : null,
            ];
        }

        // Wali hanya melihat nama anaknya sendiri di daftar tag (privasi anak lain).
        $visible = $user['role'] === 'parent' ? (Access::studentIds($user) ?? []) : null;
        foreach ($db->table('post_students ps')->select('ps.post_id, s.id, s.full_name, s.nickname')
            ->join('students s', 's.id = ps.student_id')->whereIn('ps.post_id', $ids)->get()->getResultArray() as $t) {
            $tags[$t['post_id']]['count'] = ($tags[$t['post_id']]['count'] ?? 0) + 1;
            if ($visible === null || in_array($t['id'], $visible, true)) {
                $tags[$t['post_id']]['names'][] = ['id' => $t['id'], 'name' => $t['nickname'] ?: $t['full_name']];
            }
        }

        $commentCounts = [];
        foreach ($db->table('post_comments')
            ->select('post_id, COUNT(*) AS cnt')
            ->whereIn('post_id', $ids)
            ->where('deleted_at', null)
            ->groupBy('post_id')
            ->get()->getResultArray() as $cc) {
            $commentCounts[$cc['post_id']] = (int) $cc['cnt'];
        }

        $likeCounts = [];
        foreach ($db->table('post_likes')
            ->select('post_id, COUNT(*) AS cnt')
            ->whereIn('post_id', $ids)
            ->groupBy('post_id')
            ->get()->getResultArray() as $lc) {
            $likeCounts[$lc['post_id']] = (int) $lc['cnt'];
        }

        $likedMap = [];
        foreach ($db->table('post_likes')
            ->select('post_id')
            ->whereIn('post_id', $ids)
            ->where('user_id', $user['id'])
            ->get()->getResultArray() as $lm) {
            $likedMap[$lm['post_id']] = true;
        }

        $out = [];
        foreach ($posts as $p) {
            $tagged    = $tags[$p['id']]['names'] ?? [];
            $count     = $tags[$p['id']]['count'] ?? 0;
            $canManage = $p['author_id'] === $user['id'] || in_array($user['role'], ['admin', 'owner'], true);

            $out[] = [
                'id'            => $p['id'],
                'body'          => $p['body'],
                'visibility'    => $p['visibility'],
                'view_count'    => (int) ($p['view_count'] ?? 0),
                'comment_count' => $commentCounts[$p['id']] ?? 0,
                'like_count'    => $likeCounts[$p['id']] ?? 0,
                'liked_by_me'   => isset($likedMap[$p['id']]),
                'created_at'    => $p['created_at'],
                'updated_at'    => $p['updated_at'] ?? null,
                'author'        => ['id' => $p['author_id'], 'name' => $p['author_name'], 'role' => $p['author_role']],
                'class'         => $p['class_id'] !== null ? ['id' => $p['class_id'], 'name' => $p['class_name']] : null,
                'school_name'   => $p['school_name'],
                'audience'      => $this->audienceLabel($p, $tagged, $count, $user['role'] === 'parent'),
                'tagged'        => $tagged,
                'media'         => $media[$p['id']] ?? [],
                'can_edit'      => $canManage,
                'can_delete'    => $canManage,
            ];
        }

        return $out;
    }

    /** @param array<string, mixed> $p @param list<array{name:string}> $tagged */
    private function audienceLabel(array $p, array $tagged, int $count, bool $forParent): string
    {
        if ($p['class_id'] === null) {
            return 'Semua wali ' . $p['school_name'];
        }
        if ($p['visibility'] === 'class') {
            return 'Wali kelas ' . $p['class_name'];
        }
        $names = array_column($tagged, 'name');
        if ($forParent || $names === []) {
            return 'Hanya wali anak yang ditandai';
        }
        $shown = implode(' & ', array_slice($names, 0, 2));

        return 'Hanya wali ' . $shown . ($count > 2 ? ' +' . ($count - 2) : '');
    }

    /**
     * @param array<string, mixed>     $user
     * @param array<string, mixed>     $input body, class_id, school_id?, visibility, student_ids[], meta[i][duration_ms|width|height]
     * @param list<UploadedFile>       $files
     * @param array<int, UploadedFile> $posters poster video, indeks sama dengan $files
     */
    public function create(array $user, array $input, array $files, array $posters = []): string
    {
        if (! in_array($user['role'], ['teacher', 'admin', 'owner'], true)) {
            throw new AccessDenied('Hanya guru, admin, atau direktris yang dapat membuat posting.');
        }
        $cfg        = config(Pschool::class);
        $db         = db_connect();
        $body       = trim((string) ($input['body'] ?? ''));
        $classId    = ($input['class_id'] ?? '') !== '' ? (string) $input['class_id'] : null;
        $visibility = ($input['visibility'] ?? 'class') === 'tagged_only' ? 'tagged_only' : 'class';
        $studentIds = array_values(array_unique(array_filter((array) ($input['student_ids'] ?? []), 'is_string')));
        $files      = array_values(array_filter($files, static fn ($f) => $f instanceof UploadedFile && $f->getError() !== UPLOAD_ERR_NO_FILE));

        if ($classId === null) {
            if (! in_array($user['role'], ['admin', 'owner'], true)) {
                throw new AccessDenied('Pengumuman cabang hanya dapat dibuat admin atau direktris.');
            }
            $schoolId = $user['role'] === 'owner'
                ? (string) ($input['school_id'] ?? '')
                : (string) $user['school_id'];
            if ($schoolId === '' && $user['role'] === 'owner') {
                $schoolId = (string) $db->table('schools')->select('id')->where('deleted_at', null)->orderBy('name')->limit(1)->get()->getRow('id');
            }
            Access::assertSchool($user, $schoolId);
            $visibility = 'class';
            $studentIds = [];
        } else {
            Access::assertClass($user, $classId);
            $schoolId = (string) $db->table('classes')->select('school_id')->where('id', $classId)->get()->getRow('school_id');
        }

        if ($body === '' && $files === []) {
            throw new DomainError('Tulis keterangan atau tambahkan foto/video/dokumen.');
        }
        if (mb_strlen($body) > 5000) {
            throw new DomainError('Keterangan maksimal 5.000 karakter.');
        }
        if (count($files) > $cfg->maxFilesPerPost) {
            throw new DomainError("Maksimal {$cfg->maxFilesPerPost} file per posting.");
        }
        if ($visibility === 'tagged_only' && $studentIds === []) {
            throw new DomainError('Pilih minimal satu anak untuk posting khusus.');
        }

        $this->validateTaggedStudents($classId, $studentIds, $files !== []);

        $media  = new MediaService();
        $stored = [];

        try {
            $stored = $this->storeUploadedFiles($files, $posters, (array) ($input['meta'] ?? []), $schoolId);

            $postId = Uuid::v7();
            $db->transException(true)->transStart();
            $db->table('posts')->insert([
                'id'         => $postId,
                'school_id'  => $schoolId,
                'class_id'   => $classId,
                'author_id'  => $user['id'],
                'body'       => $body === '' ? null : $body,
                'visibility' => $visibility,
                'created_at' => now_utc(),
            ]);
            foreach ($studentIds as $sid) {
                $db->table('post_students')->insert(['post_id' => $postId, 'student_id' => $sid]);
            }
            foreach ($stored as $pos => $m) {
                $db->table('post_media')->insert($m + ['id' => Uuid::v7(), 'post_id' => $postId, 'position' => $pos]);
            }
            $db->transComplete();
        } catch (Throwable $e) {
            foreach ($stored as $m) {
                $media->delete($m['storage_key']);
                $media->delete($m['thumb_key']);
            }

            throw $e;
        }

        $this->notifyAudience($postId, $schoolId, $classId, $visibility, $studentIds, $user['full_name'], $body, false);
        audit('post.create', 'post', $postId, ['media' => count($stored)], $schoolId);

        return $postId;
    }

    /**
     * Perbarui posting aktivitas yang sudah ada (teks, kelas/visibilitas, tag siswa, hapus media lama, & tambah media baru).
     *
     * @param array<string, mixed>     $user
     * @param array<string, mixed>     $input body, class_id, visibility, student_ids[], remove_media_ids[], meta[]
     * @param list<UploadedFile>       $files
     * @param array<int, UploadedFile> $posters
     */
    public function update(array $user, string $postId, array $input, array $files = [], array $posters = []): void
    {
        $db   = db_connect();
        $post = $db->table('posts')->where('id', $postId)->where('deleted_at', null)->get()->getRowArray();
        if ($post === null) {
            throw new DomainError('Posting tidak ditemukan.');
        }

        Access::assertSchool($user, $post['school_id']);
        if ($post['author_id'] !== $user['id'] && ! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Anda tidak memiliki izin mengubah posting ini.');
        }

        $cfg        = config(Pschool::class);
        $schoolId   = (string) $post['school_id'];
        $body       = trim((string) ($input['body'] ?? ''));
        $classId    = ($input['class_id'] ?? '') !== '' ? (string) $input['class_id'] : null;
        $visibility = ($input['visibility'] ?? 'class') === 'tagged_only' ? 'tagged_only' : 'class';
        $studentIds = array_values(array_unique(array_filter((array) ($input['student_ids'] ?? []), 'is_string')));
        $removeIds  = array_values(array_unique(array_filter((array) ($input['remove_media_ids'] ?? []), 'is_string')));
        $files      = array_values(array_filter($files, static fn ($f) => $f instanceof UploadedFile && $f->getError() !== UPLOAD_ERR_NO_FILE));

        if ($classId === null) {
            if (! in_array($user['role'], ['admin', 'owner'], true) && $post['class_id'] !== null) {
                throw new AccessDenied('Hanya admin atau direktris yang dapat menjadikan posting sebagai pengumuman cabang.');
            }
            $visibility = 'class';
            $studentIds = [];
        } else {
            Access::assertClass($user, $classId);
            $targetSchool = (string) $db->table('classes')->select('school_id')->where('id', $classId)->get()->getRow('school_id');
            if ($targetSchool !== $schoolId) {
                throw new DomainError('Kelas tujuan harus berada pada cabang yang sama.');
            }
        }

        $existingMedia = $db->table('post_media')->where('post_id', $postId)->orderBy('position')->get()->getResultArray();
        $toRemoveRows  = [];
        $keptRows      = [];
        foreach ($existingMedia as $em) {
            if (in_array($em['id'], $removeIds, true)) {
                $toRemoveRows[] = $em;
            } else {
                $keptRows[] = $em;
            }
        }

        $totalMedia = count($keptRows) + count($files);
        if ($body === '' && $totalMedia === 0) {
            throw new DomainError('Tulis keterangan atau sisakan/tambahkan minimal satu media.');
        }
        if (mb_strlen($body) > 5000) {
            throw new DomainError('Keterangan maksimal 5.000 karakter.');
        }
        if ($totalMedia > $cfg->maxFilesPerPost) {
            throw new DomainError("Total media maksimal {$cfg->maxFilesPerPost} file per posting.");
        }
        if ($visibility === 'tagged_only' && $studentIds === []) {
            throw new DomainError('Pilih minimal satu anak untuk posting khusus.');
        }

        $this->validateTaggedStudents($classId, $studentIds, $totalMedia > 0);

        $media  = new MediaService();
        $stored = [];

        try {
            $stored = $this->storeUploadedFiles($files, $posters, (array) ($input['meta'] ?? []), $schoolId);

            $db->transException(true)->transStart();
            $db->table('posts')->where('id', $postId)->update([
                'class_id'   => $classId,
                'body'       => $body === '' ? null : $body,
                'visibility' => $visibility,
                'updated_at' => now_utc(),
            ]);

            $db->table('post_students')->where('post_id', $postId)->delete();
            foreach ($studentIds as $sid) {
                $db->table('post_students')->insert(['post_id' => $postId, 'student_id' => $sid]);
            }

            if ($toRemoveRows !== []) {
                $db->table('post_media')->where('post_id', $postId)->whereIn('id', array_column($toRemoveRows, 'id'))->delete();
            }

            $pos = 0;
            foreach ($keptRows as $kr) {
                $db->table('post_media')->where('id', $kr['id'])->update(['position' => $pos++]);
            }
            foreach ($stored as $m) {
                $db->table('post_media')->insert($m + ['id' => Uuid::v7(), 'post_id' => $postId, 'position' => $pos++]);
            }
            $db->transComplete();
        } catch (Throwable $e) {
            foreach ($stored as $m) {
                $media->delete($m['storage_key']);
                $media->delete($m['thumb_key']);
            }

            throw $e;
        }

        // Hapus file fisik yang ditandai hapus setelah transaksi sukses.
        foreach ($toRemoveRows as $rm) {
            $media->delete($rm['storage_key']);
            $media->delete($rm['thumb_key']);
        }

        $this->notifyAudience($postId, $schoolId, $classId, $visibility, $studentIds, $user['full_name'], $body, true);
        audit('post.update', 'post', $postId, ['added_media' => count($stored), 'removed_media' => count($toRemoveRows)], $schoolId);
    }

    /**
     * @param list<string> $studentIds
     */
    private function validateTaggedStudents(?string $classId, array $studentIds, bool $hasMedia): void
    {
        if ($studentIds === [] || $classId === null) {
            return;
        }
        $rows = db_connect()->table('enrollments e')->select('s.id, s.photo_consent, s.full_name')
            ->join('students s', 's.id = e.student_id')
            ->where('e.class_id', $classId)->where('e.ends_on', null)->whereIn('s.id', $studentIds)
            ->get()->getResultArray();
        if (count($rows) !== count($studentIds)) {
            throw new DomainError('Ada anak yang tidak terdaftar di kelas ini.');
        }
        if ($hasMedia) {
            $blocked = array_filter($rows, static fn ($r) => (int) $r['photo_consent'] !== 1);
            if ($blocked !== []) {
                throw new DomainError('Anak tanpa izin foto tidak boleh ditandai pada posting bermedia: '
                    . implode(', ', array_column($blocked, 'full_name')) . '.');
            }
        }
    }

    /**
     * @param list<UploadedFile>          $files
     * @param array<int, UploadedFile>    $posters
     * @param array<int, mixed>           $metaList
     *
     * @return list<array<string, mixed>>
     */
    private function storeUploadedFiles(array $files, array $posters, array $metaList, string $schoolId): array
    {
        if ($files === []) {
            return [];
        }
        $cfg    = config(Pschool::class);
        $media  = new MediaService();
        $stored = [];

        foreach ($files as $i => $file) {
            $mime = $file->getMimeType();
            $meta = (array) ($metaList[$i] ?? []);
            if (in_array($mime, $cfg->imageMimes, true)) {
                $stored[] = $media->storeImage($file, $schoolId);
            } elseif (in_array($mime, $cfg->videoMimes, true)) {
                $stored[] = $media->storeVideo(
                    $file,
                    $posters[$i] ?? null,
                    $schoolId,
                    isset($meta['duration_ms']) ? (int) $meta['duration_ms'] : null,
                    isset($meta['width']) ? min(65535, (int) $meta['width']) : null,
                    isset($meta['height']) ? min(65535, (int) $meta['height']) : null,
                );
            } elseif (in_array($mime, $cfg->docMimes, true)) {
                $stored[] = $media->storeDocument($file, $schoolId);
            } else {
                throw new DomainError('Format file tidak didukung. Gunakan JPG, PNG, WebP, MP4, WebM, MOV, atau PDF.');
            }
        }

        return $stored;
    }

    /** @param list<string> $studentIds */
    private function notifyAudience(
        string $postId,
        string $schoolId,
        ?string $classId,
        string $visibility,
        array $studentIds,
        string $author,
        string $postBody = '',
        bool $isUpdate = false
    ): void {
        $db = db_connect();
        $className = null;
        if ($classId !== null) {
            $className = $db->table('classes')->select('name')->where('id', $classId)->get()->getRow('name');
            $className = is_string($className) && trim($className) !== '' ? trim($className) : null;
        }

        // Ambil pasangan (wali -> nama anaknya sendiri) agar setiap wali hanya melihat nama anaknya (privasi anak terjaga).
        if ($classId === null) {
            $q = $db->table('guardianships g')
                ->select('g.user_id, s.full_name, s.nickname')
                ->join('students s', 's.id = g.student_id')
                ->where('s.school_id', $schoolId)
                ->where('s.deleted_at', null);
        } elseif ($visibility === 'tagged_only') {
            $q = $db->table('guardianships g')
                ->select('g.user_id, s.full_name, s.nickname')
                ->join('students s', 's.id = g.student_id')
                ->whereIn('g.student_id', $studentIds)
                ->where('s.deleted_at', null);
        } else {
            $q = $db->table('guardianships g')
                ->select('g.user_id, s.full_name, s.nickname')
                ->join('students s', 's.id = g.student_id')
                ->join('enrollments e', 'e.student_id = g.student_id')
                ->where('e.class_id', $classId)
                ->where('e.ends_on', null)
                ->where('s.deleted_at', null);
        }

        $byGuardian = [];
        foreach ($q->get()->getResultArray() as $row) {
            $uid   = (string) $row['user_id'];
            $cName = trim((string) ($row['nickname'] ?: $row['full_name']));
            if ($cName !== '') {
                $byGuardian[$uid][$cName] = true;
            }
        }

        if ($byGuardian === []) {
            return;
        }

        $storyClean   = trim((string) preg_replace('/\s+/', ' ', strip_tags($postBody)));
        $storySnippet = $storyClean !== '' ? mb_strimwidth($storyClean, 0, 160, '...') : '';
        $notifSvc     = new NotificationService();

        foreach ($byGuardian as $uid => $childMap) {
            $childNames = array_keys($childMap);
            $childLabel = implode(' & ', $childNames);

            if ($classId === null) {
                $title = ($isUpdate ? 'Pembaruan Pengumuman' : 'Pengumuman Sekolah') . ($childLabel !== '' ? " · {$childLabel}" : '');
            } else {
                $prefix = $isUpdate ? 'Pembaruan Aktivitas' : 'Aktivitas';
                $title  = $prefix . ($childLabel !== '' ? " {$childLabel}" : ' Anak') . ($className !== null ? " ({$className})" : '');
            }

            if ($storySnippet !== '') {
                $body = "{$author}: {$storySnippet}";
            } else {
                $aksi = $isUpdate ? 'memperbarui' : 'membagikan';
                $body = "{$author} {$aksi} foto/video kegiatan" . ($childLabel !== '' ? " {$childLabel}" : '') . '.';
            }

            $notifSvc->notify([$uid], 'post', $title, $body, 'feed/' . $postId, ['post_id' => $postId]);
        }
    }

    /** @param array<string, mixed> $user */
    public function delete(array $user, string $postId): void
    {
        $db   = db_connect();
        $post = $db->table('posts')->where('id', $postId)->where('deleted_at', null)->get()->getRowArray();
        if ($post === null) {
            throw new DomainError('Posting tidak ditemukan.');
        }
        Access::assertSchool($user, $post['school_id']);
        $isAuthor = $post['author_id'] === $user['id'];
        if (! $isAuthor && ! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Anda tidak dapat menghapus posting ini.');
        }

        $media = new MediaService();
        foreach ($db->table('post_media')->where('post_id', $postId)->get()->getResultArray() as $m) {
            $media->delete($m['storage_key']);
            $media->delete($m['thumb_key']);
        }
        $db->table('post_media')->where('post_id', $postId)->delete();
        $db->table('posts')->where('id', $postId)->update(['deleted_at' => now_utc()]);
        audit('post.delete', 'post', $postId, [], $post['school_id']);
    }
}
