<?php
/**
 * Landing Page Company Profile Publik (Standar Tema WordPress Astra)
 * Seluruh konten dikelola melalui CMS (/cms) dan warna/latar otomatis mengikuti Tema Hari Nasional (/themes) bila aktif.
 *
 * @var array<string, mixed> $landing
 * @var array<string, mixed> $appBrand
 * @var array<string, mixed> $activeTheme
 * @var bool                 $isLoggedIn
 */
$brand    = $appBrand ?? app_brand();
$sec      = $landing['sections'];
$items    = $landing['items'];
$branches = $landing['branches'] ?? [];

$astra     = $sec['astra_style']['meta'] ?? [];
$astWidth  = in_array($astra['container_width'] ?? '1200', ['1140', '1200', '1280'], true) ? $astra['container_width'] : '1200';
$astRadius = max(2, min(12, (int) ($astra['button_radius'] ?? 6)));

$tData     = $activeTheme ?? ['active' => false, 'palette_key' => 'default', 'palette' => []];
$tActive   = ! empty($tData['active']);
$tPal      = $tData['palette'] ?? [];
$tEvent    = $tData['event'] ?? null;
$tStripe   = $tActive ? (string) ($tPal['stripe'] ?? '') : '';
$tBgUrl    = $tActive ? ($tData['bg_image_url'] ?? null) : null;
$tBgOp     = number_format(min(0.60, max(0.36, (((int) ($tData['bg_opacity'] ?? 22)) * 2.2) / 100)), 2, '.', '');

// Bila Tema Hari Nasional sedang aktif, warna landing page otomatis mengikuti palet Hari Besar tersebut.
$astPri    = $tActive && ! empty($tPal['primary_600']) ? $tPal['primary_600'] : ($astra['primary_color'] ?? '#2F6F6B');
$astPriD   = $tActive && ! empty($tPal['primary_700']) ? $tPal['primary_700'] : '';
$astAcc    = $tActive && ! empty($tPal['accent_500'])  ? $tPal['accent_500']  : ($astra['accent_color'] ?? '#E08E2B');
$astTint   = $tActive && ! empty($tPal['primary_50'])  ? $tPal['primary_50']  : ($astra['surface_tint'] ?? '#F6F8F8');
$astInk    = $tActive && ! empty($tPal['text_primary'])    ? $tPal['text_primary']    : '#1C2226';
$astMuted  = $tActive && ! empty($tPal['text_secondary'])  ? $tPal['text_secondary']  : '#58646B';
$astOnPri  = $tActive && ! empty($tPal['text_on_primary']) ? $tPal['text_on_primary'] : '#FFFFFF';

$hero    = $sec['hero'];
$mont    = $sec['montessori'];
$about   = $sec['about'];
$vm      = $sec['vision_mission'];
$contact = $sec['contact'];

$waRaw   = preg_replace('/[^0-9]/', '', (string) ($contact['meta']['whatsapp'] ?? '')) ?? '';
$waNum   = str_starts_with($waRaw, '0') ? ('62' . substr($waRaw, 1)) : $waRaw;
$waMsg   = trim((string) ($contact['meta']['whatsapp_message'] ?? ''));
if ($waMsg === '') {
    $waMsg = 'Halo, saya ingin menjadwalkan kunjungan sekolah di ' . $brand['app_name'] . '.';
}
$waLabel = trim((string) ($contact['meta']['whatsapp_label'] ?? '')) ?: 'Hubungi via WhatsApp';
$waUrl   = $waNum !== '' ? 'https://wa.me/' . $waNum . '?text=' . rawurlencode($waMsg) : '#kontak';

$aboutHighlights = array_values(array_filter(array_map('trim', explode("\n", (string) ($about['meta']['highlights'] ?? '')))));
$missionLines    = array_values(array_filter(array_map('trim', explode("\n", (string) ($vm['meta']['missions'] ?? '')))));

