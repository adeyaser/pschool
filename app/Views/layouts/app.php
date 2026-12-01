<?php
/**
 * Layout utama PSchool:
 * - Mobile / iPhone: Topbar sticky safe-area + konten nyaman satu tangan + Bottom Nav tetap
 * - PC / Tablet lebar (>=960px): Sidebar tetap di kiri + area kerja luas
 *
 * @var array<string, mixed> $authUser
 * @var int                  $unreadCount
 * @var Config\Pschool       $psCfg
 * @var string               $activeNav
 * @var string               $pageTitle
 */
$role = $authUser['role'] ?? 'parent';

$navGroups = match ($role) {
    'owner' => [
        'Utama & Keuangan' => [
            ['key' => 'dashboard', 'href' => 'dashboard', 'icon' => 'grid',     'label' => 'Dasbor Yayasan'],
            ['key' => 'branches',  'href' => 'branches',  'icon' => 'building', 'label' => 'Cabang Sekolah'],
            ['key' => 'invoices',  'href' => 'invoices',  'icon' => 'receipt',  'label' => 'Tagihan & Kas'],
            ['key' => 'reports',   'href' => 'reports',   'icon' => 'chart',    'label' => 'Laporan & Ekspor'],
        ],
        'Akademik & Wali' => [
            ['key' => 'pdb',        'href' => 'pdb',        'icon' => 'award',    'label' => 'PDB / Siswa Baru'],
            ['key' => 'live-chat',  'href' => 'live-chat',  'icon' => 'chat',     'label' => 'Live Chat'],
            ['key' => 'classes',    'href' => 'classes',    'icon' => 'book',     'label' => 'Kelas & Guru'],
            ['key' => 'students',   'href' => 'students',   'icon' => 'users',    'label' => 'Data Siswa'],
            ['key' => 'attendance', 'href' => 'attendance', 'icon' => 'check-sq', 'label' => 'Pantau Absensi'],
            ['key' => 'milestones', 'href' => 'milestones', 'icon' => 'award',    'label' => 'Milestone Anak'],
            ['key' => 'feed',       'href' => 'feed',       'icon' => 'image',    'label' => 'Feed Aktivitas'],
            ['key' => 'messages',   'href' => 'messages',   'icon' => 'chat',     'label' => 'Pesan Wali–Guru'],
        ],
        'Sistem' => [
            ['key' => 'cms',      'href' => 'cms',              'icon' => 'globe',   'label' => 'CMS Landing Page'],
            ['key' => 'settings', 'href' => 'settings',         'icon' => 'sliders', 'label' => 'Pengaturan Sistem'],
            ['key' => 'themes',   'href' => 'themes',           'icon' => 'flag',    'label' => 'Tema Nasional'],
            ['key' => 'users',    'href' => 'users',            'icon' => 'shield',  'label' => 'Akun Staf & Wali'],
            ['key' => 'privacy',  'href' => 'privacy-requests', 'icon' => 'lock',    'label' => 'Privasi UU PDP'],
            ['key' => 'api-docs', 'href' => 'api-docs',         'icon' => 'code',    'label' => 'REST API Mobile'],
        ],
    ],
    'admin' => [
        'Utama & Keuangan' => [
            ['key' => 'dashboard', 'href' => 'dashboard', 'icon' => 'grid',    'label' => 'Dasbor Cabang'],
            ['key' => 'invoices',  'href' => 'invoices',  'icon' => 'receipt', 'label' => 'Tagihan & Kas'],
            ['key' => 'reports',   'href' => 'reports',   'icon' => 'chart',   'label' => 'Laporan & Ekspor'],
        ],
        'Akademik & Wali' => [
            ['key' => 'pdb',        'href' => 'pdb',            'icon' => 'award',    'label' => 'PDB / Siswa Baru'],
            ['key' => 'live-chat',  'href' => 'live-chat',      'icon' => 'chat',     'label' => 'Live Chat'],
            ['key' => 'classes',    'href' => 'classes',        'icon' => 'book',     'label' => 'Kelas & Guru'],
            ['key' => 'students',   'href' => 'students',       'icon' => 'users',    'label' => 'Data Siswa'],
            ['key' => 'attendance', 'href' => 'attendance',     'icon' => 'check-sq', 'label' => 'Absensi Harian'],
            ['key' => 'leaves',     'href' => 'leave-requests', 'icon' => 'calendar', 'label' => 'Izin & Sakit'],
            ['key' => 'milestones', 'href' => 'milestones',     'icon' => 'award',    'label' => 'Milestone Anak'],
            ['key' => 'feed',       'href' => 'feed',           'icon' => 'image',    'label' => 'Feed & Pengumuman'],
            ['key' => 'messages',   'href' => 'messages',       'icon' => 'chat',     'label' => 'Pesan Wali–Guru'],
        ],
        'Sistem' => [
            ['key' => 'cms',      'href' => 'cms',              'icon' => 'globe',   'label' => 'CMS Landing Page'],
            ['key' => 'settings', 'href' => 'settings',         'icon' => 'sliders', 'label' => 'Pengaturan Sistem'],
            ['key' => 'themes',   'href' => 'themes',           'icon' => 'flag',    'label' => 'Tema Nasional'],
            ['key' => 'users',    'href' => 'users',            'icon' => 'shield',  'label' => 'Akun Guru & Wali'],
            ['key' => 'privacy',  'href' => 'privacy-requests', 'icon' => 'lock',    'label' => 'Privasi UU PDP'],
            ['key' => 'api-docs', 'href' => 'api-docs',         'icon' => 'code',    'label' => 'REST API Mobile'],
        ],
    ],
    'teacher' => [
        'Kegiatan Kelas' => [
            ['key' => 'dashboard',  'href' => 'dashboard',  'icon' => 'home',     'label' => 'Kelas Saya'],
            ['key' => 'attendance', 'href' => 'attendance', 'icon' => 'check-sq', 'label' => 'Absensi Harian'],
            ['key' => 'feed',       'href' => 'feed',       'icon' => 'camera',   'label' => 'Posting Aktivitas'],
            ['key' => 'milestones', 'href' => 'milestones', 'icon' => 'award',    'label' => 'Milestone Anak'],
        ],
        'Siswa & Wali' => [
            ['key' => 'messages', 'href' => 'messages',       'icon' => 'chat',     'label' => 'Pesan Wali'],
            ['key' => 'leaves',   'href' => 'leave-requests', 'icon' => 'calendar', 'label' => 'Pengajuan Izin'],
            ['key' => 'students', 'href' => 'students',       'icon' => 'users',    'label' => 'Daftar Siswa'],
        ],
    ],
    default => [
        'Menu Anak' => [
            ['key' => 'dashboard',  'href' => 'dashboard',  'icon' => 'home',  'label' => 'Beranda'],
            ['key' => 'feed',       'href' => 'feed',       'icon' => 'image', 'label' => 'Aktivitas'],
            ['key' => 'milestones', 'href' => 'milestones', 'icon' => 'award', 'label' => 'Perkembangan'],
            ['key' => 'messages',   'href' => 'messages',   'icon' => 'chat',  'label' => 'Pesan Guru'],
        ],
        'Administrasi' => [
            ['key' => 'invoices', 'href' => 'invoices',       'icon' => 'receipt',  'label' => 'Tagihan'],
            ['key' => 'leaves',   'href' => 'leave-requests', 'icon' => 'calendar', 'label' => 'Izin Anak'],
        ],
    ],
};

