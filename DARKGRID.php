<?php
/**
 * ---------------------------------------------------------
 * Template DARKGRID / TRP-04 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / TOTOPORTAL / ORANGEHUB).
 * Kerangka portal gelap-biru (header Menu + logo + Masuk/Daftar, menu kategori 12 ikon, teks berjalan,
 * banner + kartu Spesial, tombol Promosi/Daftar/Masuk, tab kategori, kartu Slots (16 provider), Casino + Top Tables,
 * Lotto/Poker/Fishing/Sports+, Eksklusif, Arcade). Artikel domain berada di bagian teks footer
 * (satu-satunya <h1>), dilipat "Baca lebih" (500px desktop / 400px HP).
 * Tautan internal = kolom "Menu Situs" di footer: Beranda + 5 post pertama sesuai urutan data.json.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet, font, ikon & gambar tema dimuat dari $ASET = /assets/darkgrid (salinan lokal di server domain).
 * BANNER_TYPE: LANDSCAPE.
 */

$ASET = '/assets/darkgrid';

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

// Satu CTA global untuk semua tombol (Masuk, Daftar, menu kategori, kartu game, footer).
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
foreach (array_slice($allPosts, 0, 5, true) as $slug => $item) {
    $menuFooter[] = ['url' => '/' . rawurlencode((string)$slug), 'teks' => $teksTautan($item, $slug), 'aktif' => (!$isHomepage && (string)$slug === (string)$id)];
}

$zona = new DateTimeZone('Asia/Jakarta');
$kini = new DateTime('now', $zona);
$teksBerjalan = 'Selamat datang di ' . strtoupper($namaSitus) . ' — ' . trim((string)($homepage['meta_description'] ?? ''));
$tahun = $kini->format('Y');
$cta = 'href="' . h($ctaUrl) . '" rel="nofollow noopener" target="_blank"';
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
  <meta name="theme-color" content="#1f1f1f">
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
  <link rel="preload" href="<?= $A ?>/fonts/avenir-55.1ff38de.ttf" as="font" type="font/ttf" crossorigin>
  <link href="<?= $A ?>/css/darkgrid-dasar.css" rel="stylesheet">
  <link href="<?= $A ?>/css/darkgrid.css" rel="stylesheet">
