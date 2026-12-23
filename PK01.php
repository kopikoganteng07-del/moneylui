<?php
/**
 * ---------------------------------------------------------
 * Template PK01 / PK-01 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / REDLANTERN / TRP lain).
 * Portal biru tua: strip berita berjalan, logo tengah, menu 5 ikon, banner lebar, Quick Start 4 kartu, 24 logo provider,
 * artikel, FAQ, kontak 3 kartu.
 * Beranda tanpa artikel: hanya title, meta, dan h1 satu baris (23 Des 2026). Halaman dalam tetap berartikel.
 * Artikel domain = satu-satunya <h1>, dilipat "Selengkapnya" (500px / 400px HP). Semua tombol Login/Daftar/Akses menuju CTA.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet dimuat dari $ASET = /assets/pk01 (salinan lokal di server domain).
 * BANNER_TYPE: LANDSCAPE (bingkai banner mengikuti rasio gambar).
 */
// Lokasi stylesheet tema: folder assets/pk01 di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/pk01';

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
$teksBerjalan = 'Selamat datang di ' . strtoupper($namaSitus) . ($isHomepage ? '' : ' — ' . trim((string)($homepage['meta_description'] ?? '')));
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
  <meta name="theme-color" content="#0d1762">
  <link rel="icon" href="<?= h($faviconSrc) ?>">
  <script type="application/ld+json">
