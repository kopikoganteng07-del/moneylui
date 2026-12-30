<?php
/**
 * ---------------------------------------------------------
 * Template LIMEGRID / TRP-18 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / TOTOPORTAL / ORANGEHUB / DARKGRID / BOCORANPOLA / GOLDARENA / JADEHALL / SKYWING / TOTOGLOW / VIOLETPLAY / NEONTOGEL / CYANRESULT / GOLDRUSH / REDLANTERN).
 * Kerangka beranda hitam + hijau neon: header logo + menu kapsul + Masuk/Daftar, teks berjalan + jam, banner,
 * pil Jackpot Play (angka tampilan), baris kartu Slot (gambar game + logo provider), baris logo Meja / Memancing /
 * Game Langsung / Olahraga, Menu Situs, artikel domain (satu-satunya <h1>) dilipat "Baca Selengkapnya" (500px / 400px HP),
 * footer 4 kolom + 3 kotak fitur + Metode Pembayaran.
 * 29 Des 2026: menu bar + kolom footer menuju subpage domain itu (tautan internal). Yang ke CTA hanya Masuk / Daftar,
 * banner, jackpot, kartu game / provider dan bantuan.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet & gambar tema dimuat dari $ASET = /assets/limegrid (salinan lokal di server domain).
 * BANNER_TYPE: LANDSCAPE.
 */
// Lokasi stylesheet + gambar tema: folder assets/limegrid di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/limegrid';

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


// Teks tautan lengkap = keyword situs + keyword halaman.
$teksTautan = function ($item, $slug) use ($namaSitus) {
    $kw = trim((string)($item['keyword'] ?? ''));
    if ($kw === '') { return $namaSitus; }
    if (strcasecmp($kw, $namaSitus) === 0) { return trim($namaSitus . ' ' . judulKata(str_replace('-', ' ', (string)$slug))); }
    return (stripos($kw, $namaSitus) !== false) ? $kw : trim($namaSitus . ' ' . $kw);
};
// Label pendek untuk menu bar: nama situs dibuang dari keyword ("mpo777 slot" -> "Slot").
$labelMenu = function ($item, $slug) use ($namaSitus) {
    $kw = trim((string)($item['keyword'] ?? ''));
    if ($kw === '' || strcasecmp($kw, $namaSitus) === 0) { $kw = str_replace('-', ' ', (string)$slug); }
    $pendek = trim((string)preg_replace('/\s+/', ' ', str_ireplace($namaSitus, ' ', $kw)), " \t-");
    $t = judulKata($pendek !== '' ? $pendek : $kw);
    return preg_replace_callback('/\b(rtp|apk|idn|amp|vip|qris)\b/i', function ($m) { return strtoupper($m[1]); }, $t);
};
// Semua tujuan menu = halaman domain sendiri. Menu bar maksimal 7 subpage, sisanya di baris "Menu situs"
// (maksimal 6) dan kolom footer (maksimal 12), supaya menu tidak memanjang saat subpage bertambah.
$semuaMenu = [];
foreach ($allPosts as $slug => $item) {
    $semuaMenu[] = ['url' => '/' . rawurlencode((string)$slug), 'pendek' => $labelMenu($item, $slug), 'teks' => $teksTautan($item, $slug), 'aktif' => (!$isHomepage && (string)$slug === (string)$id)];
}
$menuBar    = array_slice($semuaMenu, 0, 7);
$menuSitus  = array_slice($semuaMenu, 7, 6);
$kolomHal   = array_chunk(array_slice($semuaMenu, 0, 12), 6);

$zona = new DateTimeZone('Asia/Jakarta');
$kini = new DateTime('now', $zona);
$teksBerjalan = 'Selamat datang di ' . strtoupper($namaSitus) . ' — ' . trim((string)($homepage['meta_description'] ?? ''));
// Angka jackpot tampilan (tetap per domain per hari).
$jackpot = number_format(100000000 + (crc32(strtolower((string)$domainName) . $kini->format('Ymd')) % 900000000), 0, ',', '.');
$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$blnId   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tglTeks = $hariId[(int)$kini->format('w')] . ', ' . $kini->format('d') . '-' . $blnId[(int)$kini->format('n') - 1] . '-' . $kini->format('Y');

