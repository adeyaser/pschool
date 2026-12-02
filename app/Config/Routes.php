<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ---- Publik & Guest (Landing Page Company Profile Astra + PDB Online + Live Chat Native + PWA) ----
$routes->get('/', 'Web\LandingController::index');
$routes->get('pdb-online', 'Web\AdmissionController::publicForm');
$routes->post('pdb-online', 'Web\AdmissionController::publicSubmit');
$routes->get('captcha/refresh', 'Web\AuthController::refreshCaptcha');
$routes->post('live-chat/public/start', 'Web\LiveChatController::publicStart');
$routes->get('live-chat/public/messages', 'Web\LiveChatController::publicMessages');
$routes->post('live-chat/public/send', 'Web\LiveChatController::publicSend');
$routes->get('offline', 'Web\AccountController::offline');
$routes->get('app.webmanifest', 'Web\AccountController::manifest');
$routes->get('favicon.ico', 'Web\AccountController::favicon');
$routes->get('sitemap.xml', 'Web\AccountController::sitemap');
$routes->get('firebase-messaging-sw.js', 'Web\AccountController::fcmWorker');

$routes->group('', ['filter' => 'guest'], static function (RouteCollection $routes): void {
    $routes->get('login', 'Web\AuthController::loginForm');
    $routes->post('login', 'Web\AuthController::login');
    $routes->post('login/otp-request', 'Web\AuthController::requestOtp');
    $routes->post('login/otp-verify', 'Web\AuthController::verifyOtp');
});

// ---- Media bertanda tangan HMAC (≤15 menit, mendukung HTTP Range 206) ----
$routes->get('m/(:any)', 'MediaController::serve/$1');

// ---- Webhook Pembayaran (dikecualikan dari CSRF, diverifikasi signature SHA512) ----
$routes->post('webhooks/payment/midtrans', 'WebhookController::midtrans');

