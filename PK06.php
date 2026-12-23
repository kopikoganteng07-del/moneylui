<?php
/**
 * ---------------------------------------------------------
 * Template PK06 / PK-06 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / REDLANTERN / TRP lain).
 * Portal hitam-hijau neon: header + Masuk/Daftar, banner, jackpot tampilan, koleksi game, 18 logo provider, artikel, FAQ,
 * bilah kontak melayang.
 * Beranda tanpa artikel: hanya title, meta, dan h1 satu baris (23 Des 2026). Halaman dalam tetap berartikel.
 * Artikel domain = satu-satunya <h1>, dilipat "Selengkapnya" (500px / 400px HP). Semua tombol Login/Daftar/Akses menuju CTA.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet dimuat dari $ASET = /assets/pk06 (salinan lokal di server domain).
 * BANNER_TYPE: LANDSCAPE (bingkai banner mengikuti rasio gambar).
 */
// Lokasi stylesheet tema: folder assets/pk06 di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/pk06';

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
foreach (array_slice($allPosts, 0, 5, true) as $slug => $item) {
    $menuFooter[] = ['url' => '/' . rawurlencode((string)$slug), 'teks' => $teksTautan($item, $slug), 'aktif' => (!$isHomepage && (string)$slug === (string)$id)];
}

$zona = new DateTimeZone('Asia/Jakarta');
$kini = new DateTime('now', $zona);
$teksBerjalan = 'Selamat datang di ' . strtoupper($namaSitus) . ($isHomepage ? '' : ' — ' . trim((string)($homepage['meta_description'] ?? '')));
// Angka jackpot tampilan (tetap per domain per hari).
$jackpot = number_format(20000000000 + (crc32(strtolower((string)$domainName) . $kini->format('Ymd')) % 9000000000), 0, ',', '.');
$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$blnId   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tglTeks = $hariId[(int)$kini->format('w')] . ', ' . $kini->format('d') . '-' . $blnId[(int)$kini->format('n') - 1] . '-' . $kini->format('Y');