// Bottom nav mobile bergaya dock melengkung 5 slot: 2 kiri · (+) Aksi Utama Tengah · 1 kanan · Menu.
$mobileDock = match ($role) {
    'owner' => [
        'left'   => [
            ['key' => 'dashboard', 'href' => 'dashboard', 'icon' => 'grid',     'label' => 'Dasbor'],
            ['key' => 'branches',  'href' => 'branches',  'icon' => 'building', 'label' => 'Cabang'],
        ],
        'center' => ['key' => 'feed', 'href' => 'feed#feedFormCard', 'label' => 'Posting'],
        'right'  => ['key' => 'invoices', 'href' => 'invoices', 'icon' => 'receipt', 'label' => 'Tagihan'],
    ],
    'admin' => [
        'left'   => [
            ['key' => 'dashboard', 'href' => 'dashboard', 'icon' => 'grid',  'label' => 'Dasbor'],
            ['key' => 'students',  'href' => 'students',  'icon' => 'users', 'label' => 'Siswa'],
        ],
        'center' => ['key' => 'feed', 'href' => 'feed#feedFormCard', 'label' => 'Posting'],
        'right'  => ['key' => 'invoices', 'href' => 'invoices', 'icon' => 'receipt', 'label' => 'Tagihan'],
    ],
    'teacher' => [
        'left'   => [
            ['key' => 'dashboard',  'href' => 'dashboard',  'icon' => 'home',     'label' => 'Kelas'],
            ['key' => 'attendance', 'href' => 'attendance', 'icon' => 'check-sq', 'label' => 'Absensi'],
        ],
        'center' => ['key' => 'feed', 'href' => 'feed#feedFormCard', 'label' => 'Posting'],
        'right'  => ['key' => 'messages', 'href' => 'messages', 'icon' => 'chat', 'label' => 'Pesan'],
    ],
    default => [
        'left'   => [
            ['key' => 'dashboard', 'href' => 'dashboard', 'icon' => 'home',  'label' => 'Beranda'],
            ['key' => 'feed',      'href' => 'feed',      'icon' => 'image', 'label' => 'Aktivitas'],
        ],
        'center' => ['key' => 'leaves', 'href' => 'leave-requests', 'label' => 'Izin'],
        'right'  => ['key' => 'invoices', 'href' => 'invoices', 'icon' => 'receipt', 'label' => 'Tagihan'],
    ],
};
$mobileTabKeys = array_merge(
    array_column($mobileDock['left'], 'key'),
    [$mobileDock['center']['key'], $mobileDock['right']['key']]
);
$isDrawerActive = ! in_array($activeNav, $mobileTabKeys, true);
$brand       = $appBrand ?? app_brand();
$themeData   = $activeTheme ?? ['active' => false, 'palette_key' => 'default', 'palette' => ['primary_600' => '#2F6F6B', 'primary_700' => '#245855', 'primary_50' => '#EEF6F5', 'accent_500' => '#F2A541', 'stripe' => ''], 'source' => 'default'];
$themeKey    = $themeData['palette_key'] ?? 'default';
$palVars     = $themeData['palette'] ?? [];
$themeColor  = $palVars['primary_600'] ?? '#2F6F6B';
$themeP700   = $palVars['primary_700'] ?? '#245855';
$themeP50    = $palVars['primary_50'] ?? '#EEF6F5';
$themeAcc    = $palVars['accent_500'] ?? '#F2A541';
$themeTxtPri = $palVars['text_primary'] ?? '#1C2226';
$themeTxtSec = $palVars['text_secondary'] ?? '#5B666B';
$themeOnPri  = $palVars['text_on_primary'] ?? '#FFFFFF';
$themeStripe = $palVars['stripe'] ?? '';
$themeBgUrl  = $themeData['bg_image_url'] ?? null;
$themeBgOp   = number_format(min(0.45, max(0.05, ((int) ($themeData['bg_opacity'] ?? 22)) / 100)), 2, '.', '');
$inlineVars  = sprintf(
    '--primary-600:%s;--primary-700:%s;--primary-50:%s;--accent-500:%s;--neutral-900:%s;--neutral-600:%s;--on-primary:%s;--primary-border:color-mix(in srgb, %s 24%%, #FFFFFF);',
    esc($themeColor, 'attr'),
    esc($themeP700, 'attr'),
    esc($themeP50, 'attr'),
    esc($themeAcc, 'attr'),
    esc($themeTxtPri, 'attr'),
    esc($themeTxtSec, 'attr'),
    esc($themeOnPri, 'attr'),
    esc($themeColor, 'attr')
);
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= esc($themeKey, 'attr') ?>" style="<?= $inlineVars ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="description" content="<?= esc($brand['app_tagline'], 'attr') ?>">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="<?= esc($themeColor, 'attr') ?>">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="<?= esc($brand['app_short_name'], 'attr') ?>">
  <link rel="manifest" href="<?= site_url('app.webmanifest') ?>">
  <link rel="apple-touch-icon" href="<?= esc($brand['apple_touch_icon_url'], 'attr') ?>">
  <link rel="icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link rel="shortcut icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link rel="icon" type="image/png" sizes="192x192" href="<?= esc($brand['icon_192_url'], 'attr') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
  <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet"></noscript>
  <link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
  <title><?= esc($pageTitle) ?> — <?= esc($brand['app_name']) ?></title>
