<?php
/**
 * ---------------------------------------------------------
 * Template SKYWING / TRP-07 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / TOTOPORTAL / ORANGEHUB / DARKGRID / BOCORANPOLA / GOLDARENA / JADEHALL).
 * Kerangka beranda kasino biru langit di atas navy: bar atas (tanggal + kontak), header logo + Masuk/Daftar,
 * menu ikon kategori (geser di HP), banner tunggal, pengumuman berjalan, (HP: tombol Masuk/Daftar), Jackpot Progresif,
 * Game Populer 10, Provider Slot 12 (logo), Live Casino 6, Sports & Togel, layanan Deposit/Withdraw/Aplikasi, Bank & E-Wallet,
 * tautan informasi, Menu Situs, artikel domain (satu-satunya <h1>) dilipat "Baca selengkapnya" (500px / 400px HP),
 * kolom informasi footer. Semua tombol / kartu / menu menuju CTA.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet & gambar tema dimuat dari $ASET = /assets/skywing (salinan lokal di server domain).
 * BANNER_TYPE: LANDSCAPE.
 */
// Lokasi stylesheet + gambar tema: folder assets/skywing di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/skywing';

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
$jackpot = number_format(7300000000 + (crc32(strtolower((string)$domainName) . $kini->format('Ymd')) % 900000000), 0, ',', '.');
$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$blnId   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tglTeks = $hariId[(int)$kini->format('w')] . ', ' . $kini->format('d') . '-' . $blnId[(int)$kini->format('n') - 1] . '-' . $kini->format('Y');

// Kartu permainan, provider & bank — gambar tema di $ASET/img/..., semua ke CTA.
$gamePopuler = [['royale-house.webp', 'Royale House'], ['olympus-2500.webp', 'Gates of Olympus 2500'], ['mahjong-ways-2.webp', 'Mahjong Ways 2'], ['mahjong-wins-3.webp', 'Mahjong Wins 3'], ['majestic-empire.webp', 'Majestic Empire'], ['lucky-phoenix.webp', 'Lucky Phoenix'], ['athena-1000.webp', 'Wisdom of Athena 1000'], ['treasures-aztec.webp', 'Treasures of Aztec'], ['mahjong-wilds.webp', 'Mahjong Wilds'], ['tiger-warrior.webp', 'Tiger Warrior']];
$provSlot = [['pragmatic', 'Pragmatic Play'], ['pgsoft', 'PG Soft'], ['habanero', 'Habanero'], ['jdb', 'JDB'], ['jili', 'JILI'], ['joker', 'Joker Gaming'], ['microgaming', 'Microgaming'], ['redtiger', 'Red Tiger'], ['spadegaming', 'Spadegaming'], ['fastspin', 'Fastspin'], ['nolimitcity', 'NoLimit City'], ['playstar', 'Playstar']];
$provKasino = [['evolution', 'Evolution'], ['sagaming', 'SA Gaming'], ['pragmatic', 'Pragmatic Live'], ['mglive', 'MG Live'], ['playtech', 'Playtech Live'], ['ezugi', 'Ezugi']];
$provSport = [['saba', 'SABA Sports'], ['sbobet', 'SBOBET']];
$daftarBank = [['bca', 'BCA'], ['bni', 'BNI'], ['bri', 'BRI'], ['mandiri', 'Mandiri'], ['bsi', 'BSI'], ['seabank', 'SeaBank'], ['jago', 'Bank Jago'], ['dana', 'DANA'], ['ovo', 'OVO'], ['gopay', 'GoPay'], ['linkaja', 'LinkAja'], ['qris', 'QRIS']];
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
  <meta name="theme-color" content="#0f2131">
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
  <link href="<?= h($ASET) ?>/css/skywing.css" rel="stylesheet">
</head>
<body class="sw-<?= $isHomepage ? 'beranda' : 'post' ?>">
<div class="sw-topbar">
  <div class="sw-wadah sw-topbar-isi">
    <span class="sw-tgl"><?= h($tglTeks) ?> (GMT+7)</span>
    <span class="sw-kontak"><a <?= $cta() ?>>WhatsApp</a><a <?= $cta() ?>>Telegram</a><a <?= $cta() ?>>Live Chat</a></span>
  </div>
</div>
<header class="sw-header">
  <div class="sw-wadah sw-header-isi">
    <a class="sw-logo" href="/" title="<?= h($namaSitus) ?>"><img src="<?= h($logoSrc) ?>" alt="<?= h(strtoupper($namaSitus)) ?>" width="190" height="64"></a>
    <div class="sw-akun">
      <a class="sw-btn sw-btn-masuk" <?= $cta() ?>>Masuk</a>
      <a class="sw-btn sw-btn-daftar" <?= $cta() ?>>Daftar</a>
    </div>
  </div>
