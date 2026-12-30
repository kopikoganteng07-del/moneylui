<?php
/**
 * ---------------------------------------------------------
 * Template TOTOGLOW / TRP-08 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / TOTOPORTAL / ORANGEHUB / DARKGRID / BOCORANPOLA / GOLDARENA / JADEHALL / SKYWING).
 * Kerangka beranda togel hitam-emas: bar atas (Promo/RTP/Buku Mimpi/Hubungi Kami + MASUK/DAFTAR), header logo + 8 ikon kategori emas,
 * banner, pengumuman berjalan, (HP: MASUK/DAFTAR), Progressive Jackpot, Hasil Togel 4 pasaran (angka tampilan, tetap per domain per hari),
 * kartu neon Slot / Live Casino / Sport & Sabung Ayam / Crash Game, Bank 16, tautan informasi, Menu Situs,
 * artikel domain (satu-satunya <h1>) dilipat "Baca selengkapnya" (500px / 400px HP), footer 18+. Semua tombol / kartu / menu menuju CTA.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet & gambar tema dimuat dari $ASET = /assets/totoglow (salinan lokal di server domain).
 * BANNER_TYPE: LANDSCAPE.
 */
// Lokasi stylesheet + gambar tema: folder assets/totoglow di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/totoglow';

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
$jackpot = number_format(3000000000 + (crc32(strtolower((string)$domainName) . $kini->format('Ymd')) % 900000000) + (crc32($kini->format('YmdH')) % 100) / 100, 2, '.', ',');
$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$blnId   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tglTeks = $hariId[(int)$kini->format('w')] . ', ' . $kini->format('d') . '-' . $blnId[(int)$kini->format('n') - 1] . '-' . $kini->format('Y');

