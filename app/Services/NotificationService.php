<?php

namespace App\Services;

use App\Libraries\FcmClient;
use App\Libraries\Uuid;
use Config\Pschool;
use Throwable;

/**
 * Notifikasi dalam aplikasi (tabel notifications) + push FCM ke semua perangkat pengguna.
 */
final class NotificationService
{
    /**
     * @param list<string>         $userIds
     * @param array<string, mixed> $payload data tambahan untuk klien (tanpa data pribadi)
     */
    public function notify(array $userIds, string $type, string $title, string $body, ?string $link = null, array $payload = []): void
    {
        $userIds = array_values(array_unique(array_filter($userIds)));
        if ($userIds === []) {
            return;
        }

        $cfg     = config(Pschool::class);
        $enabled = $cfg->fcmEnabled();
        $cat     = self::categoryOf($type);
        $optedIn = $this->filterPushOptIn($userIds, $cat);

        $rows = [];
        foreach ($userIds as $uid) {
            $allowPush = $enabled && in_array($uid, $optedIn, true);
            $rows[]    = [
                'id'          => Uuid::v7(),
                'user_id'     => $uid,
                'type'        => $type,
                'title'       => mb_substr($title, 0, 150),
                'body'        => mb_substr($body, 0, 500),
                'link'        => $link,
                'payload'     => $payload === [] ? null : json_encode($payload),
                'push_status' => $allowPush ? 'pending' : 'skipped',
                'created_at'  => now_utc(),
            ];
        }
        db_connect()->table('notifications')->insertBatch($rows);

        if ($enabled && $cfg->fcmPushMode === 'sync') {
            $pendingRows = array_values(array_filter($rows, static fn ($r) => $r['push_status'] === 'pending'));
            $this->dispatch($pendingRows);
        }
    }

    /** Dipanggil `php spark push:send` untuk mode antrean. */
    public function dispatchPending(int $limit = 200): int
    {
        $rows = db_connect()->table('notifications')
            ->where('push_status', 'pending')
            ->orderBy('created_at')->limit($limit)
            ->get()->getResultArray();
        $this->dispatch($rows);

        return count($rows);
    }

    /** @param list<array<string, mixed>> $rows */
    private function dispatch(array $rows): void
    {
        if ($rows === []) {
            return;
        }
        $db      = db_connect();
        $fcm     = new FcmClient();
        $devices = [];
        foreach ($db->table('devices')->whereIn('user_id', array_column($rows, 'user_id'))->get()->getResultArray() as $d) {
            $devices[$d['user_id']][] = $d;
        }

        foreach ($rows as $row) {
            $sent = false;
            foreach ($devices[$row['user_id']] ?? [] as $device) {
                try {
                    $result = $fcm->send($device['fcm_token'], $row['title'], $row['body'], [
                        'notification_id' => $row['id'],
                        'type'            => $row['type'],
                    ], $row['link']);
                } catch (Throwable $e) {
                    log_message('error', 'FCM exception: {msg}', ['msg' => $e->getMessage()]);
                    $result = FcmClient::RESULT_ERROR;
                }

                if ($result === FcmClient::RESULT_OK) {
                    $sent = true;
                } elseif ($result === FcmClient::RESULT_INVALID) {
                    $db->table('devices')->where('id', $device['id'])->delete();
                }
            }
            $status = isset($devices[$row['user_id']]) ? ($sent ? 'sent' : 'failed') : 'skipped';
            $db->table('notifications')->where('id', $row['id'])->update(['push_status' => $status]);
        }
    }

    public function registerDevice(string $userId, string $token, string $platform): void
    {
        $db   = db_connect();
        $hash = hash('sha256', $token);
        $row  = $db->table('devices')->where('token_hash', $hash)->get()->getRowArray();

        // Satu token = satu perangkat; bila perangkat dipakai akun lain, pindahkan kepemilikan.
        if ($row !== null) {
            $db->table('devices')->where('id', $row['id'])->update([
                'user_id'      => $userId,
                'platform'     => $platform,
                'last_seen_at' => now_utc(),
            ]);

            return;
        }

        $db->table('devices')->insert([
            'id'           => Uuid::v7(),
            'user_id'      => $userId,
            'fcm_token'    => $token,
            'token_hash'   => $hash,
            'platform'     => $platform,
            'last_seen_at' => now_utc(),
            'created_at'   => now_utc(),
        ]);
    }

    public function unregisterDevice(string $userId, string $token): void
    {
        db_connect()->table('devices')->where('user_id', $userId)->where('token_hash', hash('sha256', $token))->delete();
    }

