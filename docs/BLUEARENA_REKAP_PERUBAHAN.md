# BLUEARENA — rekap perubahan (10 Des 2026)

Sumber: HTML beranda contoh portal game (tema biru gelap) yang dikirim Bagas.
File: `BLUEARENA.php` + folder `assets/bluearena/` (CSS, font, gambar tema).
Kontrak data sama dengan T1 / yellow-marketplace (`data/data.json`). BANNER_TYPE: LANDSCAPE.

## Yang dipertahankan dari sumber
- Kerangka dan class asli: bar atas, navbar dengan logo + ikon kategori, banner, kotak pasaran, 4 gambar kategori, blok SLOT, footer, logo bank, kontak, strip provider.
- CSS asli (Bootstrap 3.3.7 + tema), font ikon, gambar tema; semua disalin ke `assets/bluearena/`.

## Yang dibuang / diganti
- Pelacak & layanan pemilik asal: 2 pixel Kwai, livechat Tawk.to, verifikasi Google, amphtml ke domain luar, beacon Cloudflare.
- Semua link `masukyuk.me` (WA, Telegram, RTP, APK, FB) → CTA domain.
- Form login ASP.NET (VIEWSTATE, EVENTVALIDATION, captcha) → tombol LOGIN / DAFTAR ke CTA.
- Popup "Simpan Shortcut", skrip pengalih ke /deposit, tombol sosmed melayang, modal login/pengumuman, sidebar event (alert login).
- 22 banner promo dari CDN asal → 1 banner domain (`banner_src`).
- Logo asal → `logo_src`. Ikon game dari CDN asal → `/img/asset-game-1..5.jpg`.
- Dropdown 40+ provider di menu → label kategori saja (semua ke CTA).
- Hasil togel statis (angka basi) → nama pasaran + "Lihat hasil lengkap" ke CTA.
- 2 `<h1>` sumber → `<div>`; satu-satunya `<h1>` = H1 data halaman.
- Viewport `width=1000` → `width=device-width` + CSS responsif (HP: menu bisa digeser, sidebar di bawah artikel, kategori 2 per baris, provider 4 per baris).
- Teks merek/judul asal di footer → judul + deskripsi beranda domain.
- JSON-LD: Article + BreadcrumbList (+ WebSite + FAQPage di beranda), sama dengan template moneylui lain.

## Tambahan baru
- Blok konten 2 kolom di bawah kategori: kiri = remah (post), H1, gambar (post), tombol CTA, artikel, FAQ; kanan = widget **Recent Post** + widget **Akses Resmi**.
- Recent Post: semua halaman domain selain beranda & halaman yang dibuka (halaman info ikut), maks 6, **acak tetap per halaman** (crc32 domain|halaman|slug).

## Perubahan pada aset
- Semua `url(/assets/...)` di CSS → `/assets/bluearena/...`.
- `css/icon/gameprovider/dark_bottom.css` dipangkas 1,2 MB → 258 KB (24 provider yang tampil).
- `css/icon/bank/light_color.css` dipangkas 345 KB → 140 KB (21 bank yang tampil); logo putih (Mandiri, GoPay, Jago, Maybank, Neo, QRIS, Sinarmas) diwarnai biru tua supaya terlihat di kotak putih.
- `images/upload/<merek>/middleBg.jpg` → `images/bg/middleBg.jpg` (tanpa nama merek di path; gambar tidak memuat teks/logo).
- Gambar kategori diberi nama polos (`banner/imgSubBannerTogel.png` dst.).
- Tidak dipakai, tidak disalin: font jackpot, gambar Piala Dunia, angka togel, latar live casino.

## Uji lokal (PHP 8.3 + Chrome headless)
- `/` 200, post 200, halaman tidak ada 404; tiap halaman 1 `<h1>`; HTML tanpa tag rusak; 27 berkas aset semua terpanggil tanpa 404.
- Meta description tertulis `name="…" content="…"` (urutan yang dibaca live gate).

## Catatan pemasangan
- Pipeline saat ini hanya menyalin file template + `asset-game-1..5.jpg`. Folder `assets/bluearena/` (27 berkas, 1,8 MB) perlu ikut disalin ke `public_html/assets/bluearena/` tiap domain — langkah deploy perlu ditambah sebelum template dipakai.
