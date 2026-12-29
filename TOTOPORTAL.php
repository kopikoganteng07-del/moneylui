<?php
/**
 * ---------------------------------------------------------
 * Template TOTOPORTAL / TRP-02 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA).
 * Kerangka portal toto/slot gelap-oranye. Artikel domain berada di kotak deskripsi footer
 * (satu-satunya <h1>), dilipat "Baca selengkapnya" (500px desktop / 400px HP).
 * Tanpa Recent Post / sidebar. Tautan internal = menu footer: Beranda + 5 post pertama
 * sesuai urutan data.json, teks tautan = keyword situs + keyword halaman.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet & gambar tema dimuat dari $ASET = /assets/totoportal (salinan lokal di server domain).
 * Gambar asset-game-1..5.jpg (diunggah pipeline ke /img/) dipakai di blok Game Populer.
 * BANNER_TYPE: LANDSCAPE.
 */

// Lokasi stylesheet + gambar tema: folder assets/totoportal di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/totoportal';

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

// Satu CTA global untuk semua tombol (Daftar, Masuk, BUKA AKSES, tab Akses).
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
$menuHeader = array_slice($allPosts, 0, 3, true);
$postLain   = $allPosts;
if (!$isHomepage) { unset($postLain[$id]); }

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

// FAQ statis (tampil di semua halaman; schema FAQPage hanya di beranda).
$faq = [
    ['Bagaimana menemukan informasi utama?', 'Gunakan navigasi dan ringkasan pada halaman ini.'],
    ['Apakah halaman mendukung perangkat mobile?', 'Ya, tata letak menyesuaikan ukuran layar.'],
    ['Di mana tombol akses tersedia?', 'Tombol resmi tersedia pada bagian informasi dan bagian bawah halaman.'],
    ['Bagaimana identitas halaman ditampilkan?', 'Judul, logo, dan deskripsi mengikuti data resmi yang terikat pada halaman.'],
    ['Bagaimana membaca panduan tambahan?', 'Baca artikel dan ringkasan yang tersedia pada bagian informasi.'],
];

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
$jackpot = number_format(10000000000 + (crc32(strtolower((string)$domainName) . $kini->format('Ymd')) % 900000000), 0, ',', '.');

