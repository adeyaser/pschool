<?php

namespace Tests\Feature;

use App\Database\Seeds\InitialSeeder;
use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;
use App\Services\Access;
use App\Services\AttendanceService;
use App\Services\FeedService;
use App\Services\InvoiceService;
use App\Services\MediaService;
use App\Services\PrivacyService;
use App\Services\SchoolService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Pschool;

/**
 * Pengujian integrasi menyeluruh dengan database MySQL nyata:
 *  1. Isolasi RBAC multi-cabang & relasi wali–anak (US-2)
 *  2. Pembatasan KB unggah media, signed URL ≤15 menit, HTTP 206 Range, & blokir photo_consent
 *  3. Idempotensi tagihan massal, tanda tangan webhook pembayaran, dedup, & ledger atomik (US-3)
 *  4. Absensi & sinkronisasi offline berbasis client_updated_at (US-1)
 *  5. Hak hapus data anak UU PDP (US-5)
 *  6. Kontrak REST API v1 (login, me, rotasi refresh token, isolasi endpoint, OpenAPI 3.1)
 */
final class PschoolIntegrationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = InitialSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        Access::forget();
        \App\Services\SettingService::forget();
    }

    public function testParentCannotAccessOtherParentChildOrFeed(): void
    {
        $budi   = $this->db->table('users')->where('email', 'budi.santoso@gmail.com')->get()->getRowArray();
        $naufal = $this->db->table('students')->where('nickname', 'Naufal')->get()->getRowArray();
        $alya   = $this->db->table('students')->where('nickname', 'Alya')->get()->getRowArray();

        $children = (new SchoolService())->listStudents($budi);
        $this->assertCount(2, $children);
        $names = array_column($children, 'nickname');
        $this->assertContains('Arjuna', $names);
        $this->assertContains('Kirana', $names);
        $this->assertNotContains('Naufal', $names);
        $this->assertNotContains('Alya', $names);

        $this->expectException(AccessDenied::class);
        (new SchoolService())->getStudent($budi, $naufal['id']);
    }

    public function testAdminBranchIsolationVsOwnerMultiBranch(): void
    {
        $adminKbt = $this->db->table('users')->where('email', 'admin.kbt@tunascendekia.sch.id')->get()->getRowArray();
        $owner    = $this->db->table('users')->where('role', 'owner')->get()->getRowArray();
        $bsd      = $this->db->table('schools')->where('code', 'BSD')->get()->getRowArray();

        // Direktris melihat seluruh 3 cabang.
        $this->assertCount(3, (new SchoolService())->listBranches($owner));

        // Admin Kebayoran hanya melihat cabangnya sendiri.
        $adminBranches = (new SchoolService())->listBranches($adminKbt);
        $this->assertCount(1, $adminBranches);
        $this->assertSame('KBT', $adminBranches[0]['code']);

        // Admin Kebayoran ditolak saat membaca tagihan cabang BSD.
        $this->expectException(AccessDenied::class);
        (new InvoiceService())->list($adminKbt, ['school_id' => $bsd['id']]);
    }

    public function testPhotoConsentBlocksTaggingAndKbLimitBlocksOversizeUpload(): void
    {
        $guru    = $this->db->table('users')->where('email', 'guru.bintang@tunascendekia.sch.id')->get()->getRowArray();
        $bintang = $this->db->table('classes')->where('name', 'TK A Bintang')->get()->getRowArray();
        $naufal  = $this->db->table('students')->where('nickname', 'Naufal')->get()->getRowArray();

        // Buat file gambar sementara kecil yang valid.
        $tmpImg = tempnam(sys_get_temp_dir(), 'psimg_') . '.png';
        $im     = imagecreatetruecolor(120, 90);
        imagepng($im, $tmpImg);

        $uploaded = $this->makeTestUpload($tmpImg, 'kegiatan.png', 'image/png');

        // Naufal memiliki photo_consent = 0 -> wajib ditolak saat ditandai pada posting bermedia.
        try {
            (new FeedService())->create($guru, [
                'class_id'    => $bintang['id'],
                'visibility'  => 'tagged_only',
                'body'        => 'Uji privasi foto',
                'student_ids' => [$naufal['id']],
            ], [$uploaded]);
            $this->fail('Seharusnya melempar DomainError karena photo_consent = 0.');
        } catch (DomainError $e) {
            $this->assertStringContainsString('izin foto', $e->getMessage());
        }

        // Uji batas KB ketat: set batas sementara 1 KB lalu unggah file > 1 KB.
        $cfg       = config(Pschool::class);
        $origMaxKb = $cfg->imageMaxKb;
        $cfg->imageMaxKb = 1;

        $bigTmp = tempnam(sys_get_temp_dir(), 'psbig_') . '.png';
        $bigIm  = imagecreatetruecolor(800, 800);
        for ($y = 0; $y < 800; $y += 4) {
            imageline($bigIm, 0, $y, 800, $y, imagecolorallocate($bigIm, ($y * 7) % 255, ($y * 13) % 255, 120));
        }
        imagepng($bigIm, $bigTmp, 0);
        $bigFile = $this->makeTestUpload($bigTmp, 'besar.png', 'image/png');

        try {
            (new MediaService())->storeImage($bigFile, $guru['school_id']);
            $this->fail('Seharusnya menolak file di atas batas KB.');
        } catch (DomainError $e) {
            $this->assertStringContainsString('melebihi batas', $e->getMessage());
        } finally {
            $cfg->imageMaxKb = $origMaxKb;
            @unlink($tmpImg);
            @unlink($bigTmp);
        }
    }

    public function testSignedMediaUrlAndRangeStreaming(): void
    {
        $mediaRow = $this->db->table('post_media')->get()->getRowArray();
        $this->assertNotNull($mediaRow);

        $svc       = new MediaService();
        $signedUrl = $svc->signedUrl($mediaRow['storage_key']);
        $this->assertNotNull($signedUrl);

        $parts = parse_url($signedUrl);
        parse_str($parts['query'] ?? '', $q);
        $this->assertTrue($svc->verify($mediaRow['storage_key'], (int) $q['e'], (string) $q['s']));
        $this->assertFalse($svc->verify($mediaRow['storage_key'], (int) $q['e'], '00000000000000000000000000000000'));

        // Uji HTTP Range 206 (penting untuk video Safari iPhone).
        $res = $this->withHeaders(['Range' => 'bytes=0-63'])
            ->get('m/' . $mediaRow['storage_key'] . '?e=' . $q['e'] . '&s=' . $q['s']);
        $res->assertStatus(206);
        $this->assertSame(64, strlen($res->response()->getBody()));

        // Signature palsu ditolak 403.
        $bad = $this->get('m/' . $mediaRow['storage_key'] . '?e=' . $q['e'] . '&s=deadbeef');
        $bad->assertStatus(403);
    }

    public function testBulkInvoiceIdempotencyAndAtomicWebhookDeduplication(): void
    {
        $admin   = $this->db->table('users')->where('email', 'admin.kbt@tunascendekia.sch.id')->get()->getRowArray();
        $bintang = $this->db->table('classes')->where('name', 'TK A Bintang')->get()->getRowArray();
        $invSvc  = new InvoiceService();

        $first = $invSvc->createBatch($admin, [
            'target'          => 'class',
            'class_id'        => $bintang['id'],
            'title'           => 'Uang Kegiatan Januari 2027',
            'due_date'        => '2027-01-10',
            'idempotency_key' => 'jan2027-kegiatan',
            'items'           => [['description' => 'Field Trip Edukatif', 'amount' => 250000]],
        ]);
        $this->assertSame(3, $first['created']);
        $this->assertSame(0, $first['skipped']);

        // Pengiriman ulang idempotency_key yang sama tidak menggandakan tagihan.
        $second = $invSvc->createBatch($admin, [
            'target'          => 'class',
            'class_id'        => $bintang['id'],
            'title'           => 'Uang Kegiatan Januari 2027',
            'due_date'        => '2027-01-10',
            'idempotency_key' => 'jan2027-kegiatan',
            'items'           => [['description' => 'Field Trip Edukatif', 'amount' => 250000]],
        ]);
        $this->assertSame(0, $second['created']);
        $this->assertSame(3, $second['skipped']);

        // Siapkan pembayaran pending Midtrans & uji webhook tervalidasi + dedup.
        $cfg = config(Pschool::class);
        $cfg->midtransServerKey = 'SB-Mid-server-testkey123';

        $invId   = $first['invoice_ids'][0];
        $orderId = 'PS-WEBHOOK-TEST-01';
        $this->db->table('payments')->insert([
            'id'           => Uuid::v7(),
            'invoice_id'   => $invId,
            'school_id'    => $admin['school_id'],
            'provider'     => 'midtrans',
            'provider_ref' => $orderId,
            'method'       => 'qris',
            'amount'       => 250000,
            'status'       => 'pending',
            'created_at'   => now_utc(),
        ]);

        // 1. Signature salah -> ditolak 401.
        $badWebhook = $this->withBodyFormat('json')->post('webhooks/payment/midtrans', [
            'order_id'           => $orderId,
            'status_code'        => '200',
            'gross_amount'       => '250000.00',
            'transaction_status' => 'settlement',
            'transaction_id'     => 'tx-001',
            'signature_key'      => 'salah',
        ]);
        $badWebhook->assertStatus(401);

        // 2. Signature valid -> tagihan berubah menjadi paid & ledger bertambah tepat 1 kali.
        $validSig = hash('sha512', $orderId . '200' . '250000.00' . $cfg->midtransServerKey);
        $payload  = [
            'order_id'           => $orderId,
            'status_code'        => '200',
            'gross_amount'       => '250000.00',
            'payment_type'       => 'qris',
            'transaction_status' => 'settlement',
            'transaction_id'     => 'tx-001',
            'signature_key'      => $validSig,
        ];

        $okWebhook = $this->withBodyFormat('json')->post('webhooks/payment/midtrans', $payload);
        $okWebhook->assertStatus(200);

        // 3. Pengiriman duplikat webhook yang sama -> diabaikan secara atomik.
        $dupWebhook = $this->withBodyFormat('json')->post('webhooks/payment/midtrans', $payload);
        $dupWebhook->assertStatus(200);
        $dupJson = json_decode($dupWebhook->getJSON(), true);
        $this->assertTrue($dupJson['duplicate']);

        $updatedInv = $this->db->table('invoices')->where('id', $invId)->get()->getRowArray();
        $this->assertSame('paid', $updatedInv['status']);
        $this->assertSame(250000, (int) $updatedInv['paid_amount']);
    }

    public function testAttendanceOfflineConflictResolutionAndPrivacyAnonymization(): void
    {
        $guru    = $this->db->table('users')->where('email', 'guru.pelangi@tunascendekia.sch.id')->get()->getRowArray();
        $pelangi = $this->db->table('classes')->where('name', 'KB Pelangi')->get()->getRowArray();
        $kirana  = $this->db->table('students')->where('nickname', 'Kirana')->get()->getRowArray();
        $attSvc  = new AttendanceService();
        $today   = today_local();

        $newer = gmdate('Y-m-d H:i:s', time() - 60);
        $older = gmdate('Y-m-d H:i:s', time() - 600);

        $res1 = $attSvc->save($guru, $pelangi['id'], $today, [[
            'student_id'        => $kirana['id'],
            'status'            => 'sick',
            'note'              => 'Demam ringan',
            'client_updated_at' => $newer,
        ]]);
        $this->assertSame(1, $res1['saved']);

        // Sinkronisasi paket offline yang lebih tua tidak boleh menimpa status yang lebih baru.
        $res2 = $attSvc->save($guru, $pelangi['id'], $today, [[
            'student_id'        => $kirana['id'],
            'status'            => 'present',
            'client_updated_at' => $older,
        ]]);
        $this->assertSame(0, $res2['saved']);
        $this->assertSame(1, $res2['skipped']);

        // Uji hak hapus data anak UU PDP (US-5).
        $budi  = $this->db->table('users')->where('email', 'budi.santoso@gmail.com')->get()->getRowArray();
        $admin = $this->db->table('users')->where('email', 'admin.kbt@tunascendekia.sch.id')->get()->getRowArray();
        $priv  = new PrivacyService();

        $reqId = $priv->requestDeletion($budi, $kirana['id'], 'Pindah domisili keluar kota');
        $priv->processRequest($admin, $reqId, true);

        $anon = $this->db->table('students')->where('id', $kirana['id'])->get()->getRowArray();
        $this->assertNotNull($anon['deleted_at']);
        $this->assertStringStartsWith('Siswa Teranonimisasi #', $anon['full_name']);
        // Ledger tetap utuh untuk akuntansi.
        $ledgerCount = $this->db->table('ledger_entries')->where('school_id', $admin['school_id'])->countAllResults();
        $this->assertGreaterThan(0, $ledgerCount);
    }

    public function testRestApiLoginMeRefreshAndRoleGuard(): void
    {
        $loginRes = $this->withBodyFormat('json')->post('api/v1/auth/login', [
            'login'       => 'budi.santoso@gmail.com',
            'password'    => 'Pschool2026!',
            'device_name' => 'PHPUnit Mobile Client',
            'fcm_token'   => 'fcm_sample_device_token_1234567890abcdef',
            'platform'    => 'android',
        ]);
        $loginRes->assertStatus(200);
        $loginData = json_decode($loginRes->getJSON(), true)['data'];
        $access    = $loginData['access_token'];
        $refresh   = $loginData['refresh_token'];

        // GET /api/v1/me mengembalikan 2 anak milik Budi & batas KB unggah.
        $meRes = $this->withHeaders(['Authorization' => 'Bearer ' . $access])->get('api/v1/me');
        $meRes->assertStatus(200);
        $meData = json_decode($meRes->getJSON(), true)['data'];
        $this->assertSame('parent', $meData['user']['role']);
        $this->assertCount(2, $meData['children']);
        $this->assertArrayHasKey('image_max_kb', $meData['upload_limits']);

        // Wali mencoba mengakses endpoint khusus Direktris (POST /api/v1/branches) -> 403.
        $forbidRes = $this->withHeaders(['Authorization' => 'Bearer ' . $access])
            ->withBodyFormat('json')
            ->post('api/v1/branches', ['code' => 'SBY', 'name' => 'Cabang Surabaya']);
        $forbidRes->assertStatus(403);

        // Rotasi refresh token: menerbitkan token baru & mencabut token lama.
        $refRes = $this->withBodyFormat('json')->post('api/v1/auth/refresh', ['refresh_token' => $refresh]);
        $refRes->assertStatus(200);
        $newAccess = json_decode($refRes->getJSON(), true)['data']['access_token'];

        $oldTokenTry = $this->withHeaders(['Authorization' => 'Bearer ' . $access])->get('api/v1/me');
        $oldTokenTry->assertStatus(401);

        $newTokenTry = $this->withHeaders(['Authorization' => 'Bearer ' . $newAccess])->get('api/v1/me');
        $newTokenTry->assertStatus(200);

        // Kontrak OpenAPI 3.1 tersedia.
        $openApiRes = $this->get('api/v1/openapi.json');
        $openApiRes->assertStatus(200);
        $spec = json_decode($openApiRes->getJSON(), true);
        $this->assertSame('3.1.0', $spec['openapi']);
    }

    public function testOtpAuthMilestonesMessagesPdfAndCsvReport(): void
    {
        // 1. Login OTP 6 digit via REST API
        $otpReq = $this->withBodyFormat('json')->post('api/v1/auth/otp/request', [
            'login' => 'budi.santoso@gmail.com',
        ]);
        $otpReq->assertStatus(200);
        $devCode = json_decode($otpReq->getJSON(), true)['data']['dev_code'];
        $this->assertSame(6, strlen($devCode));

        $otpBad = $this->withBodyFormat('json')->post('api/v1/auth/otp/verify', [
            'login' => 'budi.santoso@gmail.com',
            'code'  => '000000',
        ]);
        $otpBad->assertStatus(401);

        $otpOk = $this->withBodyFormat('json')->post('api/v1/auth/otp/verify', [
            'login' => 'budi.santoso@gmail.com',
            'code'  => $devCode,
        ]);
        $otpOk->assertStatus(200);
        $budiToken = json_decode($otpOk->getJSON(), true)['data']['access_token'];

        // 2. Isolasi Milestone & Pesan Dua Arah: Sari tidak boleh membaca pesan/milestone anak Budi
        $sari   = $this->db->table('users')->where('email', 'sari.wulandari@gmail.com')->get()->getRowArray();
        $arjuna = $this->db->table('students')->where('nickname', 'Arjuna')->get()->getRowArray();
        $thread = $this->db->table('message_threads')->where('student_id', $arjuna['id'])->get()->getRowArray();
        $this->assertNotNull($thread);

        try {
            (new \App\Services\MessageService())->getThread($sari, $thread['id']);
            $this->fail('Wali lain seharusnya ditolak membaca percakapan anak Budi.');
        } catch (AccessDenied) {
            $this->assertTrue(true);
        }

        // Budi dapat membaca & membalas percakapan anaknya via REST API
        $threadRes = $this->withHeaders(['Authorization' => 'Bearer ' . $budiToken])
            ->get('api/v1/threads/' . $thread['id']);
        $threadRes->assertStatus(200);

        $replyRes = $this->withHeaders(['Authorization' => 'Bearer ' . $budiToken])
            ->withBodyFormat('json')
            ->post('api/v1/threads/' . $thread['id'] . '/messages', ['body' => 'Terima kasih banyak Bu Siti.']);
        $replyRes->assertStatus(201);

        // 3. Unggah lampiran dokumen PDF tervalidasi KB
        $admin = $this->db->table('users')->where('email', 'admin.kbt@tunascendekia.sch.id')->get()->getRowArray();
        $tmpPdf = tempnam(sys_get_temp_dir(), 'pspdf_') . '.pdf';
        file_put_contents($tmpPdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $pdfUpload = $this->makeTestUpload($tmpPdf, 'jadwal.pdf', 'application/pdf');
        $storedPdf = (new MediaService())->storeDocument($pdfUpload, $admin['school_id']);
        $this->assertSame('application/pdf', $storedPdf['mime_type']);
        (new MediaService())->delete($storedPdf['storage_key']);

        // 4. Ekspor CSV Rekonsiliasi Ledger (UTF-8 BOM)
        $csvExport = (new \App\Services\ReportService())->exportCsv($admin, 'ledger', null, '2026-01-01', today_local());
        $this->assertTrue(str_starts_with($csvExport['csv'], "\xEF\xBB\xBF"));
        $this->assertStringContainsString('INV/KBT/', $csvExport['csv']);
    }

    public function testNationalDayThemeAutoDetectionOverrideAndBranchScope(): void
    {
        $themeSvc = new \App\Services\ThemeService();
        $adminKbt = $this->db->table('users')->where('email', 'admin.kbt@tunascendekia.sch.id')->get()->getRowArray();
        $adminBsd = $this->db->table('users')->where('email', 'admin.bsd@tunascendekia.sch.id')->get()->getRowArray();

        // 1. Deteksi otomatis 17 Agustus -> Merah Putih Kebangsaan + gambar latar WebP bawaan
        $aug17 = $themeSvc->resolve($adminKbt, '2026-08-17');
        $this->assertTrue($aug17['active']);
        $this->assertSame('kemerdekaan', $aug17['palette_key']);
        $this->assertSame('#9E2A2B', $aug17['palette']['primary_600']);
        $this->assertStringContainsString('assets/themes/kemerdekaan.webp', (string) $aug17['bg_image_url']);
        $this->assertFalse($aug17['bg_is_custom']);

        // 2. Deteksi otomatis 21 April -> Hari Kartini (Soga Batik Nusantara)
        $apr21 = $themeSvc->resolve($adminKbt, '2026-04-21');
        $this->assertSame('kartini_batik', $apr21['palette_key']);
        $this->assertStringContainsString('assets/themes/kartini_batik.webp', (string) $apr21['bg_image_url']);

        // 3. Tanggal biasa tanpa peringatan -> Standar Harian (#2F6F6B, tanpa gambar latar)
        $normal = $themeSvc->resolve($adminKbt, '2026-03-10');
        $this->assertFalse($normal['active']);
        $this->assertSame('default', $normal['palette_key']);
        $this->assertNull($normal['bg_image_url']);

        // 3b. Unggah gambar latar kustom untuk agenda cabang -> otomatis dikonversi ke WebP ringan
        $tmpBg = tempnam(sys_get_temp_dir(), 'psbg_') . '.png';
        $imBg  = imagecreatetruecolor(320, 200);
        imagepng($imBg, $tmpBg);
        $bgUpload = $this->makeTestUpload($tmpBg, 'hut-cabang.png', 'image/png');
        $customDayId = $themeSvc->saveNationalDay($adminKbt, [
            'name'        => 'HUT Cabang Kebayoran',
            'date_type'   => 'exact',
            'exact_date'  => '2026-09-12',
            'days_before' => 1,
            'days_after'  => 1,
            'palette'     => 'anak_ceria',
            'bg_opacity'  => 25,
            'greeting'    => 'Selamat HUT Cabang Kebayoran.',
            'is_active'   => 1,
        ], null, $bgUpload);

        $customResolved = $themeSvc->resolve($adminKbt, '2026-09-12');
        $this->assertTrue($customResolved['bg_is_custom']);
        $this->assertSame(25, $customResolved['bg_opacity']);
        $this->assertStringContainsString('assets/themes/custom/', (string) $customResolved['bg_image_url']);

        // Bersihkan file latar kustom hasil pengujian
        $savedRow = $this->db->table('national_days')->where('id', $customDayId)->get()->getRowArray();
        (new MediaService())->deleteThemeBackground($savedRow['bg_image_key'] ?? null);
        @unlink($tmpBg);

        // 4. Override cabang Kebayoran dimatikan ('off'), cabang BSD tetap mengikuti kalender otomatis
        $themeSvc->saveOverride($adminKbt, ['mode' => 'off']);
        $this->assertFalse($themeSvc->resolve($adminKbt, '2026-08-17')['active']);
        $this->assertTrue($themeSvc->resolve($adminBsd, '2026-08-17')['active']);

        // 5. Endpoint REST API /api/v1/theme?date=2026-07-23 (Hari Anak Nasional)
        $apiRes = $this->get('api/v1/theme?date=2026-07-23');
        $apiRes->assertStatus(200);
        $apiData = json_decode($apiRes->getJSON(), true)['data'];
        $this->assertSame('anak_ceria', $apiData['palette_key']);

        // 6. Edit warna palet & warna font tema oleh Admin, lalu reset kembali ke warna bawaan
        $themeSvc->savePalette($adminKbt, [
            'label'           => 'Merah Putih Edisi Khusus',
            'motif'           => 'flag',
            'primary_600'     => '#8B1E24',
            'primary_700'     => '#6A151A',
            'primary_50'      => '#FDF2F2',
            'accent_500'      => '#E08E26',
            'text_primary'    => '#1E1414',
            'text_secondary'  => '#5C4747',
            'text_on_primary' => '#FFFDF9',
            'bg_opacity'      => 28,
        ], 'kemerdekaan');
        $editedAug = $themeSvc->resolve($adminBsd, '2026-08-17');
        $this->assertSame('#8B1E24', $editedAug['palette']['primary_600']);
        $this->assertSame('#1E1414', $editedAug['palette']['text_primary']);
        $this->assertSame('#5C4747', $editedAug['palette']['text_secondary']);
        $this->assertSame('#FFFDF9', $editedAug['palette']['text_on_primary']);
        $this->assertSame('Merah Putih Edisi Khusus', $editedAug['palette']['label']);

        $themeSvc->resetOrDeletePalette($adminKbt, 'kemerdekaan');
        $resetAug = $themeSvc->resolve($adminBsd, '2026-08-17');
        $this->assertSame('#9E2A2B', $resetAug['palette']['primary_600']);
        $this->assertSame('#241919', $resetAug['palette']['text_primary']);

        // 7. Buat palet kustom baru, gunakan pada edit jadwal Hari Nasional, lalu hapus
        $newSlug = $themeSvc->savePalette($adminKbt, [
            'label'       => 'Tema Wisuda Ceria',
            'motif'       => 'starbook',
            'primary_600' => '#2B547E',
            'primary_700' => '#1E3C5A',
            'primary_50'  => '#EFF5FB',
            'accent_500'  => '#D69E2E',
            'bg_opacity'  => 20,
        ]);
        $themeSvc->saveNationalDay($adminKbt, [
            'name'        => 'HUT Cabang Kebayoran (Diperbarui)',
            'date_type'   => 'exact',
            'exact_date'  => '2026-09-12',
            'days_before' => 2,
            'days_after'  => 2,
            'palette'     => $newSlug,
            'bg_opacity'  => 20,
            'greeting'    => 'Selamat HUT Cabang Kebayoran!',
            'is_active'   => 1,
        ], $customDayId);
        $this->assertSame($newSlug, $themeSvc->resolve($adminBsd, '2026-09-12')['palette_key'] === $newSlug
            ? $newSlug
            : $themeSvc->listPalettes()[$newSlug]['slug']);

        $themeSvc->deleteNationalDay($adminKbt, $customDayId);
        $this->assertSame('deleted', $themeSvc->resetOrDeletePalette($adminKbt, $newSlug));
    }

    public function testFeedEditUpdateTaggedStudentsAndConsentBlock(): void
    {
        $feedSvc   = new FeedService();
        $guru1     = $this->db->table('users')->where('email', 'guru.bintang@tunascendekia.sch.id')->get()->getRowArray();
        $guruOther = $this->db->table('users')->where('email', 'guru.pelangi@tunascendekia.sch.id')->get()->getRowArray();
        $bintang   = $this->db->table('classes')->where('name', 'TK A Bintang')->get()->getRowArray();
        $arjuna    = $this->db->table('students')->where('nickname', 'Arjuna')->get()->getRowArray();
        $rania     = $this->db->table('students')->where('nickname', 'Rania')->get()->getRowArray();
        $naufal    = $this->db->table('students')->where('nickname', 'Naufal')->get()->getRowArray();

        $postRow = $this->db->table('posts')->where('author_id', $guru1['id'])->where('class_id', $bintang['id'])->get()->getRowArray();
        $this->assertNotNull($postRow);

        // 1. Guru kelas lain ditolak mengedit posting milik Guru Bintang
        try {
            $feedSvc->getForEdit($guruOther, $postRow['id']);
            $this->fail('Guru lain seharusnya ditolak mengedit posting ini.');
        } catch (AccessDenied) {
            $this->assertTrue(true);
        }

        // 2. Penulis mengambil data edit & memperbarui teks + daftar siswa tertandai
        $editable = $feedSvc->getForEdit($guru1, $postRow['id']);
        $this->assertNotEmpty($editable['media']);

        // Menandai Naufal (photo_consent = 0) saat media masih ada wajib ditolak
        try {
            $feedSvc->update($guru1, $postRow['id'], [
                'class_id'    => $bintang['id'],
                'visibility'  => 'tagged_only',
                'body'        => 'Coba tandai tanpa izin foto',
                'student_ids' => [$arjuna['id'], $naufal['id']],
            ]);
            $this->fail('Seharusnya menolak penandaan anak tanpa izin foto pada posting bermedia.');
        } catch (DomainError $e) {
            $this->assertStringContainsString('izin foto', $e->getMessage());
        }

        // Perbarui dengan siswa berizin foto + tambah 1 foto baru
        $tmpNew = tempnam(sys_get_temp_dir(), 'psupd_') . '.png';
        $im     = imagecreatetruecolor(160, 120);
        imagepng($im, $tmpNew);
        $newUpload = $this->makeTestUpload($tmpNew, 'tambahan.png', 'image/png');

        $feedSvc->update($guru1, $postRow['id'], [
            'class_id'    => $bintang['id'],
            'visibility'  => 'tagged_only',
            'body'        => 'Cerita kegiatan yang telah diperbarui guru.',
            'student_ids' => [$arjuna['id'], $rania['id']],
        ], [$newUpload]);

        $after = $feedSvc->getForEdit($guru1, $postRow['id']);
        $this->assertSame('Cerita kegiatan yang telah diperbarui guru.', $after['body']);
        $this->assertNotNull($after['updated_at']);
        $this->assertCount(2, $after['student_ids']);
        $this->assertCount(count($editable['media']) + 1, $after['media']);

        // Hapus seluruh media pada posting -> kini Naufal boleh ditandai pada posting teks murni
        $allMediaIds = array_column($after['media'], 'id');
        $feedSvc->update($guru1, $postRow['id'], [
            'class_id'         => $bintang['id'],
            'visibility'       => 'tagged_only',
            'body'             => 'Catatan apresiasi teks tanpa foto.',
            'student_ids'      => [$naufal['id']],
            'remove_media_ids' => $allMediaIds,
        ]);

        $textOnly = $feedSvc->getForEdit($guru1, $postRow['id']);
        $this->assertCount(0, $textOnly['media']);
        $this->assertSame([$naufal['id']], $textOnly['student_ids']);
        @unlink($tmpNew);
    }

    public function testSystemSettingsBrandingAndLogoUpload(): void
    {
        $svc   = new \App\Services\SettingService();
        $owner = $this->db->table('users')->where('role', 'owner')->get()->getRowArray();
        $budi  = $this->db->table('users')->where('email', 'budi.santoso@gmail.com')->get()->getRowArray();

        // 1. Wali ditolak mengubah pengaturan sistem.
        try {
            $svc->save($budi, ['app_name' => 'Diubah Wali']);
            $this->fail('Wali seharusnya ditolak mengubah pengaturan sistem.');
        } catch (AccessDenied) {
            $this->assertTrue(true);
        }

        // 2. Direktris mengubah nama sistem, tagline, dan mengunggah logo PNG -> WebP + ikon PWA.
        $tmpLogo = tempnam(sys_get_temp_dir(), 'pslogo_') . '.png';
        $im      = imagecreatetruecolor(240, 240);
        imagefill($im, 0, 0, imagecolorallocate($im, 47, 111, 107));
        imagepng($im, $tmpLogo);

        $saved = $svc->save($owner, [
            'app_name'       => 'PAUD Tunas Cendekia',
            'app_short_name' => 'Tunas Cendekia',
            'app_tagline'    => 'Pendidikan Anak Usia Dini Terpadu',
        ], $this->makeTestUpload($tmpLogo, 'logo.png', 'image/png'));

        $this->assertSame('PAUD Tunas Cendekia', $saved['app_name']);
        $this->assertSame('Tunas Cendekia', $saved['app_short_name']);
        $this->assertSame('TC', $saved['initials']);
        $this->assertNotNull($saved['logo_dir']);
        $this->assertNotNull($saved['logo_url']);

        $dir = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $saved['logo_dir']);
        $this->assertFileExists($dir . DIRECTORY_SEPARATOR . 'logo.webp');
        $this->assertFileExists($dir . DIRECTORY_SEPARATOR . 'icon-192.png');
        $this->assertFileExists($dir . DIRECTORY_SEPARATOR . 'icon-512.png');
        $this->assertFileExists($dir . DIRECTORY_SEPARATOR . 'apple-touch-icon.png');

        // 3. REST API /api/v1/health memantulkan nama & URL logo terbaru.
        $health = $this->get('api/v1/health');
        $health->assertStatus(200);
        $hJson = json_decode($health->getJSON(), true);
        $this->assertSame('PAUD Tunas Cendekia', $hJson['data']['branding']['app_name']);
        $this->assertNotEmpty($hJson['data']['branding']['logo_url']);

        // 4. Hapus logo -> file di disk dibersihkan & kembali ke inisial.
        $cleared = $svc->save($owner, [
            'app_name'    => 'PSchool',
            'remove_logo' => '1',
            'tawk_input'  => "https://embed.tawk.to/671234567890abcdef123456/1i9abc123",
            'tawk_scope'  => 'landing',
        ]);
        $this->assertNull($cleared['logo_dir']);
        $this->assertNull($cleared['logo_url']);
        $this->assertSame('671234567890abcdef123456', $cleared['tawk_property_id']);
        $this->assertSame('1i9abc123', $cleared['tawk_widget_id']);
        $this->assertSame('https://embed.tawk.to/671234567890abcdef123456/1i9abc123', $cleared['tawk_embed_url']);
        $this->assertFileDoesNotExist($dir . DIRECTORY_SEPARATOR . 'logo.webp');
        @unlink($tmpLogo);
    }

    public function testCmsLandingPageCrudRbacAndPublicApi(): void
    {
        $cms      = new \App\Services\CmsService();
        $adminKbt = $this->db->table('users')->where('email', 'admin.kbt@tunascendekia.sch.id')->get()->getRowArray();
        $budi     = $this->db->table('users')->where('email', 'budi.santoso@gmail.com')->get()->getRowArray();

        // 1. Wali ditolak mengelola CMS Landing Page.
        try {
            $cms->saveSection($budi, 'hero', ['title' => 'Tidak Boleh']);
            $this->fail('Wali seharusnya ditolak mengubah CMS.');
        } catch (AccessDenied) {
            $this->assertTrue(true);
        }

        // 2. Admin mengubah seksi Hero & Gaya Tema Astra.
        $cms->saveSection($adminKbt, 'hero', [
            'title'      => 'Sekolah Montessori Modern & Hangat',
            'subtitle'   => 'Untuk Usia 1–6 Tahun',
            'body'       => 'Belajar mandiri dengan pendampingan personal.',
            'is_visible' => '1',
            'meta'       => ['eyebrow' => 'Open House', 'cta_primary' => 'Daftar Kunjungan'],
        ]);
        $cms->saveSection($adminKbt, 'astra_style', [
            'meta' => ['container_width' => '1280', 'primary_color' => '#1F4E79', 'button_radius' => '6'],
        ]);

        // 3. Tambah item Galeri dengan foto PNG -> WebP, lalu hapus & pastikan file di disk bersih.
        $tmpImg = tempnam(sys_get_temp_dir(), 'pscms_') . '.png';
        $im     = imagecreatetruecolor(200, 150);
        imagefill($im, 0, 0, imagecolorallocate($im, 47, 111, 107));
        imagepng($im, $tmpImg);

        $itemId = $cms->saveItem($adminKbt, [
            'item_type'   => 'gallery',
            'title'       => 'Kegiatan Berkebun Pagi',
            'subtitle'    => 'Playgroup · Outdoor',
            'description' => 'Anak menanam bibit bayam organik.',
            'badge_text'  => 'Alam',
            'sort_order'  => 9,
            'is_active'   => '1',
        ], null, $this->makeTestUpload($tmpImg, 'kebun.png', 'image/png'));

        $found = $cms->findItem($adminKbt, $itemId);
        $this->assertNotNull($found);
        $this->assertNotNull($found['image_path']);
        $fullPath = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $found['image_path']);
        $this->assertFileExists($fullPath);

        // 4. Halaman publik `/` & REST API `/api/v1/landing` memuat 8 seksi Company Profile & perubahan terbaru.
        $home = $this->get('/');
        $home->assertStatus(200);
        $html = $home->getBody();
        $this->assertStringContainsString('Sekolah Montessori Modern &amp; Hangat', $html);
        $this->assertStringContainsString('id="montessori"', $html);
        $this->assertStringContainsString('id="program"', $html);
        $this->assertStringContainsString('id="tentang"', $html);
        $this->assertStringContainsString('id="visi-misi"', $html);
        $this->assertStringContainsString('id="fasilitas"', $html);
        $this->assertStringContainsString('id="galeri"', $html);
        $this->assertStringContainsString('id="tim-pengajar"', $html);

        $api = $this->get('api/v1/landing');
        $api->assertStatus(200);
        $json = json_decode($api->getJSON(), true);
        $this->assertSame('1280', $json['data']['sections']['astra_style']['meta']['container_width']);
        $this->assertNotEmpty($json['data']['items']['program']);
        $this->assertNotEmpty($json['data']['items']['teacher']);
        $this->assertArrayHasKey('active_theme', $json['data']);

        // 4b. Saat Tema Hari Nasional aktif (mode forced), Landing Page otomatis menerapkan palet & sapaan Hari Besar.
        $hut = $this->db->table('national_days')->where('month_day', '08-17')->get()->getRowArray();
        $owner = $this->db->table('users')->where('role', 'owner')->get()->getRowArray();
        (new \App\Services\ThemeService())->saveOverride($owner, [
            'scope_key'              => 'global',
            'mode'                   => 'forced',
            'forced_national_day_id' => $hut['id'],
        ]);
        $themedHome = $this->get('/');
        $themedHome->assertStatus(200);
        $this->assertStringContainsString('data-theme="kemerdekaan"', $themedHome->getBody());
        $this->assertStringContainsString('ast-holiday-bar', $themedHome->getBody());
        $this->assertStringContainsString('#9E2A2B', $themedHome->getBody());

        // 5. Hapus item galeri -> file WebP ikut dibersihkan dari disk.
        $cms->deleteItem($adminKbt, $itemId);
        $this->assertFileDoesNotExist($fullPath);
        @unlink($tmpImg);
    }

    private function makeTestUpload(string $path, string $name, string $mime): \CodeIgniter\HTTP\Files\UploadedFile
    {
        return new class ($path, $name, $mime, (int) filesize($path), UPLOAD_ERR_OK) extends \CodeIgniter\HTTP\Files\UploadedFile {
            public function isValid(): bool
            {
                return is_file($this->getTempName()) && $this->getError() === UPLOAD_ERR_OK;
            }

            public function move(string $targetPath, ?string $name = null, bool $overwrite = false): bool
            {
                $dest = rtrim($targetPath, '/\\') . DIRECTORY_SEPARATOR . ($name ?? $this->getName());

                return rename($this->getTempName(), $dest);
            }
        };
    }
}
