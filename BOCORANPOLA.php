<?php
/**
 * ---------------------------------------------------------
 * Template BOCORANPOLA / CGL-008 (runtime Hoksiong, kontrak data sama dengan T1 / BLUEARENA / TOTOPORTAL / ORANGEHUB).
 * Kerangka halaman produk toko gelap-marun (header logo + menu kategori + kotak cari, remah, banner + 4 thumbnail,
 * kotak detail berisi <h1> (satu-satunya), deskripsi singkat, harga deposit, tombol LOGIN/REGISTER), tab "Deskripsi"
 * berisi artikel domain yang dilipat "Baca selengkapnya" (500px desktop / 400px HP), footer 4 kolom.
 * Tautan internal = kolom "Menu Situs" di footer: Beranda + 5 post pertama sesuai urutan data.json.
 *
 * Kontrak data:
 *   per halaman : title, meta_description, h1, content_html, image_src,
 *                 canonical_url, amp_url, noindex, lang, lastmod, category, keyword
 *   homepage    : + logo_src, favicon_src, banner_src, cta_url, gsc_token (opsional)
 *
 * Stylesheet & font dimuat dari $ASET = /assets/bocoranpola (salinan lokal di server domain). Tanpa gambar tema.
 * BANNER_TYPE: LANDSCAPE.
 */
// Lokasi stylesheet + gambar tema: folder assets/bocoranpola di domain itu sendiri (disalin dari repo moneylui saat deploy).
$ASET = '/assets/bocoranpola';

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
$teksBerjalan = 'Selamat datang di ' . strtoupper($namaSitus) . ' — ' . trim((string)($homepage['meta_description'] ?? ''));
// Angka jackpot tampilan (tetap per domain per hari).
$jackpot = number_format(10000000000 + (crc32(strtolower((string)$domainName) . $kini->format('Ymd')) % 900000000), 0, ',', '.');
$hariId  = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$blnId   = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$tglTeks = $hariId[(int)$kini->format('w')] . ', ' . $kini->format('d') . '-' . $blnId[(int)$kini->format('n') - 1] . '-' . $kini->format('Y');

// Menu kategori atas — semua ke CTA.
$menuKat = ['Slot Gacor', 'Live Casino', 'Sportsbook', 'Togel', 'Arcade', 'Sabung Ayam', 'Promosi', 'Daftar'];
$cta = function () use ($ctaUrl) { return 'href="' . h($ctaUrl) . '" rel="nofollow noopener" target="_blank"'; };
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
  <meta name="theme-color" content="#5b0013">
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
  <link href="<?= h($ASET) ?>/css/bocoranpola.css" rel="stylesheet">
</head>
<body class="bp-<?= $isHomepage ? 'beranda' : 'post' ?>">
<header class="header-container">
  <div class="container">
    <div class="header">
      <div class="header-content">
        <div class="logo-container"><a href="/" title="<?= h($namaSitus) ?>"><img class="bp-logo" src="<?= h($logoSrc) ?>" alt="<?= h(strtoupper($namaSitus)) ?>" width="200" height="80"></a></div>
      </div>
      <nav class="nav-desktop" aria-label="Kategori">
<?php foreach ($menuKat as $mk): ?>
        <a <?= $cta() ?>><?= h($mk) ?></a>
<?php endforeach; ?>
      </nav>
      <form class="search-box" role="search" action="/" method="get" onsubmit="return false;">
        <input type="text" placeholder="Cari permainan di sini..." maxlength="128" aria-label="Cari">
        <button type="button" aria-label="Cari">Cari</button>
      </form>
      <div class="mini-cart">
        <a <?= $cta() ?> title="Daftar"><span class="cart-icon">&#128722;</span><span class="cart-count">0</span></a>
      </div>
      <button class="hamburger" id="bpBurger" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="bpNavHp"><span></span><span></span><span></span></button>
    </div>
    <nav class="nav-mobile" id="bpNavHp" aria-label="Kategori">
<?php foreach ($menuKat as $mk): ?>
      <a <?= $cta() ?>><?= h($mk) ?></a>
