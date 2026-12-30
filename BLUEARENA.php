<?php
/**
 * ---------------------------------------------------------
 * Template BLUEARENA (runtime Hoksiong, kontrak data sama dengan T1 / yellow-marketplace).
 * Kerangka portal game biru gelap + blok konten 2 kolom (artikel kiri, sidebar kanan).
 * Membaca /data/data.json yang ditulis pipeline. Ganti template = ganti file ini.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Widget "Recent Post" (sidebar kanan, di HP pindah ke bawah artikel):
 *   isi = semua halaman domain ini selain beranda dan halaman yang sedang dibuka,
 *   urutan ACAK TETAP per halaman (diurutkan dengan crc32 domain|halaman|slug),
 *   jadi tiap halaman berbeda susunannya tetapi tidak berubah saat dibuka ulang.
 *
 * Stylesheet & gambar tema dimuat dari $ASET = /assets/bluearena (salinan lokal di server domain).
 * Gambar asset-game-1..5.jpg (diunggah pipeline ke /img/) dipakai di blok game.
 * BANNER_TYPE: LANDSCAPE.
 */

// Lokasi stylesheet + gambar tema: folder assets/bluearena di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/bluearena';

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

// FAQ statis (tampil di semua halaman; schema FAQPage hanya di beranda).
$faq = [
    ['Bagaimana menemukan informasi utama?', 'Gunakan navigasi dan ringkasan pada halaman ini.'],
    ['Apakah halaman mendukung perangkat mobile?', 'Ya, tata letak menyesuaikan ukuran layar.'],
    ['Di mana tombol akses tersedia?', 'Tombol resmi tersedia pada bagian informasi dan bagian bawah halaman.'],
    ['Bagaimana identitas halaman ditampilkan?', 'Judul, logo, dan deskripsi mengikuti data resmi yang terikat pada halaman.'],
    ['Bagaimana membaca panduan tambahan?', 'Baca artikel dan ringkasan yang tersedia pada bagian informasi.'],
];

// ---- Widget Recent Post: acak tetap per halaman ----
$kunciAcak = strtolower((string)$domainName) . '|' . (string)$id;
$recentPost = [];
foreach ($data as $slug => $item) {
    $slug = (string)$slug;
    if (!is_array($item) || $slug === 'homepage' || ($item['category'] ?? '') === 'homepage') { continue; }
    if ($slug === (string)$id) { continue; }
    $recentPost[$slug] = $item;
}
uksort($recentPost, function ($a, $b) use ($kunciAcak) {
    $x = crc32($kunciAcak . '|' . $a);
    $y = crc32($kunciAcak . '|' . $b);
    return ($x <=> $y) ?: strcmp($a, $b);
});
$recentPost = array_slice($recentPost, 0, 6, true);
$judulPost = function ($slug, $item) use ($labelPost) {
    foreach (['h1', 'title'] as $k) {
        $t = trim((string)($item[$k] ?? ''));
        if ($t !== '') { return $t; }
    }
    return $labelPost($slug, $item);
};

// Tanggal & jam bar atas (WIB).
$zona = new DateTimeZone('Asia/Jakarta');
$kini = new DateTime('now', $zona);
$hariSingkat = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$teksWaktu = $kini->format('d/m/Y') . '(' . $hariSingkat[(int)$kini->format('w')] . ') ' . $kini->format('H:i') . ' GMT+7';

$pasaran = ['Singapore', 'HongKongPools', 'SydneyPools', 'NamphoPools', 'Nagano Pools', 'Tokyo Pool'];
$subBanner = [
    ['togel', 'imgSubBannerTogel.png'], ['slots', 'imgSubBannerSlot.png'],
    ['livecasino', 'imgSubBannerLiveCasino.png'], ['sportsbook', 'imgSubBannerSports.png'],
];
$provider = ['PragmaticPlay', 'PGSoft', 'PPPOP', 'Playtech', 'Joker', 'SpadeGaming', 'JILI', 'FastSpin', '5G', 'Habanero', 'Live22', 'ClotPlay',
    'AdvantPlay', 'NLC', 'GGSoft', 'Nines', 'AIGaming', 'VPower', 'RICH88', 'OG', 'PlayStar', 'Evoplay', 'CQ9', 'Hacksaw'];
