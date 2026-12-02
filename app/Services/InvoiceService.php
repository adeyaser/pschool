<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;

/**
 * Tagihan, pembayaran, webhook atomik, ledger, dan pengingat jatuh tempo (PRD F5, US-3, US-4).
 * Seluruh nominal disimpan dalam BIGINT rupiah tanpa desimal (agen.md & database.md).
 */
final class InvoiceService
{
    /**
     * @param array<string, mixed> $user
     * @param array{school_id?:?string, status?:?string, student_id?:?string, class_id?:?string, q?:?string} $filter
     *
     * @return list<array<string, mixed>>
     */
    public function list(array $user, array $filter = [], int $limit = 100): array
    {
        $db = db_connect();
        $q  = $db->table('invoices i')
            ->select('i.*, st.full_name AS student_name, st.nickname AS student_nickname, sc.name AS school_name, sc.code AS school_code')
            ->join('students st', 'st.id = i.student_id')
            ->join('schools sc', 'sc.id = i.school_id')
            ->orderBy('i.due_date', 'ASC')
            ->orderBy('i.id', 'DESC')
            ->limit($limit);

        Access::scopeSchool($q, $user, 'i.school_id', $filter['school_id'] ?? null);
        Access::scopeStudents($q, $user, 'i.student_id');

        if (! empty($filter['student_id'])) {
            Access::assertStudent($user, $filter['student_id']);
            $q->where('i.student_id', $filter['student_id']);
        }
        if (! empty($filter['class_id'])) {
            Access::assertClass($user, $filter['class_id']);
            $q->join('enrollments e', 'e.student_id = i.student_id AND e.ends_on IS NULL')
                ->where('e.class_id', $filter['class_id']);
        }
        if (! empty($filter['status']) && in_array($filter['status'], ['issued', 'partially_paid', 'paid', 'overdue', 'void'], true)) {
            if ($filter['status'] === 'overdue') {
                $q->groupStart()
                    ->where('i.status', 'overdue')
                    ->orGroupStart()->whereIn('i.status', ['issued', 'partially_paid'])->where('i.due_date <', today_local())->groupEnd()
                    ->groupEnd();
            } else {
                $q->where('i.status', $filter['status']);
            }
        }
        if (! empty($filter['q'])) {
            $term = trim((string) $filter['q']);
            $q->groupStart()
                ->like('i.number', $term)
                ->orLike('i.title', $term)
                ->orLike('st.full_name', $term)
                ->groupEnd();
        }

        $rows  = $q->get()->getResultArray();
        $today = today_local();
        foreach ($rows as &$r) {
            $r['total_amount']     = (int) $r['total_amount'];
            $r['paid_amount']      = (int) $r['paid_amount'];
            $r['remaining_amount'] = max(0, $r['total_amount'] - $r['paid_amount']);
            if (in_array($r['status'], ['issued', 'partially_paid'], true) && $r['due_date'] < $today) {
                $r['effective_status'] = 'overdue';
            } else {
                $r['effective_status'] = $r['status'];
            }
        }
        unset($r);

        return $rows;
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function detail(array $user, string $invoiceId): array
    {
        $db  = db_connect();
        $inv = $db->table('invoices i')
            ->select('i.*, st.full_name AS student_name, st.nickname AS student_nickname,
                      sc.name AS school_name, sc.code AS school_code, sc.address AS school_address, sc.phone AS school_phone, sc.payment_account_ref')
            ->join('students st', 'st.id = i.student_id')
            ->join('schools sc', 'sc.id = i.school_id')
            ->where('i.id', $invoiceId)
            ->get()->getRowArray();

        if ($inv === null) {
            throw new DomainError('Tagihan tidak ditemukan.');
        }
        Access::assertSchool($user, $inv['school_id']);
        Access::assertStudent($user, $inv['student_id']);

        $inv['total_amount']     = (int) $inv['total_amount'];
        $inv['paid_amount']      = (int) $inv['paid_amount'];
        $inv['remaining_amount'] = max(0, $inv['total_amount'] - $inv['paid_amount']);
        $inv['effective_status'] = (in_array($inv['status'], ['issued', 'partially_paid'], true) && $inv['due_date'] < today_local())
            ? 'overdue'
            : $inv['status'];

        $inv['items'] = array_map(static function (array $it): array {
            $it['amount'] = (int) $it['amount'];

            return $it;
        }, $db->table('invoice_items')->where('invoice_id', $invoiceId)->get()->getResultArray());

        $inv['payments'] = array_map(static function (array $p): array {
            $p['amount'] = (int) $p['amount'];

            return $p;
        }, $db->table('payments')->where('invoice_id', $invoiceId)->orderBy('created_at', 'DESC')->get()->getResultArray());

        return $inv;
    }

    /**
     * Buat tagihan satuan atau massal satu kelas (US-3: idempoten).
     *
     * @param array<string, mixed>                             $user
     * @param array{target:string, student_id?:string, class_id?:string, title:string, due_date:string, items:list<array{description:string, amount:int|string}>, idempotency_key?:?string} $input
     *
     * @return array{created:int, skipped:int, invoice_ids:list<string>}
     */
    public function createBatch(array $user, array $input): array
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin atau direktris yang dapat menerbitkan tagihan.');
        }

        $title   = trim((string) ($input['title'] ?? ''));
        $dueDate = (string) ($input['due_date'] ?? '');
        $items   = $this->normalizeItems((array) ($input['items'] ?? []));

        $errors = [];
        if ($title === '' || mb_strlen($title) > 150) {
            $errors['title'] = 'Judul tagihan wajib diisi (maks. 150 karakter).';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate) !== 1) {
            $errors['due_date'] = 'Tanggal jatuh tempo tidak valid.';
        }
        if ($items === []) {
            $errors['items'] = 'Tambahkan minimal satu komponen biaya bernilai positif.';
        }
        if ($errors !== []) {
            throw new DomainError('Periksa kembali data tagihan.', $errors);
        }

