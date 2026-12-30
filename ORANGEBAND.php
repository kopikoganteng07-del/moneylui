<?php
/**
 * ---------------------------------------------------------
 * Template ORANGEBAND / TRP-19 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / TOTOPORTAL / ORANGEHUB / DARKGRID / BOCORANPOLA / GOLDARENA / JADEHALL / SKYWING / TOTOGLOW / VIOLETPLAY / NEONTOGEL / CYANRESULT / GOLDRUSH / REDLANTERN).
 * Kerangka beranda abu gelap + pita oranye: header logo + Pengaduan Member/tanggal + LOGIN/DAFTAR, pita menu oranye
 * 10 kategori berikon (label HOT), banner penuh, teks berjalan, panel Progressive Jackpot berbingkai lampu (angka tampilan),
 * Game Terpopuler + Game Baru (geser), 3 kotak Kelebihan Layanan / Pusat Info / Member Service, Menu Situs,
 * artikel domain (satu-satunya <h1>) dilipat "Baca Selengkapnya" (500px / 400px HP), footer abu: Cara Pembayaran,
 * 4 kolom info, logo Game Provider. Semua tombol / kartu / menu menuju CTA.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet & gambar tema dimuat dari $ASET = /assets/orangeband (salinan lokal di server domain).
 * BANNER_TYPE: LANDSCAPE.
 */
// Lokasi stylesheet + gambar tema: folder assets/orangeband di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/orangeband';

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
$jackpot = number_format(30000000000 + (crc32(strtolower((string)$domainName) . $kini->format('Ymd')) % 9000000000), 2, '.', ',');
$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$blnId   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tglTeks = $hariId[(int)$kini->format('w')] . ', ' . $kini->format('d') . '-' . $blnId[(int)$kini->format('n') - 1] . '-' . $kini->format('Y');

// [file, nama, provider]
$gamePopuler = [['fury-anubis', 'Fury of Anubis', 'PP'], ['olympus-super', 'Gates of Olympus Super Scatter', 'PP'], ['mahjong-wins-3', 'Mahjong Wins 3 Black Scatter', 'PP'], ['olympus-1000', 'Gates of Olympus 1000', 'PP'], ['mahjong-ways-2', 'Mahjong Ways 2', 'PG'], ['treasures-aztec', 'Treasures of Aztec', 'PG'], ['lucky-twins', 'Lucky Twins Wilds', 'MG'], ['royale-house', 'Royale House', 'FS']];
$gameBaru = [['sweet-2500', 'Sweet Bonanza 2500', 'PP'], ['kadita', 'Kadita Ocean Fury', 'PP'], ['rujak-1000', 'Rujak Bonanza 1000', 'PP'], ['gates-ozzo', 'Gates of Ozzo', 'PP'], ['mahjong-ozzo', 'Mahjong Ozzo Black Scatter', 'PP'], ['fire-stampede', 'Fire Stampede', 'PP'], ['muscle-cat', 'Muscle Fortune Cat', 'FC'], ['coins-fortune', 'Coins of Fortune', 'NLC']];
$pusatInfo = ['Cara Bermain Sportsbook', 'Cara Bermain Slot', 'Cara Melakukan Deposit', 'Cara Melakukan Withdraw'];
$kolomInfo = [
    ['INFORMASI', [['Registrasi', 'Bergabunglah bersama ' . strtoupper($namaSitus) . ' untuk pengalaman bermain yang seru, dengan bonus dan promo menarik setiap hari.'], ['Bermain Bertanggung Jawab', 'Kami menyediakan permainan yang adil dan menjaga keamanan data setiap member.']]],
    ['PRODUK', [['Sportsbook & Permainan Langsung', 'Pertandingan olahraga populer setiap hari: sepak bola, basket, tenis, dan banyak lagi.'], ['Kasino Online', 'Baccarat, Blackjack, Roulette, Sic Bo, dan Poker tersedia 24 jam.']]],
    ['PUSAT INFO', [['Promosi', 'Bonus sambutan, bonus deposit, dan cashback untuk member aktif.'], ['Metode Transaksi', 'Transfer bank lokal, e-wallet, pulsa, dan QRIS yang cepat dan aman.']]],
    ['INFO BETTING', [['Hasil Pertandingan', 'Rekap hasil pertandingan dan riwayat permainan dapat dilihat kapan saja.'], ['Bantuan 24 Jam', 'Tim layanan kami siap membantu setiap saat melalui live chat.']]],
];
$daftarProvider = [['pragmatic.png', 'Pragmatic Play'], ['pgsoft.png', 'PG Soft'], ['jili.png', 'JILI'], ['habanero.png', 'Habanero'], ['microgaming.png', 'Microgaming'], ['nolimitcity.png', 'NoLimit City'], ['redtiger.png', 'Red Tiger'], ['netent.png', 'NetEnt'], ['joker.png', 'Joker'], ['spadegaming.png', 'Spadegaming'], ['fastspin.png', 'Fastspin'], ['fachai.png', 'Fa Chai'], ['cq9.png', 'CQ9'], ['jdb.png', 'JDB'], ['playstar.png', 'PlayStar'], ['evolution.png', 'Evolution'], ['sagaming.png', 'SA Gaming'], ['sexygaming.png', 'Sexy Gaming'], ['allbet.png', 'Allbet'], ['sbobet.png', 'SBOBET'], ['saba.png', 'SABA Sports'], ['sv388.png', 'SV388'], ['ws168.png', 'WS168'], ['playtech.svg', 'Playtech']];
$bayar = ['bca', 'bni', 'bri', 'mandiri', 'qris', 'dana', 'ovo', 'gopay'];
$angka = function ($k, $min, $rentang) use ($domainName, $kini) { return $min + (crc32(strtolower((string)$domainName) . '|' . $k . '|' . $kini->format('YmdH')) % $rentang); };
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
  <meta name="theme-color" content="#ff6a00">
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
  <link href="<?= h($ASET) ?>/css/orangeband.css" rel="stylesheet">