// ---- Aplikasi Web Terautentikasi (Sesi + RBAC) ----
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->post('logout', 'Web\AuthController::logout');
    $routes->get('dashboard', 'Web\DashboardController::index');

    // Feed aktivitas (foto WebP, video MP4/WebM/MOV, dokumen PDF — buat, detail+views, komentar, edit, & hapus)
    $routes->get('feed', 'Web\FeedController::index');
    $routes->post('feed', 'Web\FeedController::store', ['filter' => 'auth:teacher,admin,owner']);
    $routes->get('feed/(:segment)', 'Web\FeedController::show/$1');
    $routes->post('feed/(:segment)/like', 'Web\FeedController::toggleLike/$1');
    $routes->get('feed/(:segment)/likes', 'Web\FeedController::likes/$1');
    $routes->post('feed/(:segment)/comments', 'Web\FeedController::storeComment/$1');
    $routes->post('feed/(:segment)/comments/(:segment)/like', 'Web\FeedController::toggleCommentLike/$1/$2');
    $routes->get('feed/(:segment)/comments/(:segment)/likes', 'Web\FeedController::commentLikes/$1/$2');
    $routes->post('feed/(:segment)/comments/(:segment)/delete', 'Web\FeedController::deleteComment/$1/$2');
    $routes->post('feed/(:segment)/update', 'Web\FeedController::update/$1', ['filter' => 'auth:teacher,admin,owner']);
    $routes->post('feed/(:segment)/delete', 'Web\FeedController::delete/$1', ['filter' => 'auth:teacher,admin,owner']);

    // Perkembangan & Milestone Anak (P1)
    $routes->get('milestones', 'Web\CommunicationController::milestones');
    $routes->post('milestones', 'Web\CommunicationController::storeMilestone', ['filter' => 'auth:teacher,admin']);
    $routes->post('milestones/(:segment)/delete', 'Web\CommunicationController::deleteMilestone/$1', ['filter' => 'auth:teacher,admin,owner']);

    // Komunikasi Dua Arah Wali–Guru (P1)
    $routes->get('messages', 'Web\CommunicationController::messages');
    $routes->post('messages', 'Web\CommunicationController::startThread', ['filter' => 'auth:parent,teacher,admin']);
    $routes->get('messages/(:segment)', 'Web\CommunicationController::showThread/$1');
    $routes->post('messages/(:segment)/reply', 'Web\CommunicationController::replyThread/$1', ['filter' => 'auth:parent,teacher,admin']);

    // Absensi & pengajuan izin
    $routes->get('attendance', 'Web\AttendanceController::index', ['filter' => 'auth:teacher,admin,owner']);
    $routes->post('attendance/save', 'Web\AttendanceController::save', ['filter' => 'auth:teacher,admin']);
    $routes->get('leave-requests', 'Web\LeaveController::index');
    $routes->post('leave-requests', 'Web\LeaveController::store', ['filter' => 'auth:parent']);
    $routes->post('leave-requests/(:segment)/review', 'Web\LeaveController::review/$1', ['filter' => 'auth:teacher,admin']);

    // Tagihan & kuitansi
    $routes->get('invoices', 'Web\InvoiceController::index');
    $routes->get('invoices/create', 'Web\InvoiceController::create', ['filter' => 'auth:admin,owner']);
    $routes->post('invoices', 'Web\InvoiceController::store', ['filter' => 'auth:admin,owner']);
    $routes->get('invoices/(:segment)', 'Web\InvoiceController::show/$1');
    $routes->post('invoices/(:segment)/checkout', 'Web\InvoiceController::checkout/$1', ['filter' => 'auth:parent']);
    $routes->post('invoices/(:segment)/verify-manual', 'Web\InvoiceController::verifyManual/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('invoices/(:segment)/void', 'Web\InvoiceController::void/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('invoices/(:segment)/delete', 'Web\InvoiceController::delete/$1', ['filter' => 'auth:admin,owner']);
    $routes->get('invoices/(:segment)/receipt', 'Web\InvoiceController::receipt/$1');

    // Rekonsiliasi Harian, Pivot WebDataRocks, & Ekspor Laporan CSV/Excel/PDF
    $routes->get('reports', 'Web\ManageController::reports', ['filter' => 'auth:admin,owner']);
    $routes->get('reports/export', 'Web\ManageController::exportReport', ['filter' => 'auth:admin,owner']);
    $routes->get('reports/pivot-data', 'Web\ManageController::pivotData', ['filter' => 'auth:admin,owner']);

    // Tema Template Sesuai Hari Nasional
    $routes->get('themes', 'Web\ManageController::themes', ['filter' => 'auth:admin,owner']);
    $routes->post('themes/override', 'Web\ManageController::saveThemeOverride', ['filter' => 'auth:admin,owner']);
    $routes->post('themes/palettes', 'Web\ManageController::savePalette', ['filter' => 'auth:admin,owner']);
    $routes->post('themes/palettes/(:segment)', 'Web\ManageController::savePalette/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('themes/palettes/(:segment)/default', 'Web\ManageController::setDefaultPalette/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('themes/palettes/(:segment)/reset', 'Web\ManageController::resetPalette/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('themes/days', 'Web\ManageController::saveNationalDay', ['filter' => 'auth:admin,owner']);
    $routes->post('themes/days/(:segment)', 'Web\ManageController::saveNationalDay/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('themes/days/(:segment)/delete', 'Web\ManageController::deleteNationalDay/$1', ['filter' => 'auth:admin,owner']);

    // Pengaturan Identitas Sistem (Nama Sistem, Tagline, & Logo)
    $routes->get('settings', 'Web\ManageController::settings', ['filter' => 'auth:admin,owner']);
    $routes->post('settings', 'Web\ManageController::saveSettings', ['filter' => 'auth:admin,owner']);

    // CMS Landing Page Company Profile (Tema WordPress Astra)
    $routes->get('cms', 'Web\CmsController::index', ['filter' => 'auth:admin,owner']);
    $routes->post('cms/sections/(:segment)', 'Web\CmsController::saveSection/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('cms/items', 'Web\CmsController::saveItem', ['filter' => 'auth:admin,owner']);
    $routes->post('cms/items/(:segment)', 'Web\CmsController::saveItem/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('cms/items/(:segment)/delete', 'Web\CmsController::deleteItem/$1', ['filter' => 'auth:admin,owner']);

    // PDB / PPDB — Pendaftaran Siswa Baru (CRM Pipeline: Lead -> Opportunity -> Resmi Jadi Siswa)
    $routes->get('pdb', 'Web\AdmissionController::index', ['filter' => 'auth:admin,owner']);
    $routes->post('pdb', 'Web\AdmissionController::store', ['filter' => 'auth:admin,owner']);
    $routes->get('pdb/(:segment)', 'Web\AdmissionController::show/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('pdb/(:segment)', 'Web\AdmissionController::update/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('pdb/(:segment)/stage', 'Web\AdmissionController::changeStage/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('pdb/(:segment)/activities', 'Web\AdmissionController::addActivity/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('pdb/(:segment)/convert', 'Web\AdmissionController::convert/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('pdb/(:segment)/delete', 'Web\AdmissionController::delete/$1', ['filter' => 'auth:admin,owner']);

    // Live Chat Native Pengunjung (Balas langsung dari dashboard + 1-klik ke Lead PDB)
    $routes->get('live-chat', 'Web\LiveChatController::index', ['filter' => 'auth:admin,owner']);
    $routes->get('live-chat/(:segment)/poll', 'Web\LiveChatController::poll/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('live-chat/(:segment)/reply', 'Web\LiveChatController::reply/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('live-chat/(:segment)/status', 'Web\LiveChatController::setStatus/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('live-chat/(:segment)/to-lead', 'Web\LiveChatController::toLead/$1', ['filter' => 'auth:admin,owner']);

    // Profil siswa / anak
    $routes->get('children/(:segment)', 'Web\ManageController::showStudent/$1');

    // Manajemen Multi-Cabang, Kelas, Siswa, Akun, & Privasi
    $routes->get('branches', 'Web\ManageController::branches', ['filter' => 'auth:owner']);
    $routes->post('branches', 'Web\ManageController::saveBranch', ['filter' => 'auth:owner']);
    $routes->post('branches/(:segment)', 'Web\ManageController::saveBranch/$1', ['filter' => 'auth:owner']);
    $routes->post('branches/(:segment)/delete', 'Web\ManageController::deleteBranch/$1', ['filter' => 'auth:owner']);
    $routes->post('branches/(:segment)/restore', 'Web\ManageController::restoreBranch/$1', ['filter' => 'auth:owner']);

    $routes->get('classes', 'Web\ManageController::classes', ['filter' => 'auth:admin,owner,teacher']);
    $routes->post('classes', 'Web\ManageController::saveClass', ['filter' => 'auth:admin,owner']);
    $routes->post('classes/(:segment)', 'Web\ManageController::saveClass/$1', ['filter' => 'auth:admin,owner']);

    $routes->get('students', 'Web\ManageController::students', ['filter' => 'auth:admin,owner,teacher']);
    $routes->post('students', 'Web\ManageController::saveStudent', ['filter' => 'auth:admin,owner']);
    $routes->post('students/(:segment)', 'Web\ManageController::saveStudent/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('students/(:segment)/delete', 'Web\ManageController::deleteStudent/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('students/(:segment)/restore', 'Web\ManageController::restoreStudent/$1', ['filter' => 'auth:admin,owner']);

    $routes->get('users', 'Web\ManageController::users', ['filter' => 'auth:admin,owner']);
    $routes->post('users', 'Web\ManageController::storeUser', ['filter' => 'auth:admin,owner']);
    $routes->post('users/(:segment)/update', 'Web\ManageController::updateUser/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('users/(:segment)/delete', 'Web\ManageController::deleteUser/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('users/(:segment)/restore', 'Web\ManageController::restoreUser/$1', ['filter' => 'auth:admin,owner']);
    $routes->post('users/(:segment)/toggle-status', 'Web\ManageController::toggleUserStatus/$1', ['filter' => 'auth:admin,owner']);

    $routes->get('privacy-requests', 'Web\ManageController::privacyRequests', ['filter' => 'auth:admin,owner']);
    $routes->post('privacy-requests/(:segment)/process', 'Web\ManageController::processPrivacyRequest/$1', ['filter' => 'auth:admin,owner']);

    // Notifikasi, FCM Web, Profil, & Dokumentasi REST API
    $routes->get('notifications', 'Web\AccountController::notifications');
    $routes->post('notifications/read', 'Web\AccountController::markRead');
    $routes->post('notifications/test-push', 'Web\AccountController::testPush');
    $routes->post('devices/register', 'Web\AccountController::registerDevice');

    $routes->get('profile', 'Web\AccountController::profile');
    $routes->post('profile/password', 'Web\AccountController::changePassword');
    $routes->post('profile/preferences', 'Web\AccountController::savePreferences');
    $routes->post('profile/photo-consent/(:segment)', 'Web\AccountController::toggleConsent/$1', ['filter' => 'auth:parent,admin,owner']);
    $routes->post('profile/deletion-request', 'Web\AccountController::requestDeletion', ['filter' => 'auth:parent']);

    $routes->get('api-docs', 'Web\AccountController::apiDocs', ['filter' => 'auth:admin,owner']);
});

// ---- REST API v1 (Siap Mobile Android/iOS — Bearer Token + RBAC) ----
$routes->group('api/v1', ['namespace' => 'App\Controllers\Api\V1'], static function (RouteCollection $routes): void {
    $routes->get('health', 'AuthApiController::health');
    $routes->get('theme', 'AuthApiController::activeTheme');
    $routes->get('landing', 'AuthApiController::landing');
    $routes->get('openapi.json', 'AuthApiController::openApi');
    $routes->post('auth/login', 'AuthApiController::login');
    $routes->post('auth/otp/request', 'AuthApiController::requestOtp');
    $routes->post('auth/otp/verify', 'AuthApiController::verifyOtp');
    $routes->post('auth/refresh', 'AuthApiController::refresh');

    $routes->group('', ['filter' => 'apiauth'], static function (RouteCollection $routes): void {
        $routes->post('auth/logout', 'AuthApiController::logout');
        $routes->get('me', 'AuthApiController::me');
        $routes->get('dashboard', 'AcademicApiController::dashboard');

        $routes->get('branches', 'AcademicApiController::branches');
        $routes->post('branches', 'AcademicApiController::createBranch', ['filter' => 'apiauth:owner']);
        $routes->get('classes', 'AcademicApiController::classes');
        $routes->get('students', 'AcademicApiController::students');
        $routes->get('students/(:segment)', 'AcademicApiController::studentDetail/$1');
        $routes->get('students/(:segment)/attendance', 'AcademicApiController::studentAttendance/$1');

        $routes->get('attendance/(:segment)', 'AcademicApiController::attendanceSheet/$1', ['filter' => 'apiauth:teacher,admin,owner']);
        $routes->post('attendance/(:segment)', 'AcademicApiController::saveAttendance/$1', ['filter' => 'apiauth:teacher,admin']);

        $routes->get('leaves', 'AcademicApiController::leaves');
        $routes->post('leaves', 'AcademicApiController::createLeave', ['filter' => 'apiauth:parent']);
        $routes->post('leaves/(:segment)/review', 'AcademicApiController::reviewLeave/$1', ['filter' => 'apiauth:teacher,admin']);

        $routes->get('feed', 'FeedBillingApiController::feed');
        $routes->post('feed', 'FeedBillingApiController::createPost', ['filter' => 'apiauth:teacher,admin,owner']);
        $routes->get('feed/(:segment)', 'FeedBillingApiController::showPost/$1', ['filter' => 'apiauth:teacher,admin,owner']);
        $routes->post('feed/(:segment)', 'FeedBillingApiController::updatePost/$1', ['filter' => 'apiauth:teacher,admin,owner']);
        $routes->patch('feed/(:segment)', 'FeedBillingApiController::updatePost/$1', ['filter' => 'apiauth:teacher,admin,owner']);
        $routes->delete('feed/(:segment)', 'FeedBillingApiController::deletePost/$1', ['filter' => 'apiauth:teacher,admin,owner']);

        $routes->get('milestones', 'FeedBillingApiController::milestones');
        $routes->post('milestones', 'FeedBillingApiController::createMilestone', ['filter' => 'apiauth:teacher,admin']);
        $routes->delete('milestones/(:segment)', 'FeedBillingApiController::deleteMilestone/$1', ['filter' => 'apiauth:teacher,admin,owner']);

        $routes->get('threads', 'FeedBillingApiController::threads');
        $routes->post('threads', 'FeedBillingApiController::startThread', ['filter' => 'apiauth:parent,teacher,admin']);
        $routes->get('threads/(:segment)', 'FeedBillingApiController::showThread/$1');
        $routes->post('threads/(:segment)/messages', 'FeedBillingApiController::replyThread/$1', ['filter' => 'apiauth:parent,teacher,admin']);

        $routes->get('invoices', 'FeedBillingApiController::invoices');
        $routes->post('invoices', 'FeedBillingApiController::createInvoices', ['filter' => 'apiauth:admin,owner']);
        $routes->get('invoices/(:segment)', 'FeedBillingApiController::invoiceDetail/$1');
        $routes->post('invoices/(:segment)/checkout', 'FeedBillingApiController::checkout/$1', ['filter' => 'apiauth:parent']);
        $routes->post('invoices/(:segment)/verify-manual', 'FeedBillingApiController::verifyManual/$1', ['filter' => 'apiauth:admin,owner']);

        $routes->get('reports/summary', 'FeedBillingApiController::reportSummary', ['filter' => 'apiauth:admin,owner']);

        $routes->get('notifications', 'FeedBillingApiController::notifications');
        $routes->post('notifications/read', 'FeedBillingApiController::markNotificationsRead');
        $routes->get('preferences', 'FeedBillingApiController::preferences');
        $routes->put('preferences', 'FeedBillingApiController::savePreferences');
        $routes->post('devices', 'FeedBillingApiController::registerDevice');
        $routes->delete('devices', 'FeedBillingApiController::unregisterDevice');

        $routes->patch('students/(:segment)/photo-consent', 'FeedBillingApiController::updatePhotoConsent/$1', ['filter' => 'apiauth:parent,admin,owner']);
        $routes->post('privacy/deletion-requests', 'FeedBillingApiController::requestDeletion', ['filter' => 'apiauth:parent']);
    });
});