    /** @return array{items: list<array<string, mixed>>, next_cursor: ?string} */
    public function list(string $userId, ?string $cursor = null, int $limit = 20): array
    {
        $q = db_connect()->table('notifications')
            ->select('id, type, title, body, link, read_at, created_at')
            ->where('user_id', $userId)->orderBy('id', 'DESC')->limit($limit + 1);
        if ($cursor !== null && Uuid::isValid($cursor)) {
            $q->where('id <', $cursor);
        }
        $items = $q->get()->getResultArray();
        $next  = null;
        if (count($items) > $limit) {
            array_pop($items);
            $next = end($items)['id'];
        }

        return ['items' => $items, 'next_cursor' => $next];
    }

    public function unreadCount(string $userId): int
    {
        return db_connect()->table('notifications')->where('user_id', $userId)->where('read_at', null)->countAllResults();
    }

    public function markRead(string $userId, ?string $id = null): void
    {
        $q = db_connect()->table('notifications')->where('user_id', $userId)->where('read_at', null);
        if ($id !== null) {
            $q->where('id', $id);
        }
        $q->update(['read_at' => now_utc()]);
    }

    /** @return array{attendance:bool, feed:bool, billing:bool, messages:bool} */
    public function getPreferences(string $userId): array
    {
        $row = db_connect()->table('notification_preferences')->where('user_id', $userId)->get()->getRowArray();

        return [
            'attendance' => $row === null || (int) $row['attendance'] === 1,
            'feed'       => $row === null || (int) $row['feed'] === 1,
            'billing'    => $row === null || (int) $row['billing'] === 1,
            'messages'   => $row === null || (int) $row['messages'] === 1,
        ];
    }

    /** @param array<string, mixed> $input */
    public function savePreferences(string $userId, array $input): void
    {
        $data = [
            'attendance' => ! empty($input['attendance']) ? 1 : 0,
            'feed'       => ! empty($input['feed']) ? 1 : 0,
            'billing'    => ! empty($input['billing']) ? 1 : 0,
            'messages'   => ! empty($input['messages']) ? 1 : 0,
            'updated_at' => now_utc(),
        ];
        db_connect()->query(
            'INSERT INTO notification_preferences (user_id, attendance, feed, billing, messages, updated_at)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE attendance = VALUES(attendance), feed = VALUES(feed),
             billing = VALUES(billing), messages = VALUES(messages), updated_at = VALUES(updated_at)',
            [$userId, $data['attendance'], $data['feed'], $data['billing'], $data['messages'], $data['updated_at']]
        );
    }

    /**
     * @param list<string> $userIds
     *
     * @return list<string>
     */
    private function filterPushOptIn(array $userIds, ?string $category): array
    {
        if ($category === null || $userIds === []) {
            return $userIds;
        }
        $optedOut = array_column(
            db_connect()->table('notification_preferences')->select('user_id')
                ->whereIn('user_id', $userIds)->where($category, 0)
                ->get()->getResultArray(),
            'user_id'
        );

        return array_values(array_diff($userIds, $optedOut));
    }

    private static function categoryOf(string $type): ?string
    {
        return match (true) {
            str_starts_with($type, 'attendance'), str_starts_with($type, 'leave') => 'attendance',
            $type === 'post' || $type === 'milestone'                             => 'feed',
            str_starts_with($type, 'invoice'), str_starts_with($type, 'payment')  => 'billing',
            $type === 'message'                                                   => 'messages',
            default                                                               => null,
        };
    }

    /** @return list<string> user id wali dari siswa */
    public static function guardiansOf(string $studentId): array
    {
        return array_column(
            db_connect()->table('guardianships g')->select('g.user_id')
                ->join('users u', 'u.id = g.user_id')
                ->where('g.student_id', $studentId)->where('u.deleted_at', null)->where('u.status', 'active')
                ->get()->getResultArray(),
            'user_id'
        );
    }

    /** @return list<string> */
    public static function teachersOfStudent(string $studentId): array
    {
        return array_column(
            db_connect()->table('enrollments e')->distinct()->select('ct.user_id')
                ->join('class_teachers ct', 'ct.class_id = e.class_id')
                ->where('e.student_id', $studentId)->where('e.ends_on', null)
                ->get()->getResultArray(),
            'user_id'
        );
    }

    /** @return list<string> */
    public static function adminsOf(string $schoolId): array
    {
        return array_column(
            db_connect()->table('users')->select('id')
                ->where('school_id', $schoolId)->where('role', 'admin')
                ->where('status', 'active')->where('deleted_at', null)
                ->get()->getResultArray(),
            'id'
        );
    }
}