        $db     = db_connect();
        $target = (string) ($input['target'] ?? 'student');
        if ($target === 'class') {
            $classId = (string) ($input['class_id'] ?? '');
            Access::assertClass($user, $classId);
            $schoolId   = (string) $db->table('classes')->select('school_id')->where('id', $classId)->get()->getRow('school_id');
            $studentIds = array_column(
                $db->table('enrollments e')->select('e.student_id')
                    ->join('students s', 's.id = e.student_id')
                    ->where('e.class_id', $classId)->where('e.ends_on', null)->where('s.deleted_at', null)
                    ->get()->getResultArray(),
                'student_id'
            );
            if ($studentIds === []) {
                throw new DomainError('Kelas ini belum memiliki siswa aktif.');
            }
        } else {
            $studentId = (string) ($input['student_id'] ?? '');
            Access::assertStudent($user, $studentId);
            $schoolId   = (string) $db->table('students')->select('school_id')->where('id', $studentId)->get()->getRow('school_id');
            $studentIds = [$studentId];
        }

        $schoolCode = (string) $db->table('schools')->select('code')->where('id', $schoolId)->get()->getRow('code');
        $total      = array_sum(array_column($items, 'amount'));
        $baseIdem   = trim((string) ($input['idempotency_key'] ?? ''));
        $period     = date('Ym', strtotime($dueDate));

        $createdIds = [];
        $skipped    = 0;

        $db->transException(true)->transStart();
        foreach ($studentIds as $sid) {
            $idem = $baseIdem !== '' ? mb_substr($baseIdem . ':' . $sid, 0, 120) : null;
            if ($idem !== null) {
                $existing = $db->table('invoices')->select('id')
                    ->where('school_id', $schoolId)->where('idempotency_key', $idem)
                    ->get()->getRow('id');
                if ($existing !== null) {
                    $skipped++;

                    continue;
                }
            }

            $number = $this->nextNumber($schoolId, $schoolCode, $period);
            $invId  = Uuid::v7();
            $db->table('invoices')->insert([
                'id'              => $invId,
                'school_id'       => $schoolId,
                'student_id'      => $sid,
                'number'          => $number,
                'title'           => $title,
                'status'          => 'issued',
                'total_amount'    => $total,
                'paid_amount'     => 0,
                'due_date'        => $dueDate,
                'idempotency_key' => $idem,
                'created_by'      => $user['id'],
                'created_at'      => now_utc(),
            ]);

            foreach ($items as $it) {
                $db->table('invoice_items')->insert([
                    'id'          => Uuid::v7(),
                    'invoice_id'  => $invId,
                    'description' => $it['description'],
                    'amount'      => $it['amount'],
                ]);
            }

            $db->table('ledger_entries')->insert([
                'id'         => Uuid::v7(),
                'school_id'  => $schoolId,
                'invoice_id' => $invId,
                'payment_id' => null,
                'entry_type' => 'charge',
                'amount'     => $total,
                'created_at' => now_utc(),
            ]);

            $createdIds[] = ['id' => $invId, 'student_id' => $sid];
        }
        $db->transComplete();