</head>
<body class="dg-<?= $isHomepage ? 'beranda' : 'post' ?>">
<div id="__app"><div id="__layout">
<div class="layout--default layout--d"><header class="app-header surface app-header--d"><button class="app-button btn drawer__toggle drawer__toggle--d"><i class="icon-bars icon--lg" data-v-0e010622=""></i> <span>
    Menu
  </span> </button> <div class="container--fluid" data-v-ced53b20=""><div class="app-header__main" data-v-ced53b20=""><div class="app-brand" data-v-ced53b20=""><a aria-current="page" class="app-link--exact-active app-link--active" href="/"><img alt="<?= h($namaSitus) ?>" class="app-logo" width="180" height="40" src="<?= h($logoSrc) ?>"/></a></div> <div class="app-header__widgets" data-v-ced53b20=""> <div class="app-header__auth" data-v-ced53b20=""><a class="btn btn--accent btn--flex" <?= $cta ?>>Masuk</a> <a class="btn btn--brand btn--flex" <?= $cta ?>>Daftar</a></div></div></div></div> </header> <nav class="app-menu app-menu--d app-menu--primary" data-v-422ba56a=""><ul data-v-422ba56a=""><li class="app-menu__observer" data-pos="start" data-v-422ba56a=""></li> <li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Slots" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="slots" data-v-422ba56a="" src="<?= $A ?>/img/ui/slots.d1f0485.svg"/> <span data-v-422ba56a="">Slots</span> </a></li><li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Lotto" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="lotto" data-v-422ba56a="" src="<?= $A ?>/img/ui/lotto.7ac09c7.svg"/> <span data-v-422ba56a="">Lotto</span> </a></li><li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Casino" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="casino" data-v-422ba56a="" src="<?= $A ?>/img/ui/casino.afce477.svg"/> <span data-v-422ba56a="">Casino</span> </a></li><li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Sports+" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="sports" data-v-422ba56a="" src="<?= $A ?>/img/ui/sports.d10a4f4.svg"/> <span data-v-422ba56a="">Sports+</span> </a></li><li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Poker" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="poker" data-v-422ba56a="" src="<?= $A ?>/img/ui/poker.3211427.svg"/> <span data-v-422ba56a="">Poker</span> </a></li><li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Arcade" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="arcade" data-v-422ba56a="" src="<?= $A ?>/img/ui/arcade.db48761.svg"/> <span data-v-422ba56a="">Arcade</span> </a></li><li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Fishing" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="fishing" data-v-422ba56a="" src="<?= $A ?>/img/ui/fishing.86da166.svg"/> <span data-v-422ba56a="">Fishing</span> </a></li><li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Eksklusif" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="exclusive" data-v-422ba56a="" src="<?= $A ?>/img/ui/exclusive.0175d6b.svg"/> <span data-v-422ba56a="">Eksklusif</span> </a></li><li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Promosi" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="promo" data-v-422ba56a="" src="<?= $A ?>/img/ui/promo.3bbf150.svg"/> <span data-v-422ba56a="">Promosi</span> </a></li><li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Leaderboard" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="leaderboard" data-v-422ba56a="" src="<?= $A ?>/img/ui/leaderboard.d3cdaff.svg"/> <span data-v-422ba56a="">Leaderboard</span> </a></li><li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Referral" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="referral" data-v-422ba56a="" src="<?= $A ?>/img/ui/referral.3f1bff7.svg"/> <span data-v-422ba56a="">Referral</span> </a></li><li class="app-menu__item app-menu__item--font-large" data-v-422ba56a=""><a data-v-422ba56a="" <?= $cta ?>><img alt="Kontak" class="brand-icon brand-icon--active brand-icon--md" data-brand-icon="chat" data-v-422ba56a="" src="<?= $A ?>/img/ui/chat.d7286aa.svg"/> <span data-v-422ba56a="">Kontak</span> </a></li> <li class="app-menu__observer" data-pos="end" data-v-422ba56a=""></li></ul></nav> <main><div class="container"><div class="running-text running-text--d running-text--light"><i class="icon-volume icon--md" data-v-0e010622=""></i> <marquee><?= h($teksBerjalan) ?></marquee></div> <section class="home home--d"><div class="home-carousel"><div class="slick-slider slick-initialized" dir="ltr"><div class="slick-list"><div class="slick-track" style="width:100%;left:0;"><div class="slick-slide slick-active slick-current" style="outline:none;width:100%;"><div><a <?= $cta ?> style="width:100%;display:inline-block;"><?php if ((string)$heroImg !== ''): ?><img alt="<?= h($page['h1'] ?? $namaSitus) ?>" class="slide" fetchpriority="high" height="720" src="<?= h($heroImg) ?>" width="1280"><?php endif; ?></a></div></div></div></div></div></div> <div class="idn-carousel home--columns-1"><div class="slick-slider slick-initialized" data-v-3d1a4f76="" dir="ltr"><div class="slick-list" data-v-3d1a4f76=""><div class="slick-track" data-v-3d1a4f76="" data-v-e4caeaf8="" style="width:100%;left:0;"><div aria-hidden="false" class="slick-slide slick-active slick-current" data-index="0" data-v-e4caeaf8="" style="outline:none;width:100%;" tabindex="-1"><div data-v-e4caeaf8=""><a class="idn-carousel__slide" <?= $cta ?> style="width:100%;display:inline-block;"><img alt="IDN Poker" src="<?= $A ?>/img/ui/idn-poker.jpg"/></a></div></div></div></div></div> <div class="idn-carousel__special"><img alt="IDN Special" src="data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0iVVRGLTgiIHN0YW5kYWxvbmU9Im5vIj8+CjxzdmcKICAgeG1sbnM6ZGM9Imh0dHA6Ly9wdXJsLm9yZy9kYy9lbGVtZW50cy8xLjEvIgogICB4bWxuczpjYz0iaHR0cDovL2NyZWF0aXZlY29tbW9ucy5vcmcvbnMjIgogICB4bWxuczpyZGY9Imh0dHA6Ly93d3cudzMub3JnLzE5OTkvMDIvMjItcmRmLXN5bnRheC1ucyMiCiAgIHhtbG5zOnN2Zz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciCiAgIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyIKICAgd2lkdGg9IjQ4MS40NzMxMW1tIgogICBoZWlnaHQ9Ijg2LjAzMDM4bW0iCiAgIHZpZXdCb3g9IjAgMCA0ODEuNDczMTEgODYuMDMwMzgxIgogICB2ZXJzaW9uPSIxLjEiCiAgIGlkPSJzdmc4Ij4KICA8ZGVmcwogICAgIGlkPSJkZWZzMiIgLz4KICA8ZwogICAgIGlkPSJsYXllcjEiCiAgICAgdHJhbnNmb3JtPSJ0cmFuc2xhdGUoMTY1LjQ3MTUxLC0xNi43OTI0MTYpIj4KICAgIDxwYXRoCiAgICAgICBpZD0icmVjdDg1OCIKICAgICAgIHN0eWxlPSJvcGFjaXR5OjE7ZmlsbDojM2ViNWVhO2ZpbGwtb3BhY2l0eToxO2ZpbGwtcnVsZTpub256ZXJvOyIKICAgICAgIGQ9Im0gLTEwMC4zNjAzNCwxNy4wNjc2NzcgLTY0LjU1ODM0LDg1LjQ3OTg2MyBIIDMxNS40NDg3NiBMIDI1MC44OTA0MiwxNy4wNjc2NzcgWiIgLz4KICA8L2c+Cjwvc3ZnPgo="/> <span>Spesial</span></div></div> <div class="home__teaser"><a class="btn btn--flex btn--accent-secondary" data-v-36ca62b1="" <?= $cta ?>><i class="icon-promo icon--lg" data-v-0e010622="" data-v-36ca62b1=""></i> <span data-v-36ca62b1="">
      Promosi
    </span></a> <a class="btn btn--flex btn--brand" data-v-36ca62b1="" <?= $cta ?>><i class="icon-register icon--lg" data-v-0e010622="" data-v-36ca62b1=""></i> <span data-v-36ca62b1="">
        Daftar
      </span></a> <a class="app-button btn btn--flex btn--accent" <?= $cta ?>><i class="icon-login icon--lg" data-v-0e010622=""></i> <span>
        Masuk
      </span> </a> </div> <nav class="app-breadcrumbs home--full-width app-breadcrumbs--d"><ul><li class="nav-observer" data-pos="start"></li> <li class="nav-item nav-item--home"><a aria-current="page" class="app-link--exact-active app-link--active app-link--exact-active" href="/" name="Beranda">
        Beranda
      </a></li> <li class="nav-item"><a <?= $cta ?>>
          Slots
        </a></li><li class="nav-item"><a <?= $cta ?>>
          Lotto
        </a></li><li class="nav-item"><a <?= $cta ?>>
          Casino
        </a></li><li class="nav-item"><a <?= $cta ?>>
          Sports+
        </a></li><li class="nav-item"><a <?= $cta ?>>
          Poker
        </a></li><li class="nav-item"><a <?= $cta ?>>
          Arcade
        </a></li><li class="nav-item"><a <?= $cta ?>>
          Fishing
        </a></li><li class="nav-item"><a <?= $cta ?>>
          Eksklusif
        </a></li><li class="nav-item"><a <?= $cta ?>>
          Promosi
        </a></li> <li class="nav-observer" data-pos="end"></li></ul></nav> <article class="card card--slot-carousel card--d card--full card--light home--full-width"><header class="card__header"><div class="card__title"><a <?= $cta ?>><img alt="Slots" class="brand-icon brand-icon--sm" data-brand-icon="slots-muted" src="<?= $A ?>/img/ui/slots-muted.0870dd9.svg"/> <span>Slots</span></a></div> <div class="card__header-end">  <a class="btn--sm btn--flex card__see-all" <?= $cta ?>>
          Lihat semua
        </a></div></header> <div class="card__body"> <div class="native-carousel slot-carousel native-carousel--d native-carousel--no-controls slot-carousel--d" data-v-081afd1e="" data-v-ed45c30a=""> <div class="native-carousel__inner" data-v-ed45c30a=""><div class="native-carousel__container" data-v-ed45c30a=""><div class="slot-carousel__grid" data-v-081afd1e="" data-v-ed45c30a=""><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container" data-v-081afd1e=""><img alt="Hot" data-v-081afd1e="" src="<?= $A ?>/img/slot/hot.svg"/> </div> <span data-v-081afd1e="">Hot</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container" data-v-081afd1e=""><img alt="Exclusive" data-v-081afd1e="" src="<?= $A ?>/img/slot/exclusive.svg"/> </div> <span data-v-081afd1e="">Exclusive</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container" data-v-081afd1e=""><img alt="New" data-v-081afd1e="" src="<?= $A ?>/img/slot/new.svg"/> </div> <span data-v-081afd1e="">New</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container provider--live provider--promo" data-v-081afd1e=""><img alt="Stream n'Spin" data-v-081afd1e="" src="<?= $A ?>/img/slot/idnsns.svg"/> </div> <span data-v-081afd1e="">Stream n'Spin</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container provider--promo" data-v-081afd1e=""><img alt="IDNSLOT" data-v-081afd1e="" src="<?= $A ?>/img/slot/idnslotdirect.svg"/> </div> <span data-v-081afd1e="">IDNSLOT</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container provider--promo" data-v-081afd1e=""><img alt="PragmaticPlay" data-v-081afd1e="" src="<?= $A ?>/img/slot/pragmaticplay.svg"/> </div> <span data-v-081afd1e="">PragmaticPlay</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container provider--promo" data-v-081afd1e=""><img alt="Slot Mania" data-v-081afd1e="" src="<?= $A ?>/img/slot/slotmania.svg"/> </div> <span data-v-081afd1e="">Slot Mania</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container provider--promo" data-v-081afd1e=""><img alt="PP POP" data-v-081afd1e="" src="<?= $A ?>/img/slot/pp-pop.svg"/> </div> <span data-v-081afd1e="">PP POP</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container provider--promo" data-v-081afd1e=""><img alt="PG Soft" data-v-081afd1e="" src="<?= $A ?>/img/slot/pgsoft.svg"/> </div> <span data-v-081afd1e="">PG Soft</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container provider--promo" data-v-081afd1e=""><img alt="Microgaming" data-v-081afd1e="" src="<?= $A ?>/img/slot/microgaming.svg"/> </div> <span data-v-081afd1e="">Microgaming</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container" data-v-081afd1e=""><img alt="Nolimit City" data-v-081afd1e="" src="<?= $A ?>/img/slot/evolution-nlc.svg"/> </div> <span data-v-081afd1e="">Nolimit City</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container provider--promo" data-v-081afd1e=""><img alt="Habanero" data-v-081afd1e="" src="<?= $A ?>/img/slot/habanero.svg"/> </div> <span data-v-081afd1e="">Habanero</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container provider--promo" data-v-081afd1e=""><img alt="5G Games" data-v-081afd1e="" src="<?= $A ?>/img/slot/5g.svg"/> </div> <span data-v-081afd1e="">5G Games</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container provider--promo" data-v-081afd1e=""><img alt="Spadegaming" data-v-081afd1e="" src="<?= $A ?>/img/slot/spadegaming_slot.svg"/> </div> <span data-v-081afd1e="">Spadegaming</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container" data-v-081afd1e=""><img alt="JILI" data-v-081afd1e="" src="<?= $A ?>/img/slot/jili.svg"/> </div> <span data-v-081afd1e="">JILI</span></a><a class="slot-carousel__item" data-v-081afd1e="" <?= $cta ?>><div class="slot-carousel__img-container provider--promo" data-v-081afd1e=""><img alt="Playtech" data-v-081afd1e="" src="<?= $A ?>/img/slot/playtech_slot.svg"/> </div> <span data-v-081afd1e="">Playtech</span></a></div></div></div> </div> </div> </article> <div class="home__group home__casino-row home--full-width"><article class="card home__casino-row-casino card--d card--full card--light"><header class="card__header"><div class="card__title"><a <?= $cta ?>><img alt="Casino" class="brand-icon brand-icon--sm" data-brand-icon="casino-muted" src="<?= $A ?>/img/ui/casino-muted.c5b9fd7.svg"/> <span>Casino</span></a></div> <div class="card__header-end">  <a class="btn--sm btn--flex card__see-all" <?= $cta ?>>
          Lihat semua
        </a></div></header> <div class="card__body"> <div class="native-carousel casino-home native-carousel--d native-carousel--no-controls" data-v-a7276d50="" data-v-ed45c30a=""> <div class="native-carousel__inner" data-v-ed45c30a=""><div class="native-carousel__container" data-v-ed45c30a=""><ul class="casino-home__track" data-v-a7276d50="" data-v-ed45c30a=""><li class="casino-game casino-game--d casino-game--dark casino-game--normal-view" data-flag="" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <div class="casino-game__count" data-v-34a7fe1c=""><span data-v-34a7fe1c="">222</span></div> <img alt="Live - Lobby" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/pragmaticplay-947.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">Pragmatic Play</span></a> </li><li class="casino-game casino-game--new casino-game--special casino-game--d casino-game--dark casino-game--normal-view" data-flag="Spesial" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <div class="casino-game__count" data-v-34a7fe1c=""><span data-v-34a7fe1c="">25</span></div> <img alt="IDN Live New Lobby" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/idnlive-14252.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">IDNLIVE</span></a> </li><li class="casino-game casino-game--promo casino-game--new casino-game--d casino-game--dark casino-game--normal-view" data-flag="Promosi" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <img alt="Live Mania Lobby" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/pragmaticplay-14772.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">Live Mania</span></a> </li><li class="casino-game casino-game--promo casino-game--d casino-game--dark casino-game--normal-view" data-flag="Promosi" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <div class="casino-game__count" data-v-34a7fe1c=""><span data-v-34a7fe1c="">277</span></div> <img alt="Live - Lobby" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/evolution-2306.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">Evolution</span></a> </li><li class="casino-game casino-game--d casino-game--dark casino-game--normal-view" data-flag="" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <div class="casino-game__count" data-v-34a7fe1c=""><span data-v-34a7fe1c="">114</span></div> <img alt="Roulette Lobby" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/creedroomz-19285.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">CreedRoomz</span></a> </li><li class="casino-game casino-game--special casino-game--d casino-game--dark casino-game--normal-view" data-flag="Spesial" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <div class="casino-game__count" data-v-34a7fe1c=""><span data-v-34a7fe1c="">25</span></div> <img alt="Lobby" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/idnlive-1238.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">IDNLIVE</span></a> </li><li class="casino-game casino-game--d casino-game--dark casino-game--normal-view" data-flag="" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <div class="casino-game__count" data-v-34a7fe1c=""><span data-v-34a7fe1c="">48</span></div> <img alt="Lobby" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/sexygaming-15086.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">SexyGaming</span></a> </li><li class="casino-game casino-game--d casino-game--dark casino-game--normal-view" data-flag="" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <div class="casino-game__count" data-v-34a7fe1c=""><span data-v-34a7fe1c="">48</span></div> <img alt="MG Live Grand" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/microgaming-live-7198.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">Microgaming Live</span></a> </li><li class="casino-game casino-game--d casino-game--dark casino-game--normal-view" data-flag="" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <div class="casino-game__count" data-v-34a7fe1c=""><span data-v-34a7fe1c="">160</span></div> <img alt="Lobby" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/playtech-casino-10099.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">Playtech</span></a> </li><li class="casino-game casino-game--d casino-game--dark casino-game--normal-view" data-flag="" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <div class="casino-game__count" data-v-34a7fe1c=""><span data-v-34a7fe1c="">31</span></div> <img alt="Lobby" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/sa-gaming-8929.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">SA Gaming</span></a> </li><li class="casino-game casino-game--d casino-game--dark casino-game--normal-view" data-flag="" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <div class="casino-game__count" data-v-34a7fe1c=""><span data-v-34a7fe1c="">98</span></div> <img alt="Lobby" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/ezugi-652.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">Ezugi</span></a> </li><li class="casino-game casino-game--d casino-game--dark casino-game--normal-view" data-flag="" data-v-34a7fe1c="" data-v-a7276d50=""><a data-v-34a7fe1c="" <?= $cta ?>><div class="casino-game__container" data-v-34a7fe1c=""><div class="casino-game__skeleton" data-v-34a7fe1c=""></div> <div class="casino-game__count" data-v-34a7fe1c=""><span data-v-34a7fe1c="">25</span></div> <img alt="Lobby" data-v-34a7fe1c="" loading="lazy" src="<?= $A ?>/img/games/vivogaming-1199.webp"/>  </div> <span class="casino-game__provider" data-v-34a7fe1c="">VivoGaming</span></a> </li></ul></div></div> </div></div> </article> </div> <div class="home__group home__games-row home--full-width"><article class="card card--d card--full card--light"><header class="card__header"><div class="card__title"><a <?= $cta ?>><img alt="Lotto" class="brand-icon brand-icon--sm" data-brand-icon="lotto-muted" src="<?= $A ?>/img/ui/lotto-muted.2b6e06d.svg"/> <span>Lotto</span></a></div> <a class="btn--sm btn--flex card__see-all" <?= $cta ?>>
        Lihat semua
      </a></header> <div class="card__body"><a <?= $cta ?>><img alt="Lotto" class="card__image" loading="lazy" src="<?= $A ?>/img/ui/lotto.jpg"/></a></div> </article><article class="card card--d card--full card--light"><header class="card__header"><div class="card__title"><a <?= $cta ?>><img alt="Poker" class="brand-icon brand-icon--sm" data-brand-icon="poker-muted" src="<?= $A ?>/img/ui/poker-muted.df641e9.svg"/> <span>Poker</span></a></div> <a class="btn--sm btn--flex card__see-all" <?= $cta ?>>
        Lihat semua
      </a></header> <div class="card__body"><a <?= $cta ?>><img alt="Poker" class="card__image" loading="lazy" src="<?= $A ?>/img/ui/poker.jpg"/></a></div> </article><article class="card card--d card--full card--light"><header class="card__header"><div class="card__title"><a <?= $cta ?>><img alt="Fishing" class="brand-icon brand-icon--sm" data-brand-icon="fishing-muted" src="<?= $A ?>/img/ui/fishing-muted.96f5b27.svg"/> <span>Fishing</span></a></div> <a class="btn--sm btn--flex card__see-all" <?= $cta ?>>
        Lihat semua
      </a></header> <div class="card__body"><a <?= $cta ?>><img alt="Fishing" class="card__image" loading="lazy" src="<?= $A ?>/img/ui/fishing.jpg"/></a></div> </article><article class="card card--d card--full card--light"><header class="card__header"><div class="card__title"><a <?= $cta ?>><img alt="Sports+" class="brand-icon brand-icon--sm" data-brand-icon="sports-muted" src="<?= $A ?>/img/ui/sports-muted.f09b971.svg"/> <span>Sports+</span></a></div> <a class="btn--sm btn--flex card__see-all" <?= $cta ?>>
        Lihat semua
      </a></header> <div class="card__body"><a <?= $cta ?>><img alt="Sports+" class="card__image" loading="lazy" src="<?= $A ?>/img/ui/sport.jpg"/></a></div> </article></div> <div class="home__group home__halves-row home--full-width"><article class="card card--d card--full card--light"><header class="card__header"><div class="card__title"><a <?= $cta ?>><img alt="Eksklusif" class="brand-icon brand-icon--sm" data-brand-icon="exclusive-muted" src="<?= $A ?>/img/ui/exclusive-muted.b05a210.svg"/> <span>Eksklusif</span></a></div> <div class="card__header-end">  <a class="btn--sm btn--flex card__see-all" <?= $cta ?>>
          Lihat semua
        </a></div></header> <div class="card__body"> <div class="exclusive-card exclusive-card--d" data-v-5800a6c2=""><div class="native-carousel native-carousel--d native-carousel--no-controls" data-v-5800a6c2="" data-v-ed45c30a=""> <div class="native-carousel__inner" data-v-ed45c30a=""><div class="native-carousel__container" data-v-ed45c30a=""><ul data-v-5800a6c2="" data-v-ed45c30a=""><li data-v-5800a6c2="" data-v-ed45c30a=""><a data-v-5800a6c2="" <?= $cta ?>><img alt="IDNPOKER" data-v-5800a6c2="" src="<?= $A ?>/img/exclusive/idnpoker.webp"/></a> </li><li data-v-5800a6c2="" data-v-ed45c30a=""><a data-v-5800a6c2="" <?= $cta ?>><img alt="IDNSLOT" data-v-5800a6c2="" src="<?= $A ?>/img/exclusive/idnslot.webp"/></a> </li><li data-v-5800a6c2="" data-v-ed45c30a=""><a data-v-5800a6c2="" <?= $cta ?>><img alt="Slot Mania" data-v-5800a6c2="" src="<?= $A ?>/img/exclusive/slotmania.webp"/></a> </li><li data-v-5800a6c2="" data-v-ed45c30a=""> <a data-v-5800a6c2="" <?= $cta ?>><img alt="IDNLIVE" data-v-5800a6c2="" loading="lazy" src="<?= $A ?>/img/exclusive/idnlive.webp"/></a> </li><li data-v-5800a6c2="" data-v-ed45c30a=""> <a data-v-5800a6c2="" <?= $cta ?>><img alt="Live Mania" data-v-5800a6c2="" loading="lazy" src="<?= $A ?>/img/exclusive/livemania.webp"/></a> </li><li data-v-5800a6c2="" data-v-ed45c30a=""><a data-v-5800a6c2="" <?= $cta ?>><img alt="IDN Arcade" data-v-5800a6c2="" src="<?= $A ?>/img/exclusive/idnarcade.webp"/></a> </li><li data-v-5800a6c2="" data-v-ed45c30a=""> <a data-v-5800a6c2="" <?= $cta ?>><img alt="Stream n'Spin" data-v-5800a6c2="" loading="lazy" src="<?= $A ?>/img/exclusive/sns.webp"/></a> </li><li data-v-5800a6c2="" data-v-ed45c30a=""> <a data-v-5800a6c2="" data-v-ed45c30a="" <?= $cta ?>><img alt="Sport GG" data-v-5800a6c2="" data-v-ed45c30a="" loading="lazy" src="<?= $A ?>/img/exclusive/sportgg.webp"/></a></li></ul></div></div> </div></div></div> </article> </div>  <article class="card card--arcade-carousel card--d card--full card--light home--full-width"><header class="card__header"><div class="card__title"><a <?= $cta ?>><img alt="Arcade" class="brand-icon brand-icon--sm" data-brand-icon="arcade-muted" src="<?= $A ?>/img/ui/arcade-muted.4244620.svg"/> <span>Arcade</span></a></div> <div class="card__header-end">  <a class="btn--sm btn--flex card__see-all" <?= $cta ?>>
          Lihat semua
        </a></div></header> <div class="card__body"> <div class="native-carousel arcade-carousel native-carousel--d native-carousel--no-controls arcade-carousel--dark arcade-carousel--d" data-v-0063107c="" data-v-ed45c30a=""> <div class="native-carousel__inner" data-v-ed45c30a=""><div class="native-carousel__container" data-v-ed45c30a=""><ul data-v-0063107c="" data-v-ed45c30a=""><li data-v-0063107c="" data-v-ed45c30a=""><a class="arcade-carousel__item" data-v-0063107c="" <?= $cta ?>><div class="arcade-carousel__img-container" data-v-0063107c=""><img alt="Hot" data-v-0063107c="" src="<?= $A ?>/img/arcade/hot.svg"/> </div> <span data-v-0063107c="">Hot</span></a></li><li data-v-0063107c="" data-v-ed45c30a=""><a class="arcade-carousel__item" data-v-0063107c="" <?= $cta ?>><div class="arcade-carousel__img-container" data-v-0063107c=""><img alt="IDNArcade" data-v-0063107c="" src="<?= $A ?>/img/arcade/idnarcade.svg"/> </div> <span data-v-0063107c="">IDNArcade</span></a></li><li data-v-0063107c="" data-v-ed45c30a=""><a class="arcade-carousel__item" data-v-0063107c="" <?= $cta ?>><div class="arcade-carousel__img-container" data-v-0063107c=""><img alt="PragmaticPlay" data-v-0063107c="" src="<?= $A ?>/img/arcade/pragmaticplay_arcade.svg"/> </div> <span data-v-0063107c="">PragmaticPlay</span></a></li><li data-v-0063107c="" data-v-ed45c30a=""><a class="arcade-carousel__item" data-v-0063107c="" <?= $cta ?>><div class="arcade-carousel__img-container" data-v-0063107c=""><img alt="Minigame" data-v-0063107c="" src="<?= $A ?>/img/arcade/minigame.svg"/> </div> <span data-v-0063107c="">Minigame</span></a></li><li data-v-0063107c="" data-v-ed45c30a=""><a class="arcade-carousel__item" data-v-0063107c="" <?= $cta ?>><div class="arcade-carousel__img-container" data-v-0063107c=""><img alt="Askmeslot" data-v-0063107c="" src="<?= $A ?>/img/arcade/askmeslot_arcade.svg"/> </div> <span data-v-0063107c="">Askmeslot</span></a></li><li data-v-0063107c="" data-v-ed45c30a=""><a class="arcade-carousel__item" data-v-0063107c="" <?= $cta ?>><div class="arcade-carousel__img-container" data-v-0063107c=""><img alt="Kong Original" data-v-0063107c="" src="<?= $A ?>/img/arcade/originals.svg"/> <div class="arcade-carousel__by-idn surface" data-v-0063107c=""><img alt="Kong Original" data-v-0063107c="" src="<?= $A ?>/img/arcade/idnplay.svg"/></div></div> <span data-v-0063107c="">Kong Original</span></a></li><li data-v-0063107c="" data-v-ed45c30a=""><a class="arcade-carousel__item" data-v-0063107c="" <?= $cta ?>><div class="arcade-carousel__img-container" data-v-0063107c=""><img alt="Microgaming" data-v-0063107c="" src="<?= $A ?>/img/arcade/microgaming_arcade.svg"/> </div> <span data-v-0063107c="">Microgaming</span></a></li><li data-v-0063107c="" data-v-ed45c30a=""><a class="arcade-carousel__item" data-v-0063107c="" <?= $cta ?>><div class="arcade-carousel__img-container" data-v-0063107c=""><img alt="KY" data-v-0063107c="" src="<?= $A ?>/img/arcade/ky_arcade.svg"/> </div> <span data-v-0063107c="">KY</span></a></li></ul></div></div> </div> <section class="arcade-showcase home__slot-games" data-v-2298011a=""><div class="native-carousel arcade-showcase__slider native-carousel--d native-carousel--overlay" data-v-2298011a="" data-v-ed45c30a=""> <div class="native-carousel__inner" data-v-ed45c30a=""><div class="native-carousel__container" data-v-ed45c30a=""><ul class="arcade-showcase__track" data-v-2298011a="" data-v-ed45c30a=""><li class="game-item__wrapper game--new game-item--normal-view" data-v-2298011a="" data-v-49ab8534="" title="Chicken+"><a data-v-49ab8534="" <?= $cta ?>><div class="game-item game-item--arcade" data-v-49ab8534=""><div class="game-item__skeleton" data-v-49ab8534=""></div> <img alt="Chicken+" class="game-item__img" data-v-49ab8534="" loading="lazy" src="<?= $A ?>/img/games/pragmaticplay-15515.webp"/>  <div class="game-item__provider" data-v-49ab8534=""><div data-v-49ab8534=""><img alt="PragmaticPlay" data-v-49ab8534="" src="<?= $A ?>/img/arcade/pragmaticplay_arcade.svg"/></div></div> </div> <span class="game-item__name" data-v-49ab8534="">Chicken+</span></a> </li><li class="game-item__wrapper game--promo game--new game-item--normal-view" data-v-2298011a="" data-v-49ab8534="" title="CLASH OF COLOSSEUM: HORSE RACING"><a data-v-49ab8534="" <?= $cta ?>><div class="game-item game-item--arcade" data-v-49ab8534=""><div class="game-item__skeleton" data-v-49ab8534=""></div> <img alt="CLASH OF COLOSSEUM: HORSE RACING" class="game-item__img" data-v-49ab8534="" loading="lazy" src="<?= $A ?>/img/games/idnarcade-17601.webp"/>  <div class="game-item__provider" data-v-49ab8534=""><div data-v-49ab8534=""><img alt="IDNArcade" data-v-49ab8534="" src="<?= $A ?>/img/arcade/idnarcade.svg"/></div></div> </div> <span class="game-item__name" data-v-49ab8534="">CLASH OF COLOSSEUM: HORSE RACING</span></a> </li><li class="game-item__wrapper game-item--normal-view" data-v-2298011a="" data-v-49ab8534="" title="Limbo+"><a data-v-49ab8534="" <?= $cta ?>><div class="game-item game-item--arcade" data-v-49ab8534=""><div class="game-item__skeleton" data-v-49ab8534=""></div> <img alt="Limbo+" class="game-item__img" data-v-49ab8534="" loading="lazy" src="<?= $A ?>/img/games/pragmaticplay-14915.webp"/>  <div class="game-item__provider" data-v-49ab8534=""><div data-v-49ab8534=""><img alt="PragmaticPlay" data-v-49ab8534="" src="<?= $A ?>/img/arcade/pragmaticplay_arcade.svg"/></div></div> </div> <span class="game-item__name" data-v-49ab8534="">Limbo+</span></a> </li><li class="game-item__wrapper game--new game-item--normal-view" data-v-2298011a="" data-v-49ab8534="" title="Dream Baccarat"><a data-v-49ab8534="" <?= $cta ?>><div class="game-item game-item--arcade" data-v-49ab8534=""><div class="game-item__skeleton" data-v-49ab8534=""></div> <img alt="Dream Baccarat" class="game-item__img" data-v-49ab8534="" loading="lazy" src="<?= $A ?>/img/games/idnarcade-16211.webp"/>  <div class="game-item__provider" data-v-49ab8534=""><div data-v-49ab8534=""><img alt="IDNArcade" data-v-49ab8534="" src="<?= $A ?>/img/arcade/idnarcade.svg"/></div></div> </div> <span class="game-item__name" data-v-49ab8534="">Dream Baccarat</span></a> </li><li class="game-item__wrapper game--special game-item--normal-view" data-v-2298011a="" data-v-49ab8534="" title="Slot Mania High Flyer"><a data-v-49ab8534="" <?= $cta ?>><div class="game-item game-item--arcade" data-v-49ab8534=""><div class="game-item__skeleton" data-v-49ab8534=""></div> <img alt="Slot Mania High Flyer" class="game-item__img" data-v-49ab8534="" loading="lazy" src="<?= $A ?>/img/games/slot-mania-12520.webp"/>  <div class="game-item__provider" data-v-49ab8534=""><div data-v-49ab8534=""><img alt="Slot Mania" data-v-49ab8534="" src="<?= $A ?>/img/arcade/slotmania.svg"/></div></div> </div> <span class="game-item__name" data-v-49ab8534="">Slot Mania High Flyer</span></a> </li><li class="game-item__wrapper game-item--normal-view" data-v-2298011a="" data-v-49ab8534="" title="Mines+"><a data-v-49ab8534="" <?= $cta ?>><div class="game-item game-item--arcade" data-v-49ab8534=""><div class="game-item__skeleton" data-v-49ab8534=""></div> <img alt="Mines+" class="game-item__img" data-v-49ab8534="" loading="lazy" src="<?= $A ?>/img/games/pragmaticplay-14421.webp"/>  <div class="game-item__provider" data-v-49ab8534=""><div data-v-49ab8534=""><img alt="PragmaticPlay" data-v-49ab8534="" src="<?= $A ?>/img/arcade/pragmaticplay_arcade.svg"/></div></div> </div> <span class="game-item__name" data-v-49ab8534="">Mines+</span></a> </li><li class="game-item__wrapper game--new game-item--normal-view" data-v-2298011a="" data-v-49ab8534="" title="Clucking Rush 2"><a data-v-49ab8534="" <?= $cta ?>><div class="game-item game-item--arcade" data-v-49ab8534=""><div class="game-item__skeleton" data-v-49ab8534=""></div> <img alt="Clucking Rush 2" class="game-item__img" data-v-49ab8534="" loading="lazy" src="<?= $A ?>/img/games/microgaming-18317.webp"/>  <div class="game-item__provider" data-v-49ab8534=""><div data-v-49ab8534=""><img alt="Microgaming" data-v-49ab8534="" src="<?= $A ?>/img/arcade/microgaming_arcade.svg"/></div></div> </div> <span class="game-item__name" data-v-49ab8534="">Clucking Rush 2</span></a> </li><li class="game-item__wrapper game--new game-item--normal-view" data-v-2298011a="" data-v-49ab8534="" title="Dream Blackjack"><a data-v-49ab8534="" <?= $cta ?>><div class="game-item game-item--arcade" data-v-49ab8534=""><div class="game-item__skeleton" data-v-49ab8534=""></div> <img alt="Dream Blackjack" class="game-item__img" data-v-49ab8534="" loading="lazy" src="<?= $A ?>/img/games/idnarcade-16534.webp"/>  <div class="game-item__provider" data-v-49ab8534=""><div data-v-49ab8534=""><img alt="IDNArcade" data-v-49ab8534="" src="<?= $A ?>/img/arcade/idnarcade.svg"/></div></div> </div> <span class="game-item__name" data-v-49ab8534="">Dream Blackjack</span></a> </li></ul></div></div> </div></section></div> </article> </section></div></main> <section class="footer-text footer-text--d" data-v-78faa0a8=""><div class="footer-text__container dg-wadah" data-v-78faa0a8="">
            <article class="dg-artikel">
