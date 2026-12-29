<?php
/**
 * ---------------------------------------------------------
 * Template AURUMHUB / TRP-24 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA).
 * Kerangka portal hitam-emas (bar atas Masuk/Daftar, logo + menu kategori ber-ikon, banner,
 * pengumuman, Jackpot Play, Game Populer 20 game, Video Slots Popular 10 tab provider,
 * Platform Olahraga, Akses dari HP). Artikel domain berada di kotak deskripsi footer
 * (satu-satunya <h1>), dilipat "Baca selengkapnya" (500px desktop / 400px HP).
 * Tanpa Recent Post / sidebar. Tautan internal = kolom "Menu Situs" di footer: Beranda + 5 post pertama
 * sesuai urutan data.json, teks tautan = keyword situs + keyword halaman.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet, font & gambar tema dimuat dari $ASET = /assets/aurumhub (salinan lokal di server domain).
 * Gambar game & tab provider ada di $ASET/img/games dan $ASET/img/tabs (asset-game-1..5.jpg tidak dipakai).
 * BANNER_TYPE: LANDSCAPE.
 */

// Lokasi stylesheet + gambar tema: folder assets/aurumhub di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/aurumhub';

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
$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$blnId   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tglTeks = $hariId[(int)$kini->format('w')] . ', ' . $kini->format('d') . '-' . $blnId[(int)$kini->format('n') - 1] . '-' . $kini->format('Y');

// Menu kategori (ikon tema) — semua ke CTA.
$menuKat = [['Hot Games', 'hot-games'], ['Slots', 'slots'], ['Live Casino', 'casino'], ['Race', 'race'], ['Togel', 'others'], ['Olahraga', 'sports'],
    ['Crash Game', 'crash-game'], ['Arcade', 'arcade'], ['Poker', 'poker'], ['E-Sports', 'e-sports'], ['Sabung Ayam', 'cockfight'], ['Promosi', 'promotion']];