// Baris kartu provider per kategori — ke CTA.
// Slot: [gambar game, logo provider, nama provider]
$barisSlot = [['olympus-1000', 'pragmatic.png', 'PRAGMATICPLAY'], ['mahjong-ways-2', 'pgsoft.png', 'PGSOFT'], ['coins-fortune', 'nolimitcity.png', 'NOLIMIT'], ['royale-house', 'fastspin.png', 'FASTSPIN'], ['lucky-twins', 'microgaming.png', 'MICROGAMING'], ['muscle-cat', 'fachai.png', 'FACHAI']];
// Kategori logo: [judul, [[logo, nama], ...]]
$barisLogo = [
    ['Meja', [['sagaming.png', 'SAGAMING'], ['evolution.png', 'EVOLUTION'], ['sexygaming.png', 'SEXYBACCARAT'], ['allbet.png', 'ALLBET'], ['ioncasino.png', 'IONCASINO'], ['playtech.svg', 'PLAYTECH']]],
    ['Memancing', [['jili.png', 'JILI'], ['joker.png', 'JOKER'], ['fachai.png', 'FACHAI'], ['spadegaming.png', 'SPADEGAMING']]],
    ['Game Langsung', [['evolution.png', 'EVOLUTION'], ['sagaming.png', 'SAGAMING'], ['pragmatic.png', 'PRAGMATICPLAYCASINO'], ['sv388.png', 'SV388'], ['ws168.png', 'WS168'], ['habanero.png', 'HABANERO']]],
    ['Olahraga', [['sbobet.png', 'SBO'], ['saba.png', 'SABA']]],
];
$kolomKaki = [['DUKUNGAN', ['24/7 Support', 'Promosi']], ['KOMUNITAS', ['Bergabung sekarang']]];
$kotakFitur = [['TARUHAN SLOT', 'Ribuan pilihan slot terbaik'], ['TARUHAN OLAHRAGA', 'Bet live semua pertandingan'], ['TARUHAN LIVE KASINO', 'Meja langsung siap 24 jam']];
$bayar = ['bca', 'bni', 'bri', 'mandiri', 'qris', 'dana', 'ovo', 'gopay'];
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
  <meta name="theme-color" content="#111111">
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
  <link href="<?= h($ASET) ?>/css/limegrid.css" rel="stylesheet">
  <style>