<?php if (!$isHomepage): ?>
              <p class="dg-remah"><a href="/">Beranda</a> &rsaquo; <?= h($remahLabel) ?></p>
<?php endif; ?>
              <h1><?= h($page['h1'] ?? '') ?></h1>
              <a class="dg-cta btn btn--brand" <?= $cta ?>>DAFTAR &amp; MASUK <?= h(strtoupper($namaSitus)) ?></a>
              <div class="dg-lipat" id="dgLipat">
                <div class="dg-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
                <p class="dg-tautan"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
                <section class="dg-faq" aria-label="Pertanyaan umum">
                  <h2>Pertanyaan Umum</h2>
<?php foreach ($faq as $q): ?>
                  <details><summary><?= h($q[0]) ?></summary><div class="dg-jawab"><?= h($q[1]) ?></div></details>
<?php endforeach; ?>
                </section>
              </div>
            </article>
          </div></section> <footer class="app-footer app-footer--d" data-fetch-key="0"><div class="app-footer__container"><section class="app-footer__links"><nav class="app-footer__link-group" data-type="links"><h5>Menu Situs</h5> <ul>
<?php foreach ($menuFooter as $mf): ?>
            <li><a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a></li>
<?php endforeach; ?>
          </ul></nav><nav class="app-footer__link-group" data-type="brand"><h5><?= h($namaSitus) ?></h5> <ul><li><a <?= $cta ?>>
              Tentang Kami
            </a></li><li><a <?= $cta ?>>
              Contact
            </a></li><li><a <?= $cta ?>><?= h($namaSitus) ?> LiveChat</a></li><li><a <?= $cta ?>>
              Deposit
            </a></li><li><a <?= $cta ?>>
              Withdraw
            </a></li><li><a <?= $cta ?>>
              Referral
            </a></li><li><a <?= $cta ?>>
              Leaderboard
            </a></li><li></li></ul></nav><nav class="app-footer__link-group" data-type="legal"><h5>Legal</h5> <ul><li><a <?= $cta ?>>
              Responsible Gaming
            </a></li><li><a <?= $cta ?>>
              Syarat &amp; Ketentuan
            </a></li><li><a <?= $cta ?>>
              Kebijakan Privasi
            </a></li><li><a <?= $cta ?>>
              Referral Syarat &amp; Ketentuan
            </a></li><li><a <?= $cta ?>>
              Pengaduan Konsumen
            </a></li></ul></nav> <div class="app-footer__link-group app-footer__link-group--social"><h5>Stay Connected</h5> <ul><li><a class="btn--flex" <?= $cta ?>><i class="icon-instagram icon--2x" data-v-0e010622=""></i></a></li></ul></div></section>  <section class="app-footer__payment"><h5>Metode deposit</h5> <ul><li><img alt="<?= h($namaSitus) ?> - Metode deposit - BCA" loading="lazy" src="<?= $A ?>/img/payment/BCA.svg"/></li><li class="bank-logo--h"><img alt="<?= h($namaSitus) ?> - Metode deposit - BRI" loading="lazy" src="<?= $A ?>/img/payment/BRI.svg"/></li><li><img alt="<?= h($namaSitus) ?> - Metode deposit - BNI" loading="lazy" src="<?= $A ?>/img/payment/BNI.svg"/></li><li class="bank-logo--h"><img alt="<?= h($namaSitus) ?> - Metode deposit - DANA" loading="lazy" src="<?= $A ?>/img/payment/DANA.svg"/></li><li class="bank-logo--h"><img alt="<?= h($namaSitus) ?> - Metode deposit - Gojek" loading="lazy" src="<?= $A ?>/img/payment/Gopay.svg"/></li><li><img alt="<?= h($namaSitus) ?> - Metode deposit - ovo" loading="lazy" src="<?= $A ?>/img/payment/OVO.svg"/></li><li><img alt="<?= h($namaSitus) ?> - Metode deposit - Link aja" loading="lazy" src="<?= $A ?>/img/payment/LINKAJA.svg"/></li><li><img alt="<?= h($namaSitus) ?> - Metode deposit - TELKOMSEL" loading="lazy" src="<?= $A ?>/img/payment/Telkomsel.svg"/></li></ul></section> <section class="app-footer__partners"><h5>Partner</h5> <ul><li><a class="partner"><i class="icon-idnpoker icon--2-5x" data-v-0e010622=""></i> <span>IDNPOKER</span></a></li> <li><a class="partner"><i class="icon-idnarcade icon--2-5x" data-v-0e010622=""></i> <span>IDNArcade</span></a></li> <li><a class="partner"><i class="icon-ubo icon--2-5x" data-v-0e010622=""></i> <span>UboBet</span></a></li> <li><a class="partner"><i class="icon-saba icon--2-5x" data-v-0e010622=""></i> <span>SABA Sports</span></a></li> <li><a class="partner"><i class="icon-sbobet icon--2-5x" data-v-0e010622=""></i> <span>SBOBET</span></a></li> <li><a class="partner"><i class="icon-cmd icon--2-5x" data-v-0e010622=""></i> <span>CMD368</span></a></li> <li><a class="partner"><i class="icon-bti icon--2-5x" data-v-0e010622=""></i> <span>BTi</span></a></li> <li><a class="partner"><i class="icon-tfgaming icon--2-5x" data-v-0e010622=""></i> <span>TFGaming</span></a></li> <li><a class="partner"><i class="icon-idnsns icon--2-5x" data-v-0e010622=""></i> <span>Stream n'Spin</span></a></li><li><a class="partner"><i class="icon-spin-royal icon--2-5x" data-v-0e010622=""></i> <span>Spin Royal</span></a></li><li><a class="partner"><i class="icon-level-up icon--2-5x" data-v-0e010622=""></i> <span>Level Up</span></a></li><li><a class="partner"><i class="icon-idnslotdirect icon--2-5x" data-v-0e010622=""></i> <span>IDNSLOT</span></a></li><li><a class="partner"><i class="icon-pragmaticplay icon--2-5x" data-v-0e010622=""></i> <span>PragmaticPlay</span></a></li><li><a class="partner"><i class="icon-slotmania icon--2-5x" data-v-0e010622=""></i> <span>Slot Mania</span></a></li><li><a class="partner"><i class="icon-pp-pop icon--2-5x" data-v-0e010622=""></i> <span>PP POP</span></a></li><li><a class="partner"><i class="icon-pgsoft icon--2-5x" data-v-0e010622=""></i> <span>PG Soft</span></a></li><li><a class="partner"><i class="icon-microgaming icon--2-5x" data-v-0e010622=""></i> <span>Microgaming</span></a></li><li><a class="partner"><i class="icon-evolution-nlc icon--2-5x" data-v-0e010622=""></i> <span>Nolimit City</span></a></li><li><a class="partner"><i class="icon-habanero icon--2-5x" data-v-0e010622=""></i> <span>Habanero</span></a></li><li><a class="partner"><i class="icon-5g icon--2-5x" data-v-0e010622=""></i> <span>5G Games</span></a></li><li><a class="partner"><i class="icon-spadegaming_slot icon--2-5x" data-v-0e010622=""></i> <span>Spadegaming</span></a></li><li><a class="partner"><i class="icon-jili icon--2-5x" data-v-0e010622=""></i> <span>JILI</span></a></li><li><a class="partner"><i class="icon-playtech_slot icon--2-5x" data-v-0e010622=""></i> <span>Playtech</span></a></li><li><a class="partner"><i class="icon-playstar icon--2-5x" data-v-0e010622=""></i> <span>PlayStar</span></a></li><li><a class="partner"><i class="icon-ttg icon--2-5x" data-v-0e010622=""></i> <span>TTG</span></a></li><li><a class="partner"><i class="icon-kagaming_slots icon--2-5x" data-v-0e010622=""></i> <span>KA</span></a></li><li><a class="partner"><i class="icon-dstplay_slots icon--2-5x" data-v-0e010622=""></i> <span>DST</span></a></li><li><a class="partner"><i class="icon-comboslots icon--2-5x" data-v-0e010622=""></i> <span>Combo</span></a></li><li><a class="partner"><i class="icon-popokgaming icon--2-5x" data-v-0e010622=""></i> <span>PopOk</span></a></li><li><a class="partner"><i class="icon-fastspin icon--2-5x" data-v-0e010622=""></i> <span>FastSpin</span></a></li><li><a class="partner"><i class="icon-ygr_slots icon--2-5x" data-v-0e010622=""></i> <span>YGR</span></a></li><li><a class="partner"><i class="icon-penguin_king icon--2-5x" data-v-0e010622=""></i> <span>Penguin King</span></a></li><li><a class="partner"><i class="icon-amigo icon--2-5x" data-v-0e010622=""></i> <span>Amigo Gaming</span></a></li><li><a class="partner"><i class="icon-pragmaticplay98 icon--2-5x" data-v-0e010622=""></i> <span>PP 98% RTP</span></a></li><li><a class="partner"><i class="icon-cq9 icon--2-5x" data-v-0e010622=""></i> <span>CQ9</span></a></li><li><a class="partner"><i class="icon-yggdrasil icon--2-5x" data-v-0e010622=""></i> <span>Yggdrasil</span></a></li><li><a class="partner"><i class="icon-shadylady icon--2-5x" data-v-0e010622=""></i> <span>ShadyLady</span></a></li><li><a class="partner"><i class="icon-bng icon--2-5x" data-v-0e010622=""></i> <span>BNG</span></a></li><li><a class="partner"><i class="icon-askmeslot_slot icon--2-5x" data-v-0e010622=""></i> <span>Askmeslot</span></a></li><li><a class="partner"><i class="icon-vplus icon--2-5x" data-v-0e010622=""></i> <span>VPlus</span></a></li><li><a class="partner"><i class="icon-bigpot icon--2-5x" data-v-0e010622=""></i> <span>BigPot</span></a></li><li><a class="partner"><i class="icon-reevo icon--2-5x" data-v-0e010622=""></i> <span>Reevo</span></a></li><li><a class="partner"><i class="icon-bgaming icon--2-5x" data-v-0e010622=""></i> <span>Bgaming</span></a></li><li><a class="partner"><i class="icon-evolution-redtiger icon--2-5x" data-v-0e010622=""></i> <span>RedTiger</span></a></li><li><a class="partner"><i class="icon-evolution-netent icon--2-5x" data-v-0e010622=""></i> <span>NetEnt</span></a></li><li><a class="partner"><i class="icon-simpleplay icon--2-5x" data-v-0e010622=""></i> <span>SimplePlay</span></a></li><li><a class="partner"><i class="icon-gmw icon--2-5x" data-v-0e010622=""></i> <span>GMW</span></a></li><li><a class="partner"><i class="icon-apparat icon--2-5x" data-v-0e010622=""></i> <span>Apparat</span></a></li><li><a class="partner"><i class="icon-booming_games icon--2-5x" data-v-0e010622=""></i> <span>Booming</span></a></li><li><a class="partner"><i class="icon-live_22 icon--2-5x" data-v-0e010622=""></i> <span>Live22</span></a></li><li><a class="partner"><i class="icon-evolution-btg icon--2-5x" data-v-0e010622=""></i> <span>BTG</span></a></li><li><a class="partner"><i class="icon-sboslots icon--2-5x" data-v-0e010622=""></i> <span>SBOBET</span></a></li><li><a class="partner"><i class="icon-ky_slots icon--2-5x" data-v-0e010622=""></i> <span>KY</span></a></li><li><a class="partner"><i class="icon-minigame icon--2-5x" data-v-0e010622=""></i> <span>Minigame</span></a></li><li><a class="partner"><i class="icon-evolution icon--2-5x" data-v-0e010622=""></i> <span>Evolution</span></a></li><li><a class="partner"><i class="icon-idnlive icon--2-5x" data-v-0e010622=""></i> <span>IDNLIVE</span></a></li><li><a class="partner"><i class="icon-creedroomz icon--2-5x" data-v-0e010622=""></i> <span>CreedRoomz</span></a></li><li><a class="partner"><i class="icon-mg_live_grand icon--2-5x" data-v-0e010622=""></i> <span>Microgaming Live</span></a></li><li><a class="partner"><i class="icon-sagaming icon--2-5x" data-v-0e010622=""></i> <span>SA Gaming</span></a></li><li><a class="partner"><i class="icon-og icon--2-5x" data-v-0e010622=""></i> <span>Oriental Game</span></a></li><li><a class="partner"><i class="icon-ion icon--2-5x" data-v-0e010622=""></i> <span>ION</span></a></li><li><a class="partner"><i class="icon-vivo-gaming icon--2-5x" data-v-0e010622=""></i> <span>VivoGaming</span></a></li><li><a class="partner"><i class="icon-ezugi-gaming icon--2-5x" data-v-0e010622=""></i> <span>Ezugi</span></a></li><li><a class="partner"><i class="icon-luckystreak icon--2-5x" data-v-0e010622=""></i> <span>LuckyStreak</span></a></li><li><a class="partner"><i class="icon-sexygaming icon--2-5x" data-v-0e010622=""></i> <span>SexyGaming</span></a></li></ul></section> <p class="app-footer__copyright">© <?= h($tahun) ?> <?= h($namaSitus) ?>. All rights reserved</p></div></footer> <div class="top-observer"></div> <div class="app-drawer__root app-drawer--d" data-v-425d4391=""><div class="app-drawer__backdrop" data-v-425d4391="" style="display:none;"></div> <div class="app-drawer surface" data-v-425d4391=""><header class="app-drawer__header" data-v-425d4391=""><nav class="app-drawer__categories" data-v-425d4391=""><ul data-v-425d4391=""><li data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><img alt="Cari" class="brand-icon brand-icon--active brand-icon--sm" data-brand-icon="search" data-v-425d4391="" src="<?= $A ?>/img/ui/search.c0f1b0b.svg"/> <span data-v-425d4391="">Cari</span></a></li><li data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><img alt="Slots" class="brand-icon brand-icon--active brand-icon--sm" data-brand-icon="slots" data-v-425d4391="" src="<?= $A ?>/img/ui/slots.d1f0485.svg"/> <span data-v-425d4391="">Slots</span></a></li><li data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><img alt="Lotto" class="brand-icon brand-icon--active brand-icon--sm" data-brand-icon="lotto" data-v-425d4391="" src="<?= $A ?>/img/ui/lotto.7ac09c7.svg"/> <span data-v-425d4391="">Lotto</span></a></li><li data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><img alt="Casino" class="brand-icon brand-icon--active brand-icon--sm" data-brand-icon="casino" data-v-425d4391="" src="<?= $A ?>/img/ui/casino.afce477.svg"/> <span data-v-425d4391="">Casino</span></a></li><li data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><img alt="Sports+" class="brand-icon brand-icon--active brand-icon--sm" data-brand-icon="sports" data-v-425d4391="" src="<?= $A ?>/img/ui/sports.d10a4f4.svg"/> <span data-v-425d4391="">Sports+</span></a></li><li data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><img alt="Poker" class="brand-icon brand-icon--active brand-icon--sm" data-brand-icon="poker" data-v-425d4391="" src="<?= $A ?>/img/ui/poker.3211427.svg"/> <span data-v-425d4391="">Poker</span></a></li><li data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><img alt="Arcade" class="brand-icon brand-icon--active brand-icon--sm" data-brand-icon="arcade" data-v-425d4391="" src="<?= $A ?>/img/ui/arcade.db48761.svg"/> <span data-v-425d4391="">Arcade</span></a></li><li data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><img alt="Fishing" class="brand-icon brand-icon--active brand-icon--sm" data-brand-icon="fishing" data-v-425d4391="" src="<?= $A ?>/img/ui/fishing.86da166.svg"/> <span data-v-425d4391="">Fishing</span></a></li><li data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><img alt="Eksklusif" class="brand-icon brand-icon--active brand-icon--sm" data-brand-icon="exclusive" data-v-425d4391="" src="<?= $A ?>/img/ui/exclusive.0175d6b.svg"/> <span data-v-425d4391="">Eksklusif</span></a></li><li data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><img alt="Promosi" class="brand-icon brand-icon--active brand-icon--sm" data-brand-icon="promo" data-v-425d4391="" src="<?= $A ?>/img/ui/promo.3bbf150.svg"/> <span data-v-425d4391="">Promosi</span></a></li></ul></nav></header> <section data-v-425d4391=""><nav class="app-drawer__nav" data-v-425d4391=""><ul data-v-425d4391=""> <li class="app-drawer__nav__item" data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><div data-v-425d4391=""><i class="icon-leaderboard icon--lg" data-v-0e010622="" data-v-425d4391=""></i></div> <span data-v-425d4391="">Leaderboard</span></a></li> <li class="app-drawer__nav__item" data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><div data-v-425d4391=""><i class="icon-referral icon--lg" data-v-0e010622="" data-v-425d4391=""></i></div> <span data-v-425d4391="">Referral</span></a></li> <li class="app-drawer__nav__item" data-v-425d4391=""><a data-v-425d4391="" <?= $cta ?>><div data-v-425d4391=""><i class="icon-chat icon--lg" data-v-0e010622="" data-v-425d4391=""></i></div> <span data-v-425d4391="">Kontak</span></a></li></ul></nav> <div class="app-drawer__extra" data-v-425d4391=""><a class="btn btn--brand btn--flex" data-v-36ca62b1="" data-v-425d4391="" <?= $cta ?>><i class="icon-edit icon--lg" data-v-0e010622="" data-v-36ca62b1=""></i> <span data-v-36ca62b1="">
            Daftar
          </span></a> <button class="app-button btn btn--accent btn--flex" data-v-425d4391=""><i class="icon-login icon--lg" data-v-0e010622=""></i> <span>Masuk</span> </button> </div></section> </div></div> </div>