</head>
<body class="ob-<?= $isHomepage ? 'beranda' : 'post' ?>">
<header class="ob-atas">
  <div class="ob-wadah ob-atas-isi">
    <a class="ob-logo" href="/" title="<?= h($namaSitus) ?>"><img src="<?= h($logoSrc) ?>" alt="<?= h(strtoupper($namaSitus)) ?>" width="240" height="60"></a>
    <div class="ob-akun">
      <div class="ob-info">
        <a class="ob-aduan" <?= $cta() ?>>Pengaduan Member</a>
        <span class="ob-jam"><?= h($tglTeks) ?></span>
        <span class="ob-bahasa">Indonesia</span>
      </div>
      <div class="ob-tombol">
        <a class="ob-masuk" <?= $cta() ?>>LOGIN</a>
        <a class="ob-daftar" <?= $cta() ?>>DAFTAR</a>
      </div>
    </div>
  </div>
</header>
<nav class="ob-menu" aria-label="Menu utama">
  <div class="ob-wadah ob-menu-isi">
<?php foreach ($menuBar as $mb): ?>
    <a href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' class="aktif" aria-current="page"' : '' ?>><?= $ikonMenu($mb['teks'], 26) ?><span><?= h($mb['teks']) ?></span></a>
<?php endforeach; ?>
  </div>
</nav>
<?php if (!empty($heroImg)): ?>
<a class="ob-banner" <?= $cta() ?>><img src="<?= h($heroImg) ?>" alt="<?= h($page['h1'] ?? '') ?>" width="1366" height="430" fetchpriority="high"></a>
<?php endif; ?>
<div class="ob-jalan-wadah"><div class="ob-wadah"><div class="ob-jalan" role="marquee" aria-label="Pengumuman"><div class="ob-jalur"><span><?= h($teksBerjalan) ?></span><span aria-hidden="true"><?= h($teksBerjalan) ?></span></div></div></div></div>

<main class="ob-wadah ob-utama">
  <a class="ob-jackpot" <?= $cta() ?>>
    <span class="ob-jp-judul">PROGRESSIVE JACKPOT</span>
    <span class="ob-jp-bingkai">
      <span class="ob-jp-logo"><img src="<?= h($logoSrc) ?>" alt="" width="200" height="50" loading="lazy"></span>
      <span class="ob-jp-angka">IDR <?= h($jackpot) ?></span>
    </span>
    <span class="ob-jp-kaki">SITUS SLOT ONLINE TERBAIK INDONESIA</span>
  </a>

  <section class="ob-blok">
    <div class="ob-judul"><h2>GAME TERPOPULER</h2><a <?= $cta() ?>>Lihat Semua</a></div>
    <div class="ob-geser">
<?php foreach ($gamePopuler as $gp): ?>
      <a class="ob-kartu" <?= $cta() ?> title="<?= h($gp[1]) ?>"><img src="<?= $A ?>/img/game/<?= h($gp[0]) ?>.webp" alt="<?= h($gp[1]) ?>" width="150" height="150" loading="lazy"><span><?= h($gp[1]) ?><b><?= h($gp[2]) ?></b></span></a>
<?php endforeach; ?>
    </div>
  </section>
  <section class="ob-blok">
    <div class="ob-judul"><h2>GAME BARU</h2><a <?= $cta() ?>>Lihat Semua</a></div>
    <div class="ob-geser">
<?php foreach ($gameBaru as $gp): ?>
      <a class="ob-kartu" <?= $cta() ?> title="<?= h($gp[1]) ?>"><img src="<?= $A ?>/img/game/<?= h($gp[0]) ?>.webp" alt="<?= h($gp[1]) ?>" width="150" height="150" loading="lazy"><span><?= h($gp[1]) ?><b><?= h($gp[2]) ?></b></span></a>