$cssVars = sprintf(
    '--ast-container:%spx;--ast-primary:%s;--ast-primary-d:%s;--ast-accent:%s;--ast-tint:%s;--ast-ink:%s;--ast-muted:%s;--ast-on-primary:%s;--ast-radius:%dpx;',
    $astWidth,
    esc($astPri, 'attr'),
    $astPriD !== '' ? esc($astPriD, 'attr') : 'color-mix(in srgb, ' . esc($astPri, 'attr') . ' 82%, #000000)',
    esc($astAcc, 'attr'),
    esc($astTint, 'attr'),
    esc($astInk, 'attr'),
    esc($astMuted, 'attr'),
    esc($astOnPri, 'attr'),
    $astRadius
);
$seoTitle = $brand['app_name'] . ' — ' . $brand['app_tagline'];
$seoDesc  = trim($hero['subtitle'] . ($hero['body'] !== '' ? '. ' . mb_strimwidth($hero['body'], 0, 120, '...') : '')) ?: $brand['app_tagline'];
$seoUrl   = site_url('/');
$seoImg   = $hero['image_url'] ?: $brand['icon_512_url'];
$jsonLd   = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Preschool',
    'name'        => $brand['app_name'],
    'description' => $seoDesc,
    'url'         => $seoUrl,
    'logo'        => $brand['logo_url'] ?: $brand['icon_512_url'],
    'image'       => $seoImg,
    'telephone'   => (string) ($contact['meta']['phone'] ?? ''),
    'email'       => (string) ($contact['meta']['email'] ?? ''),
    'address'     => [
        '@type'           => 'PostalAddress',
        'streetAddress'   => (string) ($contact['meta']['address'] ?? ''),
        'addressCountry'  => 'ID',
    ],
];
if ($branches !== []) {
    $jsonLd['department'] = array_map(static fn (array $b): array => [
        '@type'     => 'Preschool',
        'name'      => (string) $b['name'],
        'telephone' => (string) ($b['phone'] ?? ''),
        'address'   => ['@type' => 'PostalAddress', 'streetAddress' => (string) ($b['address'] ?? ''), 'addressCountry' => 'ID'],
    ], $branches);
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= esc((string) ($tData['palette_key'] ?? 'default'), 'attr') ?>" style="<?= $cssVars ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="<?= esc($astPri, 'attr') ?>">
  <meta name="robots" content="index, follow">
  <meta name="description" content="<?= esc($seoDesc, 'attr') ?>">
  <link rel="canonical" href="<?= esc($seoUrl, 'attr') ?>">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="id_ID">
  <meta property="og:site_name" content="<?= esc($brand['app_name'], 'attr') ?>">
  <meta property="og:title" content="<?= esc($seoTitle, 'attr') ?>">
  <meta property="og:description" content="<?= esc($seoDesc, 'attr') ?>">
  <meta property="og:url" content="<?= esc($seoUrl, 'attr') ?>">
  <meta property="og:image" content="<?= esc($seoImg, 'attr') ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= esc($seoTitle, 'attr') ?>">
  <meta name="twitter:description" content="<?= esc($seoDesc, 'attr') ?>">
  <meta name="twitter:image" content="<?= esc($seoImg, 'attr') ?>">
  <link rel="manifest" href="<?= site_url('app.webmanifest') ?>">
  <link rel="apple-touch-icon" href="<?= esc($brand['apple_touch_icon_url'], 'attr') ?>">
  <link rel="icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link rel="shortcut icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link rel="icon" type="image/png" sizes="192x192" href="<?= esc($brand['icon_192_url'], 'attr') ?>">
  <?php if (! empty($hero['image_url'])): ?>
    <link rel="preload" as="image" href="<?= esc($hero['image_url'], 'attr') ?>" fetchpriority="high">
  <?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
  <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>
  <link rel="stylesheet" href="<?= asset('assets/landing.css') ?>">
  <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  <title><?= esc($seoTitle) ?></title>
</head>
<body>
  <a href="#main-content" class="ast-skip-link">Lewati ke konten utama</a>
  <!-- Astra Sticky Header -->
  <header class="ast-header">
    <?php if ($tStripe !== ''): ?>
      <div class="ast-national-ribbon" style="background:<?= esc($tStripe, 'attr') ?>" aria-hidden="true"></div>
    <?php endif; ?>
    <div class="ast-container ast-header__inner">
      <a href="#home" class="ast-brand">
        <?php if (! empty($brand['logo_url'])): ?>
          <img src="<?= esc($brand['logo_url'], 'attr') ?>" alt="Logo <?= esc($brand['app_name'], 'attr') ?>" class="ast-brand__logo" width="36" height="36">
        <?php else: ?>
          <span class="ast-brand__mark"><?= esc($brand['initials']) ?></span>
        <?php endif; ?>
        <div style="min-width:0">
          <div class="ast-brand__name"><?= esc($brand['app_name']) ?></div>
          <div class="ast-brand__sub"><?= esc($brand['app_tagline']) ?></div>
        </div>
      </a>

      <nav class="ast-nav" aria-label="Navigasi utama">
        <a href="#home">Home</a>
        <?php if ($mont['is_visible']): ?><a href="#montessori">Montessori</a><?php endif; ?>
        <a href="#program">Program</a>
        <?php if ($about['is_visible']): ?><a href="#tentang">Tentang</a><?php endif; ?>
        <?php if ($vm['is_visible']): ?><a href="#visi-misi">Visi & Misi</a><?php endif; ?>
        <a href="#fasilitas">Fasilitas</a>
        <a href="#galeri">Galeri</a>
        <a href="#tim-pengajar">Tim Pengajar</a>
      </nav>

      <div class="ast-header__actions">
        <a href="<?= site_url($isLoggedIn ? 'dashboard' : 'login') ?>" class="ast-btn ast-btn--primary ast-btn--sm">
          <?= $isLoggedIn ? 'Buka Dasbor' : 'Masuk Portal' ?>
        </a>
        <button type="button" class="ast-menu-toggle" id="astMenuBtn" aria-expanded="false" aria-controls="astMobileNav" aria-label="Buka menu navigasi">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
      </div>
    </div>

    <nav class="ast-mobile-nav" id="astMobileNav" aria-label="Navigasi mobile">
      <div class="ast-mobile-nav__links">
        <a href="#home" data-ast-link>Home</a>
        <?php if ($mont['is_visible']): ?><a href="#montessori" data-ast-link>Montessori</a><?php endif; ?>
        <a href="#program" data-ast-link>Program</a>
        <?php if ($about['is_visible']): ?><a href="#tentang" data-ast-link>Tentang</a><?php endif; ?>
        <?php if ($vm['is_visible']): ?><a href="#visi-misi" data-ast-link>Visi & Misi</a><?php endif; ?>
        <a href="#fasilitas" data-ast-link>Fasilitas</a>
        <a href="#galeri" data-ast-link>Galeri Kegiatan</a>
        <a href="#tim-pengajar" data-ast-link>Tim Pengajar</a>
      </div>
      <a href="<?= esc($waUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="ast-btn ast-btn--outline ast-btn--sm" style="width:100%">
        <?= esc($hero['meta']['cta_primary'] ?? 'Jadwalkan Kunjungan') ?>
      </a>
    </nav>
  </header>

  <main id="main-content">
    <?php if ($tActive && is_array($tEvent) && ! empty($tEvent['name'])): ?>
      <div class="ast-holiday-bar" role="status">
        <div class="ast-container ast-holiday-bar__inner">
          <span class="ast-holiday-bar__badge"><?= esc($tEvent['name']) ?></span>
          <span><?= esc($tEvent['greeting'] ?? '') ?></span>
        </div>
      </div>
    <?php endif; ?>

    <!-- 1. HOME / HERO -->
    <section id="home" class="ast-hero">
      <?php if (! empty($tBgUrl)): ?>
        <div class="ast-hero__theme-bg" style="background-image:url('<?= esc($tBgUrl, 'attr') ?>');opacity:<?= $tBgOp ?>" aria-hidden="true"></div>
      <?php endif; ?>
      <div class="ast-container" style="position:relative;z-index:1">
        <div class="ast-hero__grid">
          <div>
            <?php if (! empty($hero['meta']['eyebrow'])): ?>
              <span class="ast-eyebrow"><?= esc($hero['meta']['eyebrow']) ?></span>
            <?php endif; ?>
            <h1><?= esc($hero['title']) ?></h1>
            <?php if ($hero['subtitle'] !== ''): ?>
              <div class="ast-hero__sub"><?= esc($hero['subtitle']) ?></div>
            <?php endif; ?>
            <?php if ($hero['body'] !== ''): ?>
              <p class="ast-hero__desc"><?= esc($hero['body']) ?></p>
            <?php endif; ?>
            <div class="ast-hero__cta">
              <a href="<?= esc($waUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="ast-btn ast-btn--primary">
                <?= esc($hero['meta']['cta_primary'] ?? 'Jadwalkan Kunjungan') ?>
              </a>
              <a href="#program" class="ast-btn ast-btn--outline">
                <?= esc($hero['meta']['cta_secondary'] ?? 'Lihat Program Kami') ?>
              </a>
            </div>
          </div>

          <div class="ast-hero__media">
            <?php if (! empty($hero['image_url'])): ?>
              <img src="<?= esc($hero['image_url'], 'attr') ?>" alt="<?= esc($hero['title'], 'attr') ?>" width="960" height="717" fetchpriority="high" decoding="sync">
              <div class="ast-media-badge">
                <div>
                  <strong>Lingkungan Montessori Ramah Anak</strong>
                  <span><?= count($branches) > 0 ? count($branches) . ' Cabang Aktif · ' : '' ?>Laporan Harian Digital untuk Wali</span>
                </div>
                <span class="ast-badge" style="margin:0;align-self:center">Terverifikasi</span>
              </div>
            <?php else: ?>
              <!-- Ilustrasi Montessori Geometris Ringan (0 KB eksternal, dapat diganti foto di /cms) -->
              <svg viewBox="0 0 640 480" width="100%" height="100%" role="img" aria-label="Ilustrasi ruang belajar Montessori">
                <rect width="640" height="480" fill="#F4F7F6"/>
                <circle cx="520" cy="96" r="64" fill="var(--ast-accent)" opacity="0.18"/>
                <circle cx="110" cy="400" r="88" fill="var(--ast-primary)" opacity="0.10"/>
                <!-- Menara Merah Muda / Balok Montessori -->
                <rect x="118" y="318" width="136" height="48" rx="6" fill="var(--ast-primary)" opacity="0.88"/>
                <rect x="134" y="268" width="104" height="44" rx="6" fill="var(--ast-primary)" opacity="0.72"/>
                <rect x="150" y="224" width="72" height="38" rx="6" fill="var(--ast-primary)" opacity="0.55"/>
                <rect x="166" y="188" width="40" height="30" rx="5" fill="var(--ast-accent)" opacity="0.85"/>
                <!-- Kartu Info Mengambang -->
                <rect x="306" y="138" width="230" height="110" rx="10" fill="#FFFFFF" stroke="#E3E8EC" stroke-width="2"/>
                <rect x="328" y="162" width="110" height="12" rx="4" fill="var(--ast-primary)" opacity="0.85"/>
                <rect x="328" y="186" width="182" height="8" rx="4" fill="#CBD5DB"/>
                <rect x="328" y="204" width="146" height="8" rx="4" fill="#CBD5DB"/>
                <rect x="306" y="270" width="230" height="96" rx="10" fill="#FFFFFF" stroke="#E3E8EC" stroke-width="2"/>
                <circle cx="344" cy="318" r="22" fill="var(--ast-accent)" opacity="0.22"/>
                <rect x="380" y="302" width="124" height="10" rx="4" fill="#1C2226" opacity="0.75"/>
                <rect x="380" y="322" width="96" height="8" rx="4" fill="#94A3AD"/>
              </svg>
            <?php endif; ?>
          </div>
        </div>

        <!-- Bar Statistik Keunggulan -->
        <div class="ast-stats">
          <?php for ($i = 1; $i <= 4; $i++): ?>
            <?php $sv = trim((string) ($hero['meta']["stat_{$i}_val"] ?? '')); $sl = trim((string) ($hero['meta']["stat_{$i}_lbl"] ?? '')); ?>
            <?php if ($sv !== '' || $sl !== ''): ?>
              <div class="ast-stat-card">
                <div class="ast-stat-card__val"><?= esc($sv) ?></div>
                <div class="ast-stat-card__lbl"><?= esc($sl) ?></div>
              </div>
            <?php endif; ?>
          <?php endfor; ?>
        </div>
      </div>
    </section>

    <!-- PAMFLET HARI BESAR (Tampil Jelas & Tebal Saat Tema Hari Nasional Aktif) -->
    <?php if ($tActive && is_array($tEvent) && ! empty($tEvent['name'])): ?>
      <section class="ast-pamphlet-wrap" aria-label="Pamflet Peringatan Hari Nasional">
        <div class="ast-container">
          <div class="ast-pamphlet">
            <?php if (! empty($tBgUrl)): ?>
              <div class="ast-pamphlet__poster">
                <button type="button" class="ast-zoom-btn" data-ast-zoom="<?= esc($tBgUrl, 'attr') ?>" data-ast-alt="Pamflet <?= esc($tEvent['name'], 'attr') ?>" aria-label="Perbesar pamflet <?= esc($tEvent['name'], 'attr') ?>">
                  <img
                    src="<?= esc($tBgUrl, 'attr') ?>"
                    alt="Pamflet <?= esc($tEvent['name'], 'attr') ?>"
                    width="900"
                    height="600"
                    loading="lazy"
                    decoding="async">
                </button>
                <span class="ast-pamphlet__zoom-hint" aria-hidden="true">Ketuk untuk perbesar pamflet</span>
              </div>
            <?php endif; ?>
            <div class="ast-pamphlet__body" style="<?= empty($tBgUrl) ? 'grid-column:1/-1' : '' ?>">
              <span class="ast-eyebrow" style="align-self:flex-start;margin-bottom:0">Peringatan Hari Nasional</span>
              <h2 class="ast-pamphlet__title"><?= esc($tEvent['name']) ?></h2>
              <?php if (! empty($tEvent['greeting'])): ?>
                <p class="ast-pamphlet__greeting"><?= esc($tEvent['greeting']) ?></p>
              <?php endif; ?>
              <?php if (! empty($tEvent['activity_idea'])): ?>
                <div class="ast-pamphlet__idea">
                  <strong>Kegiatan Tematik di Kelas:</strong> <?= esc($tEvent['activity_idea']) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <!-- 2. MONTESSORI -->
    <?php if ($mont['is_visible']): ?>
      <section id="montessori" class="ast-section">
        <div class="ast-container">
          <div class="ast-section-head">
            <?php if (! empty($mont['meta']['eyebrow'])): ?>
              <span class="ast-eyebrow"><?= esc($mont['meta']['eyebrow']) ?></span>
            <?php endif; ?>
            <h2><?= esc($mont['title']) ?></h2>
            <?php if ($mont['subtitle'] !== ''): ?><p><?= esc($mont['subtitle']) ?></p><?php endif; ?>
            <?php if ($mont['body'] !== ''): ?>
              <p style="margin-top:10px;font-size:0.9375rem"><?= esc($mont['body']) ?></p>
            <?php endif; ?>
          </div>

          <div class="ast-grid ast-grid--4">
            <?php foreach ($items['montessori'] as $m): ?>
              <article class="ast-card">
                <?php if (! empty($m['image_url'])): ?>
                  <div class="ast-card__media">
                    <img src="<?= esc($m['image_url'], 'attr') ?>" alt="<?= esc($m['title'], 'attr') ?>" width="900" height="604" loading="lazy" decoding="async">
                  </div>
                <?php endif; ?>
                <div class="ast-card__body">
                  <?php if ($m['badge_text'] !== ''): ?><span class="ast-badge"><?= esc($m['badge_text']) ?></span><?php endif; ?>
                  <h3 class="ast-card__title"><?= esc($m['title']) ?></h3>
                  <?php if ($m['subtitle'] !== ''): ?><div class="ast-card__sub"><?= esc($m['subtitle']) ?></div><?php endif; ?>
                  <?php if ($m['description'] !== ''): ?><p class="ast-card__text"><?= esc($m['description']) ?></p><?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <!-- 3. PROGRAM -->
    <section id="program" class="ast-section ast-section--tint">
      <div class="ast-container">
        <div class="ast-section-head">
          <span class="ast-eyebrow">Jenjang Usia 1 – 6 Tahun</span>
          <h2>Program Pendidikan & Pengasuhan</h2>
          <p>Dirancang bertahap sesuai periode peka (*sensitive periods*) agar anak berkembang optimal dan bahagia.</p>
        </div>

        <div class="ast-grid ast-grid--4">
          <?php foreach ($items['program'] as $p): ?>
            <article class="ast-card">
              <?php if (! empty($p['image_url'])): ?>
                <div class="ast-card__media">
                  <img src="<?= esc($p['image_url'], 'attr') ?>" alt="<?= esc($p['title'], 'attr') ?>" width="900" height="604" loading="lazy" decoding="async">
                </div>
              <?php endif; ?>
              <div class="ast-card__body">
                <?php if ($p['badge_text'] !== ''): ?><span class="ast-badge"><?= esc($p['badge_text']) ?></span><?php endif; ?>
                <h3 class="ast-card__title"><?= esc($p['title']) ?></h3>
                <?php if ($p['subtitle'] !== ''): ?><div class="ast-card__sub"><?= esc($p['subtitle']) ?></div><?php endif; ?>
                <?php if ($p['description'] !== ''): ?><p class="ast-card__text"><?= esc($p['description']) ?></p><?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- 4. TENTANG KAMI -->
    <?php if ($about['is_visible']): ?>
      <section id="tentang" class="ast-section">
        <div class="ast-container">
          <div class="ast-split">
            <div class="ast-hero__media">
              <?php if (! empty($about['image_url'])): ?>
                <img src="<?= esc($about['image_url'], 'attr') ?>" alt="<?= esc($about['title'], 'attr') ?>" width="900" height="672" loading="lazy" decoding="async">
              <?php else: ?>
                <div class="ast-gallery-placeholder" style="height:100%">
                  <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z"/></svg>
                  <div style="font-size:1rem;color:var(--ast-ink)"><?= esc($brand['app_name']) ?></div>
                  <div style="font-weight:400;color:var(--ast-muted);max-width:280px">Unggah foto profil sekolah melalui menu CMS Landing Page (/cms)</div>
                </div>
              <?php endif; ?>
            </div>

            <div>
              <?php if (! empty($about['meta']['eyebrow'])): ?>
                <span class="ast-eyebrow"><?= esc($about['meta']['eyebrow']) ?></span>
              <?php endif; ?>
              <h2 style="font-size:clamp(1.5rem,3vw,2rem);line-height:1.25;margin-bottom:10px"><?= esc($about['title']) ?></h2>
              <?php if ($about['subtitle'] !== ''): ?>
                <p style="font-weight:600;color:var(--ast-primary);margin-bottom:12px"><?= esc($about['subtitle']) ?></p>
              <?php endif; ?>
              <?php if ($about['body'] !== ''): ?>
                <p style="color:var(--ast-muted);white-space:pre-line"><?= esc($about['body']) ?></p>
              <?php endif; ?>

              <?php if ($aboutHighlights !== []): ?>
                <ul class="ast-check-list">
                  <?php foreach ($aboutHighlights as $hl): ?>
                    <li>
                      <span class="ast-check-dot" aria-hidden="true">✓</span>
                      <span><?= esc($hl) ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>

              <?php if ($branches !== []): ?>
                <div style="margin-top:22px;padding-top:16px;border-top:1px solid var(--ast-border)">
                  <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:0.04em;color:var(--ast-muted);margin-bottom:10px">
                    Lokasi Cabang Aktif (<?= count($branches) ?>)
                  </div>
                  <div class="ast-grid ast-grid--2" style="gap:10px">
                    <?php foreach ($branches as $br): ?>
                      <div style="padding:10px 12px;border:1px solid var(--ast-border);border-radius:var(--ast-radius);background:var(--ast-tint)">
                        <div style="font-weight:700;font-size:0.875rem"><?= esc($br['name']) ?></div>
                        <div style="font-size:0.75rem;color:var(--ast-muted)"><?= esc($br['address'] ?: '-') ?></div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <!-- 5. VISI & MISI -->
    <?php if ($vm['is_visible']): ?>
      <section id="visi-misi" class="ast-section ast-section--tint">
        <div class="ast-container">
          <div class="ast-section-head">
            <?php if (! empty($vm['meta']['eyebrow'])): ?>
              <span class="ast-eyebrow"><?= esc($vm['meta']['eyebrow']) ?></span>
            <?php endif; ?>
            <h2><?= esc($vm['title']) ?></h2>
            <?php if ($vm['subtitle'] !== ''): ?><p><?= esc($vm['subtitle']) ?></p><?php endif; ?>
          </div>

          <div class="ast-split" style="align-items:start">
            <div class="ast-vision-box">
              <h3>Visi Kami</h3>
              <p><?= esc($vm['body']) ?></p>
            </div>

            <div>
              <h3 style="font-size:1.0625rem;margin-bottom:12px;color:var(--ast-ink)">Misi Pendidikan</h3>
              <ol class="ast-mission-list">
                <?php foreach ($missionLines as $idx => $ms): ?>
                  <li>
                    <span class="ast-mission-num"><?= sprintf('%02d', $idx + 1) ?></span>
                    <span><?= esc($ms) ?></span>
                  </li>
                <?php endforeach; ?>
              </ol>
            </div>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <!-- 6. FASILITAS -->
    <section id="fasilitas" class="ast-section">
      <div class="ast-container">
        <div class="ast-section-head">
          <span class="ast-eyebrow">Lingkungan Siap Belajar</span>
          <h2>Fasilitas Ramah Anak</h2>
          <p>Setiap sudut dirancang bersih, terang, dan aman agar anak leluasa bereksplorasi setiap hari.</p>
        </div>

        <div class="ast-grid ast-grid--3">
          <?php foreach ($items['facility'] as $f): ?>
            <article class="ast-card">
              <?php if (! empty($f['image_url'])): ?>
                <div class="ast-card__media">
                  <img src="<?= esc($f['image_url'], 'attr') ?>" alt="<?= esc($f['title'], 'attr') ?>" width="900" height="604" loading="lazy" decoding="async">
                </div>
              <?php endif; ?>
              <div class="ast-card__body">
                <?php if ($f['badge_text'] !== ''): ?><span class="ast-badge"><?= esc($f['badge_text']) ?></span><?php endif; ?>
                <h3 class="ast-card__title"><?= esc($f['title']) ?></h3>
                <?php if ($f['subtitle'] !== ''): ?><div class="ast-card__sub"><?= esc($f['subtitle']) ?></div><?php endif; ?>
                <?php if ($f['description'] !== ''): ?><p class="ast-card__text"><?= esc($f['description']) ?></p><?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- 7. GALERI KEGIATAN -->
    <section id="galeri" class="ast-section ast-section--tint">
      <div class="ast-container">
        <div class="ast-section-head">
          <span class="ast-eyebrow">Dokumentasi Pembelajaran</span>
          <h2>Galeri Kegiatan Anak</h2>
          <p>Momen belajar, berkarya, dan bermain penuh makna di ruang kelas maupun taman sekolah.</p>
        </div>

        <div class="ast-grid ast-grid--4">
          <?php foreach ($items['gallery'] as $g): ?>
            <article class="ast-card">
              <div class="ast-card__media">
                <?php if (! empty($g['image_url'])): ?>
                  <button type="button" class="ast-zoom-btn" data-ast-zoom="<?= esc($g['image_url'], 'attr') ?>" data-ast-alt="<?= esc($g['title'], 'attr') ?>" aria-label="Perbesar foto <?= esc($g['title'], 'attr') ?>">
                    <img
                      src="<?= esc($g['image_url'], 'attr') ?>"
                      alt="<?= esc($g['title'], 'attr') ?>"
                      width="900"
                      height="604"
                      loading="lazy"
                      decoding="async">
                  </button>
                <?php else: ?>
                  <div class="ast-gallery-placeholder">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    <span><?= esc($g['badge_text'] ?: 'Kegiatan Sekolah') ?></span>
                  </div>
                <?php endif; ?>
              </div>
              <div class="ast-card__body">
                <?php if ($g['badge_text'] !== ''): ?><span class="ast-badge"><?= esc($g['badge_text']) ?></span><?php endif; ?>
                <h3 class="ast-card__title"><?= esc($g['title']) ?></h3>
                <?php if ($g['subtitle'] !== ''): ?><div class="ast-card__sub"><?= esc($g['subtitle']) ?></div><?php endif; ?>
                <?php if ($g['description'] !== ''): ?><p class="ast-card__text"><?= esc($g['description']) ?></p><?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- 8. TIM PENGAJAR -->
    <section id="tim-pengajar" class="ast-section">
      <div class="ast-container">
        <div class="ast-section-head">
          <span class="ast-eyebrow">Pendidik Berdedikasi</span>
          <h2>Tim Pengajar Kami</h2>
          <p>Didampingi para pendidik PAUD & Montessori yang hangat, terlatih, dan peduli pada perkembangan setiap anak.</p>
        </div>

        <div class="ast-grid ast-grid--4">
          <?php foreach ($items['teacher'] as $t): ?>
            <article class="ast-card ast-teacher-card">
              <?php if (! empty($t['image_url'])): ?>
                <img src="<?= esc($t['image_url'], 'attr') ?>" alt="<?= esc($t['title'], 'attr') ?>" class="ast-teacher-photo" loading="lazy" decoding="async" width="96" height="96">
              <?php else: ?>
                <span class="ast-teacher-avatar" aria-hidden="true"><?= esc(initials($t['title'])) ?></span>
              <?php endif; ?>
              <?php if ($t['badge_text'] !== ''): ?>
                <span class="ast-badge" style="align-self:center;margin-bottom:6px"><?= esc($t['badge_text']) ?></span>
              <?php endif; ?>
              <h3 class="ast-card__title"><?= esc($t['title']) ?></h3>
              <?php if ($t['subtitle'] !== ''): ?><div class="ast-card__sub" style="margin:4px 0 8px"><?= esc($t['subtitle']) ?></div><?php endif; ?>
              <?php if ($t['description'] !== ''): ?><p class="ast-card__text"><?= esc($t['description']) ?></p><?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- 9. CTA KUNJUNGAN -->
    <?php if ($contact['is_visible']): ?>
      <section id="kontak" class="ast-section" style="padding-top:16px">
        <div class="ast-container">
          <div class="ast-cta-banner">
            <div>
              <h2><?= esc($contact['title']) ?></h2>
              <p><?= esc($contact['subtitle'] ?: $contact['body']) ?></p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;flex-shrink:0">
              <a href="<?= esc($waUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="ast-btn ast-btn--accent">
                <?= esc($waLabel) ?>
              </a>
              <a href="<?= site_url($isLoggedIn ? 'dashboard' : 'login') ?>" class="ast-btn ast-btn--outline">
                <?= $isLoggedIn ? 'Buka Dasbor' : 'Masuk Portal Wali' ?>
              </a>
            </div>
          </div>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <!-- Astra 3-Column Footer -->
  <footer class="ast-footer">
    <div class="ast-container">
      <div class="ast-footer__grid">
        <div>
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
            <?php if (! empty($brand['logo_url'])): ?>
              <img src="<?= esc($brand['logo_url'], 'attr') ?>" alt="" class="ast-brand__logo" width="34" height="34">
            <?php else: ?>
              <span class="ast-brand__mark" style="width:34px;height:34px"><?= esc($brand['initials']) ?></span>
            <?php endif; ?>
            <strong style="color:#FFFFFF;font-size:1.0625rem"><?= esc($brand['app_name']) ?></strong>
          </div>
          <p style="color:#A9B7BF;max-width:340px"><?= esc($brand['app_tagline']) ?></p>
        </div>

        <div>
          <h3>Navigasi</h3>
          <div class="ast-footer__links">
            <a href="#home">Home</a>
            <a href="#montessori">Montessori</a>
            <a href="#program">Program</a>
            <a href="#tentang">Tentang Kami</a>
            <a href="#visi-misi">Visi & Misi</a>
            <a href="#fasilitas">Fasilitas</a>
            <a href="#galeri">Galeri Kegiatan</a>
            <a href="#tim-pengajar">Tim Pengajar</a>
          </div>
        </div>

        <div>
          <h3>Kontak & Jam Layanan</h3>
          <div style="display:flex;flex-direction:column;gap:6px;color:#C4D0D6">
            <?php if (! empty($contact['meta']['address'])): ?><div><?= esc($contact['meta']['address']) ?></div><?php endif; ?>
            <?php if (! empty($contact['meta']['phone'])): ?><div>Telp: <?= esc($contact['meta']['phone']) ?></div><?php endif; ?>
            <?php if (! empty($contact['meta']['email'])): ?><div>Email: <?= esc($contact['meta']['email']) ?></div><?php endif; ?>
            <?php if (! empty($contact['meta']['hours'])): ?><div>Jam Layanan: <?= esc($contact['meta']['hours']) ?></div><?php endif; ?>
          </div>
        </div>
      </div>

      <div class="ast-footer__bottom">
        <span>&copy; <?= date('Y') ?> <?= esc($brand['app_name']) ?>. Seluruh hak cipta dilindungi.</span>
        <a href="<?= site_url($isLoggedIn ? 'dashboard' : 'login') ?>">
          <?= $isLoggedIn ? 'Masuk ke Dasbor Pengelolaan' : 'Portal Orang Tua & Staf' ?> &rarr;
        </a>
      </div>
    </div>
  </footer>

  <!-- Lightbox Galeri -->
  <div class="ast-lightbox" id="astLightbox" role="dialog" aria-modal="true" aria-label="Pratinjau foto kegiatan">
    <button type="button" class="ast-lightbox__close" id="astLightboxClose" aria-label="Tutup">&times;</button>
    <img id="astLightboxImg" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" width="1" height="1" alt="Pratinjau foto">
  </div>

  <script>
    (function () {
      var blankGif = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
      var btn = document.getElementById('astMenuBtn');
      var nav = document.getElementById('astMobileNav');
      if (btn && nav) {
        btn.addEventListener('click', function () {
          var open = nav.classList.toggle('is-open');
          btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        nav.querySelectorAll('[data-ast-link]').forEach(function (a) {
          a.addEventListener('click', function () {
            nav.classList.remove('is-open');
            btn.setAttribute('aria-expanded', 'false');
          });
        });
      }

      var lb = document.getElementById('astLightbox');
      var lbImg = document.getElementById('astLightboxImg');
      var lbClose = document.getElementById('astLightboxClose');
      document.addEventListener('click', function (e) {
        var z = e.target.closest('[data-ast-zoom]');
        if (z && lb && lbImg) {
          lbImg.src = z.getAttribute('data-ast-zoom');
          lbImg.alt = z.getAttribute('data-ast-alt') || z.getAttribute('alt') || 'Pratinjau foto';
          lb.classList.add('is-open');
          if (lbClose) lbClose.focus();
        }
        if (lb && (e.target === lb || e.target === lbClose)) {
          lb.classList.remove('is-open');
          lbImg.src = blankGif;
        }
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && lb && lb.classList.contains('is-open')) {
          lb.classList.remove('is-open');
          lbImg.src = blankGif;
        }
      });
    })();
  </script>
  <?= view('partials/live_chat_widget', ['appBrand' => $brand]) ?>
</body>
</html>