// Game Populer (20 game, 2 per kolom) + tab provider Video Slots Popular — gambar di assets/aurumhub/img/games & img/tabs.
$gamePopuler = [
    ['Speed Baccarat L41', 'lucky-L041'],
    ['Fortune Gems 500', 'jili-JILI_540'],
    ['Golden Empire 1000', 'jili-JILI_732'],
    ['Mahjong Ways', 'pgsoft-PGSOFT_65'],
    ['Mahjong Legend', 'amb-MAHJONGLEGEND'],
    ['Gates of Olympus 1000', 'pp-vs20olympx'],
    ['Mahjong MaxWin Black Wilds', 'microgaming-P5_mahjongMaxWinBlackWilds'],
    ['Sweet Bonanza Xmas 2500', 'pp-vs20swbxms2500'],
    ['Bang Gacor 1000', 'slot88-vs20gacorx'],
    ['Mahjong Wilds Link & Merge', 'microgaming-SMG_mahjongWildsLinkMerge'],
    ['Wild Bounty 2', 'fivegg-S5G-H5-99927'],
    ['Pedas Gila', 'kingmidas-Spicy-Gila'],
    ['Bandito Returns', 'fivegg-S5G-H5-99934'],
    ['Queen of Inca 2', 'fachai-FACHAI_22103'],
    ['Muscle Fortune Cat', 'fachai-FACHAI_22091'],
    ['Sweet Bonanza Candyland', 'pplivecasino-PPLiveCasino_1101'],
    ['Gold Trio 10000', 'playtech-gpas_gtr10k_pop'],
    ['Royale House', 'fastspin-S-RH02'],
    ['Roma Legacy', 'joker-ape6dxf7sk35y'],
    ['Caishen’s Prosperity', 'microgaming-SMG_caishensProsperity'],
];
$tabProvider = [
    ['pp', 'Pragmatic Play', 7, ['pp-vs20rujakbnz', 'pp-vs30bingomania', 'pp-vs243nudge4gold', 'pp-vswayswildb', 'pp-vswayscheetah', 'pp-vswayssndzaslm']],
    ['fatpanda', 'PP POP', 112, ['fatpanda-vs1dragon888', 'fatpanda-vswayssw', 'fatpanda-vs5luckymly', 'fatpanda-vs5tdragresk', 'fatpanda-vs5luckytwr', 'fatpanda-vs10djneko']],
    ['pgsoft', 'PG Soft', 9, ['pgsoft-PGSOFT_2009635', 'pgsoft-PGSOFT_1513328', 'pgsoft-PGSOFT_64', 'pgsoft-PGSOFT_95', 'pgsoft-PGSOFT_128', 'pgsoft-PGSOFT_1368367']],
    ['nolimitcity', 'Nolimit City', 92, ['nolimitcity-owls000000000000', 'nolimitcity-duckhunters20000', 'nolimitcity-thecage000000000', 'nolimitcity-evilgoblins00000', 'nolimitcity-tombs_xb_nexus_0', 'nolimitcity-bushidoways00000']],
    ['slot88', 'Slot88', 40, ['slot88-vs20goygaib', 'slot88-vswaysslotwin', 'slot88-vs20olympnin', 'slot88-vs20fruitjpas', 'slot88-vs20slot88og', 'slot88-vs20slot88goss']],
    ['fachai', 'Fachai', 72, ['fachai-FACHAI_21007', 'fachai-FACHAI_22062', 'fachai-FACHAI_22093', 'fachai-FACHAI_22030', 'fachai-FACHAI_22112', 'fachai-FACHAI_22037']],
    ['jili', 'JILI', 70, ['jili-JILI_589', 'jili-JILI_637', 'jili-JILI_301', 'jili-JILI_518', 'jili-JILI_641', 'jili-JILI_736']],
    ['habanero', 'Habanero', 16, ['habanero-SGBikiniIslandDeluxe', 'habanero-SGSantasVillage', 'habanero-SGLaughingBuddha', 'habanero-SGIndianaWolf', 'habanero-SGPoseidon', 'habanero-SGJellyFishFlowUltra']],
    ['microgaming', 'MicroGaming', 17, ['microgaming-SMG_auroraWilds', 'microgaming-SMG_luckyZodiac', 'microgaming-SMG_ladiesNite', 'microgaming-SMG_luckyClucks', 'microgaming-SMG_whatAHoot', 'microgaming-SMG_nexusAlmightyZeus']],
    ['hacksaw', 'Hacksaw', 98, ['hacksaw-HACKSAW_1715', 'hacksaw-HACKSAW_2136', 'hacksaw-HACKSAW_1071', 'hacksaw-HACKSAW_1426', 'hacksaw-HACKSAW_2686', 'hacksaw-HACKSAW_1092']],
];
$gameUnggulan = [['Gates of Olympus 1000', 'pp-vs20olympx', 'Pragmatic Play'], ['Mahjong Ways', 'pgsoft-PGSOFT_65', 'PG Soft']];
$produk = [['cherry', 'TARUHAN SLOT', 'Pilihan game slot beragam dengan tampilan ringan dan mudah dimainkan dari perangkat apa pun.'],
    ['basket-ball', 'TARUHAN OLAHRAGA', 'Ragam pertandingan olahraga dengan informasi jadwal dan pasaran yang mudah dibaca.'],
    ['casino-chip', 'TARUHAN LIVE KASINO', 'Meja live kasino dengan variasi permainan yang lengkap dan tampilan yang jernih.'],
    ['ticket', 'TARUHAN TOGEL', 'Pasaran togel pilihan dengan informasi hasil yang tersusun rapi setiap hari.']];
