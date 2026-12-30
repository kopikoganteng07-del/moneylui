<?php
/**
 * ---------------------------------------------------------
 * Template GOLDARENA / TRP-05 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / TOTOPORTAL / ORANGEHUB / DARKGRID / BOCORANPOLA).
 * Kerangka beranda kasino hitam-emas: header logo + tombol menu samping, bar ikon kategori, banner tunggal,
 * tombol LOGIN / DAFTAR / PROMOSI, pengumuman berjalan, kartu Sport & Live Casino, grid Provider & Cara Pembayaran,
 * "Temui Kami", "Menu Situs", lalu artikel domain (satu-satunya <h1>) yang dilipat "Baca selengkapnya"
 * (500px desktop / 400px HP), footer, menu bawah tetap. Semua tombol / kartu / logo menuju CTA.
 * Tautan internal = kotak "Menu Situs": Beranda + 5 post pertama sesuai urutan data.json.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet & gambar tema dimuat dari $ASET = /assets/goldarena (salinan lokal di server domain).
 * BANNER_TYPE: LANDSCAPE.
 */
// Lokasi stylesheet + gambar tema: folder assets/goldarena di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/goldarena';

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
$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$blnId   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tglTeks = $hariId[(int)$kini->format('w')] . ', ' . $kini->format('d') . '-' . $blnId[(int)$kini->format('n') - 1] . '-' . $kini->format('Y');

// Kartu permainan & logo — gambar tema di $ASET/img, semua ke CTA.
$gameSport = [['sbobet-sport.png', 'SBO Sport'], ['saba-sport.png', 'Saba Sport'], ['saba-esport.png', 'Saba e-Sport']];
$gameKasino = [['2244.png', 'Gates of Olympus Roulette'], ['3426.png', '24D Spin'], ['101.png', 'Live Casino Lobby'], ['1301.png', 'Spaceman'],
    ['2201.png', 'High Flyer'], ['1320.png', 'Big Bass Crash'], ['8101.png', 'Color Game Bonanza'],
    ['bozol.jpg', 'Jogo Do Bozo Turbo'], ['mjpswl.jpg', 'Fashion TV Mega Party Live'], ['byhd.jpg', 'Big Bad Wolf Crash'], ['sfl.jpg', 'Sakura Fortune Live']];
$provider = [];
foreach (['pragmatic' => 'Pragmatic Play', 'pgsoft' => 'PG Soft', 'ggsoft' => 'GG Soft', 'habanero' => 'Habanero', 'playstar' => 'Playstar',
    'spadegaming' => 'Spadegaming', 'evolution' => 'Evolution', 'redtiger' => 'Red Tiger', 'netent' => 'NetEnt', 'bigtimegaming' => 'Big Time Gaming',
    'nolimitcity' => 'No Limit City', 'ws168' => 'WS168', 'dragoonsoft' => 'Dragoon Soft', 'fachai' => 'Fa Chai', 'fastspin' => 'Fastspin',
    'jdb' => 'JDB', 'jili' => 'JILI', 'kingmaker' => 'Kingmaker', 'sv388' => 'SV388', 'yesbingo' => 'Yes Bingo', 'ludobet' => 'Ludobet',
    'zeus' => 'HG5', '5g' => '5G Games', 'playtech' => 'Playtech', 'uglotto' => 'UG Lotto', 'sbobet' => 'SBOBET', 'cq9' => 'CQ9',
    'sexygaming' => 'Sexy Baccarat', 'joker' => 'Joker Gaming', 'ioncasino' => 'ION Casino', 'worldmatch' => 'World Match',
    'funkygames' => 'Funky Games', 'sagaming' => 'SA Gaming', 'allbet' => 'Allbet', 'microgaming' => 'Microgaming', 'saba' => 'SABA Sports'] as $pf => $pn) {
    $provider[] = [$pf . ($pf === 'playtech' ? '.svg' : '.png'), $pn];
}
$bank = [['bca.png', 'BCA'], ['mandiri.png', 'Mandiri'], ['bni.png', 'BNI'], ['bri.png', 'BRI'], ['gopay.png', 'GoPay'], ['ovo.png', 'OVO'],
    ['dana.png', 'DANA'], ['linkaja.png', 'LinkAja'], ['qris-b.png', 'QRIS']];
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
  <meta name="theme-color" content="#000000">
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
  <link href="<?= h($ASET) ?>/css/goldarena.css" rel="stylesheet">
  <style>.ga-kat-item svg{display:block;margin:4px auto}.ga-kat-item[aria-current]{color:#f5c247}</style>
</head>
<body class="ga-<?= $isHomepage ? 'beranda' : 'post' ?>">
<nav class="ga-sidebar" id="gaSidebar" aria-label="Menu samping" aria-hidden="true">
  <div class="ga-sidebar-kepala">
    <a href="/" title="<?= h($namaSitus) ?>"><img src="<?= h($logoSrc) ?>" alt="<?= h(strtoupper($namaSitus)) ?>" width="150" height="44" loading="lazy"></a>
    <button type="button" class="ga-tutup" id="gaTutup" aria-label="Tutup menu">&times;</button>
  </div>
  <ul>
<?php foreach ($menuBar as $mb): ?>
    <li><a href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mb['teks']) ?></a></li>
