<?php

namespace App\Services;

/**
 * Ringkasan dasbor untuk empat peran:
 *  - owner (Direktris): lintas cabang + filter cabang opsional.
 *  - admin: operasional cabang (absensi hari ini, tagihan, izin, privasi).
 *  - teacher: kelas yang diampu, progres absensi hari ini, izin tertunda.
 *  - parent (Wali): pemilih anak (mendukung multi-anak lintas cabang), status hadir hari ini,
 *    tagihan aktif, dan aktivitas terbaru.
 */
final class DashboardService
{
    /** @return array<string, mixed> */
    public function owner(?string $branchId = null): array
    {
        $db       = db_connect();
        $today    = today_local();
        $branches = $db->table('schools')->where('deleted_at', null)->orderBy('name')->get()->getResultArray();
        if ($branchId !== null && $branchId !== '' && ! in_array($branchId, array_column($branches, 'id'), true)) {
            $branchId = null;
        }

        $branchStats = [];
        $totals      = [
            'students'  => 0,
            'classes'   => 0,
            'present'   => 0,
            'recorded'  => 0,
            'billed'    => 0,
            'collected' => 0,
            'overdue'   => 0,
        ];

        foreach ($branches as $b) {
            $sid = $b['id'];

            $students = (int) $db->table('students')->where('school_id', $sid)->where('deleted_at', null)->countAllResults();
            $classes  = (int) $db->table('classes')->where('school_id', $sid)->where('deleted_at', null)->countAllResults();

            $attRow = $db->query(
                "SELECT COUNT(*) AS recorded,
                        SUM(CASE WHEN r.status = 'present' THEN 1 ELSE 0 END) AS present
                 FROM attendance_records r
                 JOIN attendance_sessions s ON s.id = r.session_id
                 WHERE s.school_id = ? AND s.date = ?",
                [$sid, $today]
            )->getRowArray();

            $finRow = $db->query(
                "SELECT COALESCE(SUM(total_amount), 0) AS billed,
                        COALESCE(SUM(paid_amount), 0) AS collected,
                        COALESCE(SUM(CASE WHEN status IN ('issued','partially_paid','overdue') AND due_date < ?
                                          THEN total_amount - paid_amount ELSE 0 END), 0) AS overdue
                 FROM invoices WHERE school_id = ? AND status != 'void'",
                [$today, $sid]
            )->getRowArray();

            $stat = [
                'id'           => $sid,
                'code'         => $b['code'],
                'name'         => $b['name'],
                'address'      => $b['address'],
                'students'     => $students,
                'classes'      => $classes,
                'present'      => (int) ($attRow['present'] ?? 0),
                'recorded'     => (int) ($attRow['recorded'] ?? 0),
                'billed'       => (int) ($finRow['billed'] ?? 0),
                'collected'    => (int) ($finRow['collected'] ?? 0),
                'outstanding'  => max(0, (int) ($finRow['billed'] ?? 0) - (int) ($finRow['collected'] ?? 0)),
                'overdue'      => (int) ($finRow['overdue'] ?? 0),
            ];
            $branchStats[] = $stat;

            if ($branchId === null || $branchId === $sid) {
                foreach (['students', 'classes', 'present', 'recorded', 'billed', 'collected', 'overdue'] as $k) {
                    $totals[$k] += $stat[$k];
                }
            }
        }

        $totals['outstanding']     = max(0, $totals['billed'] - $totals['collected']);
        $totals['collection_rate'] = $totals['billed'] > 0 ? (int) round(($totals['collected'] / $totals['billed']) * 100) : 0;
        $totals['attendance_rate'] = $totals['recorded'] > 0 ? (int) round(($totals['present'] / $totals['recorded']) * 100) : 0;

        $auditQ = $db->table('audit_logs a')
            ->select('a.action, a.entity, a.created_at, u.full_name AS actor_name, sc.code AS school_code')
            ->join('users u', 'u.id = a.actor_id', 'left')
            ->join('schools sc', 'sc.id = a.school_id', 'left')
            ->orderBy('a.created_at', 'DESC')->limit(8);
        if ($branchId !== null && $branchId !== '') {
            $auditQ->where('a.school_id', $branchId);
        }

        $delQ = $db->table('data_deletion_requests')->whereIn('status', ['received', 'processing']);
        if ($branchId !== null && $branchId !== '') {
            $delQ->where('school_id', $branchId);
        }
        $pendingDeletions = (int) $delQ->countAllResults();

        return [
            'selected_branch'   => $branchId,
            'branches'          => $branchStats,
            'totals'            => $totals,
            'recent_audits'     => $auditQ->get()->getResultArray(),
            'pending_deletions' => $pendingDeletions,
        ];
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function admin(array $user): array
    {
        $db       = db_connect();
        $schoolId = (string) $user['school_id'];
        $today    = today_local();

        $school  = $db->table('schools')->where('id', $schoolId)->get()->getRowArray();
        $classes = (new SchoolService())->listClasses($user, $schoolId);

        $sessions = [];
        foreach ($db->table('attendance_sessions s')
            ->select("s.class_id,
                      COUNT(r.student_id) AS recorded,
                      SUM(CASE WHEN r.status = 'present' THEN 1 ELSE 0 END) AS present,
                      SUM(CASE WHEN r.status != 'present' THEN 1 ELSE 0 END) AS non_present")
            ->join('attendance_records r', 'r.session_id = s.id', 'left')
            ->where('s.school_id', $schoolId)->where('s.date', $today)
            ->groupBy('s.class_id')->get()->getResultArray() as $s) {
            $sessions[$s['class_id']] = $s;
        }
        foreach ($classes as &$c) {
            $c['att_saved']       = isset($sessions[$c['id']]);
            $c['att_present']     = (int) ($sessions[$c['id']]['present'] ?? 0);
            $c['att_non_present'] = (int) ($sessions[$c['id']]['non_present'] ?? 0);
        }
        unset($c);

        $fin = $db->query(
            "SELECT COALESCE(SUM(total_amount), 0) AS billed,
                    COALESCE(SUM(paid_amount), 0) AS collected,
                    SUM(CASE WHEN status IN ('issued','partially_paid','overdue') AND due_date < ? THEN 1 ELSE 0 END) AS overdue_count,
                    SUM(CASE WHEN status IN ('issued','partially_paid') AND due_date >= ? THEN 1 ELSE 0 END) AS open_count
             FROM invoices WHERE school_id = ? AND status != 'void'",
            [$today, $today, $schoolId]
        )->getRowArray();

        $pendingLeaves = (new LeaveService())->list($user, 'pending', 5);
        $recentPayments = $db->table('payments p')
            ->select('p.amount, p.method, p.provider, p.paid_at, i.number, i.title, st.full_name AS student_name')
            ->join('invoices i', 'i.id = p.invoice_id')
            ->join('students st', 'st.id = i.student_id')
            ->where('p.school_id', $schoolId)->where('p.status', 'paid')
            ->orderBy('p.paid_at', 'DESC')->limit(6)->get()->getResultArray();

        $pendingDeletions = $db->table('data_deletion_requests')
            ->where('school_id', $schoolId)->whereIn('status', ['received', 'processing'])->countAllResults();

        return [
            'school'            => $school,
            'classes'           => $classes,
            'finance'           => [
                'billed'        => (int) ($fin['billed'] ?? 0),
                'collected'     => (int) ($fin['collected'] ?? 0),
                'outstanding'   => max(0, (int) ($fin['billed'] ?? 0) - (int) ($fin['collected'] ?? 0)),
                'overdue_count' => (int) ($fin['overdue_count'] ?? 0),
                'open_count'    => (int) ($fin['open_count'] ?? 0),
            ],
            'pending_leaves'    => $pendingLeaves,
            'recent_payments'   => $recentPayments,
            'pending_deletions' => $pendingDeletions,
        ];
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function teacher(array $user): array
    {
        $db      = db_connect();
        $today   = today_local();
        $classes = (new SchoolService())->listClasses($user);

        foreach ($classes as &$c) {
            $sess = $db->table('attendance_sessions')->select('id')->where('class_id', $c['id'])->where('date', $today)->get()->getRow('id');
            $c['today_saved'] = $sess !== null;
        }
        unset($c);

        $school = $user['school_id'] !== null
            ? $db->table('schools')->where('id', $user['school_id'])->get()->getRowArray()
            : null;

        return [
            'school'         => $school,
            'classes'        => $classes,
            'pending_leaves' => (new LeaveService())->list($user, 'pending', 10),
            'recent_feed'    => (new FeedService())->list($user, [], 4)['items'],
        ];
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function parent(array $user, ?string $selectedChildId = null): array
    {
        $children = (new SchoolService())->listStudents($user);
        if ($children === []) {
            return ['children' => [], 'active_child' => null, 'today_status' => null, 'open_invoices' => [], 'feed' => []];
        }

        $active = $children[0];
        foreach ($children as $ch) {
            if ($ch['id'] === $selectedChildId) {
                $active = $ch;
                break;
            }
        }

        $todayStatuses = (new AttendanceService())->todayStatuses(array_column($children, 'id'), today_local());
        foreach ($children as &$ch) {
            $ch['today_status'] = $todayStatuses[$ch['id']] ?? null;
        }
        unset($ch);
        $active['today_status'] = $todayStatuses[$active['id']] ?? null;

        $allInvoices  = (new InvoiceService())->list($user, ['student_id' => $active['id']], 10);
        $openInvoices = array_values(array_filter($allInvoices, static fn ($inv) => ! in_array($inv['status'], ['paid', 'void'], true)));
        $feed         = (new FeedService())->list($user, ['student_id' => $active['id']], 5)['items'];

        return [
            'children'      => $children,
            'active_child'  => $active,
            'today_status'  => $active['today_status'],
            'open_invoices' => $openInvoices,
            'feed'          => $feed,
        ];
    }
}
