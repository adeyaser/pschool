<?php

namespace App\Controllers\Api\V1;

use App\Libraries\Auth;
use App\Services\FeedService;
use App\Services\InvoiceService;
use App\Services\NotificationService;
use App\Services\PrivacyService;
use CodeIgniter\HTTP\ResponseInterface;

class FeedBillingApiController extends ApiController
{
    public function feed(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $filter = [
                'cursor'     => $this->request->getGet('cursor') ?: null,
                'class_id'   => $this->request->getGet('class_id') ?: null,
                'student_id' => $this->request->getGet('student_id') ?: null,
                'school_id'  => $this->request->getGet('school_id') ?: null,
            ];
            $res = (new FeedService())->list(Auth::require(), $filter);

            return $this->ok($res['items'], 200, ['next_cursor' => $res['next_cursor']]);
        });
    }

    public function createPost(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $all     = $this->request->getFiles();
            $files   = array_values((array) ($all['media'] ?? []));
            $posters = (array) ($all['posters'] ?? []);
            $postId  = (new FeedService())->create(Auth::require(), $this->request->getPost(), $files, $posters);

            return $this->ok(['id' => $postId], 201);
        });
    }

    public function showPost(string $id): ResponseInterface
    {
        return $this->handle(fn () => $this->ok((new FeedService())->getForEdit(Auth::require(), $id)));
    }

    public function updatePost(string $id): ResponseInterface
    {
        return $this->handle(function () use ($id): ResponseInterface {
            $all     = $this->request->getFiles();
            $files   = array_values((array) ($all['media'] ?? []));
            $posters = (array) ($all['posters'] ?? []);
            (new FeedService())->update(Auth::require(), $id, $this->body(), $files, $posters);

            return $this->ok(['id' => $id, 'updated' => true]);
        });
    }

    public function deletePost(string $id): ResponseInterface
    {
        return $this->handle(function () use ($id): ResponseInterface {
            (new FeedService())->delete(Auth::require(), $id);

            return $this->ok(['deleted' => true]);
        });
    }

    public function invoices(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $filter = [
                'school_id'  => $this->request->getGet('school_id') ?: null,
                'status'     => $this->request->getGet('status') ?: null,
                'student_id' => $this->request->getGet('student_id') ?: null,
                'class_id'   => $this->request->getGet('class_id') ?: null,
                'q'          => $this->request->getGet('q') ?: null,
            ];

            return $this->ok((new InvoiceService())->list(Auth::require(), $filter));
        });
    }

    public function createInvoices(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $in   = $this->body();
            $idem = $this->request->getHeaderLine('Idempotency-Key');
            if ($idem !== '' && empty($in['idempotency_key'])) {
                $in['idempotency_key'] = $idem;
            }
            $res = (new InvoiceService())->createBatch(Auth::require(), $in);

            return $this->ok($res, 201);
        });
    }

    public function invoiceDetail(string $id): ResponseInterface
    {
        return $this->handle(fn () => $this->ok((new InvoiceService())->detail(Auth::require(), $id)));
    }

    public function checkout(string $id): ResponseInterface
    {
        return $this->handle(function () use ($id): ResponseInterface {
            $in = $this->body();

            return $this->ok((new InvoiceService())->initiateCheckout(Auth::require(), $id, (string) ($in['method'] ?? 'qris')));
        });
    }

    public function verifyManual(string $id): ResponseInterface
    {
        return $this->handle(function () use ($id): ResponseInterface {
            $payId = (new InvoiceService())->recordManualPayment(Auth::require(), $id, $this->body());

            return $this->ok(['payment_id' => $payId]);
        });
    }

    public function notifications(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $res = (new NotificationService())->list(Auth::id(), $this->request->getGet('cursor') ?: null);

            return $this->ok($res['items'], 200, ['next_cursor' => $res['next_cursor']]);
        });
    }

    public function markNotificationsRead(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $in = $this->body();
            $id = isset($in['id']) && is_string($in['id']) && $in['id'] !== '' ? $in['id'] : null;
            (new NotificationService())->markRead(Auth::id(), $id);

            return $this->ok(['marked' => true]);
        });
    }

    public function registerDevice(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $in       = $this->body();
            $token    = trim((string) ($in['fcm_token'] ?? ''));
            $platform = in_array($in['platform'] ?? '', ['android', 'ios', 'web'], true) ? (string) $in['platform'] : 'android';
            if (strlen($token) < 20) {
                return $this->failApi('validation_error', 'fcm_token wajib diisi.', 422);
            }
            (new NotificationService())->registerDevice(Auth::id(), $token, $platform);

            return $this->ok(['registered' => true]);
        });
    }

    public function unregisterDevice(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $in    = $this->body();
            $token = trim((string) ($in['fcm_token'] ?? ''));
            if ($token !== '') {
                (new NotificationService())->unregisterDevice(Auth::id(), $token);
            }

            return $this->ok(['unregistered' => true]);
        });
    }

    public function updatePhotoConsent(string $studentId): ResponseInterface
    {
        return $this->handle(function () use ($studentId): ResponseInterface {
            $in = $this->body();
            (new PrivacyService())->updatePhotoConsent(Auth::require(), $studentId, ! empty($in['photo_consent']));

            return $this->ok(['student_id' => $studentId, 'photo_consent' => ! empty($in['photo_consent'])]);
        });
    }

    public function requestDeletion(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $in = $this->body();
            $id = (new PrivacyService())->requestDeletion(
                Auth::require(),
                (string) ($in['student_id'] ?? ''),
                (string) ($in['reason'] ?? '')
            );

            return $this->ok(['id' => $id, 'status' => 'received'], 201);
        });
    }

    public function preferences(): ResponseInterface
    {
        return $this->handle(fn () => $this->ok((new NotificationService())->getPreferences(Auth::id())));
    }

    public function savePreferences(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            (new NotificationService())->savePreferences(Auth::id(), $this->body());

            return $this->ok((new NotificationService())->getPreferences(Auth::id()));
        });
    }

    public function milestones(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $filter = [
                'school_id'  => $this->request->getGet('school_id') ?: null,
                'student_id' => $this->request->getGet('student_id') ?: null,
                'domain'     => $this->request->getGet('domain') ?: null,
            ];

            return $this->ok((new \App\Services\MilestoneService())->list(Auth::require(), $filter));
        });
    }

    public function createMilestone(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $id = (new \App\Services\MilestoneService())->create(Auth::require(), $this->body());

            return $this->ok(['id' => $id], 201);
        });
    }

    public function deleteMilestone(string $id): ResponseInterface
    {
        return $this->handle(function () use ($id): ResponseInterface {
            (new \App\Services\MilestoneService())->delete(Auth::require(), $id);

            return $this->ok(['deleted' => true]);
        });
    }

    public function threads(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $schoolId = $this->request->getGet('school_id') ?: null;

            return $this->ok((new \App\Services\MessageService())->listThreads(Auth::require(), is_string($schoolId) ? $schoolId : null));
        });
    }

    public function showThread(string $id): ResponseInterface
    {
        return $this->handle(fn () => $this->ok((new \App\Services\MessageService())->getThread(Auth::require(), $id)));
    }

    public function startThread(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $id = (new \App\Services\MessageService())->startThread(Auth::require(), $this->body());

            return $this->ok(['id' => $id], 201);
        });
    }

    public function replyThread(string $id): ResponseInterface
    {
        return $this->handle(function () use ($id): ResponseInterface {
            $in    = $this->body();
            $msgId = (new \App\Services\MessageService())->reply(Auth::require(), $id, (string) ($in['body'] ?? ''));

            return $this->ok(['id' => $msgId], 201);
        });
    }

    public function reportSummary(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $schoolId = $this->request->getGet('school_id') ?: null;
            $from     = (string) ($this->request->getGet('from') ?: substr(today_local(), 0, 7) . '-01');
            $to       = (string) ($this->request->getGet('to') ?: today_local());

            return $this->ok((new \App\Services\ReportService())->summary(Auth::require(), is_string($schoolId) ? $schoolId : null, $from, $to));
        });
    }
}