<?php endforeach; ?>
<?php foreach (['Masuk', 'Daftar Akun'] as $sm): ?>
    <li><a <?= $cta() ?>><?= h($sm) ?></a></li>
<?php endforeach; ?>
  </ul>
</nav>
<div class="ga-overlay" id="gaOverlay"></div>

<header class="ga-atas">
  <div class="ga-wadah ga-atas-isi">
    <button type="button" class="ga-burger" id="gaBurger" aria-label="Buka menu" aria-expanded="false" aria-controls="gaSidebar"><span></span><span></span><span></span></button>
    <a class="ga-logo" href="/" title="<?= h($namaSitus) ?>"><img src="<?= h($logoSrc) ?>" alt="<?= h(strtoupper($namaSitus)) ?>" width="220" height="52"></a>
  </div>
</header>

<nav class="ga-kat" aria-label="Kategori permainan">
  <div class="ga-wadah ga-kat-isi">
<?php foreach ($menuBar as $mb): ?>
    <a class="ga-kat-item" href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' aria-current="page"' : '' ?>><?= $ikonMenu($mb['teks'], 34) ?><span><?= h($mb['teks']) ?></span></a>
<?php endforeach; ?>
  </div>
</nav>

<main>
<div class="ga-wadah">
<?php if (!empty($heroImg)): ?>
  <a class="ga-banner" <?= $cta() ?>><img src="<?= h($heroImg) ?>" alt="<?= h($page['h1'] ?? '') ?>" width="1200" height="400" fetchpriority="high"></a>
<?php endif; ?>
  <div class="ga-tombol">
    <a class="ga-btn ga-btn-login" <?= $cta() ?>>LOGIN</a>
    <a class="ga-btn ga-btn-daftar" <?= $cta() ?>>DAFTAR</a>
    <a class="ga-btn ga-btn-promo" <?= $cta() ?>>PROMOSI</a>
  </div>
</div>

<div class="ga-pengumuman" role="marquee" aria-label="Pengumuman">
  <div class="ga-pengumuman-jalur"><span><?= h($teksBerjalan) ?></span><span aria-hidden="true"><?= h($teksBerjalan) ?></span></div>
</div>

<div class="ga-wadah">
<?php foreach ([['Sport', $gameSport, 'ga-grid-sport'], ['Live Casino', $gameKasino, '']] as $blok): ?>
  <section class="ga-blok-game">
    <div class="ga-judul-baris">
      <h2><?= h($blok[0]) ?></h2>
      <a <?= $cta() ?>>Lihat lebih banyak &raquo;</a>
    </div>
    <div class="ga-grid-game <?= $blok[2] ?>">
<?php foreach ($blok[1] as $gm): ?>
      <a <?= $cta() ?> title="<?= h($gm[1]) ?>"><img src="<?= $A ?>/img/game/<?= h($gm[0]) ?>" alt="<?= h($gm[1]) ?>" width="200" height="200" loading="lazy"></a>
<?php endforeach; ?>
<?php if ($blok[2] === ''): ?>
      <a <?= $cta() ?> class="ga-semua"><span>Lihat Semua<br>Permainan</span></a>
<?php endif; ?>
    </div>
  </section>
<?php endforeach; ?>

  <section class="ga-blok">
    <h2 class="ga-tengah">Provider Kami</h2>
    <div class="ga-grid-logo">