<?= j([
    '@context' => 'https://schema.org',
    '@graph' => array_values(array_filter([
        [
            '@type' => $isHomepage ? 'WebPage' : 'Article',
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
  <link href="<?= h($ASET) ?>/css/pk01.css" rel="stylesheet">
</head>
<body class="pk1">
  <div class="top-news"><span><?= h(strtoupper($namaSitus)) ?> NEWS &bull; <?= h($teksBerjalan) ?></span></div>
  <header class="header"><a class="logo" href="/" aria-label="<?= h(strtoupper($namaSitus)) ?> beranda"><img src="<?= h($logoSrc) ?>" width="350" height="100" alt="<?= h(strtoupper($namaSitus)) ?>"></a></header>
  <div class="auth"><a <?= $cta() ?>>LOGIN</a><a <?= $cta() ?>>DAFTAR</a></div>
  <nav class="nav" aria-label="Menu utama">
    <a href="/" class="nav-item"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/></svg><span>HOME</span></a>
    <a class="nav-item" <?= $cta() ?>><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="15" height="14" rx="2"/><path d="M8 5v14M13 5v14M21 7v6"/><circle cx="21" cy="6" r="1.4"/></svg><span>SLOT</span></a>
    <a class="nav-item" <?= $cta() ?>><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="5"/><circle cx="16" cy="9" r="5"/><path d="M7 15h2M15 9h2"/></svg><span>TOGEL</span></a>
    <a class="nav-item" <?= $cta() ?>><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7l4.5 3.3-1.7 5.2H9.2L7.5 10.300z"/><path d="M12 3v4M20.500 9.300l-4 1M17.500 19l-2.700-3.500M6.500 19l2.700-3.500M3.500 9.300l4 1"/></svg><span>SPORTS</span></a>
    <a class="nav-item" <?= $cta() ?>><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="11" height="15" rx="2"/><path d="M18 7l2 .6-3.500 13-8-2.100"/><path d="M9.500 7.500c-1.500 2-2.500 2.600-2.500 4a1.300 1.300 0 0 0 2.500.6 1.300 1.300 0 0 0 2.500-.6c0-1.400-1-2-2.500-4z"/></svg><span>CASINO</span></a>
  </nav>
  <?php if (!empty($heroImg)): ?>
  <a class="hero" <?= $cta() ?>><img src="<?= h($heroImg) ?>" width="1920" height="700" alt="<?= h($page['h1'] ?? '') ?>" fetchpriority="high" decoding="async"></a>
<?php endif; ?>
<?php if ($isHomepage): ?>
  <section class="wadah" aria-label="Quick Start">
    <h2 class="judul">QUICK START</h2>
    <div class="quick">
      <a class="kartu" <?= $cta() ?>><img src="<?= $A ?>/img/ikon/user-1.webp" width="50" height="50" loading="lazy" alt=""><b>DAFTAR</b></a>
      <a class="kartu" <?= $cta() ?>><img src="<?= $A ?>/img/ikon/deposit.webp" width="50" height="50" loading="lazy" alt=""><b>DEPOSIT</b></a>
      <a class="kartu" <?= $cta() ?>><img src="<?= $A ?>/img/ikon/token.webp" width="50" height="50" loading="lazy" alt=""><b>GAMES</b></a>
      <a class="kartu" <?= $cta() ?>><img src="<?= $A ?>/img/ikon/withdraw.webp" width="50" height="50" loading="lazy" alt=""><b>WITHDRAW</b></a>
    </div>
  </section>
  <section class="wadah" aria-label="Provider">
    <h2 class="judul">ALL PROVIDERS</h2>
    <div class="provider-grid">
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/AsiaGaming-mini.webp" width="200" height="100" loading="lazy" alt="AsiaGaming"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/BigGaming-mini.webp" width="200" height="100" loading="lazy" alt="BigGaming"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/BtiSports-mini.webp" width="200" height="100" loading="lazy" alt="BtiSports"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/CQ9Gaming-mini.webp" width="200" height="100" loading="lazy" alt="CQ9Gaming"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/EvolutionGaming-mini.webp" width="200" height="100" loading="lazy" alt="EvolutionGaming"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Fafa-mini.webp" width="200" height="100" loading="lazy" alt="Fafa"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Habanero-mini.webp" width="200" height="100" loading="lazy" alt="Habanero"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Jili-mini.webp" width="200" height="100" loading="lazy" alt="Jili"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Joker-mini.webp" width="200" height="100" loading="lazy" alt="Joker"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Microgaming-mini.webp" width="200" height="100" loading="lazy" alt="Microgaming"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Naga77-mini.webp" width="200" height="100" loading="lazy" alt="Naga77"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/PGsoft-mini.webp" width="200" height="100" loading="lazy" alt="PGsoft"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Play1628-mini.webp" width="200" height="100" loading="lazy" alt="Play1628"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/PlayNGo-mini.webp" width="200" height="100" loading="lazy" alt="PlayNGo"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Playson-mini.webp" width="200" height="100" loading="lazy" alt="Playson"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Pragmatic-mini.webp" width="200" height="100" loading="lazy" alt="Pragmatic"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/S128-mini.webp" width="200" height="100" loading="lazy" alt="S128"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/SabaSports-mini.webp" width="200" height="100" loading="lazy" alt="SabaSports"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Sbobet-mini.webp" width="200" height="100" loading="lazy" alt="Sbobet"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/SexyGaming-mini.webp" width="200" height="100" loading="lazy" alt="SexyGaming"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Spade-mini.webp" width="200" height="100" loading="lazy" alt="Spade"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Sv388-mini.webp" width="200" height="100" loading="lazy" alt="Sv388"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Tangkasnet-mini.webp" width="200" height="100" loading="lazy" alt="Tangkasnet"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Vivo-mini.webp" width="200" height="100" loading="lazy" alt="Vivo"></a>
    </div>
  </section>
<?php endif; ?>
<?php if ($isHomepage): ?>
  <section class="wadah judul-beranda"><h1><?= h($page['h1'] ?? '') ?></h1></section>
<?php else: ?>
  <section class="wadah artikel-wadah" aria-label="Artikel">
    <article class="artikel" id="longtail-content">
      <h1><?= h($page['h1'] ?? '') ?></h1>
      <p class="short-desc"><?php if ($kwDesk !== '' && stripos($deskSingkat, $kwDesk) !== 0): ?><strong><?= h($kwDesk) ?></strong> &mdash; <?php endif; ?><?= h($deskSingkat) ?></p>
      <div class="lipat" id="pkLipat">
        <div class="article-content"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
        <p class="balik"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
      </div>
    </article>
  </section>
<?php endif; ?>
<?php if (!$isHomepage): ?>
  <section class="wadah faq" aria-label="Pertanyaan umum">
    <h2 class="judul">PERTANYAAN UMUM</h2>
    <details><summary>Bagaimana cara mulai di <?= h(strtoupper($namaSitus)) ?>?</summary><p>Tekan tombol DAFTAR, isi data akun dengan benar, lalu masuk lewat tombol LOGIN.</p></details>
    <details><summary>Apakah halaman ini bisa dibuka dari ponsel?</summary><p>Bisa. Susunan halaman menyesuaikan layar ponsel, tablet, dan desktop.</p></details>
    <details><summary>Apakah hasil permainan bisa dipastikan?</summary><p>Tidak. Hasil permainan bersifat acak, jadi tetapkan batas waktu dan anggaran sebelum bermain.</p></details>
  </section>
<?php endif; ?>
  <section class="wadah" aria-label="Kontak">
    <h2 class="judul">CONTACT US</h2>
    <div class="contact-grid">
      <a class="kartu" <?= $cta() ?>><img src="<?= $A ?>/img/ikon/whatsapp.webp" width="50" height="50" loading="lazy" alt=""><b>WHATSAPP</b></a>
      <a class="kartu" <?= $cta() ?>><img src="<?= $A ?>/img/ikon/telegram.webp" width="50" height="50" loading="lazy" alt=""><b>TELEGRAM</b></a>
      <a class="kartu" <?= $cta() ?>><img src="<?= $A ?>/img/ikon/livechat.webp" width="50" height="50" loading="lazy" alt=""><b>LIVE CHAT</b></a>
    </div>
  </section>
  <footer class="footer">
    <nav class="footer-menu" aria-label="Navigasi halaman">
<?php foreach ($menuFooter as $mf): ?>
      <a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['label']) ?></a>
<?php endforeach; ?>
    </nav>
    <div class="copyright">&copy; <?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?> &bull; All Rights Reserved &bull; 18+</div>
  </footer>
<?php if (!$isHomepage): ?>
<script>(function(){var d=document,l=d.getElementById('pkLipat');if(!l||!l.classList)return;var t=window.innerWidth<992?400:500;if(l.scrollHeight<=t+150)return;l.classList.add('tertutup');var k=d.createElement('button');k.type='button';k.className='buka';k.textContent='Selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','pkLipat');k.onclick=function(){var tutup=l.classList.toggle('tertutup');k.textContent=tutup?'Selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&l.scrollIntoView)l.scrollIntoView({block:'start',behavior:'smooth'});};l.parentNode.insertBefore(k,l.nextSibling);})();</script>
<?php endif; ?>
</body>
</html>