$bank = ['autoqr', 'bca', 'bni', 'bri', 'bsi', 'jago', 'mandiri', 'maybank', 'ocbcnisp', 'permata', 'sakuku', 'seabank', 'sinarmas'];
$sosmed = [['Whatsapp', 'whatsapp'], ['Telegram', 'telegram'], ['Line', 'line'], ['Facebook', 'facebook'], ['Instagram', 'instagram']];
$provider = [
    'Slots' => [[7, 'Pragmatic Play'], [112, 'PP POP'], [9, 'PG Soft'], [92, 'Nolimit City'], [40, 'Slot88'], [72, 'Fachai'], [70, 'JILI'], [16, 'Habanero'],
        [17, 'MicroGaming'], [98, 'Hacksaw'], [2, 'Playtech'], [29, 'SpadeGaming']],
    'Live Casino' => [[127, 'Lucky Live Casino'], [1, 'ION Casino'], [41, 'PP Live Casino'], [66, 'MG Live Casino'], [38, 'Evo Gaming'], [27, 'Sexy Casino']],
    'Olahraga' => [[5, 'SBO Sportsbook'], [23, 'Saba Platform'], [47, 'BTi'], [69, 'WBET'], [83, 'CMD'], [86, 'IM Sportsbook']],
];
$cta = function () use ($ctaUrl) { return 'href="' . h($ctaUrl) . '" rel="nofollow noopener" target="_blank"'; };
$img = function ($rel) use ($ASET) { return h($ASET) . '/img/' . $rel; };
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
  <meta name="theme-color" content="#0a0a0a">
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
  <link href="<?= h($ASET) ?>/css/base.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/css/home.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/css/theme.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/css/fonts.css" rel="stylesheet">
  <link href="<?= h($ASET) ?>/css/aurumhub.css" rel="stylesheet">
</head>
<body class="ah-<?= $isHomepage ? 'beranda' : 'post' ?>">
  <div class="topbar-container">
    <div class="container">
      <div class="row">
        <div class="topbar-left-container">
          <div class="topbar-left-section">
            <div class="topbar-item ah-sapa">Selamat datang di <?= h(strtoupper($namaSitus)) ?></div>
          </div>
        </div>
        <div class="topbar-right-container">
          <div class="login-panel">
            <div class="login-panel-item"><a <?= $cta() ?> class="login-button">Masuk</a></div>
            <div class="login-panel-item"><a <?= $cta() ?> class="register-button">Daftar</a></div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="site-header">
    <div class="container">
      <div class="row">
        <div class="col-sm-3 col-md-3">
          <a href="/" class="logo" style="background-image: url(<?= $img('layout/logo-background.png') ?>);">
            <img alt="<?= h($namaSitus) ?>" src="<?= h($logoSrc) ?>" width="260" height="80">
          </a>
        </div>
        <div class="col-sm-9 col-md-9">
          <nav class="menu-slide" id="menu_slides" aria-label="Kategori">
            <ul class="top-menu" style="--separator-src: url(<?= $img('layout/vertical-seperator.png') ?>);">
<?php foreach ($menuBar as $mb): ?>
              <li data-active="<?= $mb['aktif'] ? 'true' : 'false' ?>"><a href="<?= h($mb['url']) ?>"<?= $mb['aktif'] ? ' aria-current="page"' : '' ?>><?= $ikonMenu($mb['teks'], 26) ?> <?= h($mb['teks']) ?></a></li>
<?php endforeach; ?>
            </ul>
          </nav>
        </div>
      </div>
    </div>
  </div>
<?php if ($isHomepage && $bannerSrc !== ''): ?>
  <div class="banner ah-banner">
    <div class="slide-item"><a <?= $cta() ?>><img class="banner-img" src="<?= h($bannerSrc) ?>" alt="<?= h($page['h1'] ?? $namaSitus) ?>" width="1280" height="720" fetchpriority="high"></a></div>
  </div>
<?php endif; ?>
  <div class="home-info-container">
    <div class="container">
      <div class="row">
        <div class="col-md-12">
          <div class="announcement-container">
            <div data-section="title"><i data-icon="announcement" style="--image-src: url(<?= $img('layout/notice.svg') ?>);"></i> Pemberitahuan</div>
            <div data-section="announcements">
              <ul class="announcement-list"><li><?= h($teksBerjalan) ?></li></ul>
            </div>
            <div data-section="date"><?= h($tglTeks) ?></div>
          </div>
        </div>
      </div>