        $notifier = new NotificationService();
        foreach ($createdIds as $row) {
            $notifier->notify(
                NotificationService::guardiansOf($row['student_id']),
                'invoice_issued',
                $title,
                $title . ' sebesar ' . rupiah($total) . ' jatuh tempo ' . tgl($dueDate) . '.',
                'invoices/' . $row['id'],
                ['invoice_id' => $row['id']]
            );
        }

        audit('invoice.create_batch', 'invoice', $createdIds[0]['id'] ?? null, [
            'created' => count($createdIds),
            'skipped' => $skipped,
            'amount'  => $total,
        ], $schoolId);

        return [
            'created'     => count($createdIds),
            'skipped'     => $skipped,
            'invoice_ids' => array_column($createdIds, 'id'),
        ];
    }

    /**
     * Inisiasi pembayaran online (Midtrans Snap) oleh wali.
     *
     * @param array<string, mixed> $user
     *
     * @return array{payment_id:string, provider_ref:string, checkout_url:string, amount:int}
     */
    public function initiateCheckout(array $user, string $invoiceId, string $method = 'qris'): array
    {
        $inv = $this->detail($user, $invoiceId);
        if (in_array($inv['status'], ['paid', 'void'], true) || $inv['remaining_amount'] <= 0) {
            throw new DomainError('Tagihan ini sudah lunas atau dibatalkan.');
        }

        $db = db_connect();
        // Gunakan ulang transaksi pending terbaru jika masih ada.
        $pending = $db->table('payments')
            ->where('invoice_id', $invoiceId)
            ->where('provider', 'midtrans')
            ->where('status', 'pending')
            ->where('amount', $inv['remaining_amount'])
            ->orderBy('created_at', 'DESC')
            ->get()->getRowArray();

        if ($pending !== null && ! empty($pending['checkout_url'])) {
            return [
                'payment_id'   => $pending['id'],
                'provider_ref' => $pending['provider_ref'],
                'checkout_url' => $pending['checkout_url'],
                'amount'       => (int) $pending['amount'],
            ];
        }

        $orderId  = 'PS-' . substr(str_replace('-', '', $invoiceId), -12) . '-' . time();
        $gateway  = new MidtransGateway();
        $checkout = $gateway->createCheckout([
            'order_id'       => $orderId,
            'amount'         => $inv['remaining_amount'],
            'title'          => $inv['title'],
            'customer_name'  => $user['full_name'],
            'customer_email' => $user['email'] ?? null,
            'customer_phone' => $user['phone'] ?? null,
            'sub_account'    => $inv['payment_account_ref'] ?? null,
        ]);

        $payId = Uuid::v7();
        $db->table('payments')->insert([
            'id'           => $payId,
            'invoice_id'   => $invoiceId,
            'school_id'    => $inv['school_id'],
            'provider'     => 'midtrans',
            'provider_ref' => $checkout['provider_ref'],
            'method'       => in_array($method, ['va', 'qris', 'ewallet'], true) ? $method : 'qris',
            'amount'       => $inv['remaining_amount'],
            'status'       => 'pending',
            'checkout_url' => $checkout['checkout_url'],
            'created_at'   => now_utc(),
        ]);

        return [
            'payment_id'   => $payId,
            'provider_ref' => $checkout['provider_ref'],
            'checkout_url' => $checkout['checkout_url'],
            'amount'       => $inv['remaining_amount'],
        ];
    }

    /**
     * Proses webhook Midtrans dalam satu transaksi atomik + dedup `webhook_events` (database.md line 260).
     *
     * @param array<string, mixed> $payload
     *
     * @return array{duplicate:bool, status:string}
     */
    public function handleMidtransWebhook(array $payload): array
    {
        $gateway = new MidtransGateway();
        if (! $gateway->verifySignature($payload)) {
            throw new AccessDenied('Signature webhook tidak valid.');
        }

        $orderId   = (string) $payload['order_id'];
        $txStatus  = (string) ($payload['transaction_status'] ?? '');
        $fraud     = (string) ($payload['fraud_status'] ?? 'accept');
        $eventId   = (string) ($payload['transaction_id'] ?? ($orderId . ':' . $txStatus));
        $payType   = (string) ($payload['payment_type'] ?? 'gateway');
        $grossInt  = (int) round((float) ($payload['gross_amount'] ?? 0));

        $mapped = match (true) {
            ($txStatus === 'capture' && $fraud === 'accept') || $txStatus === 'settlement' => 'paid',
            in_array($txStatus, ['cancel', 'deny'], true)                                  => 'failed',
            $txStatus === 'expire'                                                         => 'expired',
            in_array($txStatus, ['refund', 'partial_refund'], true)                        => 'refunded',
            default                                                                        => 'pending',
        };

        $db = db_connect();
        $db->transException(true)->transStart();

        // Dedup webhook: INSERT IGNORE dengan pemeriksaan affectedRows.
        $db->query(
            'INSERT IGNORE INTO webhook_events (id, provider, event_id, payload, received_at) VALUES (?, ?, ?, ?, ?)',
            [Uuid::v7(), 'midtrans', $eventId, json_encode($payload), now_utc()]
        );
        if ($db->affectedRows() === 0) {
            $db->transComplete();

            return ['duplicate' => true, 'status' => 'ignored'];
        }

        $payment = $db->query(
            'SELECT * FROM payments WHERE provider = ? AND provider_ref = ? FOR UPDATE',
            ['midtrans', $orderId]
        )->getRowArray();

        $notifyInvoiceId = null;
        if ($payment !== null && $payment['status'] !== 'paid') {
            if ($mapped === 'paid' && $grossInt > 0) {
                $this->settlePaymentRow($payment, $grossInt, $payType);
                $notifyInvoiceId = $payment['invoice_id'];
            } elseif (in_array($mapped, ['failed', 'expired'], true)) {
                $db->table('payments')->where('id', $payment['id'])->update([
                    'status'     => $mapped,
                    'updated_at' => now_utc(),
                ]);
            }
        }

        $db->table('webhook_events')->where('provider', 'midtrans')->where('event_id', $eventId)
            ->update(['processed_at' => now_utc()]);

        $db->transComplete();

        if ($notifyInvoiceId !== null) {
            $this->notifyPaid($notifyInvoiceId, $grossInt);
        }

        return ['duplicate' => false, 'status' => $mapped];
    }

    /**
     * Pencatatan pelunasan transfer/tunai terverifikasi oleh Admin cabang.
     * Berjalan dalam satu transaksi dengan idempotensi `provider_ref`.
     *
     * @param array<string, mixed> $user
     * @param array{amount?:int|string, method?:string, reference?:string, note?:string} $input
     */
    public function recordManualPayment(array $user, string $invoiceId, array $input): string
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin atau direktris yang dapat memverifikasi pembayaran manual.');
        }

        $inv = $this->detail($user, $invoiceId);
        if (in_array($inv['status'], ['paid', 'void'], true) || $inv['remaining_amount'] <= 0) {
            throw new DomainError('Tagihan sudah lunas atau dibatalkan.');
        }

        $amount = isset($input['amount']) ? (int) preg_replace('/\D+/', '', (string) $input['amount']) : $inv['remaining_amount'];
        if ($amount <= 0 || $amount > $inv['remaining_amount']) {
            throw new DomainError('Nominal pembayaran harus antara Rp 1 sampai ' . rupiah($inv['remaining_amount']) . '.');
        }

        $method = in_array($input['method'] ?? '', ['transfer', 'va', 'qris', 'tunai'], true) ? (string) $input['method'] : 'transfer';
        $ref    = trim((string) ($input['reference'] ?? ''));
        if ($ref === '') {
            $ref = 'MNL-' . $inv['number'] . '-' . ($inv['paid_amount'] + $amount);
        }
        $note = trim((string) ($input['note'] ?? ''));

        $db = db_connect();
        $db->transException(true)->transStart();

        $dup = $db->table('payments')->select('id')->where('provider', 'manual')->where('provider_ref', $ref)->get()->getRow('id');
        if ($dup !== null) {
            $db->transComplete();

            return (string) $dup;
        }

        $payId = Uuid::v7();
        $row   = [
            'id'           => $payId,
            'invoice_id'   => $invoiceId,
            'school_id'    => $inv['school_id'],
            'provider'     => 'manual',
            'provider_ref' => mb_substr($ref, 0, 100),
            'method'       => $method,
            'amount'       => $amount,
            'status'       => 'pending',
            'recorded_by'  => $user['id'],
            'note'         => $note !== '' ? mb_substr($note, 0, 255) : null,
            'created_at'   => now_utc(),
        ];
        $db->table('payments')->insert($row);
        $this->settlePaymentRow($row, $amount, $method);

        $db->transComplete();

        $this->notifyPaid($invoiceId, $amount);
        audit('payment.manual_verify', 'payment', $payId, ['amount' => $amount, 'method' => $method], $inv['school_id']);

        return $payId;
    }

    /** @param array<string, mixed> $user */
    public function void(array $user, string $invoiceId): void
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan membatalkan tagihan.');
        }
        $inv = $this->detail($user, $invoiceId);
        if ($inv['paid_amount'] > 0 || $inv['status'] === 'paid') {
            throw new DomainError('Tagihan yang sudah menerima pembayaran tidak dapat dibatalkan.');
        }
        if ($inv['status'] === 'void') {
            return;
        }

        $db = db_connect();
        $db->transException(true)->transStart();
        $db->table('invoices')->where('id', $invoiceId)->update(['status' => 'void', 'updated_at' => now_utc()]);
        $db->table('ledger_entries')->insert([
            'id'         => Uuid::v7(),
            'school_id'  => $inv['school_id'],
            'invoice_id' => $invoiceId,
            'payment_id' => null,
            'entry_type' => 'refund',
            'amount'     => -$inv['total_amount'],
            'created_at' => now_utc(),
        ]);
        $db->transComplete();

        audit('invoice.void', 'invoice', $invoiceId, [], $inv['school_id']);
    }

    /**
     * Hapus tagihan yang belum menerima pembayaran (beserta item, pengingat, & jurnal terkait).
     *
     * @param array<string, mixed> $user
     */
    public function delete(array $user, string $invoiceId): void
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan menghapus tagihan.');
        }

        $inv = $this->detail($user, $invoiceId);
        if ((int) $inv['paid_amount'] > 0 || $inv['status'] === 'paid') {
            throw new DomainError('Tagihan yang sudah menerima pembayaran tidak dapat dihapus agar pembukuan kas tetap akurat.');
        }

        $db = db_connect();
        $db->transException(true)->transStart();
        if ($db->tableExists('admission_leads') && $db->fieldExists('converted_invoice_id', 'admission_leads')) {
            $db->table('admission_leads')
                ->where('converted_invoice_id', $invoiceId)
                ->update(['converted_invoice_id' => null]);
        }
        $db->table('ledger_entries')->where('invoice_id', $invoiceId)->delete();
        $db->table('payments')->where('invoice_id', $invoiceId)->delete();
        $db->table('invoice_reminders')->where('invoice_id', $invoiceId)->delete();
        $db->table('invoice_items')->where('invoice_id', $invoiceId)->delete();
        $db->table('invoices')->where('id', $invoiceId)->delete();
        $db->transComplete();

        audit('invoice.delete', 'invoice', $invoiceId, [
            'number'       => $inv['number'],
            'title'        => $inv['title'],
            'total_amount' => $inv['total_amount'],
        ], (string) $inv['school_id']);
    }

    /**
     * Pengingat otomatis H-3, H-0, H+3 + pembaruan status overdue (`php spark billing:remind`).
     *
     * @return array{overdue_marked:int, reminders_sent:int}
     */
    public function runDailyReminders(): array
    {
        $db    = db_connect();
        $today = today_local();

        $db->table('invoices')
            ->whereIn('status', ['issued', 'partially_paid'])
            ->where('due_date <', $today)
            ->update(['status' => 'overdue', 'updated_at' => now_utc()]);
        $marked = $db->affectedRows();

        $targets = [
            'h-3' => date('Y-m-d', strtotime($today . ' +3 days')),
            'h0'  => $today,
            'h+3' => date('Y-m-d', strtotime($today . ' -3 days')),
        ];

        $sent     = 0;
        $notifier = new NotificationService();
        foreach ($targets as $kind => $date) {
            $invoices = $db->table('invoices')
                ->whereIn('status', ['issued', 'partially_paid', 'overdue'])
                ->where('due_date', $date)
                ->get()->getResultArray();

            foreach ($invoices as $inv) {
                $db->query(
                    'INSERT IGNORE INTO invoice_reminders (invoice_id, kind, sent_at) VALUES (?, ?, ?)',
                    [$inv['id'], $kind, now_utc()]
                );
                if ($db->affectedRows() === 0) {
                    continue;
                }
                $remaining = max(0, (int) $inv['total_amount'] - (int) $inv['paid_amount']);
                $body      = match ($kind) {
                    'h-3' => "{$inv['title']} sebesar " . rupiah($remaining) . ' jatuh tempo ' . tgl($inv['due_date']) . '.',
                    'h0'  => "{$inv['title']} sebesar " . rupiah($remaining) . ' jatuh tempo hari ini.',
                    'h+3' => "{$inv['title']} sebesar " . rupiah($remaining) . ' melewati jatuh tempo ' . tgl($inv['due_date']) . '.',
                };
                $notifier->notify(
                    NotificationService::guardiansOf($inv['student_id']),
                    'invoice_reminder',
                    'Pengingat ' . $inv['title'],
                    $body,
                    'invoices/' . $inv['id'],
                    ['invoice_id' => $inv['id'], 'kind' => $kind]
                );
                $sent++;
            }
        }

        return ['overdue_marked' => $marked, 'reminders_sent' => $sent];
    }

    /**
     * Harus dipanggil di dalam transaksi DB aktif.
     *
     * @param array<string, mixed> $payment
     */
    private function settlePaymentRow(array $payment, int $amount, string $method): void
    {
        $db  = db_connect();
        $inv = $db->query('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$payment['invoice_id']])->getRowArray();
        if ($inv === null) {
            return;
        }

        $now = now_utc();
        $db->table('payments')->where('id', $payment['id'])->update([
            'amount'     => $amount,
            'method'     => mb_substr($method, 0, 30),
            'status'     => 'paid',
            'paid_at'    => $now,
            'updated_at' => $now,
        ]);

        $newPaid   = (int) $inv['paid_amount'] + $amount;
        $newStatus = $newPaid >= (int) $inv['total_amount'] ? 'paid' : 'partially_paid';
        $db->table('invoices')->where('id', $inv['id'])->update([
            'paid_amount' => $newPaid,
            'status'      => $newStatus,
            'updated_at'  => $now,
        ]);

        $db->table('ledger_entries')->insert([
            'id'         => Uuid::v7(),
            'school_id'  => $inv['school_id'],
            'invoice_id' => $inv['id'],
            'payment_id' => $payment['id'],
            'entry_type' => 'payment',
            'amount'     => $amount,
            'created_at' => $now,
        ]);
    }

    private function notifyPaid(string $invoiceId, int $amount): void
    {
        $inv = db_connect()->table('invoices')->where('id', $invoiceId)->get()->getRowArray();
        if ($inv === null) {
            return;
        }
        (new NotificationService())->notify(
            NotificationService::guardiansOf($inv['student_id']),
            'payment_received',
            'Pembayaran diterima',
            'Pembayaran ' . rupiah($amount) . ' untuk ' . $inv['title'] . ' berhasil tercatat. Kuitansi siap diunduh.',
            'invoices/' . $invoiceId . '/receipt',
            ['invoice_id' => $invoiceId]
        );
    }

    private function nextNumber(string $schoolId, string $schoolCode, string $period): string
    {
        $db = db_connect();
        $db->query(
            'INSERT INTO invoice_counters (school_id, period, last_no) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE last_no = LAST_INSERT_ID(last_no + 1)',
            [$schoolId, $period]
        );
        $seq = (int) $db->insertID();
        if ($seq <= 0) {
            $seq = (int) $db->table('invoice_counters')->select('last_no')
                ->where('school_id', $schoolId)->where('period', $period)->get()->getRow('last_no');
        }

        return sprintf('INV/%s/%s/%04d', strtoupper($schoolCode), $period, $seq);
    }

    /**
     * @param array<int, mixed> $raw
     *
     * @return list<array{description:string, amount:int}>
     */
    private function normalizeItems(array $raw): array
    {
        $out = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $desc   = trim((string) ($item['description'] ?? ''));
            $amount = (int) preg_replace('/\D+/', '', (string) ($item['amount'] ?? '0'));
            if ($desc !== '' && $amount > 0) {
                $out[] = ['description' => mb_substr($desc, 0, 150), 'amount' => $amount];
            }
        }

        return $out;
    }
}