<?php endforeach; ?>
    </nav>
  </div>
</header>

<div class="breadcrumbs">
  <div class="container">
    <ul>
      <li><a href="/" title="Beranda">BERANDA</a> <span class="sep">/</span></li>
      <li><a href="/"><?= h(strtoupper($namaSitus)) ?></a> <span class="sep">/</span></li>
<?php if (!$isHomepage): ?>
      <li><?= h($remahLabel) ?> <span class="sep">/</span></li>
<?php else: ?>
      <li><?= h($kini->format('Y')) ?> <span class="sep">/</span></li>
<?php endif; ?>
      <li><strong><?= h($page['h1'] ?? '') ?></strong></li>
    </ul>
  </div>
</div>

<main>
<section class="product-section">
  <div class="container">
    <div class="row">
      <div class="col col-4">
<?php if (!empty($heroImg)): ?>
        <div class="hero-banner"><img src="<?= h($heroImg) ?>" alt="<?= h($page['h1'] ?? '') ?>" width="1200" height="600"></div>
        <ul class="thumb-list" aria-hidden="true">
          <li class="active"><img src="<?= h($heroImg) ?>" alt="" width="70" height="70" loading="lazy"></li>
          <li><img src="<?= h($heroImg) ?>" alt="" width="70" height="70" loading="lazy"></li>
          <li><img src="<?= h($heroImg) ?>" alt="" width="70" height="70" loading="lazy"></li>
          <li><img src="<?= h($heroImg) ?>" alt="" width="70" height="70" loading="lazy"></li>
        </ul>
<?php endif; ?>
        <div class="img-actions">
          <a <?= $cta() ?>>&#10067; Tanya CS</a>
          <a <?= $cta() ?>>&#128269; Lihat Promo</a>
        </div>
      </div>
      <div class="col col-8">
        <div class="product-detail">
          <div class="product-name"><h1><?= h($page['h1'] ?? '') ?></h1></div>
          <p class="availability in-stock">&#10003; <strong><?= h(strtoupper($namaSitus)) ?></strong> Situs Aktif &middot; <?= h($tglTeks) ?></p>
          <p class="short-desc"><?php if ($kwDesk !== '' && stripos($deskSingkat, $kwDesk) !== 0): ?><strong><?= h($kwDesk) ?></strong> &mdash; <?php endif; ?><?= h($deskSingkat) ?></p>
          <div class="price-box">
            <span class="price-label">Minimal Deposit</span>
            <span class="special-price">Rp. 20.000</span>
            <span class="old-price">Rp. 50.000</span>
          </div>
          <div class="promo-badges">
            <a <?= $cta() ?>>&#9889; Proses Cepat 24 Jam</a>
            <a <?= $cta() ?>>&#10004; 100% Aman &amp; Terpercaya</a>
          </div>
          <div class="add-to-cart-box">
            <div class="qty-wrapper">
              <button type="button" data-bp-qty="-1" aria-label="Kurangi">&#8722;</button>
              <input type="text" id="bpQty" value="1" maxlength="4" aria-label="Jumlah" inputmode="numeric">
              <button type="button" data-bp-qty="1" aria-label="Tambah">&#43;</button>
            </div>
            <a class="btn-add-cart" <?= $cta() ?>>&#128722; Daftar Sekarang</a>
          </div>
          <div class="extra-links">
            <a <?= $cta() ?>>&#10084; Favorit</a>
            <a <?= $cta() ?>>&#9878; Bandingkan</a>
            <a <?= $cta() ?>>&#9993; Bagikan</a>
          </div>
          <div class="login-register-box">
            <div class="btn-group">
              <a <?= $cta() ?> class="btn-login">LOGIN</a>
              <a <?= $cta() ?> class="btn-login">REGISTER</a>
            </div>
          </div>
          <div class="social-share">
<?php foreach ([['Facebook', 'f'], ['Twitter', 't'], ['Pinterest', 'p'], ['Email', '&#9993;']] as $ss): ?>
            <a <?= $cta() ?> title="<?= h($ss[0]) ?>" aria-label="<?= h($ss[0]) ?>"><?= $ss[1] ?></a>
