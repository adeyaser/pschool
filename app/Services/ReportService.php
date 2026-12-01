<?php

namespace App\Services;

use App\Exceptions\AccessDenied;

/**
 * Rekonsiliasi harian buku besar (`ledger_entries`), rekap tagihan, rekap kehadiran,
 * dan ekspor laporan CSV UTF-8 BOM yang langsung terbaca rapi di Microsoft Excel (prd.md P1 & implementation-plan.md M4).
 */
final class ReportService
{
    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function summary(array $user, ?string $schoolId, string $from, string $to): array
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin atau direktris yang dapat mengakses laporan rekonsiliasi.');
        }

        [$from, $to] = $this->validRange($from, $to);
        $effectiveSchool = $user['role'] === 'admin' ? (string) $user['school_id'] : ($schoolId ?: null);
        if ($effectiveSchool !== null) {
            Access::assertSchool($user, $effectiveSchool);
        }

        $db      = db_connect();
        $fromUtc = $from . ' 00:00:00';
        $toUtc   = $to . ' 23:59:59';

        // 1. Ringkasan buku besar (ledger_entries)
        $ledgerQ = $db->table('ledger_entries l')
            ->select("l.entry_type, COUNT(*) AS tx_count, COALESCE(SUM(l.amount), 0) AS total_amount")
            ->where('l.created_at >=', $fromUtc)->where('l.created_at <=', $toUtc)
            ->groupBy('l.entry_type');
        if ($effectiveSchool !== null) {
            $ledgerQ->where('l.school_id', $effectiveSchool);
        }
        $ledgerTotals = ['charge' => 0, 'payment' => 0, 'fee' => 0, 'refund' => 0];
        foreach ($ledgerQ->get()->getResultArray() as $r) {
            $ledgerTotals[$r['entry_type']] = (int) $r['total_amount'];
        }

        // 2. Rekonsiliasi per metode pembayaran (termasuk identitas cabang)
        $methodQ = $db->table('payments p')
            ->select('sc.code AS school_code, sc.name AS school_name, p.provider, p.method, COUNT(*) AS tx_count, COALESCE(SUM(p.amount), 0) AS total_amount')
            ->join('schools sc', 'sc.id = p.school_id')
            ->where('p.status', 'paid')
            ->where('p.paid_at >=', $fromUtc)->where('p.paid_at <=', $toUtc)
            ->groupBy('sc.id, sc.code, sc.name, p.provider, p.method')
            ->orderBy('sc.code', 'ASC')
            ->orderBy('total_amount', 'DESC');
        if ($effectiveSchool !== null) {
            $methodQ->where('p.school_id', $effectiveSchool);
        }

        // 3. Daftar mutasi buku besar terbaru (termasuk nama cabang)
        $entriesQ = $db->table('ledger_entries l')
            ->select('l.created_at, l.entry_type, l.amount, l.invoice_id, sc.code AS school_code, sc.name AS school_name, i.number AS invoice_number, i.title AS invoice_title, p.method, p.provider_ref')
            ->join('schools sc', 'sc.id = l.school_id')
            ->join('invoices i', 'i.id = l.invoice_id', 'left')
            ->join('payments p', 'p.id = l.payment_id', 'left')
            ->where('l.created_at >=', $fromUtc)->where('l.created_at <=', $toUtc)
            ->orderBy('l.created_at', 'DESC')
            ->limit(100);
        if ($effectiveSchool !== null) {
            $entriesQ->where('l.school_id', $effectiveSchool);
        }

        // 4. Rekap kehadiran per kelas pada periode (termasuk nama cabang)
        $attQ = $db->table('attendance_sessions s')
            ->select("c.name AS class_name, sc.code AS school_code, sc.name AS school_name,
                      COUNT(DISTINCT s.date) AS days_count,
                      COUNT(r.student_id) AS total_records,
                      SUM(CASE WHEN r.status = 'present' THEN 1 ELSE 0 END) AS present_count,
                      SUM(CASE WHEN r.status = 'sick' THEN 1 ELSE 0 END) AS sick_count,
                      SUM(CASE WHEN r.status = 'excused' THEN 1 ELSE 0 END) AS excused_count,
                      SUM(CASE WHEN r.status = 'absent' THEN 1 ELSE 0 END) AS absent_count")
            ->join('classes c', 'c.id = s.class_id')
            ->join('schools sc', 'sc.id = s.school_id')
            ->join('attendance_records r', 'r.session_id = s.id', 'left')
            ->where('s.date >=', $from)->where('s.date <=', $to)
            ->groupBy('c.id, c.name, sc.code, sc.name')
            ->orderBy('sc.code')->orderBy('c.name');
        if ($effectiveSchool !== null) {
            $attQ->where('s.school_id', $effectiveSchool);
        }

        // 5. Identitas cabang aktif untuk tajuk laporan & ekspor
        $branchInfo = [
            'is_all'  => true,
            'code'    => 'ALL',
            'name'    => 'Seluruh Cabang Yayasan',
            'address' => '',
            'phone'   => '',
            'label'   => 'Seluruh Cabang Yayasan',
        ];
        if ($effectiveSchool !== null) {
            $scRow = $db->table('schools')->select('code, name, address, phone')->where('id', $effectiveSchool)->get()->getRowArray();
            if ($scRow) {
                $branchInfo = [
                    'is_all'  => false,
                    'code'    => (string) $scRow['code'],
                    'name'    => (string) $scRow['name'],
                    'address' => (string) ($scRow['address'] ?? ''),
                    'phone'   => (string) ($scRow['phone'] ?? ''),
                    'label'   => $scRow['code'] . ' — ' . $scRow['name'],
                ];
            }
        } else {
            $cnt = $db->table('schools')->countAllResults();
            $branchInfo['label'] = "Seluruh Cabang Yayasan ({$cnt} Cabang)";
        }

        return [
            'from'           => $from,
            'to'             => $to,
            'school_id'      => $effectiveSchool,
            'branch_info'    => $branchInfo,
            'ledger_totals'  => $ledgerTotals,
            'by_method'      => $methodQ->get()->getResultArray(),
            'ledger_entries' => $entriesQ->get()->getResultArray(),
            'attendance'     => $attQ->get()->getResultArray(),
        ];
    }

    /**
     * Ekspor CSV UTF-8 BOM (`ledger` | `invoices` | `attendance`).
     *
     * @param array<string, mixed> $user
     *
     * @return array{filename:string, csv:string}
     */
    public function exportCsv(array $user, string $type, ?string $schoolId, string $from, string $to): array
    {
        $summary = $this->summary($user, $schoolId, $from, $to);
        $fh      = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF"); // UTF-8 BOM agar Excel langsung mengenali kolom & karakter Indonesia

        if ($type === 'attendance') {
            fputcsv($fh, ['Cabang', 'Kelas', 'Hari Tercatat', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Total Catatan']);
            foreach ($summary['attendance'] as $a) {
                fputcsv($fh, [
                    $a['school_code'], $a['class_name'], $a['days_count'],
                    $a['present_count'], $a['sick_count'], $a['excused_count'], $a['absent_count'], $a['total_records'],
                ]);
            }
            $filename = "rekap-kehadiran-{$summary['from']}-{$summary['to']}.csv";
        } elseif ($type === 'invoices') {
            $invoices = (new InvoiceService())->list($user, ['school_id' => $summary['school_id']], 1000);
            fputcsv($fh, ['Cabang', 'Nomor Tagihan', 'Judul', 'Nama Siswa', 'Jatuh Tempo', 'Status', 'Total Rupiah', 'Terbayar Rupiah', 'Sisa Rupiah']);
            foreach ($invoices as $inv) {
                fputcsv($fh, [
                    $inv['school_code'], $inv['number'], $inv['title'], $inv['student_name'],
                    $inv['due_date'], $inv['effective_status'], $inv['total_amount'], $inv['paid_amount'], $inv['remaining_amount'],
                ]);
            }
            $filename = "daftar-tagihan-{$summary['from']}-{$summary['to']}.csv";
        } else {
            fputcsv($fh, ['Waktu UTC', 'Cabang', 'Jenis Entri', 'Nomor Tagihan', 'Uraian', 'Metode', 'Referensi', 'Nominal Rupiah']);
            foreach ($summary['ledger_entries'] as $e) {
                fputcsv($fh, [
                    $e['created_at'], $e['school_code'], $e['entry_type'], $e['invoice_number'] ?? '-',
                    $e['invoice_title'] ?? '-', $e['method'] ?? '-', $e['provider_ref'] ?? '-', $e['amount'],
                ]);
            }
            $filename = "rekonsiliasi-ledger-{$summary['from']}-{$summary['to']}.csv";
        }

        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        audit('report.export_csv', 'report', null, ['type' => $type], $summary['school_id']);

        return ['filename' => $filename, 'csv' => $csv];
    }

    /**
     * Siapkan dataset JSON siap pakai untuk WebDataRocks Pivot Table (`ledger` | `invoices` | `attendance`).
     * Isolasi multi-cabang penuh tetap ditegakkan melalui `summary()` / `InvoiceService::list()`.
     *
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function pivotDataset(array $user, string $dataset, ?string $schoolId, string $from, string $to): array
    {
        $type    = in_array($dataset, ['ledger', 'channels', 'invoices', 'attendance'], true) ? $dataset : 'ledger';
        $summary = $this->summary($user, $schoolId, $from, $to);

        $currencyFmt = [
            'name'               => 'rupiah',
            'thousandsSeparator' => '.',
            'decimalSeparator'   => ',',
            'decimalPlaces'      => 0,
            'currencySymbol'     => 'Rp ',
            'currencySymbolAlign'=> 'left',
        ];
        $intFmt = [
            'name'               => 'angka',
            'thousandsSeparator' => '.',
            'decimalPlaces'      => 0,
        ];

        $branchLabel = (string) ($summary['branch_info']['label'] ?? 'Seluruh Cabang');

        if ($type === 'attendance') {
            $rows = [];
            foreach ($summary['attendance'] as $a) {
                $rows[] = [
                    'Cabang'      => $a['school_code'] . ' — ' . $a['school_name'],
                    'Kode Cabang' => (string) $a['school_code'],
                    'Kelas'       => (string) $a['class_name'],
                    'Hari Aktif'  => (int) $a['days_count'],
                    'Hadir'       => (int) $a['present_count'],
                    'Sakit'       => (int) $a['sick_count'],
                    'Izin'        => (int) $a['excused_count'],
                    'Alpa'        => (int) $a['absent_count'],
                    'Total'       => (int) $a['total_records'],
                ];
            }

            return [
                'dataset'     => 'attendance',
                'branch_info' => $summary['branch_info'],
                'title'       => "{$branchLabel} · Rekap Kehadiran Kelas ({$summary['from']} s.d. {$summary['to']})",
                'rows'        => $rows,
                'formats'     => [$intFmt],
                'slice'       => [
                    'rows'     => [['uniqueName' => 'Cabang'], ['uniqueName' => 'Kelas']],
                    'columns'  => [['uniqueName' => 'Measures']],
                    'measures' => [
                        ['uniqueName' => 'Hari Aktif', 'aggregation' => 'sum', 'caption' => 'Hari Aktif', 'format' => 'angka'],
                        ['uniqueName' => 'Hadir', 'aggregation' => 'sum', 'caption' => 'Hadir', 'format' => 'angka'],
                        ['uniqueName' => 'Sakit', 'aggregation' => 'sum', 'caption' => 'Sakit', 'format' => 'angka'],
                        ['uniqueName' => 'Izin', 'aggregation' => 'sum', 'caption' => 'Izin', 'format' => 'angka'],
                        ['uniqueName' => 'Alpa', 'aggregation' => 'sum', 'caption' => 'Alpa', 'format' => 'angka'],
                    ],
                    'expands'  => ['expandAll' => true],
                ],
            ];
        }

        if ($type === 'invoices') {
            $invoices = (new InvoiceService())->list($user, ['school_id' => $summary['school_id']], 1000);
            $compMap  = $this->invoiceComponentMap(array_column($invoices, 'id'));
            $statusId = [
                'paid'    => 'Lunas',
                'overdue' => 'Jatuh Tempo',
                'partial' => 'Sebagian',
                'issued'  => 'Belum Dibayar',
                'void'    => 'Dibatalkan',
            ];
            $rows = [];
            foreach ($invoices as $inv) {
                $scName = (string) ($inv['school_name'] ?? $inv['school_code']);
                $invId  = (string) ($inv['id'] ?? '');
                $rows[] = [
                    'Cabang'              => $inv['school_code'] . ' — ' . $scName,
                    'Kode Cabang'         => (string) $inv['school_code'],
                    'Nomor Tagihan'       => (string) $inv['number'],
                    'Judul Tagihan'       => (string) $inv['title'],
                    'Keterangan Komponen' => $compMap[$invId] ?? '-',
                    'Siswa'               => (string) $inv['student_name'],
                    'Jatuh Tempo'         => (string) $inv['due_date'],
                    'Status'              => $statusId[$inv['effective_status']] ?? (string) $inv['effective_status'],
                    'Total Tagihan'       => (int) $inv['total_amount'],
                    'Terbayar'            => (int) $inv['paid_amount'],
                    'Sisa Piutang'        => (int) $inv['remaining_amount'],
                ];
            }

            return [
                'dataset'     => 'invoices',
                'branch_info' => $summary['branch_info'],
                'title'       => "{$branchLabel} · Rekap Tagihan & Piutang ({$summary['from']} s.d. {$summary['to']})",
                'rows'        => $rows,
                'formats'     => [$currencyFmt],
                'slice'       => [
                    'rows'     => [['uniqueName' => 'Cabang'], ['uniqueName' => 'Status'], ['uniqueName' => 'Keterangan Komponen']],
                    'columns'  => [['uniqueName' => 'Measures']],
                    'measures' => [
                        ['uniqueName' => 'Total Tagihan', 'aggregation' => 'sum', 'caption' => 'Total Tagihan', 'format' => 'rupiah'],
                        ['uniqueName' => 'Terbayar', 'aggregation' => 'sum', 'caption' => 'Terbayar', 'format' => 'rupiah'],
                        ['uniqueName' => 'Sisa Piutang', 'aggregation' => 'sum', 'caption' => 'Sisa Piutang', 'format' => 'rupiah'],
                    ],
                    'expands'  => ['expandAll' => true],
                ],
            ];
        }

        if ($type === 'channels') {
            $rows = [];
            foreach ($summary['by_method'] as $m) {
                $rows[] = [
                    'Cabang'         => $m['school_code'] . ' — ' . $m['school_name'],
                    'Kode Cabang'    => (string) $m['school_code'],
                    'Provider'       => strtoupper((string) ($m['provider'] ?: '-')),
                    'Metode'         => strtoupper((string) ($m['method'] ?: '-')),
                    'Transaksi'      => (int) $m['tx_count'],
                    'Total Diterima' => (int) $m['total_amount'],
                ];
            }

            return [
                'dataset'     => 'channels',
                'branch_info' => $summary['branch_info'],
                'title'       => "{$branchLabel} · Rekonsiliasi Saluran Pembayaran ({$summary['from']} s.d. {$summary['to']})",
                'rows'        => $rows,
                'formats'     => [$currencyFmt, $intFmt],
                'slice'       => [
                    'rows'     => [['uniqueName' => 'Cabang'], ['uniqueName' => 'Provider'], ['uniqueName' => 'Metode']],
                    'columns'  => [['uniqueName' => 'Measures']],
                    'measures' => [
                        ['uniqueName' => 'Transaksi', 'aggregation' => 'sum', 'caption' => 'Jumlah Transaksi', 'format' => 'angka'],
                        ['uniqueName' => 'Total Diterima', 'aggregation' => 'sum', 'caption' => 'Total Diterima', 'format' => 'rupiah'],
                    ],
                    'expands'  => ['expandAll' => true],
                ],
            ];
        }

        // Default: Buku Besar (ledger — mencakup seluruh rincian mutasi, nama cabang, komponen, & referensi)
        $ledgerInvIds = array_values(array_filter(array_column($summary['ledger_entries'], 'invoice_id')));
        $compMap      = $this->invoiceComponentMap($ledgerInvIds);
        $rows         = [];
        foreach ($summary['ledger_entries'] as $e) {
            $invId  = (string) ($e['invoice_id'] ?? '');
            $rows[] = [
                'Waktu'               => substr((string) $e['created_at'], 0, 16),
                'Tanggal'             => substr((string) $e['created_at'], 0, 10),
                'Cabang'              => $e['school_code'] . ' — ' . $e['school_name'],
                'Kode Cabang'         => (string) $e['school_code'],
                'Jenis'               => strtoupper((string) $e['entry_type']),
                'Nomor Tagihan'       => (string) ($e['invoice_number'] ?: '-'),
                'Judul Tagihan'       => (string) ($e['invoice_title'] ?: '-'),
                'Keterangan Komponen' => $invId !== '' ? ($compMap[$invId] ?? '-') : '-',
                'Metode'              => strtoupper((string) ($e['method'] ?: '-')),
                'Referensi'           => (string) ($e['provider_ref'] ?: '-'),
                'Nominal'             => (int) $e['amount'],
            ];
        }

        return [
            'dataset'     => 'ledger',
            'branch_info' => $summary['branch_info'],
            'title'       => "{$branchLabel} · Mutasi & Rekonsiliasi Buku Besar ({$summary['from']} s.d. {$summary['to']})",
            'rows'        => $rows,
            'formats'     => [$currencyFmt, $intFmt],
            'slice'       => [
                'rows'     => [['uniqueName' => 'Cabang'], ['uniqueName' => 'Jenis'], ['uniqueName' => 'Keterangan Komponen'], ['uniqueName' => 'Metode']],
                'columns'  => [['uniqueName' => 'Measures']],
                'measures' => [
                    ['uniqueName' => 'Nominal', 'aggregation' => 'sum', 'caption' => 'Total Nominal', 'format' => 'rupiah'],
                    ['uniqueName' => 'Nomor Tagihan', 'aggregation' => 'count', 'caption' => 'Transaksi', 'format' => 'angka'],
                ],
                'expands'  => ['expandAll' => true],
            ],
        ];
    }

    /**
     * Memetakan daftar `invoice_id` ke ringkasan keterangan komponen tagihan (`invoice_items.description`).
     *
     * @param list<mixed> $invoiceIds
     *
     * @return array<string, string>
     */
    private function invoiceComponentMap(array $invoiceIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('strval', $invoiceIds))));
        if ($ids === []) {
            return [];
        }

        $rows = db_connect()->table('invoice_items')
            ->select('invoice_id, description')
            ->whereIn('invoice_id', $ids)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $grouped = [];
        foreach ($rows as $r) {
            $desc = trim((string) ($r['description'] ?? ''));
            if ($desc !== '') {
                $grouped[(string) $r['invoice_id']][] = $desc;
            }
        }

        $map = [];
        foreach ($grouped as $invId => $descs) {
            $map[$invId] = implode(', ', array_values(array_unique($descs)));
        }

        return $map;
    }

    /** @return array{0:string,1:string} */
    private function validRange(string $from, string $to): array
    {
        $defaultTo   = today_local();
        $defaultFrom = date('Y-m-d', strtotime($defaultTo . ' -30 days'));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) !== 1) {
            $from = $defaultFrom;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) !== 1 || $to < $from) {
            $to = max($from, $defaultTo);
        }

        return [$from, $to];
    }
}