$gamePopuler = [['Game Pilihan 1', 97, 'SLOT'], ['Game Pilihan 2', 96, 'SLOT'], ['Game Pilihan 3', 95, 'SLOT'], ['Game Pilihan 4', 96, 'SLOT'], ['Game Pilihan 5', 94, 'SLOT']];
$provider = ['pragmatic', 'pg', 'habanero', 'jili', 'spadegaming', 'microgaming', 'cq9', 'fastspin', 'jokergaming', 'live22', 'playstar', 'nolimit',
    'netent', 'evolution', 'pragmaticplay_livecasino', 'sagaming', 'allbet', 'ioncasino', 'microgaming_livecasino', 'sbobet', 'sbobet_casing',
    'sboslot', 'sabasports', 'cmd368', 'tfgaming', 'ws168', 'gemini', 'opusplus', 'softgaming'];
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
  <meta name="theme-color" content="#010423">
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
        $isHomepage ? ['@type' => 'FAQPage', 'mainEntity' => array_map(function ($q) {
            return ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]];
        }, $faq)] : null,
    ])),
]) ?>


  </script>
  <link href="<?= h($ASET) ?>/libs/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/libs/font-awesome/css/all.min.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/libs/font-awesome/css/fontawesome-450.min.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/assets/css/fonts.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/assets/css/theme-root.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/assets/css/theme.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/assets/css/theme-adaptedbrand.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/assets/css/theme_pid_home.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/assets/css/theme-OWLCAROUSEL.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/assets/css/theme-sementara.css" rel="stylesheet">
  <style>
    /* TOTOPORTAL: blok artikel, lipat artikel, menu tautan footer */
    :root { --tp-panel: #111652; --tp-dasar: #010423; --tp-garis: #2b3285; --tp-aksen: #ff6d00; --tp-emas: #F8EF8A; --tp-teks: #eaeaea; --tp-redup: #aab0d6; }
    .tp-banner img { display: block; width: 100%; height: auto; }
    .login-header .tp-tombol { display: flex; gap: 8px; justify-content: flex-end; }
    .login-header .tp-tombol .btn { min-width: 120px; }
    .tp-artikel { color: var(--tp-teks); text-align: left; }
    .tp-remah { font-size: 12px; color: var(--tp-redup); margin: 0 0 8px; }
    .tp-remah a { color: var(--tp-emas); }
    .tp-artikel h1 { font-size: 26px; line-height: 1.3; margin: 0 0 14px; color: #fff; font-weight: 700; }
    .tp-gambar { width: 100%; max-width: 800px; height: auto; border-radius: 8px; margin: 0 0 14px; display: block; }
    .tp-cta { display: inline-block; margin: 4px 0 16px; padding: 10px 28px; border-radius: 30px; background: linear-gradient(180deg, #ff9a2e, #ff6d00); color: #fff !important; font-weight: 700; letter-spacing: .5px; text-decoration: none !important; }
    .tp-isi { font-size: 14px; line-height: 1.75; }
    .tp-isi h2, .tp-isi h3 { color: #fff; margin: 20px 0 8px; font-weight: 700; }
    .tp-isi h2 { font-size: 20px; } .tp-isi h3 { font-size: 16px; }
    .tp-isi p { margin: 0 0 12px; }
    .tp-isi a, .tp-tautan a { color: var(--tp-emas); }
    .tp-isi ul, .tp-isi ol { padding-left: 20px; margin: 0 0 12px; }
    .tp-isi table { width: 100%; border-collapse: collapse; margin: 0 0 12px; }
    .tp-isi td, .tp-isi th { border: 1px solid var(--tp-garis); padding: 6px 8px; }
    .tp-lipat.tertutup { max-height: 500px; overflow: hidden; position: relative; }
    .tp-lipat.tertutup::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 140px; background: linear-gradient(to bottom, rgba(0,0,0,0), var(--tp-panel) 85%); pointer-events: none; }
    .tp-buka { display: block; margin: 12px auto 0; padding: 9px 28px; border: 1px solid var(--tp-aksen); border-radius: 30px; background: transparent; color: var(--tp-aksen); font-weight: 700; font-size: 13px; letter-spacing: .5px; cursor: pointer; }
    .tp-buka:hover { background: var(--tp-aksen); color: #fff; }
    @media (max-width: 991px) { .tp-lipat.tertutup { max-height: 400px; } .tp-artikel h1 { font-size: 21px; } }
    .tp-faq { margin-top: 18px; }
    .tp-faq h2 { font-size: 18px; color: #fff; margin: 0 0 10px; }
    .tp-faq details { border: 1px solid var(--tp-garis); border-radius: 6px; margin-bottom: 6px; background: var(--tp-dasar); }
    .tp-faq summary { cursor: pointer; padding: 10px 12px; font-weight: 700; color: #fff; }
    .tp-faq .tp-jawab { padding: 0 12px 12px; }
    .brand-description .tp-kotak { background: var(--tp-panel); border: 1px solid var(--tp-garis); border-radius: 10px; padding: 20px 22px; }
    .tp-menu-footer { text-align: center; padding: 18px 0 6px; border-top: 1px solid var(--tp-garis); }
    .tp-menu-footer ul { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; justify-content: center; gap: 6px 4px; }
    .tp-menu-footer li + li::before { content: "|"; color: var(--tp-redup); margin-right: 4px; }
    .tp-menu-footer a { color: var(--tp-teks); font-size: 13px; text-decoration: none; }
    .tp-menu-footer a:hover, .tp-menu-footer a[aria-current] { color: var(--tp-emas); }
    .content-fun-demo-games .item-fun-demo-game a { text-decoration: none; color: inherit; }
    .lggr-item img, .spat-icon img { height: auto; }
    .content-fun-demo-games { justify-content: center; }
  </style>
</head>
<body class="homepage page-index">
  <header class="header-front pt-md-4 pt-sm-0">
    <div class="identity-header mb-sm-3 mt-sm-2 mb-md-4 mt-md-1">
      <div class="container">
        <div class="row logo-header-row align-items-center">
          <div class="col-xl-4 col-lg-3 col-12 logo-header-col">
            <div class="logo-header mt-sm-4 mt-md-0">
              <a class="d-table" href="/"><img class="img-fluid d-block" src="<?= h($logoSrc) ?>" alt="<?= h($namaSitus) ?>" width="300" height="115"></a>
            </div>
          </div>
          <div class="col-xl-8 col-lg-9 col-12 login-header-col d-none d-sm-block">
            <div class="login-header">
              <div class="tp-tombol">
                <a class="btn btn-main btn-sm" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">Masuk</a>
                <a class="btn btn-main-dark btn-sm" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">Daftar</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="menu-header-wrap d-none d-md-block">
      <div class="menu-header menu-slider line-border line-border-full">
        <div class="container">
          <nav class="navbar navbar-expand-md navbar-slide">
            <ul class="navbar-nav navbar-nav-slide justify-content-center align-items-center flex-grow-1">
              <li class="nav-item nav-home"><a class="nav-link<?= $isHomepage ? ' active' : '' ?>" href="/" aria-label="Beranda"><i class="fa fa-house"></i></a></li>
<?php foreach ($menuBar as $mb): ?>
<?php if ($mb['url'] === '/') { continue; } ?>
              <li class="nav-item"><a class="nav-link<?= $mb['aktif'] ? ' active' : '' ?>" href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' aria-current="page"' : '' ?>><?= h(strtoupper($mb['teks'])) ?></a></li>
<?php endforeach; ?>
            </ul>
          </nav>
        </div>
      </div>
    </div>
    <div class="running-news running-news-front">
      <div class="container">
        <div class="row"><div class="col-12">
          <div class="input-group">
            <span class="input-group-text ps-2 ps-sm-0"><i class="d-none d-sm-block">INFO</i><i class="fa fa-info-circle d-block d-sm-none"></i></span>
            <div class="form-control pe-0"><div class="bg-marquee"><div class="marquee">
              <marquee scrolldelay="50" scrollamount="3"><?= h($teksBerjalan) ?></marquee>
            </div></div></div>
          </div>
        </div></div>
      </div>
    </div>
  </header>
  <main>
<?php if ($isHomepage && $bannerSrc !== ''): ?>
    <section class="main-slider tp-banner line-border line-border-left line-border-w75 line-border-h3 line-border-zi2 extra-mb-mobile">
      <a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank"><img src="<?= h($bannerSrc) ?>" width="1280" height="720" alt="<?= h($page['h1'] ?? $namaSitus) ?>" fetchpriority="high"></a>
    </section>
<?php endif; ?>
    <div class="row d-sm-none mobile-register-button">
      <div class="col-6 gx-0"><a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank" class="btn btn-main-dark w-100 btn-mrb mrb-signup"><i class="fa fa-address-card me-2" aria-hidden="true"></i>DAFTAR</a></div>
      <div class="col-6 gx-0"><a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank" class="btn btn-main w-100 btn-mrb mrb-signin"><i class="fa fa-sign-in me-2" aria-hidden="true"></i>MASUK</a></div>
    </div>
    <section class="d-sm-none mobile-slider-menu">
      <div class="container">
        <div class="main-slider-menu line-border line-border-full">
          <div class="wrapper-slider-menu">
<?php foreach ($menuBar as $mb): ?>
            <div class="item-slider-menu"><a href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' aria-current="page"' : '' ?>><div class="ico"><?= $ikonMenu($mb['teks'], 34) ?></div><div class="text"><?= h($mb['teks']) ?></div></a></div>
<?php endforeach; ?>
          </div>
        </div>
      </div>
    </section>
<?php if ($isHomepage): ?>
    <section class="jackpot-play line-border line-border-right line-border-w75 line-border-h3">
      <div class="container">
        <div class="icon"><img class="img-fluid d-block" src="<?= h($ASET) ?>/assets/images/content/jackpot-slot.webp" alt="Jackpot <?= h($namaSitus) ?>" width="400" height="247" loading="lazy"></div>
        <div class="content">
          <div class="title"><div class="jackpot">
            <svg viewBox="0 0 335 85" class="jackpot-svg" role="img" aria-label="Jackpot Play"><text x="50%" y="50%" text-anchor="middle"><tspan class="jackpot-word">JACKPOT </tspan><tspan class="play-word" dx="5">PLAY</tspan></text></svg>
          </div></div>
          <div class="jackpot-value"><div class="inner-jackpot"><span class="prefix">Rp</span> <span class="infix"><?= h($jackpot) ?></span></div></div>
          <div class="action"><a class="btn btn-main btn-lg btn-playnow-jp" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">Play Now</a></div>
        </div>
      </div>
    </section>
    <section class="fun-demo-games d-none d-sm-block">
      <div class="container">
        <div class="title-fun-demo-games line-border line-border-full">
          <img src="<?= h($ASET) ?>/assets/images/icon/slot-machine.webp" alt="" width="60" height="60" loading="lazy"><h2>Game Populer</h2>
        </div>
        <div class="content-fun-demo-games line-border line-border-full">
<?php foreach ($gamePopuler as $n => $gp): ?>
          <div class="item-fun-demo-game">
            <a class="inner-fun-demo-game" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">
              <div class="content"><img src="/img/asset-game-<?= $n + 1 ?>.jpg" alt="<?= h($gp[0]) ?>" width="325" height="234" loading="lazy" style="width: 100%; height: auto; aspect-ratio: 1.3888888888889; object-fit: cover;"></div>
              <div class="rtp-game">
                <div class="progress" role="progressbar" aria-label="RTP <?= h($gp[0]) ?>" aria-valuenow="<?= (int)$gp[1] ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar progress-bar-striped bg-success" style="width: <?= (int)$gp[1] ?>%"></div></div>
                <div class="rtp-game-percentage"><span><?= (int)$gp[1] ?>%</span></div>
              </div>
              <div class="subtitle"><h5><?= h($gp[0]) ?></h5><p><?= h($gp[2]) ?></p></div>
            </a>
          </div>
<?php endforeach; ?>
        </div>
      </div>
    </section>
<?php endif; ?>
  </main>
  <footer>
    <section class="brand-description-wrap">
      <div class="container">
        <div class="row">
          <div class="col-12 mt-4">
            <div class="brand-description py-4">
              <article class="tp-kotak tp-artikel">
<?php if (!$isHomepage): ?>
                <p class="tp-remah"><a href="/">Beranda</a> &rsaquo; <?= h($remahLabel) ?></p>
<?php endif; ?>
                <h1><?= h($page['h1'] ?? '') ?></h1>
<?php if (!$isHomepage && !empty($heroImg)): ?>
                <img class="tp-gambar" src="<?= h($heroImg) ?>" alt="<?= h($page['h1'] ?? '') ?>" width="800" height="450" loading="lazy">
<?php endif; ?>
                <a class="tp-cta" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">DAFTAR &amp; LOGIN <?= h(strtoupper($namaSitus)) ?></a>
                <div class="tp-lipat" id="tpLipat">
                <div class="tp-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
                <p class="tp-tautan"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
                <section class="tp-faq" aria-label="Pertanyaan umum">
                  <h2>Pertanyaan Umum</h2>
<?php foreach ($faq as $q): ?>
                  <details><summary><?= h($q[0]) ?></summary><div class="tp-jawab"><?= h($q[1]) ?></div></details>
<?php endforeach; ?>
                </section>
                </div>
                <script>(function(){var b=document.getElementById('tpLipat');if(!b||!b.classList)return;var t=window.innerWidth<992?400:500;if(b.scrollHeight<=t+150)return;b.classList.add('tertutup');var k=document.createElement('button');k.type='button';k.className='tp-buka';k.textContent='Baca selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','tpLipat');k.onclick=function(){var tutup=b.classList.toggle('tertutup');k.textContent=tutup?'Baca selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&b.scrollIntoView)b.scrollIntoView({block:'start',behavior:'smooth'});};b.parentNode.insertBefore(k,b.nextSibling);})();</script>
              </article>
            </div>
          </div>
        </div>
      </div>
    </section>
    <section class="about-us-wrap">
      <div class="container">
        <div class="py-4 our-mission">
          <div class="row">
            <div class="col-md-4 col-12">
              <div class="sub-page-aside">
                <div class="sub-page-aside-title">
                  <div class="spat-icon"><img class="img-fluid d-block" src="<?= h($ASET) ?>/assets/images/icon/icon-call-center.webp" alt="" width="80" height="80" loading="lazy"></div>
                  <div class="spat-main">Pelayanan</div>
                  <div class="spat-desc">Keunggulan Pelayanan</div>
                </div>
                <div class="sub-page-aside-content mt-3 py-3">
                  <div class="card-progress">
                    <div class="card-progress-item">
                      <div class="cpi-title">Deposit</div><div class="cpi-desc mb-2">Rata-Rata Waktu</div>
                      <div class="cpi-time"><div class="number-seg"> 1<span>Min</span></div></div>
                      <div class="cpi-progress progress"><div class="progress-bar" role="progressbar" style="width: 18%" aria-valuenow="18" aria-valuemin="0" aria-valuemax="100"></div></div>
                    </div>
                    <div class="card-progress-item mt-3">
                      <div class="cpi-title">Penarikan</div><div class="cpi-desc">Rata-Rata Waktu</div>
                      <div class="cpi-time"><div class="number-seg"> 3<span>Min</span></div></div>
                      <div class="cpi-progress progress"><div class="progress-bar" role="progressbar" style="width: 25%" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100"></div></div>
                    </div>
                  </div>
                  <div class="small-desc mt-4">*Selama bank maintenance dan bank offline deposit dan penarikan tidak dapat diproses.</div>
                </div>
              </div>
            </div>
            <div class="col-md-4 col-12">
              <div class="sub-page-aside">
                <div class="sub-page-aside-title">
                  <div class="spat-icon"><img class="img-fluid d-block" src="<?= h($ASET) ?>/assets/images/icon/icon-poker-chip.webp" alt="" width="80" height="80" loading="lazy"></div>
                  <div class="spat-main">Fitur Permainan</div>
                  <div class="spat-desc">Keunggulan Bermain Disini</div>
                </div>
                <div class="sub-page-aside-content mt-3 py-3">
                  <div class="simple-card-title-desc">
                    <div class="sctd-item py-3 pt-0"><div class="sctd-title">Informasi Lengkap</div><div class="sctd-desc">Panduan, artikel, dan ringkasan disusun rapi agar mudah dibaca di semua perangkat.</div></div>
                    <div class="sctd-item py-3"><div class="sctd-title">Akses Resmi</div><div class="sctd-desc">Tombol daftar dan masuk tersedia di bagian atas dan bawah halaman.</div></div>
                    <div class="sctd-item py-3"><div class="sctd-title">Tampilan Ringan</div><div class="sctd-desc">Halaman dimuat cepat dan menyesuaikan ukuran layar ponsel maupun desktop.</div></div>
                    <div class="sctd-item py-3"><div class="sctd-title">Dukungan Bantuan 24/7</div><div class="sctd-desc">Bantuan tersedia setiap hari melalui kanal resmi.</div></div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-md-4 col-12">
              <div class="sub-page-aside">
                <div class="sub-page-aside-title">
                  <div class="spat-icon"><img class="img-fluid d-block" src="<?= h($ASET) ?>/assets/images/icon/icon-information.webp" alt="" width="80" height="80" loading="lazy"></div>
                  <div class="spat-main">Bantuan &amp; Dukungan</div>
                  <div class="spat-desc">Dukungan Online 24/7</div>
                </div>
                <div class="sub-page-aside-content mt-3 py-3">
                  <div class="simple-card-title-desc">
                    <div class="sctd-item"><div class="sctd-title mb-2">Terhubung Dengan Kami</div></div>
                    <div class="sctd-item"><div class="contact-wrap my-3">
                      <ul class="contact-outer display-horizontal">
                        <li><a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank" class="cstyle whatsapp2" aria-label="WhatsApp"><i class="fa fa-brands fa-whatsapp text-white"></i></a></li>
                        <li><a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank" class="cstyle facebook" aria-label="Facebook"><i class="fa fab fa-facebook text-white"></i></a></li>
                        <li><a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank" class="cstyle instagram" aria-label="Instagram"><i class="fa fab fa-instagram text-white"></i></a></li>
                        <li><a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank" class="cstyle telegram" aria-label="Telegram"><i class="fa fab fa-telegram-plane text-white"></i></a></li>
                      </ul>
                    </div></div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="row justify-content-end">
          <div class="col-lg-4 col-12"><div class="simple-card-title-image"><div class="scti-item scti-contentcenter play-responsibly"><div class="scti-title my-2">Tanggung Jawab Bermain</div><img class="img-fluid d-block" src="<?= h($ASET) ?>/assets/images/icon/icon-responsible-game.webp" alt="" width="291" height="32" loading="lazy"></div></div></div>
          <div class="col-lg-4 col-12"><div class="simple-card-title-image"><div class="scti-item scti-contentend play-browser"><div class="scti-title my-2">Browser Yang Didukung</div><img class="img-fluid d-block" src="<?= h($ASET) ?>/assets/images/icon/icon-browsers.webp" alt="" width="200" height="62" loading="lazy"></div></div></div>
        </div>
      </div>
    </section>
    <section>
      <div class="container">
        <div class="row"><div class="col-12">
          <div class="logo-group my-5 p-2"><div class="logo-group-content">
<?php foreach ($provider as $pv): ?>
            <div class="lggr-item"><img class="img-fluid d-block" src="<?= h($ASET) ?>/assets/images/gameproviders/<?= h($pv) ?>.webp" alt="<?= h($pv) ?>" width="69" height="52" loading="lazy"></div>
<?php endforeach; ?>
          </div></div>
        </div></div>
      </div>
    </section>
    <section>
      <div class="container">
        <div class="row"><div class="col-12">
          <nav class="tp-menu-footer" aria-label="Menu situs">
            <ul>
<?php foreach ($menuFooter as $mf): ?>
              <li><a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a></li>
<?php endforeach; ?>
            </ul>
          </nav>
          <div class="copyright-footer-wrap py-3">&copy;<?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?> | <?= h($domainName) ?></div>
        </div></div>
      </div>
    </section>
  </footer>
  <div class="d-sm-none mobile-bottom-menu">
    <div class="main-bottom-menu">
      <ul class="nav-bottom-menu">
        <li class="nav-item-bottom"><a href="/" class="active"><div class="ico"><img src="<?= h($ASET) ?>/assets/images/icon/menu-home.webp" alt="" width="40" height="40"></div><div class="text">Home</div></a></li>
        <li class="nav-item-bottom"><a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank"><div class="ico"><img src="<?= h($ASET) ?>/assets/images/icon/menu-register.webp" alt="" width="40" height="40"></div><div class="text">Daftar</div></a></li>
        <li class="nav-item-bottom center-item"><a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank"><div class="ico"><img src="<?= h($ASET) ?>/assets/images/icon/menu-login.webp" alt="" width="40" height="40"></div><div class="text">Masuk</div></a></li>
        <li class="nav-item-bottom"><a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank"><div class="ico"><img src="<?= h($ASET) ?>/assets/images/icon/menu-promotions.webp" alt="" width="40" height="40"></div><div class="text">Promo</div></a></li>
        <li class="nav-item-bottom"><a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank"><div class="ico"><img src="<?= h($ASET) ?>/assets/images/icon/menu-contact-us.webp" alt="" width="40" height="40"></div><div class="text">Kontak</div></a></li>
      </ul>
    </div>
  </div>
</body>
</html>