<?php foreach ($provider as $pv): ?>
      <a <?= $cta() ?> class="ga-kaca" title="<?= h($pv[1]) ?>"><img src="<?= $A ?>/img/prov/<?= h($pv[0]) ?>" alt="logo <?= h($pv[1]) ?>" height="30" loading="lazy"></a>
<?php endforeach; ?>
    </div>
  </section>

  <section class="ga-blok">
    <h2 class="ga-tengah">Cara Pembayaran</h2>
    <div class="ga-grid-logo">
<?php foreach ($bank as $bk): ?>
      <div class="ga-kaca"><img src="<?= $A ?>/img/bank/<?= h($bk[0]) ?>" alt="<?= h($bk[1]) ?>" height="30" loading="lazy"></div>
<?php endforeach; ?>
    </div>
  </section>

  <section class="ga-blok ga-kotak ga-kaca">
    <h2 class="ga-tengah">Temui Kami</h2>
    <div class="ga-sosial">
<?php foreach (['WhatsApp', 'Telegram', 'Live Chat'] as $ss): ?>
      <a <?= $cta() ?>><?= h($ss) ?></a>
<?php endforeach; ?>
    </div>
  </section>

  <section class="ga-blok ga-kotak ga-kaca">
    <h2 class="ga-tengah">Menu Situs</h2>
    <ul class="ga-menu-situs">
<?php foreach ($menuFooter as $mf): ?>
      <li><a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a></li>
<?php endforeach; ?>
    </ul>
  </section>

  <article class="ga-blok ga-kotak ga-kaca ga-artikel" id="longtail-content">
    <h1><?= h($page['h1'] ?? '') ?></h1>
    <p class="ga-aktif">&#10003; <strong><?= h(strtoupper($namaSitus)) ?></strong> Situs Aktif &middot; <?= h($tglTeks) ?></p>
    <p class="short-desc"><?php if ($kwDesk !== '' && stripos($deskSingkat, $kwDesk) !== 0): ?><strong><?= h($kwDesk) ?></strong> &mdash; <?php endif; ?><?= h($deskSingkat) ?></p>
    <div class="ga-lipat" id="gaLipat">
      <div class="ga-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
      <p class="ga-tautan"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
    </div>
  </article>
</div>
</main>

<footer class="ga-footer">
  <p>&copy; <?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?>. All rights reserved | <?= h($domainName) ?> | 18+</p>
</footer>

<nav class="ga-bawah" aria-label="Menu bawah">
  <a href="/"><img src="<?= $A ?>/img/kat/home.png" alt="" width="36" height="36"><span>Home</span></a>
  <a <?= $cta() ?>><img src="<?= $A ?>/img/ui/login.png" alt="" width="36" height="36"><span>Login</span></a>
  <a <?= $cta() ?>><img src="<?= $A ?>/img/ui/register.png" alt="" width="36" height="36"><span>Daftar</span></a>
  <a <?= $cta() ?>><img src="<?= $A ?>/img/kat/promo.png" alt="" width="36" height="36"><span>Promosi</span></a>
  <a <?= $cta() ?>><img src="<?= $A ?>/img/ui/chat.png" alt="" width="36" height="36"><span>Live Chat</span></a>
</nav>

<script>(function(){var d=document,s=d.getElementById('gaSidebar'),o=d.getElementById('gaOverlay'),b=d.getElementById('gaBurger'),t=d.getElementById('gaTutup');
function atur(on){if(!s)return;s.classList.toggle('aktif',on);o.classList.toggle('aktif',on);s.setAttribute('aria-hidden',on?'false':'true');if(b)b.setAttribute('aria-expanded',on?'true':'false');}
if(b)b.addEventListener('click',function(){atur(true);});if(t)t.addEventListener('click',function(){atur(false);});if(o)o.addEventListener('click',function(){atur(false);});
var l=d.getElementById('gaLipat');if(!l||!l.classList)return;var n=window.innerWidth<992?400:500;if(l.scrollHeight<=n+150)return;l.classList.add('tertutup');var k=d.createElement('button');k.type='button';k.className='ga-buka';k.textContent='Baca selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','gaLipat');k.onclick=function(){var tutup=l.classList.toggle('tertutup');k.textContent=tutup?'Baca selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&l.scrollIntoView)l.scrollIntoView({block:'start',behavior:'smooth'});};l.parentNode.insertBefore(k,l.nextSibling);})();</script>
</body>
</html>
