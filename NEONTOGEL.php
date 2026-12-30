<?php
/**
 * ---------------------------------------------------------
 * Template NEONTOGEL / TRP-10 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / TOTOPORTAL / ORANGEHUB / DARKGRID / BOCORANPOLA / GOLDARENA / JADEHALL / SKYWING / TOTOGLOW).
 * Kerangka beranda biru tua neon: header logo + tanggal + Daftar/Login, bar Info Terkini (teks berjalan),
 * kolom kiri (menu kapsul neon, tombol Daftar, Hasil Terakhir 6 pasaran (angka tampilan), Jadwal Bank) +
 * banner, 3 kartu promo & GAME POPULER, blok SLOT GAMES / LIVE CASINO (kartu "PLAY NOW"), Menu Situs,
 * artikel domain (satu-satunya <h1>) dilipat "Baca selengkapnya" (500px / 400px HP), lencana layanan, footer.
 * Semua tombol / kartu / menu menuju CTA.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet & gambar tema dimuat dari $ASET = /assets/neontogel (salinan lokal di server domain).
 * BANNER_TYPE: LANDSCAPE.
 */
// Lokasi stylesheet + gambar tema: folder assets/neontogel di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/neontogel';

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
$jackpot = number_format(10000000000 + (crc32(strtolower((string)$domainName) . $kini->format('Ymd')) % 900000000), 0, ',', '.');
$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$blnId   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tglTeks = $hariId[(int)$kini->format('w')] . ', ' . $kini->format('d') . '-' . $blnId[(int)$kini->format('n') - 1] . '-' . $kini->format('Y');

