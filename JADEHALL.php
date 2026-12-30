<?php
/**
 * ---------------------------------------------------------
 * Template JADEHALL / TRP-06 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / TOTOPORTAL / ORANGEHUB / DARKGRID / BOCORANPOLA / GOLDARENA).
 * Kerangka beranda kasino hijau-hitam: bar atas (tanggal + Live Chat), header logo + MASUK/DAFTAR, menu hijau,
 * banner tunggal, pengumuman berjalan, (HP: tombol Masuk/Daftar + ikon kategori), Progressive Jackpot,
 * Hot Slot Games 6 + Popular Games 6, Kelebihan Layanan / Download Apps / Layanan Member, Metode Pembayaran,
 * tautan informasi, Menu Situs, artikel domain (satu-satunya <h1>) dilipat "Baca selengkapnya" (500px / 400px HP),
 * kolom informasi footer. Semua tombol / kartu / menu menuju CTA.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet & gambar tema dimuat dari $ASET = /assets/jadehall (salinan lokal di server domain).
 * BANNER_TYPE: LANDSCAPE.
 */
// Lokasi stylesheet + gambar tema: folder assets/jadehall di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/jadehall';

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
    $sudah = $domTeks !== '' && preg_match('~<a\s[^>]*href=["\'](?:https?://(?:www\.)?' . preg_quote($domTeks, '~') . '/?|/)["\']~i', $isiArtikel) === 1; // artikel sudah menaut ke beranda: tidak ditambah lagi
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
foreach ((array_slice($allPosts, 7, 6, true) ?: array_slice($allPosts, 0, 5, true)) as $slug => $item) {
    $menuFooter[] = ['url' => '/' . rawurlencode((string)$slug), 'teks' => $teksTautan($item, $slug), 'aktif' => (!$isHomepage && (string)$slug === (string)$id)];
}
// Menu bar: Beranda + maksimal 7 subpage domain ini (tautan internal, bukan CTA). Label = keyword tanpa nama situs.
// Subpage berikutnya masuk $menuFooter (Menu Situs), supaya menu bar tidak memanjang saat subpage bertambah.
$labelMenu = function ($item, $slug) use ($namaSitus) {
    $kw = trim((string)($item['keyword'] ?? ''));
    if ($kw === '' || strcasecmp($kw, $namaSitus) === 0) { $kw = str_replace('-', ' ', (string)$slug); }
    $pendek = trim((string)preg_replace('/\s+/', ' ', str_ireplace($namaSitus, ' ', $kw)), " \t-");
    $t = judulKata($pendek !== '' ? $pendek : $kw);
    return preg_replace_callback('/\b(rtp|apk|idn|amp|vip|qris)\b/i', function ($m) { return strtoupper($m[1]); }, $t);
};
$ikonMenu = function ($teks, $px) {
    $g = '<path d="M12 3l2.7 5.6 6.1.8-4.5 4.3 1.1 6.1-5.4-3-5.4 3 1.1-6.1L3.2 9.4l6.1-.8z"/>';
    foreach (['beranda' => '<path d="M3 11l9-8 9 8M5 9.5V21h5v-6h4v6h5V9.5"/>', 'daftar|register|akun' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-7 7-7s7 3 7 7M19 8v6M16 11h6"/>',
        'login|masuk' => '<path d="M14 3h6v18h-6M3 12h12M11 8l4 4-4 4"/>', 'link|alternatif' => '<path d="M10 14a4 4 0 0 0 6 .4l3-3a4 4 0 0 0-6-6l-1.5 1.5M14 10a4 4 0 0 0-6-.4l-3 3a4 4 0 0 0 6 6l1.5-1.5"/>',
        'apk|download|unduh|aplikasi' => '<path d="M12 3v12M7 10l5 5 5-5M4 20h16"/>', 'rtp|pola|gacor' => '<path d="M4 20V11M10 20V4M16 20v-7M21 20H2"/>',
        'slot|demo|game' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M9 5v14M15 5v14"/>', 'togel|toto|4d' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/>',
        'resmi|terpercaya|aman' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM8.5 12l2.5 2.5 4.5-5"/>', 'indonesia|idn|asia|server' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'bonus|promo|event' => '<path d="M4 11h16v10H4zM3 7h18v4H3zM12 7v14M12 7C9 7 7 6 7.5 4S11 3 12 7c1-4 4-5 4.5-3S15 7 12 7"/>', 'deposit|qris|pulsa|dana' => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M15 15h3"/>'] as $k => $d) {
        if (preg_match('/(' . $k . ')/i', $teks)) { $g = $d; break; }
    }
    return '<svg width="' . $px . '" height="' . $px . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $g . '</svg>';
};
$menuBar = [['url' => '/', 'teks' => 'Beranda', 'aktif' => $isHomepage]];
foreach (array_slice($allPosts, 0, 7, true) as $slug => $item) {
    $menuBar[] = ['url' => '/' . rawurlencode((string)$slug), 'teks' => $labelMenu($item, $slug), 'aktif' => (!$isHomepage && (string)$slug === (string)$id)];
}

$zona = new DateTimeZone('Asia/Jakarta');
$kini = new DateTime('now', $zona);
$teksBerjalan = 'Selamat datang di ' . strtoupper($namaSitus) . ' — ' . trim((string)($homepage['meta_description'] ?? ''));
// Angka jackpot tampilan (tetap per domain per hari).
$jackpot = number_format(16800000000 + (crc32(strtolower((string)$domainName) . $kini->format('Ymd')) % 99999), 0, '.', ',');
$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$blnId   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tglTeks = $hariId[(int)$kini->format('w')] . ', ' . $kini->format('d') . '-' . $blnId[(int)$kini->format('n') - 1] . '-' . $kini->format('Y');

// Kartu permainan — gambar tema di $ASET/img/game, semua ke CTA.
$gameHot = [['2244.png', 'Gates of Olympus Roulette'], ['1301.png', 'Spaceman'], ['2201.png', 'High Flyer'], ['1320.png', 'Big Bass Crash'], ['3426.png', '24D Spin'], ['101.png', 'Live Casino Lobby']];
$gamePopuler = [['8101.png', 'Color Game Bonanza'], ['bozol.jpg', 'Jogo Do Bozo Turbo'], ['saba-sport.png', 'Saba Sport'], ['mjpswl.jpg', 'Fashion TV Mega Party'], ['byhd.jpg', 'Big Bad Wolf Crash'], ['sfl.jpg', 'Sakura Fortune Live']];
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
  <meta name="theme-color" content="#101010">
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
  <link href="<?= h($ASET) ?>/css/jadehall.css" rel="stylesheet">
  <style>@media (max-width:767px){.jh-kat svg{display:block;margin:4px auto 6px;color:#ffc928}}</style>
</head>
<body class="jh-<?= $isHomepage ? 'beranda' : 'post' ?>">
<div class="jh-topbar">
  <div class="jh-wadah"><span><?= h($tglTeks) ?> (GMT+7)</span><a <?= $cta() ?>>Live Chat</a></div>
</div>
<header class="jh-header">
  <div class="jh-wadah jh-header-isi">
    <button type="button" class="jh-burger" id="jhBurger" aria-label="Buka menu" aria-expanded="false" aria-controls="jhNav"><span></span><span></span><span></span></button>
    <a class="jh-logo" href="/" title="<?= h($namaSitus) ?>"><img src="<?= h($logoSrc) ?>" alt="<?= h(strtoupper($namaSitus)) ?>" width="190" height="64"></a>
    <div class="jh-akun">
      <a class="jh-btn jh-btn-masuk" <?= $cta() ?>>MASUK</a>
      <a class="jh-btn jh-btn-daftar" <?= $cta() ?>>DAFTAR</a>
    </div>
  </div>
</header>
<nav class="jh-nav" id="jhNav" aria-label="Menu utama">
  <div class="jh-wadah jh-nav-isi">
<?php foreach ($menuBar as $mb): ?>
    <a href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' class="aktif" aria-current="page"' : '' ?>><?= h(strtoupper($mb['teks'])) ?></a>
<?php endforeach; ?>
  </div>
</nav>

<main>
<?php if (!empty($heroImg)): ?>
<a class="jh-banner" <?= $cta() ?>><img src="<?= h($heroImg) ?>" alt="<?= h($page['h1'] ?? '') ?>" width="1366" height="500" fetchpriority="high"></a>
<?php endif; ?>
<div class="jh-pengumuman" role="marquee" aria-label="Pengumuman">
  <svg class="jh-toa" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 11v2h4v-2h-4zm-2 6.61c.96.71 2.21 1.65 3.2 2.39.4-.53.8-1.07 1.2-1.6-.99-.74-2.24-1.68-3.2-2.4-.4.54-.8 1.08-1.2 1.61zM20.4 5.6c-.4-.53-.8-1.07-1.2-1.6-.99.74-2.24 1.68-3.2 2.4.4.53.8 1.07 1.2 1.6.96-.72 2.21-1.65 3.2-2.4zM8 9H2v6h3v4h2v-4h1l5 3V6L8 9zm7.5 3c0-1.33-.58-2.53-1.5-3.35v6.69c.92-.81 1.5-2.01 1.5-3.34z"/></svg>
  <div class="jh-pengumuman-jalan"><div class="jh-pengumuman-jalur"><span><?= h($teksBerjalan) ?></span><span aria-hidden="true"><?= h($teksBerjalan) ?></span></div></div>
</div>

<div class="jh-cepat">
  <a <?= $cta() ?>>Masuk</a>
  <a <?= $cta() ?>>Daftar</a>
</div>
<div class="jh-kat" aria-label="Kategori">
<?php foreach ($menuBar as $mb): ?>
  <a href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' aria-current="page"' : '' ?>><?= $ikonMenu($mb['teks'], 30) ?><span><?= h($mb['teks']) ?></span></a>
<?php endforeach; ?>
</div>

<section class="jh-jackpot" aria-label="Progressive Jackpot">
  <p class="jh-jackpot-label">PROGRESSIVE <span>JACKPOT</span></p>
  <p class="jh-jackpot-angka"><span>IDR</span> <?= h($jackpot) ?></p>
</section>

<div class="jh-wadah">
<?php foreach ([['HOT', 'SLOT GAMES', $gameHot, true], ['POPULAR', 'GAMES', $gamePopuler, false]] as $blok): ?>
  <section class="jh-game">
    <div class="jh-judul">
      <h2><span class="putih"><?= h($blok[0]) ?></span> <span class="hijau"><?= h($blok[1]) ?></span></h2>
      <span class="jh-garis"></span>
<?php if ($blok[3]): ?>
      <a class="jh-pil" <?= $cta() ?>>LIHAT SEMUA GAME</a>
<?php endif; ?>
    </div>
    <div class="jh-game-baris">
<?php foreach ($blok[2] as $gm): ?>
      <a class="jh-kartu" <?= $cta() ?> title="<?= h($gm[1]) ?>">
        <span class="jh-kartu-img"><img src="<?= $A ?>/img/game/<?= h($gm[0]) ?>" alt="<?= h($gm[1]) ?>" width="200" height="200" loading="lazy"><span class="jh-main">Main</span></span>
        <span class="jh-kartu-nama"><?= h(strtoupper($gm[1])) ?></span>
      </a>
<?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>

  <div class="jh-tiga">
    <section>
      <h2 class="jh-subjudul"><span class="hijau">KELEBIHAN</span> <span class="putih">LAYANAN</span></h2>
      <div class="jh-kotak">
<?php foreach ([['PROSES DEPOSIT', '1', 20, 'M3 7h18v10H3zM7 12h4M15 10v4'], ['PROSES WITHDRAW', '3', 45, 'M12 3v12m0 0l-4-4m4 4l4-4M4 19h16']] as $lay): ?>
        <div class="jh-layanan">
          <span class="jh-ikon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $lay[3] ?>"/></svg></span>
          <div class="jh-layanan-teks">
            <div class="jh-layanan-baris"><div><strong><?= h($lay[0]) ?></strong><small>Waktu rata-rata</small></div><b><?= h($lay[1]) ?></b> <em>mins</em></div>
            <div class="jh-progres"><span style="width:<?= (int)$lay[2] ?>%"></span></div>
          </div>
        </div>
<?php endforeach; ?>
        <p class="jh-catatan">* waktu proses selama bank online dan tidak gangguan</p>
      </div>
    </section>
    <section>
      <h2 class="jh-subjudul"><span class="hijau">DOWNLOAD</span> <span class="putih">APPS</span></h2>
      <a class="jh-kotak jh-unduh" <?= $cta() ?>>
        <span class="jh-hp" aria-hidden="true"><span></span></span>
        <span class="jh-android"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 18c0 .55.45 1 1 1h1v3.5c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5V19h2v3.5c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5V19h1c.55 0 1-.45 1-1V8H6v10zM3.5 8C2.67 8 2 8.67 2 9.5v7c0 .83.67 1.5 1.5 1.5S5 17.33 5 16.5v-7C5 8.67 4.33 8 3.5 8zm17 0c-.83 0-1.5.67-1.5 1.5v7c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5v-7c0-.83-.67-1.5-1.5-1.5zm-4.97-5.84l1.3-1.3c.2-.2.2-.51 0-.71-.2-.2-.51-.2-.71 0l-1.48 1.48C13.85 1.23 12.95 1 12 1c-.96 0-1.86.23-2.66.63L7.85.15c-.2-.2-.51-.2-.71 0-.2.2-.2.51 0 .71l1.31 1.31C6.97 3.26 6 5.01 6 7h12c0-1.99-.97-3.75-2.47-4.84zM10 5H9V4h1v1zm5 0h-1V4h1v1z"/></svg><span><small>Available for</small>Android</span></span>
      </a>
    </section>
    <section>
      <h2 class="jh-subjudul"><span class="hijau">LAYANAN</span> <span class="putih">MEMBER</span></h2>
      <div class="jh-kotak">
        <ul class="jh-kontak">
<?php foreach (['WhatsApp', 'Telegram', 'Live Chat', 'Facebook Group', 'Line'] as $kt): ?>
          <li><a <?= $cta() ?>><?= h($kt) ?> <?= h(strtoupper($namaSitus)) ?></a></li>
<?php endforeach; ?>
        </ul>
      </div>
    </section>
  </div>

  <section class="jh-bayar">
    <h2 class="jh-subjudul"><span class="putih">METODE</span> <span class="hijau">PEMBAYARAN</span></h2>
    <div class="jh-bayar-isi">
<?php foreach ([['BANK TRANSFER', 'SEMUA BANK LOKAL', 'M3 10h18L12 4 3 10zm2 2v6m4-6v6m6-6v6m4-6v6M3 20h18'], ['E - WALLET', 'SEMUA E-WALLET &amp; QRIS', 'M3 7h16v12H3zM3 7l12-4v4M15 13h4'], ['PULSA', 'SEMUA PROVIDER PULSA', 'M8 2h8v20H8zM11 18h2']] as $by): ?>
      <a class="jh-bayar-btn" <?= $cta() ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $by[2] ?>"/></svg><span><strong><?= h($by[0]) ?></strong><small><?= $by[1] ?></small></span></a>
<?php endforeach; ?>
      <div class="jh-dukung"><span>SUPPORTED<br>BROWSERS</span><i>C</i><i>F</i><i>E</i></div>
      <div class="jh-dukung"><span>RESPONSIBLE<br>GAMING</span><i class="jh-18">18+</i></div>
    </div>
  </section>

  <nav class="jh-tautan" aria-label="Informasi">
<?php foreach (['Tentang Kami', 'Syarat &amp; Ketentuan', 'Pribadi', 'Tanggung Jawab', 'Pusat Info', 'Hubungi Kami'] as $tt): ?>
    <a <?= $cta() ?>><?= $tt ?></a>
<?php endforeach; ?>
  </nav>

  <section class="jh-menu-situs">
    <h2 class="jh-subjudul"><span class="putih">MENU</span> <span class="hijau">SITUS</span></h2>
    <ul>
<?php foreach ($menuFooter as $mf): ?>
      <li><a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a></li>
<?php endforeach; ?>
    </ul>
  </section>

  <article class="jh-artikel" id="longtail-content">
    <h1><?= h($page['h1'] ?? '') ?></h1>
    <p class="jh-aktif">&#10003; <strong><?= h(strtoupper($namaSitus)) ?></strong> Situs Aktif &middot; <?= h($tglTeks) ?></p>
    <p class="short-desc"><?php if ($kwDesk !== '' && stripos($deskSingkat, $kwDesk) !== 0): ?><strong><?= h($kwDesk) ?></strong> &mdash; <?php endif; ?><?= h($deskSingkat) ?></p>
    <div class="jh-lipat" id="jhLipat">
      <div class="jh-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
      <p class="jh-balik"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
    </div>
  </article>

  <div class="jh-info">
<?php foreach ([['INFORMASI', ['Daftar', 'Pribadi']], ['PRODUK', ['Taruhan Sports', 'Live Casino', 'Game Slot']], ['PUSAT INFO', ['Pusat Bantuan', 'Cara Pembayaran', 'Hubungi Kami']], ['PROMOSI DAN PENAWARAN KHUSUS', ['Promosi', 'Klub Reward', 'Klub VIP']]] as $kol): ?>
    <div>
      <h3><?= h($kol[0]) ?></h3>
      <ul>
<?php foreach ($kol[1] as $it): ?>
        <li><a <?= $cta() ?>><?= h($it) ?></a></li>
<?php endforeach; ?>
      </ul>
    </div>
<?php endforeach; ?>
  </div>
</div>
</main>

<footer class="jh-footer">
  <p>&copy; <?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?>. All rights reserved | <?= h($domainName) ?> | 18+</p>
</footer>

<script>(function(){var d=document,b=d.getElementById('jhBurger'),n=d.getElementById('jhNav');if(b&&n){b.addEventListener('click',function(){var on=n.classList.toggle('buka');b.setAttribute('aria-expanded',on?'true':'false');});}
var l=d.getElementById('jhLipat');if(!l||!l.classList)return;var t=window.innerWidth<992?400:500;if(l.scrollHeight<=t+150)return;l.classList.add('tertutup');var k=d.createElement('button');k.type='button';k.className='jh-buka';k.textContent='Baca selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','jhLipat');k.onclick=function(){var tutup=l.classList.toggle('tertutup');k.textContent=tutup?'Baca selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&l.scrollIntoView)l.scrollIntoView({block:'start',behavior:'smooth'});};l.parentNode.insertBefore(k,l.nextSibling);})();</script>
</body>
</html>
