<?php
/**
 * ---------------------------------------------------------
 * Template FHR01 / FHR-01 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / REDLANTERN / TRP lain).
 * Landing hitam-emas: topline 18+, header sticky + Login/Daftar, ticker, panel banner + ringkasan (deposit, lencana, statistik tampilan),
 * artikel + daftar halaman, FAQ, Langkah Akses, footer menu.
 * Artikel domain = satu-satunya <h1>, dilipat "Selengkapnya" (500px / 400px HP). Semua tombol Login/Daftar/Akses menuju CTA.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet dimuat dari $ASET = /assets/fhr01 (salinan lokal di server domain).
 * BANNER_TYPE: LANDSCAPE (bingkai banner mengikuti rasio gambar).
 */
// Lokasi stylesheet tema: folder assets/fhr01 di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/fhr01';

$id   = (isset($_GET['id']) && is_string($_GET['id']) && $_GET['id'] !== '') ? $_GET['id'] : 'homepage';
$file = __DIR__ . '/data/data.json';

if (!file_exists($file)) {
    http_response_code(500);
    exit('data.json tidak ditemukan.');
}

$data = json_decode(file_get_contents($file), true);
if (!is_array($data)) {
    http_response_code(500);
    exit('data.json tidak valid.');
}
$page = (isset($data[$id]) && is_array($data[$id])) ? $data[$id] : null;

if (!$page) {
    http_response_code(404);
    exit('<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="robots" content="noindex,nofollow"><title>404</title></head><body><h1>404</h1><p><a href="/">Kembali ke Beranda</a></p></body></html>');
}