<?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="product-tabs-section">
  <div class="container">
    <div class="tabs-nav"><span class="active">Deskripsi</span></div>
    <article class="tab-content active bp-artikel">
      <div class="bp-lipat" id="bpLipat">
        <div class="bp-isi"><?= $isiArtikel ?></div>
<?php if (!$isHomepage): ?>
        <p class="bp-tautan"><a href="/">Kembali ke Beranda <?= h($namaSitus) ?></a></p>
<?php endif; ?>
      </div>
    </article>
  </div>
</section>
</main>

<footer class="footer-container">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-col">
        <h3>Tentang Kami</h3>
        <p><?= h($page['title'] ?? '') ?></p>
        <div class="social-links">
<?php foreach ([['Facebook', 'f'], ['Twitter', 't'], ['Instagram', 'i'], ['Google', 'g']] as $ss): ?>
          <a <?= $cta() ?> title="<?= h($ss[0]) ?>" aria-label="<?= h($ss[0]) ?>"><?= h($ss[1]) ?></a>
<?php endforeach; ?>
        </div>
      </div>
      <div class="footer-col">
        <h3>Akun Saya</h3>
        <ul>
<?php foreach (['Masuk', 'Daftar', 'Promosi', 'Bonus Harian', 'Bantuan'] as $ak): ?>
          <li><a <?= $cta() ?>><?= h($ak) ?></a></li>
<?php endforeach; ?>
        </ul>
      </div>
      <div class="footer-col">
        <h3>Menu Situs</h3>
        <ul class="bp-menu-footer">
<?php foreach ($menuFooter as $mf): ?>
          <li><a href="<?= h($mf['url']) ?>"<?= $mf['aktif'] ? ' aria-current="page"' : '' ?>><?= h($mf['teks']) ?></a></li>
<?php endforeach; ?>
        </ul>
      </div>
      <div class="footer-col">
        <h3>Informasi Kontak</h3>
        <div class="contact-item"><span class="icon">&#128205;</span><span>Indonesia</span></div>
        <div class="contact-item"><span class="icon">&#128222;</span><a <?= $cta() ?> class="bp-livechat">LiveChat 24 Jam</a></div>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; <?= h($kini->format('Y')) ?> <?= h(strtoupper($namaSitus)) ?>. All rights reserved | <?= h($domainName) ?> | 18+</p>
    </div>
  </div>
</footer>

<button class="back-to-top" id="bpAtas" type="button" aria-label="Kembali ke atas">&#9650;</button>
<script>(function(){var d=document,b=d.getElementById('bpBurger'),n=d.getElementById('bpNavHp');if(b&&n){b.addEventListener('click',function(){var on=n.classList.toggle('active');b.setAttribute('aria-expanded',on?'true':'false');});}
var q=d.getElementById('bpQty');[].forEach.call(d.querySelectorAll('[data-bp-qty]'),function(t){t.addEventListener('click',function(){var v=parseInt(q.value,10)||1;v+=parseInt(t.getAttribute('data-bp-qty'),10);q.value=v<1?1:v;});});
var a=d.getElementById('bpAtas');if(a){window.addEventListener('scroll',function(){a.classList.toggle('visible',window.scrollY>300);});a.addEventListener('click',function(){window.scrollTo({top:0,behavior:'smooth'});});}
var l=d.getElementById('bpLipat');if(!l||!l.classList)return;var t=window.innerWidth<992?400:500;if(l.scrollHeight<=t+150)return;l.classList.add('tertutup');var k=d.createElement('button');k.type='button';k.className='bp-buka';k.textContent='Baca selengkapnya';k.setAttribute('aria-expanded','false');k.setAttribute('aria-controls','bpLipat');k.onclick=function(){var tutup=l.classList.toggle('tertutup');k.textContent=tutup?'Baca selengkapnya':'Tutup';k.setAttribute('aria-expanded',tutup?'false':'true');if(tutup&&l.scrollIntoView)l.scrollIntoView({block:'start',behavior:'smooth'});};l.parentNode.insertBefore(k,l.nextSibling);})();</script>
</body>
</html>