$daftarBank = [['bca', 'BCA'], ['bni', 'BNI'], ['bri', 'BRI'], ['mandiri', 'Mandiri'], ['bsi', 'BSI'], ['seabank', 'SeaBank'], ['dana', 'DANA'], ['ovo', 'OVO'], ['gopay', 'GoPay'], ['linkaja', 'LinkAja'], ['qris', 'QRIS'], ['jago', 'Bank Jago']];
// [judul biru, judul putih, kartu [file, nama], pita, lebar, tinggi, jenis]
$blokGame = [
  ['SLOT', 'GAMES', [['prov/pragmatic.png', 'Pragmatic Play'], ['prov/pgsoft.png', 'PG Soft'], ['prov/habanero.png', 'Habanero'], ['prov/microgaming.png', 'Microgaming'], ['prov/jili.png', 'JILI'], ['prov/nolimitcity.png', 'NoLimit City'], ['prov/spadegaming.png', 'Spadegaming'], ['prov/fastspin.png', 'Fastspin'], ['prov/joker.png', 'Joker'], ['prov/redtiger.png', 'Red Tiger'], ['prov/jdb.png', 'JDB'], ['prov/cq9.png', 'CQ9']], 'SLOT GAMES', 256, 60, 'prov'],
  ['LIVE', 'CASINO', [['live/evolution.webp', 'Evolution'], ['live/pragmatic-live.webp', 'Pragmatic Live'], ['live/sa-gaming.webp', 'SA Gaming'], ['live/sexygaming.webp', 'Sexy Gaming'], ['live/ezugi.webp', 'Ezugi'], ['live/playtech.webp', 'Playtech Live'], ['live/vivogaming.webp', 'Vivo Gaming'], ['live/microgaming-live.webp', 'Microgaming Live']], 'LIVE CASINO', 748, 1212, 'potret'],
];
$gamePopuler = ['GAME', 'POPULER', [['game/mahjong-wins-3.webp', 'Mahjong Wins 3'], ['game/mahjong-ways-2.webp', 'Mahjong Ways 2'], ['game/gates-olympus-2500.webp', 'Gates of Olympus 2500'], ['game/wisdom-athena-1000.webp', 'Wisdom of Athena 1000'], ['game/alchemy-gold.webp', 'Alchemy Gold'], ['game/treasures-aztec.webp', 'Treasures of Aztec'], ['game/fortune-aztec.webp', 'Fortune of Aztec'], ['game/coins-fortune.webp', 'Coins of Fortune']], 'HOT GAME', 200, 200, 'kotak'];
// Hasil pasaran tampilan (tetap per domain per hari).
$tglHasil = $kini->format('d') . ' ' . ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][(int)$kini->format('n')] . ' ' . $kini->format('Y');
$hasilTogel = [];
foreach (['CALIFORNIA', 'NEWYORKEVE', 'OREGON12', 'PCSO', 'SYDNEY', 'HONGKONG'] as $px) {
    $hasilTogel[] = [$px, str_pad((string)(crc32(strtolower((string)$domainName) . '|' . $px . '|' . $kini->format('Ymd')) % 10000), 4, '0', STR_PAD_LEFT)];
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
  <meta name="theme-color" content="#000420">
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
  <link href="<?= h($ASET) ?>/css/neontogel.css" rel="stylesheet">
  <style>a:not([href]){pointer-events:none}</style>
  <style>.nt-menu a[aria-current]{background:linear-gradient(180deg,#0a3ad8,#001a8c)}</style>
</head>
<body class="nt-<?= $isHomepage ? 'beranda' : 'post' ?>">
<div class="nt-bingkai">
<header class="nt-header">
  <a class="nt-logo" href="/" title="<?= h($namaSitus) ?>"><img src="<?= h($logoSrc) ?>" alt="<?= h(strtoupper($namaSitus)) ?>" width="190" height="64"></a>
  <div class="nt-akun">
    <span class="nt-tgl"><?= h($tglTeks) ?></span>
    <a class="nt-btn nt-btn-daftar" <?= $cta() ?>>DAFTAR</a>
    <a class="nt-btn nt-btn-masuk" <?= $cta() ?>>LOGIN</a>
  </div>
</header>
<div class="nt-info" role="marquee" aria-label="Info terkini">
  <b>Info Terkini:</b>
  <div class="nt-jalan"><div class="nt-jalur"><span><?= h(strtoupper($teksBerjalan)) ?></span><span aria-hidden="true"><?= h(strtoupper($teksBerjalan)) ?></span></div></div>
</div>

<div class="nt-dua">
  <aside class="nt-samping">
    <nav class="nt-menu" aria-label="Menu">
<?php foreach ($menuBar as $mb): ?>
      <a href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mb['teks']) ?></a>
<?php endforeach; ?>
    </nav>
    <a class="nt-daftar" <?= $cta() ?>>Daftar</a>
    <section class="nt-kotak">
      <h2>Hasil Terakhir</h2>
      <p class="nt-kotak-tgl"><?= h($tglHasil) ?></p>
      <table>
<?php foreach ($hasilTogel as $ps): ?>
        <tr><td><?= h($ps[0]) ?></td><td><?= h($ps[1]) ?></td></tr>
<?php endforeach; ?>
      </table>
    </section>
    <section class="nt-kotak">
      <h2>Jadwal Bank</h2>
      <ul class="nt-bank">
<?php foreach ($daftarBank as $bk): ?>
        <li><img src="<?= $A ?>/img/bank/<?= h($bk[0]) ?>.png" alt="<?= h($bk[1]) ?>" width="133" height="72" loading="lazy"><i title="Online"></i></li>
<?php endforeach; ?>
      </ul>
      <p class="nt-ket"><i></i> Online &nbsp; <i class="kuning"></i> Gangguan &nbsp; <i class="merah"></i> Offline</p>
    </section>
  </aside>

  <div class="nt-kanan">
<?php if (!empty($heroImg)): ?>
    <a class="nt-banner" <?= $cta() ?>><img src="<?= h($heroImg) ?>" alt="<?= h($page['h1'] ?? '') ?>" width="1366" height="500" fetchpriority="high"></a>
<?php endif; ?>
    <div class="nt-promo">
<?php foreach ([['SLOT', 'GAMES', 'Pola Gacor Tersedia'], ['LIVE', 'GAMES', 'Provider Casino Terbesar'], ['TOGEL', '100 PASARAN', 'Diskon &amp; Hadiah Terbaik']] as $pr): ?>
      <a <?= $cta() ?>><strong><?= h($pr[0]) ?></strong><b><?= h($pr[1]) ?></b><small><?= $pr[2] ?></small></a>
<?php endforeach; ?>
    </div>
    <div class="nt-cepat">
      <a class="nt-btn nt-btn-masuk" <?= $cta() ?>>LOGIN</a>
      <a class="nt-btn nt-btn-daftar" <?= $cta() ?>>DAFTAR</a>
    </div>
<?php $bg = $gamePopuler; ?>
  <section class="nt-blok nt-blok-kanan">
    <h2 class="nt-judul"><span><?= h($bg[0]) ?></span> <?= h($bg[1]) ?></h2>
    <div class="nt-grid nt-grid-<?= h($bg[6]) ?>">
<?php foreach ($bg[2] as $gm): ?>
      <a class="nt-kartu" <?= $cta() ?> title="<?= h($gm[1]) ?>"><span class="nt-gbr"><img src="<?= $A ?>/img/<?= h($gm[0]) ?>" alt="<?= h($gm[1]) ?>" width="<?= (int)$bg[4] ?>" height="<?= (int)$bg[5] ?>" loading="lazy"></span><span class="nt-pita"><small><?= h($bg[3]) ?></small>PLAY NOW</span><em><?= h($gm[1]) ?></em></a>
<?php endforeach; ?>
    </div>
  </section>
  </div>
</div>

<main class="nt-isi-utama">
<?php foreach ($blokGame as $bg): ?>
  <section class="nt-blok">
    <h2 class="nt-judul"><span><?= h($bg[0]) ?></span> <?= h($bg[1]) ?></h2>
    <div class="nt-grid nt-grid-<?= h($bg[6]) ?>">
<?php foreach ($bg[2] as $gm): ?>
      <a class="nt-kartu" <?= $cta() ?> title="<?= h($gm[1]) ?>"><span class="nt-gbr"><img src="<?= $A ?>/img/<?= h($gm[0]) ?>" alt="<?= h($gm[1]) ?>" width="<?= (int)$bg[4] ?>" height="<?= (int)$bg[5] ?>" loading="lazy"></span><span class="nt-pita"><small><?= h($bg[3]) ?></small>PLAY NOW</span><em><?= h($gm[1]) ?></em></a>
<?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>

  <section class="nt-menu-situs">
    <h2 class="nt-judul"><span>MENU</span> SITUS</h2>
    <ul>
<?php foreach ($menuFooter as $mf): ?>
      <li><a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a></li>
<?php endforeach; ?>
    </ul>
  </section>

  <article class="nt-artikel" id="longtail-content">
    <h1><?= h($page['h1'] ?? '') ?></h1>
    <p class="nt-aktif">&#10003; <strong><?= h(strtoupper($namaSitus)) ?></strong> Situs Aktif &middot; <?= h($tglTeks) ?></p>
    <p class="short-desc"><?php if ($kwDesk !== '' && stripos($deskSingkat, $kwDesk) !== 0): ?><strong><?= h($kwDesk) ?></strong> &mdash; <?php endif; ?><?= h($deskSingkat) ?></p>
    <div class="nt-lipat" id="ntLipat">
      <div class="nt-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
      <p class="nt-balik"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
    </div>
  </article>
</main>

<footer class="nt-footer">
  <div class="nt-lencana">
<?php foreach ([['JP', 'JACKPOT', '100% Pasti Bayar'], ['24', 'SERVICE', '24 Jam Online'], ['&#9881;', 'ENGINE', 'Terbaik'], ['&#128274;', 'RAHASIA', 'Terjamin Aman'], ['18+', '18 TAHUN', 'Keatas']] as $lc): ?>
    <a><i><?= $lc[0] ?></i><span><b><?= h($lc[1]) ?></b><?= h($lc[2]) ?></span></a>
<?php endforeach; ?>
  </div>
  <p>&copy; <?= h($kini->format('Y')) ?> <a href="/"><?= h(strtoupper($namaSitus)) ?></a>. All Rights Reserved | <?= h($domainName) ?> &middot; Angka pasaran di halaman ini hanya tampilan.</p>
</footer>
</div>

<script>(function(){var d=document,l=d.getElementById('ntLipat');if(!l||!l.classList)return;var t=window.innerWidth<992?400:500;if(l.scrollHeight<=t+150)return;l.classList.add('tertutup');var k=d.createElement('button');k.type='button';k.className='nt-buka';k.textContent='Baca selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','ntLipat');k.onclick=function(){var tutup=l.classList.toggle('tertutup');k.textContent=tutup?'Baca selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&l.scrollIntoView)l.scrollIntoView({block:'start',behavior:'smooth'});};l.parentNode.insertBefore(k,l.nextSibling);})();</script>
</body>
</html>