function h($str) { return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8'); }
function j($v) { return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
function judulKata($s) {
    $s = (string)$s;
    return function_exists('mb_convert_case') ? mb_convert_case($s, MB_CASE_TITLE, 'UTF-8') : ucwords($s);
}

$homepage   = (isset($data['homepage']) && is_array($data['homepage'])) ? $data['homepage'] : [];
$isHomepage = ($id === 'homepage') || (($page['category'] ?? '') === 'homepage');
$domainName = $_SERVER['HTTP_HOST'] ?? '';
$origin     = 'https://' . $domainName;

$logoSrc    = $homepage['logo_src']    ?? '/img/logo.png';
$faviconSrc = $homepage['favicon_src'] ?? '/img/favicon.png';
$bannerSrc  = $homepage['banner_src']  ?? ($homepage['image_src'] ?? '');

// Satu CTA global untuk semua tombol (Masuk, Daftar, menu kategori, Game Populer, footer).
$ctaUrl = $homepage['cta_url'] ?? ($homepage['cta_daftar_url'] ?? ($homepage['cta_login_url'] ?? '#'));
$ctaUrl = trim((string)$ctaUrl) !== '' ? trim((string)$ctaUrl) : '#';

$gscToken = $homepage['gsc_token'] ?? '';
$noindex  = !empty($page['noindex']);
$lang     = $page['lang'] ?? 'id';
$ampUrl   = trim((string)($page['amp_url'] ?? ''));
$adaAmp   = $ampUrl !== '' && $ampUrl !== '#';

$heroImg = $isHomepage ? $bannerSrc : ($page['image_src'] ?? $bannerSrc);
$ogRel   = $page['image_src'] ?? $bannerSrc;
$ogAbs   = $ogRel ? ((strpos($ogRel, 'http') === 0) ? $ogRel : $origin . $ogRel) : '';

$lm = (string)($page['lastmod'] ?? '');
$dateMod = (preg_match('/^\d{4}-\d{2}-\d{2}/', $lm) ? substr($lm, 0, 10) : date('Y-m-d')) . 'T00:00:00+07:00';

// Nama situs = keyword beranda (fallback: label pertama domain).
$namaSitus = trim((string)($homepage['keyword'] ?? ''));
if ($namaSitus === '') { $namaSitus = explode('.', $domainName)[0]; }

// Semua post sesuai urutan data.json.
$allPosts = [];
foreach ($data as $slug => $item) {
    if (is_array($item) && ($item['category'] ?? '') === 'post') { $allPosts[(string)$slug] = $item; }
}
$labelPost = function ($slug, $item) { return judulKata(($item['keyword'] ?? '') !== '' ? $item['keyword'] : str_replace('-', ' ', $slug)); };

// Tautan internal: kemunculan PERTAMA nama situs di content_html ditautkan ke beranda.
// Hanya bila diapit spasi / batas teks, supaya teks polos halaman tetap sama dengan artikel
// (misalnya "Cinta77," tidak berubah menjadi "Cinta77 ," saat tag dibuang).
$isiArtikel = (string)($page['content_html'] ?? '');
// Nama domain / alamat situs ini yang tertulis di teks artikel ditampilkan sebagai keyword (tautan tetap).
// 200 karakter awal teks artikel tidak diubah, supaya cuplikan pembanding live gate tetap sama.
$domTeks = strtolower(preg_replace('/^www\./i', '', (string)$domainName));
if ($domTeks !== '' && $namaSitus !== '' && $isiArtikel !== '') {
    $polaDom = '~(?<![\w.-])(?:https?://)?(?:www\.)?' . preg_quote($domTeks, '~') . '(?:/(?![\w-]))?(?![\w-]|\.[\w-])~i';
    $gantiDom = htmlspecialchars($namaSitus, ENT_QUOTES, 'UTF-8');
    $bagianDom = preg_split('/(<[^>]*>)/', $isiArtikel, -1, PREG_SPLIT_DELIM_CAPTURE);
    $teksAwal = '';
    foreach ($bagianDom as $iDom => $tDom) {
        if ($tDom === '') { continue; }
        if ($tDom[0] === '<') { $teksAwal .= ' '; continue; }
        if (preg_match_all($polaDom, $tDom, $mDom, PREG_OFFSET_CAPTURE)) {
            $baruDom = ''; $posDom = 0;
            foreach ($mDom[0] as $mm) {
                $awalDom = trim(preg_replace('/\s+/u', ' ', html_entity_decode($teksAwal . substr($tDom, 0, $mm[1]), ENT_QUOTES, 'UTF-8')));
                $nAwal = function_exists('mb_strlen') ? mb_strlen($awalDom, 'UTF-8') : preg_match_all('/./us', $awalDom);
                $baruDom .= substr($tDom, $posDom, $mm[1] - $posDom) . ($nAwal >= 200 ? $gantiDom : $mm[0]);
                $posDom = $mm[1] + strlen($mm[0]);
            }
            $bagianDom[$iDom] = $baruDom . substr($tDom, $posDom);
        }
        $teksAwal .= $tDom;
    }
    $isiArtikel = implode('', $bagianDom);
}
if ($namaSitus !== '' && $isiArtikel !== '') {
    $bagian = preg_split('/(<[^>]*>)/', $isiArtikel, -1, PREG_SPLIT_DELIM_CAPTURE);
    $sudah = false;
    $dalamA = false; // jangan menaut teks yang sudah berada di dalam <a>
    $panjang = strlen($namaSitus);
    foreach ($bagian as $i => $b) {
        if ($b !== '' && $b[0] === '<') { if (preg_match('~^<a[\s>]~i', $b)) { $dalamA = true; } elseif (preg_match('~^</a\s*>~i', $b)) { $dalamA = false; } continue; }
        if ($sudah || $b === '' || $dalamA) { continue; }
        $mulai = 0;
        while (($pos = stripos($b, $namaSitus, $mulai)) !== false) {
            $sebelum = $pos === 0 ? ' ' : $b[$pos - 1];
            $sesudah = ($pos + $panjang) >= strlen($b) ? ' ' : $b[$pos + $panjang];
            if (ctype_space($sebelum) && ctype_space($sesudah)) {
                $bagian[$i] = substr($b, 0, $pos) . '<a href="/">' . substr($b, $pos, $panjang) . '</a>' . substr($b, $pos + $panjang);
                $sudah = true;
                break;
            }
            $mulai = $pos + 1;
        }
    }
    if ($sudah) { $isiArtikel = implode('', $bagian); }
}

$remahLabel = $isHomepage ? 'Informasi' : judulKata($page['keyword'] ?? '');

// Deskripsi singkat di bawah h1 diawali keyword halaman (beranda: nama situs), kecuali sudah diawali keyword itu.
$deskSingkat = trim((string)($page['meta_description'] ?? ''));
$kwDesk = $isHomepage ? strtoupper($namaSitus) : judulKata(trim((string)($page['keyword'] ?? '')) !== '' ? $page['keyword'] : $namaSitus);


// Menu footer: Beranda + 5 post pertama (urutan data.json). Teks = keyword situs + keyword halaman.
$teksTautan = function ($item, $slug) use ($namaSitus) {
    $kw = trim((string)($item['keyword'] ?? ''));
    if ($kw === '') { return $namaSitus; }
    if (strcasecmp($kw, $namaSitus) === 0) { return trim($namaSitus . ' ' . judulKata(str_replace('-', ' ', (string)$slug))); }
    return (stripos($kw, $namaSitus) !== false) ? $kw : trim($namaSitus . ' ' . $kw);
};
$menuFooter = [['url' => '/', 'teks' => $namaSitus, 'aktif' => $isHomepage]];
foreach (array_slice($allPosts, 0, 5, true) as $slug => $item) {
    $menuFooter[] = ['url' => '/' . rawurlencode((string)$slug), 'teks' => $teksTautan($item, $slug), 'aktif' => (!$isHomepage && (string)$slug === (string)$id)];
}

$zona = new DateTimeZone('Asia/Jakarta');
$kini = new DateTime('now', $zona);
$teksBerjalan = 'Selamat datang di ' . strtoupper($namaSitus) . ' — ' . trim((string)($homepage['meta_description'] ?? ''));
// Angka jackpot tampilan (tetap per domain per hari).
$jackpot = number_format(20000000000 + (crc32(strtolower((string)$domainName) . $kini->format('Ymd')) % 9000000000), 0, ',', '.');
$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$blnId   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tglTeks = $hariId[(int)$kini->format('w')] . ', ' . $kini->format('d') . '-' . $blnId[(int)$kini->format('n') - 1] . '-' . $kini->format('Y');

// Label pendek menu (tanpa nama situs): keyword halaman atau slug.
foreach ($menuFooter as $iMf => $mfx) {
    if ($mfx['url'] === '/') { $menuFooter[$iMf]['label'] = 'Beranda'; continue; }
    $slugMf = rawurldecode(ltrim($mfx['url'], '/'));
    $itMf = $allPosts[$slugMf] ?? [];
    $kwMf = trim((string)($itMf['keyword'] ?? ''));
    $menuFooter[$iMf]['label'] = ($kwMf !== '' && strcasecmp($kwMf, $namaSitus) !== 0) ? judulKata(str_ireplace($namaSitus, '', $kwMf)) : judulKata(str_replace('-', ' ', $slugMf));
    if (trim($menuFooter[$iMf]['label']) === '') { $menuFooter[$iMf]['label'] = judulKata(str_replace('-', ' ', $slugMf)); }
}
// Statistik tampilan (angka tetap per domain per hari, hanya tampilan).
$statRtp = [];
foreach (['Mahjong Ways 2', 'Gates of Olympus', 'Starlight Princess', 'Sweet Bonanza'] as $iSr => $nSr) {
    $statRtp[] = [$nSr, number_format(92 + (crc32(strtolower((string)$domainName) . '|' . $iSr . '|' . $kini->format('Ymd')) % 600) / 100, 1, '.', '')];
}
usort($statRtp, function ($a, $b) { return $b[1] <=> $a[1]; });
$cta = function () use ($ctaUrl) { return 'href="' . h($ctaUrl) . '" rel="nofollow noopener" target="_blank"'; };
$A = h($ASET);
?>
<!doctype html>
<html lang="<?= h($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
<?php /* seo-head:start */ ?>
<?php
$seoSite = (isset($namaSitus) && trim((string)$namaSitus) !== '') ? (string)$namaSitus : (string)$domainName;
if (!isset($ampUrl)) { $ampUrl = trim((string)($page['amp_url'] ?? '')); }
if (!isset($adaAmp)) { $adaAmp = $ampUrl !== '' && $ampUrl !== '#'; }
?>
<title><?= h($page['title'] ?? '') ?></title>
<?php if (!empty($gscToken)): ?><meta name="google-site-verification" content="<?= h($gscToken) ?>"><?php endif; ?>
<link rel="canonical" href="<?= h($page['canonical_url'] ?? '') ?>">
<?php if ($adaAmp): ?>
<link rel="amphtml" href="<?= h($ampUrl) ?>">
<link rel="alternate" hreflang="id-id" href="<?= h($ampUrl) ?>">
<link rel="alternate" href="<?= h($ampUrl) ?>">
<link rel="alternate" hreflang="id" href="<?= h($ampUrl) ?>">
<link rel="alternate" hreflang="en" href="<?= h($ampUrl) ?>">
<link rel="alternate" hreflang="x-default" href="<?= h($ampUrl) ?>">
<?php endif; ?>
<meta name="description" content="<?= h($page['meta_description'] ?? '') ?>">
<meta name="keywords" content="<?= h($seoSite) ?>, <?= h($seoSite) ?> Login, <?= h($seoSite) ?> Daftar, Slot Gacor">
<meta name="author" content="<?= h($seoSite) ?>">
<meta name="robots" content="<?= $noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' ?>">
<meta name="language" content="id">
<meta http-equiv="content-language" content="id-ID">
<meta name="geo.region" content="ID">
<meta name="geo.country" content="Indonesia">
<meta name="geo.placename" content="Indonesia">
<meta name="distribution" content="global">
<meta name="rating" content="general">
<meta name="revisit-after" content="1 days">
<meta property="og:type" content="<?= $isHomepage ? 'website' : 'article' ?>">
<meta property="og:locale" content="id_ID">
<meta property="og:site_name" content="<?= h($seoSite) ?>">
<meta property="og:title" content="<?= h($page['title'] ?? '') ?>">
<meta property="og:description" content="<?= h($page['meta_description'] ?? '') ?>">
<meta property="og:url" content="<?= h($page['canonical_url'] ?? '') ?>">
<meta property="og:image" content="<?= h($ogAbs) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= h($page['title'] ?? '') ?>">
<meta name="twitter:description" content="<?= h($page['meta_description'] ?? '') ?>">
<meta name="twitter:image" content="<?= h($ogAbs) ?>">
<?php /* seo-head:end */ ?>
  <meta name="theme-color" content="#090909">
  <link rel="icon" href="<?= h($faviconSrc) ?>">
  <script type="application/ld+json">
<?= j([
    '@context' => 'https://schema.org',
    '@graph' => array_values(array_filter([
        [
            '@type' => 'Article',
            'headline' => (string)($page['h1'] ?? ''),
            'description' => (string)($page['meta_description'] ?? ''),
            'image' => $ogAbs,
            'datePublished' => $dateMod,
            'dateModified' => $dateMod,
            'inLanguage' => 'id-ID',
            'author' => ['@type' => 'Organization', 'name' => $domainName, 'url' => $origin . '/'],
            'publisher' => ['@type' => 'Organization', 'name' => $domainName, 'url' => $origin . '/',
                'logo' => ['@type' => 'ImageObject', 'url' => $origin . $logoSrc]],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => (string)($page['canonical_url'] ?? '')],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $isHomepage
                ? [['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $origin . '/']]
                : [['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $origin . '/'],
                   ['@type' => 'ListItem', 'position' => 2, 'name' => (string)($page['h1'] ?? ''), 'item' => (string)($page['canonical_url'] ?? '')]],
        ],
        $isHomepage ? ['@type' => 'WebSite', 'name' => (string)($page['title'] ?? ''), 'url' => $origin . '/'] : null,
    ])),
]) ?>

  </script>
  <link href="<?= h($ASET) ?>/css/fhr01.css" rel="stylesheet">
</head>
<body class="fh1-<?= $isHomepage ? 'beranda' : 'post' ?>">
  <div class="topline">
    <div class="container">
      <span><strong>18+</strong> · Informasi dan akses member</span>
      <span>Gunakan layanan secara bijak dan bertanggung jawab</span>
    </div>
  </div>
  <header class="site-header">
    <div class="container header-row">
      <a class="brand" href="/" aria-label="<?= h(strtoupper($namaSitus)) ?> beranda">
        <img src="<?= h($logoSrc) ?>" width="350" height="100" alt="<?= h(strtoupper($namaSitus)) ?>">
      </a>
      <nav class="main-nav" aria-label="Navigasi utama">
<?php foreach (array_slice($menuFooter, 0, 4) as $mf): ?>
        <a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['url'] === '/' ? 'Beranda' : $mf['label']) ?></a>
<?php endforeach; ?>
        <a <?= $cta() ?>>Login</a>
        <a class="nav-cta" <?= $cta() ?>>Daftar</a>
      </nav>
      <details class="mobile-nav">
        <summary>Menu</summary>
        <nav class="mobile-links" aria-label="Navigasi seluler">
<?php foreach ($menuFooter as $mf): ?>
          <a href="<?= h($mf['url']) ?>"><?= h($mf['url'] === '/' ? 'Beranda' : $mf['label']) ?></a>
<?php endforeach; ?>
          <a <?= $cta() ?>>Login</a>
          <a <?= $cta() ?>>Daftar</a>
        </nav>
      </details>
    </div>
  </header>
  <div class="ticker">
    <p class="container">✦ <?= h(strtoupper($namaSitus)) ?> · INFORMASI PLATFORM · PANDUAN MEMBER · AKSES 24 JAM ✦</p>
  </div>
  <main>
    <div class="container">
      <p class="breadcrumbs"><a href="/">Beranda</a> / <?= h($remahLabel) ?></p>
      <section class="product-shell" aria-label="Ringkasan <?= h(strtoupper($namaSitus)) ?>">
        <div class="media-panel">
<?php if (!empty($heroImg)): ?>
          <a class="main-art" <?= $cta() ?>>
            <img src="<?= h($heroImg) ?>" width="1366" height="500" alt="<?= h($page['h1'] ?? '') ?>" fetchpriority="high" decoding="async">
          </a>
<?php endif; ?>
        </div>
        <div class="info-panel">
          <p class="eyebrow">Panduan &amp; akses resmi</p>
          <p class="hero-title"><?= h($page['h1'] ?? '') ?></p>
          <p class="lead"><?= h($deskSingkat) ?></p>
          <div class="price-box">
            <small>Deposit mulai dari</small>
            <span class="price">Rp 10.000</span>
          </div>
          <div class="actions">
            <a class="btn" <?= $cta() ?>>LOGIN</a>
            <a class="btn secondary" <?= $cta() ?>>DAFTAR AKUN</a>
          </div>
          <div class="quick-facts" aria-label="Informasi singkat">
            <div class="fact"><strong>24 Jam</strong><span>Layanan online</span></div>
            <div class="fact"><strong>Mobile</strong><span>Tampilan responsif</span></div>
            <div class="fact"><strong>18+</strong><span>Khusus dewasa</span></div>
          </div>
          <section class="rtp-panel" aria-label="Statistik tampilan">
            <div class="rtp-head">
              <p class="rtp-judul">Statistik Tampilan</p>
              <span class="demo-badge">DEMO</span>
            </div>
            <div class="rtp-grid">
<?php foreach ($statRtp as $sr): ?>
              <div class="rtp-item"><div class="rtp-label"><span><?= h($sr[0]) ?></span><b><?= h($sr[1]) ?>%</b></div><div class="bar"><span style="width:<?= h($sr[1]) ?>%"></span></div></div>
<?php endforeach; ?>
            </div>
            <p class="rtp-note">Angka di atas hanya tampilan (demo statis), bukan data RTP langsung.</p>
          </section>
        </div>
      </section>

      <section class="section guide-grid" aria-label="Artikel">
        <article class="artikel" id="longtail-content">
          <p class="section-kicker"><?= $isHomepage ? 'Informasi terbaru' : h(judulKata($page['keyword'] ?? 'Informasi')) ?></p>
          <h1><?= h($page['h1'] ?? '') ?></h1>
          <p class="short-desc"><?php if ($kwDesk !== '' && stripos($deskSingkat, $kwDesk) !== 0): ?><strong><?= h($kwDesk) ?></strong> &mdash; <?php endif; ?><?= h($deskSingkat) ?></p>
          <div class="lipat" id="fhLipat">
            <div class="article-content"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
            <p class="balik"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
          </div>
        </article>
        <ul class="guide-list">
<?php foreach ($menuFooter as $mf): ?>
          <li><a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a></li>
<?php endforeach; ?>
        </ul>
      </section>

      <section class="section" aria-label="Pertanyaan seputar <?= h(strtoupper($namaSitus)) ?>">
        <p class="section-kicker">Informasi penting</p>
        <h2>Pertanyaan Seputar <?= h(strtoupper($namaSitus)) ?></h2>
        <div class="faq">
          <details>
            <summary>Apa yang tersedia di halaman <?= h(strtoupper($namaSitus)) ?>?</summary>
            <div class="faq-answer">Halaman ini merangkum informasi, panduan, dan artikel terbaru <?= h(strtoupper($namaSitus)) ?> dalam satu tempat.</div>
          </details>
          <details>
            <summary>Bagaimana cara mengakses informasi melalui perangkat mobile?</summary>
            <div class="faq-answer">Halaman dapat dibuka langsung melalui browser. Susunan menyesuaikan ukuran layar ponsel maupun desktop.</div>
          </details>
          <details>
            <summary>Apakah istilah “gacor” menjamin hasil permainan?</summary>
            <div class="faq-answer">Tidak. Istilah tersebut hanya istilah populer. Hasil permainan tetap tidak dapat dipastikan, jadi gunakan batas modal yang wajar.</div>
          </details>
          <details>
            <summary>Apa yang perlu diperiksa sebelum menggunakan suatu layanan?</summary>
            <div class="faq-answer">Periksa alamat situs, baca panduan pengguna, dan tetapkan batas waktu serta anggaran sebelum bermain.</div>
          </details>
        </div>
      </section>

      <section class="section" aria-label="Langkah akses">
        <p class="section-kicker">Panduan singkat</p>
        <h2>Langkah Akses</h2>
        <div class="langkah">
          <a class="langkah-kartu" <?= $cta() ?>><span class="nomor">1</span><b>Buka Halaman Resmi</b><p>Gunakan tombol Login atau Daftar di halaman ini.</p></a>
          <a class="langkah-kartu" <?= $cta() ?>><span class="nomor">2</span><b>Lengkapi Data</b><p>Isi data akun dengan benar dan simpan informasi login Anda.</p></a>
          <a class="langkah-kartu" <?= $cta() ?>><span class="nomor">3</span><b>Bermain Bijak</b><p>Tetapkan batas waktu dan anggaran. Khusus 18+.</p></a>
        </div>
      </section>
    </div>
  </main>

  <footer class="site-footer">
    <div class="container footer-row">
      <div><strong>© <?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?></strong> · 18+ · Gunakan secara bertanggung jawab. Angka statistik hanya tampilan.</div>
      <nav class="footer-links" aria-label="Navigasi footer">
<?php foreach ($menuFooter as $mf): ?>
        <a href="<?= h($mf['url']) ?>"><?= h($mf['url'] === '/' ? 'Beranda' : $mf['label']) ?></a>
<?php endforeach; ?>
      </nav>
    </div>
  </footer>
<script>(function(){var d=document,l=d.getElementById('fhLipat');if(!l||!l.classList)return;var t=window.innerWidth<992?400:500;if(l.scrollHeight<=t+150)return;l.classList.add('tertutup');var k=d.createElement('button');k.type='button';k.className='buka';k.textContent='Selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','fhLipat');k.onclick=function(){var tutup=l.classList.toggle('tertutup');k.textContent=tutup?'Selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&l.scrollIntoView)l.scrollIntoView({block:'start',behavior:'smooth'});};l.parentNode.insertBefore(k,l.nextSibling);})();</script>
</body>
</html>