// Ikon kategori emas — gambar di $ASET/img/kat, semua ke CTA.
// Kartu neon per kategori: [ikon, judul, [[gambar, nama]], foto?] — semua ke CTA.
$blokProvider = [
  ['slot', 'Slot', [['prov/pragmatic.png', 'Pragmatic Play'], ['prov/pgsoft.png', 'PG Soft'], ['prov/jili.png', 'JILI'], ['prov/spadegaming.png', 'Spadegaming'], ['prov/habanero.png', 'Habanero'], ['prov/joker.png', 'Joker Gaming'], ['prov/microgaming.png', 'Microgaming'], ['prov/nolimitcity.png', 'NoLimit City']], false],
  ['casino', 'Live Casino', [['prov/evolution.png', 'Evolution'], ['prov/sagaming.png', 'SA Gaming'], ['prov/sexygaming.png', 'Sexy Gaming'], ['prov/allbet.png', 'Allbet'], ['prov/ioncasino.png', 'ION Casino'], ['prov/worldmatch.png', 'WM Casino']], false],
  ['sport', 'Sport & Sabung Ayam', [['prov/sbobet.png', 'SBOBET'], ['prov/saba.png', 'SABA Sports'], ['prov/sv388.png', 'SV388'], ['prov/ws168.png', 'WS168']], false],
  ['crash', 'Crash Game', [['game/mines.webp', 'Mines'], ['game/limbo.webp', 'Limbo'], ['game/chicken.webp', 'Chicken'], ['game/high-flyer.webp', 'High Flyer'], ['game/clucking-rush.webp', 'Clucking Rush'], ['game/blackjack.webp', 'Blackjack']], true],
];
$daftarBank = [['bca', 'BCA'], ['bni', 'BNI'], ['bri', 'BRI'], ['mandiri', 'Mandiri'], ['bsi', 'BSI'], ['permata', 'Permata'], ['maybank', 'Maybank'], ['ocbc', 'OCBC'], ['sinarmas', 'Sinarmas'], ['seabank', 'SeaBank'], ['jago', 'Bank Jago'], ['dana', 'DANA'], ['ovo', 'OVO'], ['gopay', 'GoPay'], ['linkaja', 'LinkAja'], ['qris', 'QRIS']];
// Hasil togel tampilan (tetap per domain per hari pasaran). [nama, inisial, kode, tutup, buka, jumlah baris]
$hariPanjang = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$hasilTogel = [];
foreach ([['Sydney Pools', 'SDY', 'sdy', '13:35', '13:55', 3], ['Hongkong Pools', 'HK', 'hk', '22:40', '23:00', 3], ['Singapore Pools', 'SGP', 'sgp', '17:20', '17:45', 1], ['Cambodia', 'KMB', 'kmb', '11:30', '11:50', 1]] as $px) {
    $tglP = clone $kini;
    if ($kini->format('H:i') < $px[4]) { $tglP->modify('-1 day'); }
    $angka = [];
    for ($ib = 0; $ib < $px[5]; $ib++) { $angka[] = str_pad((string)(crc32(strtolower((string)$domainName) . '|' . $px[2] . '|' . $tglP->format('Ymd') . '|' . $ib) % 10000), 4, '0', STR_PAD_LEFT); }
    $hasilTogel[] = ['nama' => $px[0], 'inisial' => $px[1], 'tutup' => $px[3], 'buka' => $px[4], 'hari' => $hariPanjang[(int)$tglP->format('w')], 'tgl' => $tglP->format('d/m/Y'), 'angka' => $angka];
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
  <link href="<?= h($ASET) ?>/css/totoglow.css" rel="stylesheet">
  <style>.tg-kat svg{color:#f0c040;flex:0 0 auto}.tg-kat a[aria-current]{background:rgba(240,192,64,.14);color:#f0c040}@media (max-width:640px){.tg-kat a{align-items:center;min-width:62px}}</style>
</head>
<body class="tg-<?= $isHomepage ? 'beranda' : 'post' ?>">
<div class="tg-atas">
  <div class="tg-wadah tg-atas-isi">
    <nav class="tg-pintas" aria-label="Pintasan">
<?php foreach ([['promo', 'Promo'], ['hubungi', 'Hubungi Kami']] as $ps): ?>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/ui/<?= h($ps[0]) ?>.png" alt="" width="28" height="28"><span><?= h($ps[1]) ?></span></a>
<?php endforeach; ?>
    </nav>
    <span class="tg-tgl"><?= h($tglTeks) ?></span>
    <div class="tg-akun">
      <a class="tg-btn tg-btn-masuk" <?= $cta() ?>>MASUK</a>
      <a class="tg-btn tg-btn-daftar" <?= $cta() ?>>DAFTAR</a>
    </div>
  </div>
</div>
<header class="tg-header">
  <div class="tg-wadah tg-header-isi">
    <a class="tg-logo" href="/" title="<?= h($namaSitus) ?>"><img src="<?= h($logoSrc) ?>" alt="<?= h(strtoupper($namaSitus)) ?>" width="190" height="64"></a>
    <nav class="tg-kat" aria-label="Kategori permainan">
<?php foreach ($menuBar as $mb): ?>
      <a href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' aria-current="page"' : '' ?>><?= $ikonMenu($mb['teks'], 28) ?><span><?= h($mb['teks']) ?></span></a>
<?php endforeach; ?>
    </nav>
  </div>
</header>

<main>
<?php if (!empty($heroImg)): ?>
<a class="tg-banner" <?= $cta() ?>><img src="<?= h($heroImg) ?>" alt="<?= h($page['h1'] ?? '') ?>" width="1366" height="500" fetchpriority="high"></a>
<?php endif; ?>
<div class="tg-pengumuman" role="marquee" aria-label="Pengumuman">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10v4h3l5 4V6L6 10H3zm13.5 2c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z"/></svg>
  <div class="tg-jalan"><div class="tg-jalur"><span><?= h($teksBerjalan) ?></span><span aria-hidden="true"><?= h($teksBerjalan) ?></span></div></div>
</div>
<div class="tg-cepat">
  <a class="tg-btn tg-btn-masuk" <?= $cta() ?>>MASUK</a>
  <a class="tg-btn tg-btn-daftar" <?= $cta() ?>>DAFTAR</a>
</div>

<div class="tg-wadah tg-panel">
  <section class="tg-jackpot" aria-label="Jackpot">
    <p class="tg-jackpot-label">PROGRESSIVE JACKPOT</p>
    <p class="tg-jackpot-angka"><small>IDR</small> <?= h($jackpot) ?></p>
  </section>

  <section class="tg-blok">
    <div class="tg-judul"><img src="<?= $A ?>/img/kat/togel.png" alt="" width="56" height="56"><h2>Hasil Togel</h2><a class="tg-pil" <?= $cta() ?>>Lebih Banyak Pasaran</a></div>
    <div class="tg-pasaran">
<?php foreach ($hasilTogel as $ps): ?>
      <a class="tg-pasar" <?= $cta() ?>>
        <span class="tg-pasar-kepala"><i><?= h($ps['inisial']) ?></i><strong><?= h($ps['nama']) ?></strong><small>( Setiap Hari )</small></span>
        <span class="tg-pasar-isi">
          <span class="tg-pasar-tgl"><?= h($ps['hari']) ?><br><?= h($ps['tgl']) ?></span>
          <span class="tg-pasar-angka">
<?php foreach ($ps['angka'] as $an): ?>
            <span class="tg-baris"><?php foreach (str_split($an) as $dg): ?><b><?= h($dg) ?></b><?php endforeach; ?></span>
<?php endforeach; ?>
          </span>
        </span>
        <span class="tg-pasar-kaki">Tutup: <?= h($ps['tutup']) ?> | Buka: <?= h($ps['buka']) ?></span>
      </a>
<?php endforeach; ?>
    </div>
  </section>

<?php foreach ($blokProvider as $bp): ?>
  <section class="tg-blok">
    <div class="tg-judul"><img src="<?= $A ?>/img/kat/<?= h($bp[0]) ?>.png" alt="" width="56" height="56"><h2><?= h($bp[1]) ?></h2><a class="tg-pil" <?= $cta() ?>>Lebih Banyak Game</a></div>
    <div class="tg-kartu-baris">
<?php foreach ($bp[2] as $i => $kv): ?>
      <a class="tg-kartu tg-neon-<?= $i % 4 ?><?= $bp[3] ? ' tg-kartu-foto' : '' ?>" <?= $cta() ?> title="<?= h($kv[1]) ?>">
        <span class="tg-kartu-img"><img src="<?= $A ?>/img/<?= h($kv[0]) ?>" alt="<?= h($kv[1]) ?>" width="<?= $bp[3] ? 214 : 256 ?>" height="<?= $bp[3] ? 145 : 60 ?>" loading="lazy"></span>
        <span class="tg-kartu-kaki">MAINKAN SEKARANG</span>
      </a>
<?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>
</div>

<div class="tg-wadah">
  <section class="tg-bank">
    <p class="tg-bank-judul">Bekerja sama dengan BANK :</p>
    <div class="tg-bank-isi">
<?php foreach ($daftarBank as $bk): ?>
      <a class="tg-bank-item" <?= $cta() ?> title="<?= h($bk[1]) ?>"><img src="<?= $A ?>/img/bank/<?= h($bk[0]) ?>.png" alt="<?= h($bk[1]) ?>" width="133" height="72" loading="lazy"></a>
<?php endforeach; ?>
    </div>
  </section>

  <nav class="tg-tautan" aria-label="Informasi">
<?php foreach (['Tentang Kami', 'Syarat &amp; Ketentuan', 'Kebijakan Privasi', 'Bermain Bertanggung Jawab', 'Pusat Bantuan', 'Hubungi Kami'] as $tt): ?>
    <a <?= $cta() ?>><?= $tt ?></a>
<?php endforeach; ?>
  </nav>

  <section class="tg-menu-situs">
    <h2>Menu Situs</h2>
    <ul>
<?php foreach ($menuFooter as $mf): ?>
      <li><a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a></li>
<?php endforeach; ?>
    </ul>
  </section>

  <article class="tg-artikel" id="longtail-content">
    <h1><?= h($page['h1'] ?? '') ?></h1>
    <p class="tg-aktif">&#10003; <strong><?= h(strtoupper($namaSitus)) ?></strong> Situs Aktif &middot; <?= h($tglTeks) ?></p>
    <p class="short-desc"><?php if ($kwDesk !== '' && stripos($deskSingkat, $kwDesk) !== 0): ?><strong><?= h($kwDesk) ?></strong> &mdash; <?php endif; ?><?= h($deskSingkat) ?></p>
    <div class="tg-lipat" id="tgLipat">
      <div class="tg-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
      <p class="tg-balik"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
    </div>
  </article>
</div>
</main>

<footer class="tg-footer">
  <div class="tg-wadah">
    <p class="tg-umur"><b>18+</b> Bermain secara bertanggung jawab. Hasil togel di halaman ini hanya tampilan; cek hasil resmi di halaman permainan.</p>
    <p class="tg-hak">&copy; <?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?>. All rights reserved | <?= h($domainName) ?></p>
  </div>
</footer>

<script>(function(){var d=document,l=d.getElementById('tgLipat');if(!l||!l.classList)return;var t=window.innerWidth<992?400:500;if(l.scrollHeight<=t+150)return;l.classList.add('tertutup');var k=d.createElement('button');k.type='button';k.className='tg-buka';k.textContent='Baca selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','tgLipat');k.onclick=function(){var tutup=l.classList.toggle('tertutup');k.textContent=tutup?'Baca selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&l.scrollIntoView)l.scrollIntoView({block:'start',behavior:'smooth'});};l.parentNode.insertBefore(k,l.nextSibling);})();</script>
</body>
</html>