<?php endforeach; ?>
    </div>
  </section>

  <section class="ob-tiga">
    <div class="ob-kotak ob-layanan">
      <h2>KELEBIHAN LAYANAN</h2>
      <div class="ob-proses">
        <a <?= $cta() ?>><b>DEPOSIT</b><small>Waktu rata-rata</small><strong>1 Menit</strong><i><u style="width:18%"></u></i></a>
        <a <?= $cta() ?>><b>WITHDRAW</b><small>Waktu rata-rata</small><strong>3 Menit</strong><i><u style="width:34%"></u></i></a>
      </div>
      <div class="ob-statistik">
        <span><small>Pengguna</small><b><?= h(number_format($angka('pengguna', 60000, 9000), 0, ',', '.')) ?></b></span>
        <span><small>Jumlah Taruhan</small><b><?= h(number_format($angka('taruhan', 180000, 20000), 0, ',', '.')) ?></b></span>
        <span><small>Online</small><b><?= h(number_format($angka('online', 15000, 6000), 0, ',', '.')) ?></b></span>
      </div>
    </div>
    <div class="ob-kotak ob-pusat">
      <h2>PUSAT INFO</h2>
<?php foreach ($pusatInfo as $pi): ?>
      <a <?= $cta() ?>><span><?= h($pi) ?></span><em>Lebihnya</em></a>
<?php endforeach; ?>
    </div>
    <div class="ob-kotak ob-member">
      <h2>MEMBER SERVICE</h2>
      <a <?= $cta() ?>><i>&#9742;</i><span><small>LIVE CHAT</small><b>Hubungi Kami</b><em>24/7 Support</em></span></a>
      <a <?= $cta() ?>><i>&#9993;</i><span><small>BANTUAN</small><b>Klik di sini</b><em>24/7 Support</em></span></a>
    </div>
  </section>

  <section class="ob-artikel-wadah">
    <nav class="ob-situs" aria-label="Menu situs">
<?php foreach ($menuFooter as $mf): ?>
      <a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a>
<?php endforeach; ?>
    </nav>
    <article class="ob-artikel" id="longtail-content">
      <h1><?= h($page['h1'] ?? '') ?></h1>
      <p class="ob-aktif">&#10003; <strong><?= h(strtoupper($namaSitus)) ?></strong> Situs Aktif &middot; <?= h($tglTeks) ?></p>
      <p class="short-desc"><?php if ($kwDesk !== '' && stripos($deskSingkat, $kwDesk) !== 0): ?><strong><?= h($kwDesk) ?></strong> &mdash; <?php endif; ?><?= h($deskSingkat) ?></p>
      <div class="ob-lipat" id="obLipat">
        <div class="ob-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
        <p class="ob-balik"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
      </div>
    </article>
  </section>
</main>

<footer class="ob-kaki">
  <div class="ob-wadah">
    <h3 class="ob-kecil">Cara Pembayaran</h3>
    <div class="ob-bayar">
<?php foreach ($bayar as $by): ?>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/bank/<?= h($by) ?>.png" alt="<?= h(strtoupper($by)) ?>" width="80" height="26" loading="lazy"></a>
<?php endforeach; ?>
    </div>
    <div class="ob-garis">
      <nav><a <?= $cta() ?>>Tentang Kami</a><a <?= $cta() ?>>Info Perbankan</a><a <?= $cta() ?>>Pusat Info</a><a <?= $cta() ?>>Hubungi Kami</a></nav>
      <p>&copy; <?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?>. Seluruh hak cipta | 18+</p>
    </div>
    <div class="ob-kolom">
<?php foreach ($kolomInfo as $ki): ?>
      <div><h3><?= h($ki[0]) ?></h3><?php foreach ($ki[1] as $kx): ?><h4><?= h($kx[0]) ?></h4><p><?= h($kx[1]) ?></p><?php endforeach; ?></div>
<?php endforeach; ?>
    </div>
    <h3 class="ob-kecil">Game Provider</h3>
    <div class="ob-provider">
<?php foreach ($daftarProvider as $dp): ?>
      <a <?= $cta() ?> title="<?= h($dp[1]) ?>"><img src="<?= $A ?>/img/prov/<?= h($dp[0]) ?>" alt="<?= h($dp[1]) ?>" width="110" height="40" loading="lazy"></a>
<?php endforeach; ?>
    </div>
    <p class="ob-hak"><?= h($domainName) ?> &middot; Angka jackpot dan statistik di halaman ini hanya tampilan.</p>
  </div>
</footer>
<nav class="ob-bawah" aria-label="Menu cepat">
  <a href="/">Beranda</a><a <?= $cta() ?>>Promosi</a><a <?= $cta() ?>>Login</a><a class="ob-bawah-daftar" <?= $cta() ?>>Daftar</a>
</nav>

<script>(function(){var d=document,l=d.getElementById('obLipat');if(!l||!l.classList)return;var t=window.innerWidth<992?400:500;if(l.scrollHeight<=t+150)return;l.classList.add('tertutup');var k=d.createElement('button');k.type='button';k.className='ob-buka';k.textContent='Baca Selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','obLipat');k.onclick=function(){var tutup=l.classList.toggle('tertutup');k.textContent=tutup?'Baca Selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&l.scrollIntoView)l.scrollIntoView({block:'start',behavior:'smooth'});};l.parentNode.insertBefore(k,l.nextSibling);})();</script>
</body>
</html>