.lg-fitur .lg-kotak{background:#111;border:1px solid #80db12;border-radius:6px;padding:12px 14px}
.lg-bayar span{background:#fff;border-radius:4px;padding:3px 8px;height:30px;display:flex;align-items:center}
@media (max-width:991px){
  .lg-header{position:static}
  .lg-header-isi{flex-wrap:wrap;height:auto;padding-top:8px;padding-bottom:8px;row-gap:8px}
  .lg-nav{display:flex;order:3;flex:1 0 100%;min-width:0}
  .lg-nav a{padding:8px 12px}
}
  </style>
</head>
<body class="lg-<?= $isHomepage ? 'beranda' : 'post' ?>">
<header class="lg-header">
  <div class="lg-wadah lg-header-isi">
    <a class="lg-logo" href="/" title="<?= h($namaSitus) ?>"><img src="<?= h($logoSrc) ?>" alt="<?= h(strtoupper($namaSitus)) ?>" width="150" height="44"></a>
    <nav class="lg-nav" aria-label="Menu utama">
      <a href="/"<?= $isHomepage ? ' class="aktif" aria-current="page"' : '' ?>>Beranda</a>
<?php foreach ($menuBar as $mb): ?>
      <a href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' class="aktif" aria-current="page"' : '' ?>><?= h($mb['pendek']) ?></a>
<?php endforeach; ?>
    </nav>
    <div class="lg-akun">
      <span class="lg-bahasa">Indonesia</span>
      <a class="lg-masuk" <?= $cta() ?>>Masuk</a>
      <a class="lg-daftar" <?= $cta() ?>>Daftar</a>
    </div>
  </div>
</header>
<div class="lg-ticker">
  <div class="lg-wadah lg-ticker-isi">
    <div class="lg-jalan" role="marquee" aria-label="Pengumuman"><div class="lg-jalur"><span><?= h($teksBerjalan) ?> |</span><span aria-hidden="true"><?= h($teksBerjalan) ?> |</span></div></div>
    <span class="lg-jam"><?= h($kini->format('H:i')) ?> WIB</span>
  </div>
</div>

<main class="lg-wadah lg-utama">
<?php if (!empty($heroImg)): ?>
  <a class="lg-banner" <?= $cta() ?>><img src="<?= h($heroImg) ?>" alt="<?= h($page['h1'] ?? '') ?>" width="1200" height="400" fetchpriority="high"></a>
<?php endif; ?>
  <a class="lg-jackpot" <?= $cta() ?>>
    <span class="lg-jp-kiri"><small>PRAGMATIC PLAY</small><b>JACKPOT PLAY</b></span>
    <span class="lg-jp-kanan"><small>IDR</small><b><?= h($jackpot) ?></b></span>
  </a>

  <section class="lg-baris">
    <div class="lg-judul"><h2>Slot</h2><a <?= $cta() ?>>Lihat lebih lanjut</a></div>
    <div class="lg-kartu-grid">
<?php foreach ($barisSlot as $bs): ?>
      <a class="lg-kartu" <?= $cta() ?> title="<?= h($bs[2]) ?>">
        <span class="lg-kartu-gbr"><img src="<?= $A ?>/img/game/<?= h($bs[0]) ?>.webp" alt="<?= h($bs[2]) ?>" width="200" height="200" loading="lazy"></span>
        <span class="lg-kartu-logo"><img src="<?= $A ?>/img/prov/<?= h($bs[1]) ?>" alt="" width="120" height="40" loading="lazy"></span>
        <span class="lg-kartu-nama"><?= h($bs[2]) ?></span>
      </a>
<?php endforeach; ?>
    </div>
  </section>
<?php foreach ($barisLogo as $bl): ?>
  <section class="lg-baris">
    <div class="lg-judul"><h2><?= h($bl[0]) ?></h2><a <?= $cta() ?>>Lihat lebih lanjut</a></div>
    <div class="lg-logo-grid">
<?php foreach ($bl[1] as $lg): ?>
      <a class="lg-ubin" <?= $cta() ?> title="<?= h($lg[1]) ?>"><span><img src="<?= $A ?>/img/prov/<?= h($lg[0]) ?>" alt="<?= h($lg[1]) ?>" width="150" height="60" loading="lazy"></span><small><?= h($lg[1]) ?></small></a>
<?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>

  <section class="lg-artikel-wadah">
<?php if ($menuSitus): ?>
    <nav class="lg-situs" aria-label="Menu situs">
<?php foreach ($menuSitus as $mf): ?>
      <a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a>
<?php endforeach; ?>
    </nav>
<?php endif; ?>
    <article class="lg-artikel" id="longtail-content">
      <h1><?= h($page['h1'] ?? '') ?></h1>
      <p class="lg-aktif">&#10003; <strong><?= h(strtoupper($namaSitus)) ?></strong> Situs Aktif &middot; <?= h($tglTeks) ?></p>
      <p class="short-desc"><?php if ($kwDesk !== '' && stripos($deskSingkat, $kwDesk) !== 0): ?><strong><?= h($kwDesk) ?></strong> &mdash; <?php endif; ?><?= h($deskSingkat) ?></p>
      <div class="lg-lipat" id="lgLipat">
        <div class="lg-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
        <p class="lg-balik"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
      </div>
    </article>
  </section>
</main>

<footer class="lg-footer">
  <div class="lg-wadah">
    <p class="lg-slogan">Platform hiburan online terpercaya dengan permainan terlengkap dan pelayanan terbaik 24 jam.</p>
    <div class="lg-kolom">
<?php foreach ($kolomHal as $ih => $kh): ?>
      <div><h3><?= $ih === 0 ? 'HALAMAN' : 'HALAMAN LAIN' ?></h3><?php foreach ($kh as $kn): ?><a href="<?= h($kn['url']) ?>"><?= h($kn['teks']) ?></a><?php endforeach; ?></div>
<?php endforeach; ?>
<?php foreach ($kolomKaki as $kk): ?>
      <div><h3><?= h($kk[0]) ?></h3><?php foreach ($kk[1] as $kn): ?><a <?= $cta() ?>><?= h($kn) ?></a><?php endforeach; ?></div>
<?php endforeach; ?>
    </div>
    <div class="lg-fitur">
<?php foreach ($kotakFitur as $kf): ?>
      <div class="lg-kotak"><b><?= h($kf[0]) ?></b><span><?= h($kf[1]) ?></span></div>
<?php endforeach; ?>
    </div>
    <h3 class="lg-bayar-judul">METODE PEMBAYARAN</h3>
    <div class="lg-bayar">
<?php foreach ($bayar as $by): ?>
      <span><img src="<?= $A ?>/img/bank/<?= h($by) ?>.png" alt="<?= h(strtoupper($by)) ?>" width="80" height="26" loading="lazy"></span>
<?php endforeach; ?>
    </div>
    <p class="lg-catatan">* Selama bank maintenance proses deposit/penarikan dapat memakan waktu lebih lama.</p>
    <p class="lg-hak">&copy; <?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?> | <?= h($domainName) ?> | 18+ &middot; Angka jackpot di halaman ini hanya tampilan.</p>
  </div>
</footer>
<nav class="lg-bawah" aria-label="Menu cepat">
  <a href="/">Beranda</a><a <?= $cta() ?>>Promosi</a><a <?= $cta() ?>>Masuk</a><a class="lg-bawah-daftar" <?= $cta() ?>>Daftar</a>
</nav>

<script>(function(){var d=document,l=d.getElementById('lgLipat');if(!l||!l.classList)return;var t=window.innerWidth<992?400:500;if(l.scrollHeight<=t+150)return;l.classList.add('tertutup');var k=d.createElement('button');k.type='button';k.className='lg-buka';k.textContent='Baca Selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','lgLipat');k.onclick=function(){var tutup=l.classList.toggle('tertutup');k.textContent=tutup?'Baca Selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&l.scrollIntoView)l.scrollIntoView({block:'start',behavior:'smooth'});};l.parentNode.insertBefore(k,l.nextSibling);})();</script>
</body>
</html>