</header>
<nav class="sw-nav" aria-label="Menu utama">
  <div class="sw-wadah sw-nav-isi">
<?php foreach ($menuBar as $mb): ?>
    <a href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' class="aktif" aria-current="page"' : '' ?>><?= $ikonMenu($mb['teks'], 28) ?><span><?= h($mb['teks']) ?></span></a>
<?php endforeach; ?>
  </div>
</nav>

<main>
<div class="sw-wadah">
<?php if (!empty($heroImg)): ?>
  <a class="sw-banner" <?= $cta() ?>><img src="<?= h($heroImg) ?>" alt="<?= h($page['h1'] ?? '') ?>" width="1366" height="500" fetchpriority="high"></a>
<?php endif; ?>
  <div class="sw-pengumuman" role="marquee" aria-label="Pengumuman">
    <span class="sw-label">INFO</span>
    <div class="sw-jalan"><div class="sw-jalur"><span><?= h($teksBerjalan) ?></span><span aria-hidden="true"><?= h($teksBerjalan) ?></span></div></div>
  </div>
  <div class="sw-cepat">
    <a class="sw-btn sw-btn-masuk" <?= $cta() ?>>Masuk</a>
    <a class="sw-btn sw-btn-daftar" <?= $cta() ?>>Daftar Sekarang</a>
  </div>

  <section class="sw-jackpot" aria-label="Jackpot Progresif">
    <p class="sw-jackpot-label">JACKPOT <span>PROGRESIF</span></p>
    <p class="sw-jackpot-angka"><small>IDR</small> <?= h($jackpot) ?></p>
  </section>

  <section class="sw-blok">
    <div class="sw-judul"><h2>Game <span>Populer</span></h2><span class="sw-garis"></span><a class="sw-pil" <?= $cta() ?>>Lihat Semua</a></div>
    <div class="sw-game">
<?php foreach ($gamePopuler as $gm): ?>
      <a class="sw-game-kartu" <?= $cta() ?> title="<?= h($gm[1]) ?>">
        <span class="sw-game-img"><img src="<?= $A ?>/img/game/<?= h($gm[0]) ?>" alt="<?= h($gm[1]) ?>" width="200" height="200" loading="lazy"><span class="sw-main">Main</span></span>
        <span class="sw-game-nama"><?= h($gm[1]) ?></span>
      </a>
<?php endforeach; ?>
    </div>
  </section>

  <section class="sw-blok">
    <div class="sw-judul"><h2>Provider <span>Slot</span></h2><span class="sw-garis"></span><a class="sw-pil" <?= $cta() ?>>Main Sekarang</a></div>
    <div class="sw-logo-grid">
<?php foreach ($provSlot as $pv): ?>
      <a class="sw-logo-item" <?= $cta() ?> title="<?= h($pv[1]) ?>"><img src="<?= $A ?>/img/prov/<?= h($pv[0]) ?>.png" alt="<?= h($pv[1]) ?>" width="256" height="60" loading="lazy"></a>
<?php endforeach; ?>
    </div>
  </section>

  <section class="sw-blok">
    <div class="sw-judul"><h2>Live <span>Casino</span></h2><span class="sw-garis"></span><a class="sw-pil" <?= $cta() ?>>Main Sekarang</a></div>
    <div class="sw-live">
<?php foreach ($provKasino as $pv): ?>
      <a class="sw-live-kartu" <?= $cta() ?> title="<?= h($pv[1]) ?>"><img src="<?= $A ?>/img/live/<?= h($pv[0]) ?>.webp" alt="<?= h($pv[1]) ?>" width="748" height="1212" loading="lazy"><span><?= h($pv[1]) ?></span></a>
<?php endforeach; ?>
    </div>
  </section>

  <section class="sw-blok sw-sport">
    <div class="sw-judul"><h2>Sports <span>&amp; Togel</span></h2><span class="sw-garis"></span></div>
    <div class="sw-sport-isi">
      <div class="sw-sport-kartu">
<?php foreach ($provSport as $pv): ?>
        <a class="sw-sport-kotak" <?= $cta() ?> title="<?= h($pv[1]) ?>"><img src="<?= $A ?>/img/sport/<?= h($pv[0]) ?>.png" alt="<?= h($pv[1]) ?>" width="400" height="400" loading="lazy"><span><?= h($pv[1]) ?></span></a>