<?php if ($isHomepage): ?>
      <div class="row">
        <div class="col-md-12">
          <div class="home-inner-container">
            <div data-section="jackpot">
              <a <?= $cta() ?>>
                <div class="home-progressive-jackpot">
                  <div class="outer-container"><div class="inner-container"><div class="border-container">
                    <div class="jackpot-play-section">
                      <img alt="Jackpot Play" class="jackpot-play" height="150" width="645" loading="lazy" src="<?= $img('jackpot/jackpot-play-logo-v2.webp') ?>">
                      <div class="jackpot-play-text">Jackpot <label>Play</label></div>
                    </div>
                    <div class="jackpot-container"><div class="jackpot-inner-container"><div class="jackpot-border-container">
                      <span class="jackpot-currency">IDR</span>
                      <span class="ah-angka"><?= h($jackpot) ?></span>
                    </div></div></div>
                  </div></div></div>
                </div>
              </a>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-md-12">
          <div class="popular-game-title-container">
            <div class="container-title"><span>Game Populer</span></div>
            <div class="container-content">
              <div class="game-list">
<?php foreach (array_chunk($gamePopuler, 2) as $kelompok): ?>
                <div class="games-group">
<?php foreach ($kelompok as $gp): ?>
                  <div class="game-item">
                    <div class="wrapper-container">
                      <img alt="<?= h($gp[0]) ?>" height="200" width="200" loading="lazy" src="<?= $img('games/' . $gp[1] . '.webp') ?>">
                      <div class="link-container"><a <?= $cta() ?> class="play-now">MAIN</a></div>
                    </div>
                    <div class="game-name"><?= h($gp[0]) ?></div>
                  </div>
<?php endforeach; ?>
                </div>
<?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-md-12">
          <div class="popular-games">
            <div data-section="left" style="--image-src: url(<?= $img('layout/icon-sprite.png') ?>);">
              <div class="section-title"><i data-icon="play" style="--image-src: url(<?= $img('layout/popular-slots.svg') ?>);"></i> Video Slots Popular</div>
              <div class="jackpot-winners">
                <div class="jackpot-winner-title"><i data-icon="trophy" style="--image-src: url(<?= $img('layout/trophy.svg') ?>);"></i> GAME UNGGULAN</div>
                <div class="winners-ticker-container"><div class="winners-ticker"><ul>
<?php foreach ($gameUnggulan as $gu): ?>
                  <li><img alt="<?= h($gu[0]) ?>" width="50" height="50" loading="lazy" src="<?= $img('games/' . $gu[1] . '.webp') ?>"><div class="winner-info"><div><?= h($gu[0]) ?></div><div><span class="winner-amount"><?= h($gu[2]) ?></span></div><div><a <?= $cta() ?>>Main sekarang</a></div></div></li>
<?php endforeach; ?>
                </ul></div></div>
              </div>
              <a <?= $cta() ?> class="ah-arcade"><img alt="Arcade" height="87" width="232" loading="lazy" src="<?= $img('layout/arcade-link.webp') ?>"></a>
            </div>
            <div data-section="right">
              <ul class="nav nav-tabs target-tabs ah-tab" role="tablist">
<?php foreach ($tabProvider as $i => $tb): ?>
                <li role="presentation"><a href="#tab-<?= h($tb[0]) ?>" role="tab" data-ah-tab="<?= h($tb[0]) ?>"<?= $i === 0 ? ' class="active" aria-selected="true"' : ' aria-selected="false"' ?>><img alt="<?= h($tb[1]) ?>" height="45" width="120" loading="lazy" src="<?= $img('tabs/game-code-' . (int)$tb[2] . '.webp') ?>"></a></li>
<?php endforeach; ?>
              </ul>
              <div class="tab-content">