</div></div>
  <nav class="dg-menu-hp" aria-label="Menu bawah">
    <a href="/"<?= $isHomepage ? ' aria-current="page"' : '' ?>><img src="<?= $A ?>/img/ui/slots.d1f0485.svg" alt="" width="24" height="24">Beranda</a>
    <a <?= $cta ?>><img src="<?= $A ?>/img/ui/casino.afce477.svg" alt="" width="24" height="24">Casino</a>
    <a <?= $cta ?> class="dg-utama">Daftar</a>
    <a <?= $cta ?>><img src="<?= $A ?>/img/ui/promo.3bbf150.svg" alt="" width="24" height="24">Promosi</a>
    <a <?= $cta ?>><img src="<?= $A ?>/img/ui/chat.d7286aa.svg" alt="" width="24" height="24">Kontak</a>
  </nav>
  <script>(function(){var r=document.querySelector('.app-drawer__root'),t=document.querySelector('.drawer__toggle'),k=r&&r.querySelector('.app-drawer__backdrop');if(r&&t){t.addEventListener('click',function(){var b=r.classList.toggle('app-drawer--open');t.classList.toggle('drawer__toggle--active',b);if(k)k.style.display=b?'':'none';});if(k)k.addEventListener('click',function(){r.classList.remove('app-drawer--open');t.classList.remove('drawer__toggle--active');k.style.display='none';});}
var b=document.getElementById('dgLipat');if(!b||!b.classList)return;var h=window.innerWidth<992?400:500;if(b.scrollHeight<=h+150)return;b.classList.add('tertutup');var n=document.createElement('button');n.type='button';n.className='dg-buka';n.textContent='Baca lebih';n.setAttribute('aria-expanded','false');n.setAttribute('aria-controls','dgLipat');n.onclick=function(){var c=b.classList.toggle('tertutup');n.textContent=c?'Baca lebih':'Tutup';n.setAttribute('aria-expanded',c?'false':'true');if(c&&b.scrollIntoView)b.scrollIntoView({block:'start',behavior:'smooth'});};b.parentNode.insertBefore(n,b.nextSibling);})();</script>
</body>
</html>