</head>
<body>
  <?php if (! empty($themeBgUrl)): ?>
    <div class="theme-bg-layer" style="background-image:url('<?= esc($themeBgUrl, 'attr') ?>');opacity:<?= $themeBgOp ?>" aria-hidden="true"></div>
  <?php endif; ?>
  <!-- Sprite ikon SVG sebaris: nol permintaan HTTP tambahan -->
  <svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
    <symbol id="i-home" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z"/></symbol>
    <symbol id="i-grid" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></symbol>
    <symbol id="i-building" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M8 10h.01M16 10h.01M12 10h.01M8 14h.01M16 14h.01M12 14h.01"/></symbol>
    <symbol id="i-book" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></symbol>
    <symbol id="i-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
    <symbol id="i-user" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
    <symbol id="i-check-sq" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></symbol>
    <symbol id="i-image" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></symbol>
    <symbol id="i-camera" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></symbol>
    <symbol id="i-receipt" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1-2-1z"/><line x1="8" y1="9" x2="16" y2="9"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="12" y2="17"/></symbol>
    <symbol id="i-calendar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></symbol>
    <symbol id="i-bell" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></symbol>
    <symbol id="i-code" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></symbol>
    <symbol id="i-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></symbol>
    <symbol id="i-medical" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm4 11h-3v3h-2v-3H8v-2h3V8h2v3h3z"/></symbol>
    <symbol id="i-alert" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></symbol>
    <symbol id="i-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></symbol>
    <symbol id="i-minus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/></symbol>
    <symbol id="i-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></symbol>
    <symbol id="i-logout" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></symbol>
    <symbol id="i-wifi-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="1" y1="1" x2="23" y2="23"/><path d="M16.72 11.06A10.94 10.94 0 0 1 19 12.55"/><path d="M5 12.55a10.94 10.94 0 0 1 5.17-2.39"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></symbol>
    <symbol id="i-award" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></symbol>
    <symbol id="i-chat" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></symbol>
    <symbol id="i-chart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></symbol>
    <symbol id="i-file" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></symbol>
    <symbol id="i-flag" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></symbol>
    <symbol id="i-sliders" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></symbol>
    <symbol id="i-globe" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></symbol>
  </svg>

  <div class="app-shell">
    <!-- Sidebar Desktop Ringkas & Terkategori (>=960px) -->
    <aside class="app-sidebar" aria-label="Menu utama">
      <a href="<?= site_url('dashboard') ?>" class="sidebar-brand">
        <?php if (! empty($brand['logo_url'])): ?>
          <img src="<?= esc($brand['logo_url'], 'attr') ?>" alt="" class="brand-logo" width="30" height="30">
        <?php else: ?>
          <span class="brand-mark"><?= esc($brand['initials']) ?></span>
        <?php endif; ?>
        <div style="min-width:0">
          <div class="sidebar-brand__title"><?= esc($brand['app_name']) ?></div>
          <div class="sidebar-brand__sub"><?= esc(role_label($role)) ?></div>
        </div>
      </a>

      <nav class="sidebar-nav">
        <?php foreach ($navGroups as $groupTitle => $items): ?>
          <div class="nav-group">
            <div class="nav-group-label"><?= esc($groupTitle) ?></div>
            <?php foreach ($items as $item): ?>
              <a href="<?= site_url($item['href']) ?>" class="<?= $activeNav === $item['key'] ? 'is-active' : '' ?>">
                <?= icon($item['icon'], 17) ?>
                <span><?= esc($item['label']) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </nav>

      <div class="sidebar-user">
        <a href="<?= site_url('profile') ?>" class="sidebar-user__profile <?= $activeNav === 'profile' ? 'is-active' : '' ?>" title="Profil & Pengaturan">
          <span class="avatar avatar--sm"><?= esc(initials($authUser['full_name'])) ?></span>
          <div style="min-width:0;flex:1">
            <div class="sidebar-user__name"><?= esc($authUser['full_name']) ?></div>
            <div class="sidebar-user__meta">Profil & Pengaturan</div>
          </div>
        </a>
        <form method="post" action="<?= site_url('logout') ?>" data-logout-form>
          <?= csrf_field() ?>
          <input type="hidden" name="fcm_token" value="">
          <button type="submit" class="icon-btn icon-btn--compact" title="Keluar dari Akun" aria-label="Keluar dari Akun">
            <?= icon('logout', 17) ?>
          </button>
        </form>
      </div>
    </aside>

    <!-- Badan Utama -->
    <div class="app-body">
      <?php if ($themeStripe !== ''): ?>
        <div class="national-ribbon" style="background:<?= esc($themeStripe, 'attr') ?>" aria-hidden="true"></div>
      <?php endif; ?>
      <header class="app-topbar">
        <div class="topbar-inner">
          <div class="topbar-brand">
            <button type="button" class="icon-btn icon-btn--compact hide-desktop" data-nav-open aria-controls="mobileNavDrawer" aria-expanded="false" aria-label="Buka menu navigasi">
              <?= icon('menu', 20) ?>
            </button>
            <div style="min-width:0">
              <div class="topbar-title"><?= esc($pageTitle) ?></div>
              <div class="topbar-sub"><?= esc($authUser['full_name']) ?> · <?= esc(role_label($role)) ?></div>
            </div>
          </div>

          <div class="topbar-actions">
            <a href="<?= site_url('notifications') ?>" class="icon-btn icon-btn--compact <?= $activeNav === 'notifications' ? 'is-active' : '' ?>" aria-label="Notifikasi<?= $unreadCount > 0 ? " ({$unreadCount} belum dibaca)" : '' ?>">
              <?= icon('bell', 19) ?>
              <?php if ($unreadCount > 0): ?>
                <span class="badge-dot"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
              <?php endif; ?>
            </a>
            <a href="<?= site_url('profile') ?>" class="topbar-avatar hide-desktop <?= $activeNav === 'profile' ? 'is-active' : '' ?>" aria-label="Profil & Pengaturan">
              <?= esc(initials($authUser['full_name'])) ?>
            </a>
          </div>
        </div>
      </header>

      <div class="offline-banner" role="status" aria-live="polite">
        <?= icon('wifi-off', 18) ?>
        <span id="offlineBannerText">Mode offline — perubahan absensi tetap tersimpan di perangkat.</span>
      </div>

      <main class="app-main" id="mainContent">
        <?php if (in_array($activeNav, ['dashboard', 'feed', 'themes'], true) || ($themeData['source'] ?? '') === 'preview'): ?>
          <?= view('partials/national_banner', ['activeTheme' => $themeData]) ?>
        <?php endif; ?>

        <?php if (session()->getFlashdata('success')): ?>
          <div class="alert alert--success" role="status" style="margin-bottom:16px">
            <?= icon('check', 18) ?>
            <div><?= esc((string) session()->getFlashdata('success')) ?></div>
          </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
          <div class="alert alert--danger" role="alert" style="margin-bottom:16px">
            <?= icon('alert', 18) ?>
            <div><?= esc((string) session()->getFlashdata('error')) ?></div>
          </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
      </main>
    </div>
  </div>

  <!-- Navigasi Bawah Mobile Bergaya Dock Melengkung + Tombol Tengah Mengambang (+) -->
  <nav class="bottom-nav" aria-label="Navigasi bawah">
    <?php foreach ($mobileDock['left'] as $tab): ?>
      <a href="<?= site_url($tab['href']) ?>" class="bottom-nav__item <?= $activeNav === $tab['key'] ? 'is-active' : '' ?>">
        <span class="bottom-nav__icon"><?= icon($tab['icon'], 21) ?></span>
        <span><?= esc($tab['label']) ?></span>
      </a>
    <?php endforeach; ?>

    <a href="<?= site_url($mobileDock['center']['href']) ?>" class="bottom-nav__fab-slot <?= $activeNav === $mobileDock['center']['key'] ? 'is-active' : '' ?>" aria-label="<?= esc($mobileDock['center']['label'], 'attr') ?>">
      <span class="bottom-nav__fab"><?= icon('plus', 24) ?></span>
      <span class="bottom-nav__fab-label"><?= esc($mobileDock['center']['label']) ?></span>
    </a>

    <a href="<?= site_url($mobileDock['right']['href']) ?>" class="bottom-nav__item <?= $activeNav === $mobileDock['right']['key'] ? 'is-active' : '' ?>">
      <span class="bottom-nav__icon"><?= icon($mobileDock['right']['icon'], 21) ?></span>
      <span><?= esc($mobileDock['right']['label']) ?></span>
    </a>

    <button type="button" class="bottom-nav__item <?= $isDrawerActive ? 'is-active' : '' ?>" data-nav-open aria-controls="mobileNavDrawer" aria-expanded="false">
      <span class="bottom-nav__icon">
        <?= icon('menu', 21) ?>
        <?php if ($unreadCount > 0): ?>
          <span class="bottom-nav__dot" aria-hidden="true"></span>
        <?php endif; ?>
      </span>
      <span>Menu</span>
    </button>
  </nav>

  <!-- Laci Navigasi Mobile Ringkas & Terkategori -->
  <div class="nav-drawer-backdrop hide-desktop" id="mobileNavBackdrop" data-nav-close aria-hidden="true"></div>
  <aside class="nav-drawer hide-desktop" id="mobileNavDrawer" aria-label="Menu lengkap aplikasi" aria-hidden="true">
    <div class="nav-drawer__head">
      <div class="row" style="gap:8px;min-width:0">
        <?php if (! empty($brand['logo_url'])): ?>
          <img src="<?= esc($brand['logo_url'], 'attr') ?>" alt="" class="brand-logo" width="30" height="30">
        <?php else: ?>
          <span class="brand-mark" style="width:30px;height:30px;font-size:0.75rem"><?= esc($brand['initials']) ?></span>
        <?php endif; ?>
        <div style="min-width:0">
          <div style="font-weight:700;font-size:0.9375rem;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= esc($brand['app_name']) ?></div>
          <div style="font-size:0.6875rem;color:var(--neutral-600)"><?= esc(role_label($role)) ?></div>
        </div>
      </div>
      <button type="button" class="icon-btn icon-btn--compact" data-nav-close aria-label="Tutup menu">
        <?= icon('x', 18) ?>
      </button>
    </div>

    <nav class="nav-drawer__body">
      <?php foreach ($navGroups as $groupTitle => $items): ?>
        <div class="nav-group">
          <div class="nav-group-label"><?= esc($groupTitle) ?></div>
          <?php foreach ($items as $item): ?>
            <a href="<?= site_url($item['href']) ?>" class="<?= $activeNav === $item['key'] ? 'is-active' : '' ?>">
              <?= icon($item['icon'], 17) ?>
              <span><?= esc($item['label']) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>

      <div class="nav-group">
        <div class="nav-group-label">Akun</div>
        <a href="<?= site_url('notifications') ?>" class="<?= $activeNav === 'notifications' ? 'is-active' : '' ?>">
          <?= icon('bell', 17) ?>
          <span style="flex:1">Notifikasi</span>
          <?php if ($unreadCount > 0): ?>
            <span class="nav-count"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
          <?php endif; ?>
        </a>
        <a href="<?= site_url('profile') ?>" class="<?= $activeNav === 'profile' ? 'is-active' : '' ?>">
          <?= icon('user', 17) ?>
          <span>Profil & Pengaturan</span>
        </a>
      </div>
    </nav>

    <div class="nav-drawer__foot">
      <div style="min-width:0;flex:1">
        <div style="font-size:0.8125rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= esc($authUser['full_name']) ?></div>
        <div style="font-size:0.6875rem;color:var(--neutral-600);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= esc($authUser['email'] ?: $authUser['phone']) ?></div>
      </div>
      <form method="post" action="<?= site_url('logout') ?>" data-logout-form>
        <?= csrf_field() ?>
        <input type="hidden" name="fcm_token" value="">
        <button type="submit" class="btn btn-sm btn-danger" style="min-height:32px;padding:4px 10px;font-size:0.75rem">
          <?= icon('logout', 14) ?> Keluar
        </button>
      </form>
    </div>
  </aside>

  <!-- Lightbox Foto & Snackbar -->
  <div class="lightbox" id="psLightbox" role="dialog" aria-modal="true" aria-label="Pratinjau foto">
    <button type="button" class="lightbox-close" data-lightbox-close aria-label="Tutup pratinjau">&times;</button>
    <img id="psLightboxImg" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" width="1" height="1" alt="Pratinjau foto aktivitas">
  </div>
  <div class="snackbar" id="psSnackbar" role="status" aria-live="polite"></div>

  <script>
    window.PSCHOOL = <?= json_encode([
        'swUrl'             => base_url('sw.js'),
        'offlineUrl'        => site_url('offline'),
        'feedUrl'           => site_url('feed'),
        'attSaveUrl'        => site_url('attendance/save'),
        'deviceRegisterUrl' => site_url('devices/register'),
        'fcmSwUrl'          => site_url('firebase-messaging-sw.js'),
        'icon192Url'        => $brand['icon_192_url'],
        'csrfName'          => csrf_token(),
        'csrfHeader'        => config('Security')->headerName,
        'csrfHash'          => csrf_hash(),
        'imageMaxKb'        => $psCfg->imageMaxKb,
        'videoMaxKb'        => $psCfg->videoMaxKb,
        'videoMaxSeconds'   => $psCfg->videoMaxSeconds,
        'docMaxKb'          => $psCfg->docMaxKb,
        'maxFilesPerPost'   => $psCfg->maxFilesPerPost,
        'isRootScreen'      => $activeNav === 'dashboard',
        'fcmWeb'            => $psCfg->fcmWebEnabled() ? [
            'apiKey'    => $psCfg->fcmWebApiKey,
            'authDomain'=> $psCfg->fcmWebAuthDomain,
            'projectId' => $psCfg->fcmProjectId,
            'senderId'  => $psCfg->fcmWebMessagingSenderId,
            'appId'     => $psCfg->fcmWebAppId,
            'vapidKey'  => $psCfg->fcmWebVapidKey,
        ] : null,
    ], JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="<?= asset('assets/app.js') ?>" defer></script>
  <?php if (! empty($brand['tawk_embed_url']) && ($brand['tawk_scope'] ?? 'landing') === 'all'): ?>
    <script>
      (function () {
        var loaded = false;
        function loadTawk() {
          if (loaded) return;
          loaded = true;
          window.Tawk_API = window.Tawk_API || {};
          window.Tawk_LoadStart = new Date();
          var s = document.createElement('script');
          s.async = true;
          s.src = <?= json_encode($brand['tawk_embed_url'], JSON_UNESCAPED_SLASHES) ?>;
          s.charset = 'UTF-8';
          s.setAttribute('crossorigin', '*');
          document.body.appendChild(s);
        }
        ['pointerdown', 'scroll', 'keydown'].forEach(function (ev) {
          window.addEventListener(ev, loadTawk, { once: true, passive: true });
        });
        window.addEventListener('load', function () {
          setTimeout(loadTawk, 3500);
        });
      })();
    </script>
  <?php endif; ?>
  <?= view('partials/pwa_install_banner', ['appBrand' => $brand, 'aboveDock' => true]) ?>
</body>
</html>