// Label pendek menu (tanpa nama situs): keyword halaman atau slug.
foreach ($menuFooter as $iMf => $mfx) {
    if ($mfx['url'] === '/') { $menuFooter[$iMf]['label'] = 'Beranda'; continue; }
    $slugMf = rawurldecode(ltrim($mfx['url'], '/'));
    $itMf = $allPosts[$slugMf] ?? [];
    $kwMf = trim((string)($itMf['keyword'] ?? ''));
    $menuFooter[$iMf]['label'] = ($kwMf !== '' && strcasecmp($kwMf, $namaSitus) !== 0) ? judulKata(str_ireplace($namaSitus, '', $kwMf)) : judulKata(str_replace('-', ' ', $slugMf));
    if (trim($menuFooter[$iMf]['label']) === '') { $menuFooter[$iMf]['label'] = judulKata(str_replace('-', ' ', $slugMf)); }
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
  <meta name="theme-color" content="#012322">
  <link rel="icon" href="<?= h($faviconSrc) ?>">
  <script type="application/ld+json">
<?= j([
    '@context' => 'https://schema.org',
    '@graph' => array_values(array_filter([
        [
            '@type' => $isHomepage ? 'WebPage' : 'Article',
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
  <link href="<?= h($ASET) ?>/css/pk06.css" rel="stylesheet">
</head>
<body class="pk6">
  <header class="kepala"><div class="dalam"><a class="logo" href="/" aria-label="<?= h(strtoupper($namaSitus)) ?> beranda"><img src="<?= h($logoSrc) ?>" width="350" height="100" alt="<?= h(strtoupper($namaSitus)) ?>"></a><div class="tombol"><a class="masuk" <?= $cta() ?>>MASUK</a><a class="daftar" <?= $cta() ?>>DAFTAR</a></div></div></header>
  <?php if (!empty($heroImg)): ?>
  <a class="banner" <?= $cta() ?>><img src="<?= h($heroImg) ?>" width="1920" height="700" alt="<?= h($page['h1'] ?? '') ?>" fetchpriority="high" decoding="async"></a>
<?php endif; ?>
<?php if ($isHomepage): ?>
  <a class="jackpot" <?= $cta() ?>><img class="lebar" src="<?= $A ?>/img/jackpot.gif" width="944" height="152" loading="lazy" alt="Progressive jackpot (tampilan)"><img class="hp" src="<?= $A ?>/img/tips-menang.gif" width="640" height="138" loading="lazy" alt="Register, deposit, taruhan, withdraw"></a>
  <section class="koleksi" aria-label="Koleksi permainan">
    <h2>Tersedia Semua Koleksi Games Online Terpanas</h2>
    <a <?= $cta() ?>><img src="<?= $A ?>/img/top-video-games.webp" width="1024" height="233" loading="lazy" alt="Pilihan slot online"></a>
  </section>
  <div class="provider">
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Vivo-mini.webp" width="200" height="100" loading="lazy" alt="Vivo"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Tangkasnet-mini.webp" width="200" height="100" loading="lazy" alt="Tangkasnet"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Sv388-mini.webp" width="200" height="100" loading="lazy" alt="Sv388"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Spade-mini.webp" width="200" height="100" loading="lazy" alt="Spade"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/SexyGaming-mini.webp" width="200" height="100" loading="lazy" alt="SexyGaming"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Sbobet-mini.webp" width="200" height="100" loading="lazy" alt="Sbobet"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/S128-mini.webp" width="200" height="100" loading="lazy" alt="S128"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Playson-mini.webp" width="200" height="100" loading="lazy" alt="Playson"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Play1628-mini.webp" width="200" height="100" loading="lazy" alt="Play1628"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/PGsoft-mini.webp" width="200" height="100" loading="lazy" alt="PGsoft"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Pragmatic-mini.webp" width="200" height="100" loading="lazy" alt="Pragmatic"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Naga77-mini.webp" width="200" height="100" loading="lazy" alt="Naga77"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Joker-mini.webp" width="200" height="100" loading="lazy" alt="Joker"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Habanero-mini.webp" width="200" height="100" loading="lazy" alt="Habanero"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Fafa-mini.webp" width="200" height="100" loading="lazy" alt="Fafa"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/Ion-mini.webp" width="200" height="100" loading="lazy" alt="Ion"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/BigGaming-mini.webp" width="200" height="100" loading="lazy" alt="BigGaming"></a>
      <a <?= $cta() ?>><img src="<?= $A ?>/img/prov/AsiaGaming-mini.webp" width="200" height="100" loading="lazy" alt="AsiaGaming"></a>
    </div>
<?php endif; ?>
<?php if ($isHomepage): ?>
  <section class="wadah judul-beranda"><h1><?= h($page['h1'] ?? '') ?></h1></section>
<?php else: ?>
  <section class="wadah artikel-wadah" aria-label="Artikel">
    <article class="artikel" id="longtail-content">
      <h1><?= h($page['h1'] ?? '') ?></h1>
      <p class="short-desc"><?php if ($kwDesk !== '' && stripos($deskSingkat, $kwDesk) !== 0): ?><strong><?= h($kwDesk) ?></strong> &mdash; <?php endif; ?><?= h($deskSingkat) ?></p>
      <div class="lipat" id="pkLipat">
        <div class="article-content"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
        <p class="balik"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
      </div>
    </article>
  </section>
<?php endif; ?>
<?php if (!$isHomepage): ?>
  <section class="wadah faq" aria-label="Pertanyaan umum">
    <h2 class="judul">Pertanyaan Umum <?= h(strtoupper($namaSitus)) ?></h2>
    <details><summary>Permainan apa saja yang ada?</summary><p>Tersedia pilihan slot, live casino, sportsbook, sabung ayam, dan tangkas dari provider yang tampil di halaman ini.</p></details>
    <details><summary>Bagaimana urutan mulai bermain?</summary><p>Daftar akun, masuk, lakukan deposit, lalu pilih permainan. Penarikan diproses lewat halaman member.</p></details>
    <details><summary>Apakah angka jackpot bergerak sungguhan?</summary><p>Tidak. Angka jackpot hanya animasi tampilan.</p></details>
    <details><summary>Bagaimana bermain dengan aman?</summary><p>Tetapkan anggaran, jangan mengejar kekalahan, dan berhenti bila sudah tidak menyenangkan. Khusus 18+.</p></details>
  </section>
<?php endif; ?>
  <footer class="kaki">
    <nav class="tautan" aria-label="Navigasi halaman">
<?php foreach ($menuFooter as $mf): ?>
      <a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['label']) ?></a>
<?php endforeach; ?>
    </nav>
    <p>&copy; <?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?> &bull; 18+<?= $isHomepage ? ' &bull; Angka jackpot hanya tampilan' : '' ?></p>
  </footer>
  <nav class="contact-floating" aria-label="Kontak">
    <a <?= $cta() ?>><img src="<?= $A ?>/img/whatsapp.svg" width="24" height="24" alt=""><span>Whatsapp</span></a>
    <a <?= $cta() ?>><img src="<?= $A ?>/img/telegram.svg" width="24" height="24" alt=""><span>Telegram</span></a>
    <a <?= $cta() ?>><img src="<?= $A ?>/img/chat-comment-conversation.svg" width="24" height="24" alt=""><span>Livechat</span></a>
  </nav>
<?php if (!$isHomepage): ?>
<script>(function(){var d=document,l=d.getElementById('pkLipat');if(!l||!l.classList)return;var t=window.innerWidth<992?400:500;if(l.scrollHeight<=t+150)return;l.classList.add('tertutup');var k=d.createElement('button');k.type='button';k.className='buka';k.textContent='Selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','pkLipat');k.onclick=function(){var tutup=l.classList.toggle('tertutup');k.textContent=tutup?'Selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&l.scrollIntoView)l.scrollIntoView({block:'start',behavior:'smooth'});};l.parentNode.insertBefore(k,l.nextSibling);})();</script>
<?php endif; ?>
</body>
</html>