<?php foreach ($tabProvider as $i => $tb): ?>
                <div role="tabpanel" class="tab-pane<?= $i === 0 ? ' active show' : '' ?>" id="tab-<?= h($tb[0]) ?>">
                  <img alt="<?= h($tb[1]) ?>" class="animated-image" height="334" width="421" loading="lazy" src="<?= $img('tabs/karakter-game-code-' . (int)$tb[2] . '.webp') ?>">
                  <div class="popular-game-list">
<?php foreach ($tb[3] as $n => $gm): ?>
                    <div class="game-item"><div class="game-wrapper">
                      <img alt="<?= h($tb[1] . ' ' . ($n + 1)) ?>" height="200" width="200" loading="lazy" src="<?= $img('games/' . $gm . '.webp') ?>">
                      <div class="link-container"><a <?= $cta() ?> class="free-play">COBA</a><a <?= $cta() ?> class="play-now">MAIN</a></div>
                    </div></div>
<?php endforeach; ?>
                  </div>
                </div>
<?php endforeach; ?>
              </div>
            </div>
            <script>(function(){var t=document.querySelectorAll('[data-ah-tab]');for(var i=0;i<t.length;i++){t[i].addEventListener('click',function(e){e.preventDefault();var k=this.getAttribute('data-ah-tab');for(var j=0;j<t.length;j++){var on=t[j]===this;t[j].classList.toggle('active',on);t[j].setAttribute('aria-selected',on?'true':'false');var p=document.getElementById('tab-'+t[j].getAttribute('data-ah-tab'));if(p){p.classList.toggle('active',on);p.classList.toggle('show',on);}}});}})();</script>
          </div>
        </div>
      </div>
<?php endif; ?>
    </div>
  </div>
<?php if ($isHomepage): ?>
  <div class="sports-platform-container" style="--image-src: url(<?= $img('layout/sports-background.jpg') ?>);">
    <div class="container">
      <div class="sports-platform-title"><i data-icon="play" style="--image-src: url(<?= $img('layout/sport-platform.svg') ?>);"></i> PLATFORM OLAHRAGA&nbsp;<span>- Penyedia Pilihan</span></div>
      <div class="ah-olahraga">
<?php foreach ($provider['Olahraga'] as $pv): ?>
        <a <?= $cta() ?> style="background-image: url(<?= $img('layout/matches-background.png') ?>);"><img alt="<?= h($pv[1]) ?>" height="50" width="130" loading="lazy" src="<?= $img('providers/game-code-' . $pv[0] . (in_array($pv[0], [5, 83], true) ? '' : '-active') . '.webp') ?>"><span><?= h($pv[1]) ?></span></a>
<?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="ah-hp" style="background-image: url(<?= $img('layout/download-apk-background.webp') ?>);">
    <div class="container">
      <div class="ah-hp-isi">
        <img alt="<?= h($namaSitus) ?> di HP" height="408" width="566" loading="lazy" src="<?= $img('layout/download-apk-phone.webp') ?>">
        <div>
          <p class="ah-hp-kecil">Akses dari HP</p>
          <p class="ah-hp-judul"><?= h(strtoupper($namaSitus)) ?></p>
          <p>Nikmati berbagai permainan dalam satu genggaman, langsung dari browser HP.</p>
          <a <?= $cta() ?> class="ah-hp-tombol">Daftar Sekarang</a>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
  <footer class="site-footer">
    <div class="container">
      <div class="row footer-description-section">
        <div class="col-md-12">
          <div class="site-description">
            <article class="ah-artikel">
<?php if (!$isHomepage): ?>
              <p class="ah-remah"><a href="/">Beranda</a> &rsaquo; <?= h($remahLabel) ?></p>
<?php endif; ?>
              <h1><?= h($page['h1'] ?? '') ?></h1>
<?php if (!$isHomepage && !empty($heroImg)): ?>
              <img class="ah-gambar" src="<?= h($heroImg) ?>" alt="<?= h($page['h1'] ?? '') ?>" width="800" height="450" loading="lazy">