<?php endforeach; ?>
      </div>
      <a class="sw-sport-ajak" <?= $cta() ?>>
        <strong>Pasaran Lengkap &amp; Odds Terbaik</strong>
        <span>Taruhan sepak bola, basket, hingga pasaran togel 4D setiap hari di <?= h(strtoupper($namaSitus)) ?>.</span>
        <b>Pasang Sekarang</b>
      </a>
    </div>
  </section>

  <section class="sw-layanan" aria-label="Layanan">
<?php foreach ([['Deposit Cepat', 'Rata-rata 1 menit', 25, 'M3 7h18v10H3zM7 12h4M15 10v4'], ['Withdraw Kilat', 'Rata-rata 3 menit', 45, 'M12 3v12m0 0l-4-4m4 4l4-4M4 19h16'], ['Aplikasi Android', 'Main lebih ringan &amp; stabil', 100, 'M7 2h10v20H7zM10 18h4']] as $ly): ?>
    <a class="sw-layanan-kotak" <?= $cta() ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $ly[3] ?>"/></svg>
      <span><strong><?= h($ly[0]) ?></strong><small><?= $ly[1] ?></small><em class="sw-progres"><b style="width:<?= (int)$ly[2] ?>%"></b></em></span>
    </a>
<?php endforeach; ?>
  </section>

  <section class="sw-bank">
    <div class="sw-judul"><h2>Bank <span>&amp; E-Wallet</span></h2><span class="sw-garis"></span></div>
    <div class="sw-bank-isi">
<?php foreach ($daftarBank as $bk): ?>
      <a class="sw-bank-item" <?= $cta() ?> title="<?= h($bk[1]) ?>"><img src="<?= $A ?>/img/bank/<?= h($bk[0]) ?>.png" alt="<?= h($bk[1]) ?>" width="133" height="72" loading="lazy"></a>
<?php endforeach; ?>
    </div>
  </section>

  <nav class="sw-tautan" aria-label="Informasi">
<?php foreach (['Tentang Kami', 'Syarat &amp; Ketentuan', 'Kebijakan Privasi', 'Bermain Bertanggung Jawab', 'Pusat Bantuan', 'Hubungi Kami'] as $tt): ?>
    <a <?= $cta() ?>><?= $tt ?></a>
<?php endforeach; ?>
  </nav>

  <section class="sw-menu-situs">
    <div class="sw-judul"><h2>Menu <span>Situs</span></h2><span class="sw-garis"></span></div>
    <ul>
<?php foreach ($menuFooter as $mf): ?>
      <li><a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a></li>
<?php endforeach; ?>
    </ul>
  </section>

  <article class="sw-artikel" id="longtail-content">
    <h1><?= h($page['h1'] ?? '') ?></h1>
    <p class="sw-aktif">&#10003; <strong><?= h(strtoupper($namaSitus)) ?></strong> Situs Aktif &middot; <?= h($tglTeks) ?></p>
    <p class="short-desc"><?php if ($kwDesk !== '' && stripos($deskSingkat, $kwDesk) !== 0): ?><strong><?= h($kwDesk) ?></strong> &mdash; <?php endif; ?><?= h($deskSingkat) ?></p>
    <div class="sw-lipat" id="swLipat">
      <div class="sw-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
      <p class="sw-balik"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
    </div>
  </article>
</div>
</main>

<footer class="sw-footer">
  <div class="sw-wadah">
    <div class="sw-info">
<?php foreach ([['Informasi', ['Daftar', 'Promosi', 'Klub VIP']], ['Produk', ['Slot', 'Live Casino', 'Sportsbook', 'Togel']], ['Bantuan', ['Cara Deposit', 'Cara Withdraw', 'Live Chat']]] as $kol): ?>
      <div>
        <h3><?= h($kol[0]) ?></h3>
        <ul>
<?php foreach ($kol[1] as $it): ?>
          <li><a <?= $cta() ?>><?= h($it) ?></a></li>
<?php endforeach; ?>
        </ul>
      </div>
<?php endforeach; ?>
      <div class="sw-umur"><b>18+</b><span>Bermain secara bertanggung jawab.</span></div>
    </div>
    <p class="sw-hak">&copy; <?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?>. All rights reserved | <?= h($domainName) ?></p>
  </div>
</footer>

<script>(function(){var d=document,l=d.getElementById('swLipat');if(!l||!l.classList)return;var t=window.innerWidth<992?400:500;if(l.scrollHeight<=t+150)return;l.classList.add('tertutup');var k=d.createElement('button');k.type='button';k.className='sw-buka';k.textContent='Baca selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','swLipat');k.onclick=function(){var tutup=l.classList.toggle('tertutup');k.textContent=tutup?'Baca selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&l.scrollIntoView)l.scrollIntoView({block:'start',behavior:'smooth'});};l.parentNode.insertBefore(k,l.nextSibling);})();</script>
</body>
</html>