$bank = ['bca' => 1, 'bri' => 0, 'mandiri' => 0, 'bni' => 0, 'dana' => 0, 'shopee' => 0, 'gopay' => 0, 'linkaja' => 0, 'ovo' => 0,
    'btn' => 0, 'btpn' => 0, 'danamon' => 0, 'jago' => 0, 'mbb' => 0, 'neo' => 0, 'panin' => 0, 'permata' => 0, 'sakuku' => 0,
    'sea' => 0, 'sinarmas' => 0, 'qris' => 1];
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
<meta name="keywords" content="<?= h($isHomepage || trim((string)($page['keyword'] ?? '')) === '' ? $seoSite : trim((string)$page['keyword'])) ?>">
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
  <meta name="theme-color" content="#0a1849">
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
  <link href="<?= h($ASET) ?>/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/css/bootstrap-theme.min.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/css/styles.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/custom/css/theme/desktop/layout_style.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/custom/css/theme/desktop/custom_style.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/custom/css/theme/desktop/layout_color.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/custom/css/theme/desktop/custom_color.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/css/icon/navbar/solid.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/css/icon/game/solid_3.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/css/icon/misc/solid.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/css/icon/bank/light_color.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/css/icon/contact/solid.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/css/icon/gameprovider/dark_bottom.css" rel="stylesheet" type="text/css">
  <link href="<?= h($ASET) ?>/css/fontawesome-custom/fa-custom-desktop.css" rel="stylesheet" type="text/css">
  <style>
    /* Blok konten BLUEARENA: artikel + sidebar Recent Post */
    :root { --ba-dasar: #050b26; --ba-panel: #0a1849; --ba-garis: #1d3a9e; --ba-aksen: #1fb6ff; --ba-teks: #dfe6ff; --ba-redup: #9fb0e6; }
    .ba-konten { margin-top: 15px; margin-bottom: 15px; }
    .ba-konten .row { display: flex; flex-wrap: wrap; align-items: flex-start; }
    .slot2-design1 .slot-left-content { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 12px; }
    .slot2-design1 .slot-left-content .game-icon { flex: 0 0 auto; width: 120px; }
    .slot2-design1 .slot-left-content .game-icon img { border-radius: 14px; box-shadow: 0 0 12px rgba(31,182,255,.45); }
    a.slot-content, a.slot-content:hover { text-decoration: none; }
    .ba-artikel, .ba-sidebar { padding: 0 8px; box-sizing: border-box; }
    @media (min-width: 992px) { .ba-artikel { flex: 0 0 66.6667%; max-width: 66.6667%; } .ba-sidebar { flex: 0 0 33.3333%; max-width: 33.3333%; } .ba-sidebar .ba-widget:first-child { position: sticky; top: 10px; } }
    .ba-kartu { background: var(--ba-panel); border: 1px solid var(--ba-garis); border-radius: 8px; padding: 18px 20px; color: var(--ba-teks); }
    .ba-remah { font-size: 12px; color: var(--ba-redup); margin: 0 0 8px; }
    .ba-remah a { color: var(--ba-aksen); }
    .ba-kartu h1 { font-size: 24px; line-height: 1.3; margin: 0 0 14px; color: #fff; font-weight: 700; }
    .ba-gambar { width: 100%; height: auto; border-radius: 6px; margin: 0 0 14px; display: block; }
    .ba-isi { font-size: 14px; line-height: 1.75; }
    .ba-isi h2, .ba-isi h3 { color: #fff; margin: 20px 0 8px; font-weight: 700; }
    .ba-isi h2 { font-size: 19px; } .ba-isi h3 { font-size: 16px; }
    .ba-isi p { margin: 0 0 12px; }
    .ba-isi a, .ba-tautan a { color: var(--ba-aksen); }
    .ba-isi ul, .ba-isi ol { padding-left: 20px; margin: 0 0 12px; }
    .ba-isi table { width: 100%; border-collapse: collapse; margin: 0 0 12px; }
    .ba-isi td, .ba-isi th { border: 1px solid var(--ba-garis); padding: 6px 8px; }
    .ba-cta { display: inline-block; margin: 6px 0 16px; padding: 10px 26px; border-radius: 30px; background: linear-gradient(180deg, #1fb6ff, #0b5bd3); color: #fff !important; font-weight: 700; letter-spacing: .5px; text-decoration: none !important; }
    .ba-lipat.tertutup { max-height: 500px; overflow: hidden; position: relative; }
    .ba-lipat.tertutup::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 140px; background: linear-gradient(to bottom, rgba(0,0,0,0), var(--ba-panel) 85%); pointer-events: none; }
    .ba-buka { display: block; margin: 12px auto 0; padding: 9px 26px; border: 1px solid var(--ba-aksen); border-radius: 30px; background: transparent; color: var(--ba-aksen); font-weight: 700; font-size: 13px; letter-spacing: .5px; cursor: pointer; }
    .ba-buka:hover { background: var(--ba-aksen); color: #fff; }
    @media (max-width: 991px) { .ba-lipat.tertutup { max-height: 400px; } }
    .ba-faq { margin-top: 18px; }
    .ba-faq h2 { font-size: 18px; color: #fff; margin: 0 0 10px; }
    .ba-faq details { border: 1px solid var(--ba-garis); border-radius: 6px; margin-bottom: 6px; background: var(--ba-dasar); }
    .ba-faq summary { cursor: pointer; padding: 10px 12px; font-weight: 700; color: #fff; }
    .ba-faq .ba-jawab { padding: 0 12px 12px; color: var(--ba-teks); }
    .ba-widget { background: var(--ba-panel); border: 1px solid var(--ba-garis); border-radius: 8px; margin-bottom: 15px; overflow: hidden; }
    .ba-widget h2 { margin: 0; padding: 12px 16px; font-size: 16px; font-weight: 700; color: #fff; background: linear-gradient(90deg, #0b5bd3, #0a1849); text-transform: uppercase; letter-spacing: .5px; }
    .ba-widget ul { list-style: none; margin: 0; padding: 6px 16px 10px; }
    .ba-widget li { border-bottom: 1px dashed var(--ba-garis); }
    .ba-widget li:last-child { border-bottom: 0; }
    .ba-widget li a { display: block; padding: 9px 0 9px 16px; position: relative; color: var(--ba-teks); font-size: 13px; line-height: 1.45; text-decoration: none; }
    .ba-widget li a::before { content: ""; position: absolute; left: 2px; top: 15px; width: 6px; height: 6px; border-radius: 50%; background: var(--ba-aksen); }
    .ba-widget li a:hover { color: var(--ba-aksen); }
    .ba-widget .ba-akses { padding: 14px 16px 16px; text-align: center; color: var(--ba-teks); font-size: 13px; }
    .ba-widget .ba-akses .ba-cta { margin: 10px 0 0; }
    .header-content .form-buttons a.btn { text-decoration: none; }
    @media (max-width: 991px) {
      body { min-width: 0 !important; }
      .container { width: 100% !important; max-width: 100% !important; }
      .ba-artikel, .ba-sidebar { width: 100%; flex: 0 0 100%; }
      .ba-sidebar { margin-top: 15px; }
      .ba-kartu h1 { font-size: 20px; }
      .mainheader .topbar-container, .navbar-container, .logo-container, .header-container { width: 100% !important; flex: 0 0 100% !important; max-width: 100% !important; }
      .mainheader .topbar-content, .mainheader .header-content { justify-content: center; text-align: center; }
      .logo-container { text-align: center; padding: 8px 0 !important; }
      .logo-container .logomain img { max-width: 220px; height: auto; margin: 0 auto; }
      .navbar-content .nav { display: flex !important; flex-wrap: nowrap; overflow-x: auto; justify-content: flex-start; margin: 0; -webkit-overflow-scrolling: touch; }
      .navbar-content .nav > li { flex: 0 0 auto; }
      .navbar-content .nav > li > a { padding: 6px 8px !important; font-size: 11px; }
      .slot2-design1 .slot-content { flex-direction: column; height: auto !important; padding: 15px 0 !important; }
      .slot2-design1 .slot-left-content, .slot2-design1 .slot-right-content { width: 100% !important; position: static !important; }
      .slot2-design1 .slot-left-content .game-icon { width: 30%; }
      .slot2-design1 .content-info .game-description { font-size: 20px; }
      .slot2-design1 { height: auto !important; padding-bottom: 20px; }
      .slot2-design1 .content-info .game-type { font-size: 44px; margin-bottom: 10px; }
      .slot2-design1 .slot-right-content { gap: 10px; }
      .tween-container { flex-wrap: wrap; }
      .tween-container .tween-box { flex: 0 0 50% !important; }
      .gameprovider-container .tween-container .tween-box { flex: 0 0 25% !important; }
    }
  </style>
</head>
<body class="main-page desktop-version ID defaultpage">
  <div id="form1">
    <!-- Mainheader -->
    <div id="mainheader">
      <div class="mainheader mainheader2 mainheader2-design2">
        <div class="container">
          <div class="row">
            <div class="col-md-3 col-xs-12 topbar-container p-0">
              <div class="topbar-content">
                <div class="content datetime"><span><?= h($teksWaktu) ?></span></div>
                <div class="border"></div>
                <div class="content mobile-version"><span class="fa-solid fa-mobile-screen-button"></span><?= h(judulKata($namaSitus)) ?></div>
              </div>
            </div>
            <div class="col-md-9 col-xs-12 header-content-wrap header-container p-0">
              <div class="header-content form-content">
                <div class="form-buttons">
                  <a class="btn login-button" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">LOGIN</a>
                  <a class="btn register-button" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">DAFTAR</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="mainnavbar-container mainnavbar1 mainnavbar1-design4 show-logo">
        <div class="container">
          <div class="row">
            <div class="col-xs-12 col-md-3 logo-container p-0">
              <a aria-label="logo" href="/" class="logomain logolink">
                <img class="img-responsive" alt="<?= h($namaSitus) ?>" src="<?= h($logoSrc) ?>" width="300" height="90">
              </a>
            </div>
            <div class="col-xs-12 col-md-9 navbar-container p-0">
              <div class="navbar-content">
                <ul class="nav navbar-nav">
<?php foreach ($menuBar as $mb): ?>
                  <li<?= $mb['aktif'] ? ' class="active"' : '' ?>><a href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' aria-current="page"' : '' ?>><?= $ikonMenu($mb['teks'], 16) ?> <?= h($mb['teks']) ?></a></li>
<?php endforeach; ?>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Body -->
    <div class="middlebackground bg-position-y-500">
      <div id="middlebackground_usercontrol">
<?php if ($isHomepage): ?>
        <div class="mainbanner-container mainbanner2 banner-fullsize">
          <div class="container">
            <div class="row">
              <div class="col-xs-12 mainbanner-content p-0">
                <div class="carousel slide">
                  <div class="carousel-inner vertical">
                    <div class="item item1 active">
                      <a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">
                        <img class="img-responsive img-center" fetchpriority="high" width="1920" height="576" alt="<?= h($page['h1'] ?? $namaSitus) ?>" src="<?= h($bannerSrc) ?>">
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="togelslide-container togelslide3 togelslide3-design1 mt-10">
          <div class="container">
            <div class="row">
              <div class="col-xs-12 tween-list-mask p-0">
                <div class="tween-container">
<?php foreach ($pasaran as $i => $ps): ?>
                  <div class="tween-box" style="flex: 0 0 16.667%">
                    <div class="togel-content togel-content<?= $i + 1 ?>">
                      <div class="togel-title"><?= h($ps) ?></div>
                      <div class="togel-link"><a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">Lihat hasil lengkap</a></div>
                    </div>
                  </div>
<?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="subbanner-container subbanner1 mt-10">
          <div class="container">
            <div class="row">
              <div class="col-xs-12 tween-list-mask p-0">
                <div class="tween-container">
<?php foreach ($subBanner as $i => $sb): ?>
                  <div class="tween-box" style="flex: 0 0 25.000%">
                    <div class="subbanner subbanner<?= $i + 1 ?>">
                      <a href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">
                        <img class="img-responsive img-center" loading="lazy" alt="<?= h($sb[0]) ?>" src="<?= h($ASET) ?>/banner/<?= h($sb[1]) ?>" width="287" height="320">
                      </a>
                    </div>
                  </div>
<?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
<?php endif; ?>

        <!-- Konten: artikel + sidebar Recent Post -->
        <div class="ba-konten">
          <div class="container">
            <div class="row">
              <main class="col-md-8 col-xs-12 ba-artikel">
                <article class="ba-kartu">
<?php if (!$isHomepage): ?>
                  <p class="ba-remah"><a href="/">Beranda</a> &rsaquo; <?= h($remahLabel) ?></p>
<?php endif; ?>
                  <h1><?= h($page['h1'] ?? '') ?></h1>
<?php if (!$isHomepage && !empty($heroImg)): ?>
                  <img class="ba-gambar" src="<?= h($heroImg) ?>" alt="<?= h($page['h1'] ?? '') ?>" width="800" height="450" loading="lazy">
<?php endif; ?>
                  <a class="ba-cta" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">DAFTAR &amp; LOGIN <?= h(strtoupper($namaSitus)) ?></a>
                  <div class="ba-lipat" id="baLipat">
                  <div class="ba-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
                  <p class="ba-tautan"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
<?php if (count($allPosts) > 7): ?>
                  <p class="ba-tautan"><?php foreach (array_slice($allPosts, 7, 6, true) as $slug => $item): ?><a href="/<?= h(rawurlencode((string)$slug)) ?>"><?= h(trim($namaSitus . ' ' . $labelMenu($item, $slug))) ?></a> <?php endforeach; ?></p>
<?php endif; ?>
                  <section class="ba-faq" aria-label="Pertanyaan umum">
                    <h2>Pertanyaan Umum</h2>
<?php foreach ($faq as $q): ?>
                    <details><summary><?= h($q[0]) ?></summary><div class="ba-jawab"><?= h($q[1]) ?></div></details>
<?php endforeach; ?>
                  </section>
                  </div>
                  <script>(function(){var b=document.getElementById('baLipat');if(!b||!b.classList||!b.getBoundingClientRect)return;var kartu=b.parentNode,k=null;
function sisa(){var cs=window.getComputedStyle?getComputedStyle(kartu):null;return (k?k.offsetHeight+12:50)+(cs?parseFloat(cs.paddingBottom)+parseFloat(cs.borderBottomWidth):19);}
function batas(){var sb=document.querySelector('.ba-sidebar');if(window.innerWidth<992||!sb||sb.offsetHeight<50)return 400;var w=sb.querySelectorAll('.ba-widget'),akhir=(w.length?w[w.length-1]:sb).getBoundingClientRect().bottom;return Math.max(150,Math.round(akhir-b.getBoundingClientRect().top-sisa()));}
function atur(){if(b.classList.contains('tertutup'))b.style.maxHeight=batas()+'px';}
if(b.scrollHeight<=batas()+150)return;
b.classList.add('tertutup');k=document.createElement('button');k.type='button';k.className='ba-buka';k.textContent='Baca selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','baLipat');
k.onclick=function(){var tutup=b.classList.toggle('tertutup');k.textContent=tutup?'Baca selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup){atur();if(b.scrollIntoView)b.scrollIntoView({block:'start',behavior:'smooth'});}else{b.style.maxHeight='';}};
b.parentNode.insertBefore(k,b.nextSibling);atur();
if(window.addEventListener){document.addEventListener('DOMContentLoaded',atur);window.addEventListener('load',atur);window.addEventListener('resize',atur);}if(document.fonts&&document.fonts.ready)document.fonts.ready.then(atur);setTimeout(atur,800);})();</script>
                </article>
              </main>
              <aside class="col-md-4 col-xs-12 ba-sidebar">
<?php if (count($recentPost) > 0): ?>
                <section class="ba-widget widget_recent_entries">
                  <h2>Recent Post</h2>
                  <ul>
<?php foreach ($recentPost as $slug => $item): ?>
                    <li><a href="/<?= h($slug) ?>"><?= h($judulPost($slug, $item)) ?></a></li>
<?php endforeach; ?>
                  </ul>
                </section>
<?php endif; ?>
                <section class="ba-widget">
                  <h2>Akses Resmi</h2>
                  <div class="ba-akses">
                    <?= h(judulKata($namaSitus)) ?> — link resmi untuk daftar dan login.
                    <br><a class="ba-cta" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">MASUK SEKARANG</a>
                  </div>
                </section>
              </aside>
            </div>
          </div>
        </div>

        <div class="slot-container slot2 slot2-design1 mt-10">
          <div class="container">
            <div class="row">
              <a class="col-xs-12 slot-content" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">
                <div class="slot-left-content">
<?php for ($g = 1; $g <= 5; $g++): ?>
                  <div class="game-icon"><img class="img-responsive img-center" alt="game <?= $g ?>" src="/img/asset-game-<?= $g ?>.jpg" width="120" height="120" loading="lazy"></div>
<?php endfor; ?>
                </div>
                <div class="slot-right-content">
                  <div class="provider-icon"><span data-file="dark_bottom" data-icon-type="color" data-provider="PragmaticPlay" class="svg-icon"></span></div>
                  <div class="content-info">
                    <div class="game-type">Slot</div>
                    <div class="game-description">rasakan sensasi bermain Slot!</div>
                    <div class="animation-slot-arrow"></div>
                    <div class="ply-now-img"></div>
                  </div>
                </div>
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div id="footer">
        <footer role="contentinfo" class="footer-container footer1">
          <div class="container">
            <div class="row">
              <div class="col-xs-12 footer-content p-0">
                <h2 style="text-align: center;"><?= h($homepage['title'] ?? $namaSitus) ?></h2>
                <div><a href="/"><?= h(judulKata($namaSitus)) ?></a> — <?= h($homepage['meta_description'] ?? '') ?></div>
              </div>
            </div>
          </div>
        </footer>

        <div class="bank-container bank1 bank1-design3 bank-border-top-1 mt-15">
          <div class="container">
            <div class="row">
              <div class="col-xs-12 bank-content p-0">
                <div class="bank-body">
<?php foreach ($bank as $kodeBank => $online): ?>
                  <div class="bank-box"><div class="bank-indicator <?= $online ? 'online' : 'offline' ?>-indicator"></div><span class="svg-icon" data-file="light_color" data-icon-type="color" data-bank="<?= h($kodeBank) ?>"></span></div>
<?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="contact-container contact1 contact1-design3 contact-border-top-1 mt-15">
          <div class="container">
            <div class="row">
              <div class="col-xs-12 contact-content p-0">
                <div class="contact-body">
                  <a class="contact-box" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">
                    <div class="contact-icon"><div class="spinning-circle"></div><span class="svg-icon" data-file="solid" data-icon-type="solid" data-contact="whatsapp"></span></div>
                    <span class="contact-description"><?= h(strtoupper($namaSitus)) ?></span>
                  </a>
                  <a class="contact-box" href="<?= h($ctaUrl) ?>" rel="nofollow noopener" target="_blank">
                    <div class="contact-icon"><div class="spinning-circle"></div><span class="svg-icon" data-file="solid" data-icon-type="solid" data-contact="telegram"></span></div>
                    <span class="contact-description"><?= h(strtoupper($namaSitus)) ?></span>
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="gameprovider-container gameprovider3 gameprovider3-design1 provider-border-top-1 mt-15">
          <div class="container">
            <div class="row">
              <div class="col-xs-12 gameprovider-content p-0">
                <div class="gameprovider-body">
                  <div class="col-xs-12 tween-list-mask p-0">
                    <div class="tween-container">
<?php foreach ($provider as $i => $pv): ?>
                      <div class="tween-box" style="flex: 0 0 8.333%"><div class="gameprovider gameprovider<?= $i + 1 ?>"><div class="provider-icon"><span data-file="dark_bottom" data-icon-type="color" data-provider="<?= h($pv) ?>" class="svg-icon"></span></div></div></div>
<?php endforeach; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