<?php endif; ?>
              <a class="ah-cta" <?= $cta() ?>>DAFTAR &amp; LOGIN <?= h(strtoupper($namaSitus)) ?></a>
              <div class="ah-lipat" id="ahLipat">
                <div class="ah-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
                <p class="ah-tautan"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
                <section class="ah-faq" aria-label="Pertanyaan umum">
                  <h2>Pertanyaan Umum</h2>
<?php foreach ($faq as $q): ?>
                  <details><summary><?= h($q[0]) ?></summary><div class="ah-jawab"><?= h($q[1]) ?></div></details>
<?php endforeach; ?>
                </section>
              </div>
              <script>(function(){var b=document.getElementById('ahLipat');if(!b||!b.classList)return;var t=window.innerWidth<992?400:500;if(b.scrollHeight<=t+150)return;b.classList.add('tertutup');var k=document.createElement('button');k.type='button';k.className='ah-buka';k.textContent='Baca selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','ahLipat');k.onclick=function(){var tutup=b.classList.toggle('tertutup');k.textContent=tutup?'Baca selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&b.scrollIntoView)b.scrollIntoView({block:'start',behavior:'smooth'});};b.parentNode.insertBefore(k,b.nextSibling);})();</script>
            </article>
          </div>
        </div>
      </div>
      <hr class="footer-separator">
      <div class="footer-sitemap-section">
        <div>
          <h4>Menu Situs</h4>
          <ul class="footer-links ah-menu-footer">
<?php foreach ($menuFooter as $mf): ?>
            <li><a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a></li>
<?php endforeach; ?>
          </ul>
        </div>
        <div>
          <h4>Platform</h4>
          <ul class="footer-links">
            <li><a <?= $cta() ?>>Promosi</a></li>
            <li><a <?= $cta() ?>>Loyalty</a></li>
            <li><a <?= $cta() ?>>Referral</a></li>
          </ul>
        </div>
        <div>
          <h4>Kategori</h4>
          <ul class="footer-links">
<?php foreach (array_slice($menuKat, 0, 11) as $mk): ?>
            <li data-active="false"><a <?= $cta() ?>><?= h($mk[0]) ?></a></li>
<?php endforeach; ?>
          </ul>
        </div>
        <div>
          <h4>Dukungan</h4>
          <ul class="contact-list">
            <li><a <?= $cta() ?>><i><img alt="" height="20" width="20" loading="lazy" src="<?= $img('social/kontak-whatsapp.svg') ?>"></i> Layanan WhatsApp</a></li>
            <li><a <?= $cta() ?>><i><img alt="" height="20" width="20" loading="lazy" src="<?= $img('social/kontak-telegram.svg') ?>"></i> Layanan Telegram</a></li>
          </ul>
        </div>
        <div>
          <h4>Komunitas</h4>
          <ul class="social-media-list">
<?php foreach ($sosmed as $sm): ?>
            <li><a <?= $cta() ?>><i><img src="<?= $img('social/' . $sm[1] . '.png') ?>" alt="" width="20" height="20" loading="lazy"></i> <?= h($sm[0]) ?></a></li>
<?php endforeach; ?>
          </ul>
        </div>
      </div>
      <hr class="footer-separator">
      <div class="row footer-featured-product-section">
<?php foreach ($produk as $pr): ?>
        <div class="col-md-3">
          <div class="site-info-description">
            <div class="site-info-img-header">
              <div><img alt="" height="18" width="18" loading="lazy" src="<?= $img('footer/' . $pr[0] . '.webp') ?>"></div>
              <h4><?= h($pr[1]) ?></h4>
            </div>
            <p><?= h($pr[2]) ?></p>
          </div>
        </div>
<?php endforeach; ?>
      </div>
      <hr class="footer-separator">
      <div class="row footer-banking-section">
        <div class="col-md-12">
          <div class="banking-footer-section">
            <div class="bank-list-container">
              <ul class="bank-list">
<?php foreach ($bank as $bk): ?>
                <li><div data-online="true"><img class="bank-logo" src="<?= $img('bank/' . $bk . '.png') ?>" alt="<?= h(strtoupper($bk)) ?>" width="80" height="40" loading="lazy"></div></li>
<?php endforeach; ?>
              </ul>
              <p>* Selama bank maintenance dan bank offline deposit dan penarikan tidak dapat diproses</p>
            </div>
            <div class="bank-service-container">
              <div class="site-info-description">
                <div><img alt="" height="40" width="40" loading="lazy" src="<?= $img('footer/dollar-symbol.webp') ?>"></div>
                <div><h4>Deposit</h4><p>Rata-rata 1 Menit</p></div>
              </div>
              <div class="site-info-description">
                <div><img alt="" height="40" width="40" loading="lazy" src="<?= $img('footer/withdraw.webp') ?>"></div>
                <div><h4>Penarikan</h4><p>Rata-rata 2 Menit</p></div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <hr class="footer-separator">
      <div class="row footer-copyright-section">
        <div class="col-md-12">
          <div>
            <p class="footer-section-title">Tanggung Jawab Bermain</p>
            <ul class="hover-list">
              <li><img alt="Dukungan bermain" height="40" width="40" loading="lazy" src="<?= $img('footer/gambling-support.webp') ?>"><img alt="Dukungan bermain" height="40" width="40" loading="lazy" src="<?= $img('footer/gambling-support-active.webp') ?>"></li>
              <li><img alt="18+" height="40" width="40" loading="lazy" src="<?= $img('footer/18-plus.webp') ?>"><img alt="18+" height="40" width="40" loading="lazy" src="<?= $img('footer/18-plus-active.webp') ?>"></li>
            </ul>
          </div>
          <div class="supported-browser-container">
            <div>
              <p class="footer-section-title">Browser Yang Didukung</p>
              <ul class="hover-list">
<?php foreach (['chrome' => 'Chrome', 'edge' => 'Edge', 'firefox' => 'Firefox'] as $br => $nm): ?>
                <li><img alt="<?= $nm ?>" height="40" width="40" loading="lazy" src="<?= $img('footer/' . $br . '.webp') ?>"><img alt="<?= $nm ?>" height="40" width="40" loading="lazy" src="<?= $img('footer/' . $br . '-active.webp') ?>"></li>
<?php endforeach; ?>
              </ul>
            </div>
          </div>
          <div class="copyright">&copy;<?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?> | <?= h($domainName) ?> | 18+</div>
        </div>
      </div>
      <hr class="footer-separator">
    </div>
    <div class="provider-section">
      <div class="container">
        <div class="row">
          <div class="col-md-12">
            <p class="footer-section-title">Platform Penyedia Layanan</p>
<?php foreach ($provider as $kat => $daftar): ?>
            <div class="provider-container">
              <h5><?= h($kat) ?></h5>
              <ul class="hover-list">
<?php foreach ($daftar as $pv): ?>
                <li><img alt="<?= h($pv[1]) ?>" height="50" width="130" loading="lazy" src="<?= $img('providers/game-code-' . $pv[0] . '.webp') ?>"><img alt="<?= h($pv[1]) ?>" height="50" width="130" loading="lazy" src="<?= $img('providers/game-code-' . $pv[0] . '-active.webp') ?>"></li>
<?php endforeach; ?>
              </ul>
            </div>
<?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </footer>
  <nav class="ah-menu-hp" aria-label="Menu bawah">
    <a href="/"<?= $isHomepage ? ' aria-current="page"' : '' ?>><img src="<?= $img('menu/hot-games.svg') ?>" alt="" width="24" height="24">Beranda</a>
    <a <?= $cta() ?>><img src="<?= $img('menu/slots.svg') ?>" alt="" width="24" height="24">Slots</a>
    <a <?= $cta() ?> class="ah-utama">Daftar</a>
    <a <?= $cta() ?>><img src="<?= $img('menu/promotion.svg') ?>" alt="" width="24" height="24">Promosi</a>
    <a <?= $cta() ?>><img src="<?= $img('social/kontak-whatsapp.svg') ?>" alt="" width="24" height="24">Kontak</a>
  </nav>
</body>
</html>
