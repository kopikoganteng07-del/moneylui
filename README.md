# moneylui

Gudang template halaman (PHP dan AMP) beserta asetnya. Semua template PHP memakai kontrak data yang sama, jadi ganti template cukup dengan ganti berkas.

## Struktur folder

```text
moneylui/
├── <NAMA>.php              # template PHP bahasa Indonesia
├── vn/<nama>-vn.php        # versi bahasa Vietnam
├── amp/id/T<n>/index.html  # template AMP Indonesia
├── amp/vn/T<n>/index.html  # template AMP Vietnam
├── assets/<nama>/          # CSS, font, gambar milik satu template (huruf kecil semua)
├── asset-game-1..5.jpg     # gambar game bersama
├── docs/                   # catatan perubahan template
├── data.example.json       # contoh data
└── MANIFEST.json           # sha256 semua berkas, dibuat otomatis
```

**Jangan memindahkan atau mengganti nama berkas PHP, folder `assets/<nama>/`, folder `amp/`, `vn/`, dan `asset-game-*.jpg`.** Sistem mengambil berkas lewat path itu, dan folder aset dicari dari nama berkas PHP.

## Daftar template PHP

Status aktif atau pilot dicatat di sheet template, bukan di sini.

### CGL

| Kode | Template | Berkas | Banner | Aset | Versi Vietnam |
|---|---|---|---|---|---|
| CGL-001 | T1 | `T1.php` | PORTRAIT | – | `vn/T1-vn.php` |
| CGL-002 | GOLDEN-GALLERY | `Golden-Gallery.php` | PORTRAIT | – | `vn/Golden-Gallery-vn.php` |
| CGL-003 | YELLOW-MARKETPLACE | `yellow-marketplace.php` | SQUARE | – | `vn/yellow-marketplace-vn.php` |
| CGL-004 | JEWSON | `Jewson.php` | SQUARE | – | `vn/Jewson-vn.php` |
| CGL-005 | ISTUDIOSG | `istudiosg.php` | SQUARE | – | `vn/istudiosg-vn.php` |
| CGL-006 | PAGESDEV | `pagesdev.php` | SQUARE | – | `vn/pagesdev-vn.php` |
| CGL-007 | TEEPUBLIC | `teepublic.php` | SQUARE | – | `vn/teepublic-vn.php` |
| CGL-008 | BOCORANPOLA | `BOCORANPOLA.php` | LANDSCAPE | `assets/bocoranpola/` | – |
| (tanpa kode) | FORTUNE | `fortune.php` | LANDSCAPE | – | `vn/fortune-vn.php` |

### TRP

| Kode | Template | Berkas | Banner | Aset |
|---|---|---|---|---|
| TRP-01 | BLUEARENA | `BLUEARENA.php` | LANDSCAPE | `assets/bluearena/` |
| TRP-02 | TOTOPORTAL | `TOTOPORTAL.php` | LANDSCAPE | `assets/totoportal/` |
| TRP-03 | ORANGEHUB | `ORANGEHUB.php` | LANDSCAPE | `assets/orangehub/` |
| TRP-04 | DARKGRID | `DARKGRID.php` | LANDSCAPE | `assets/darkgrid/` |
| TRP-05 | GOLDARENA | `GOLDARENA.php` | LANDSCAPE | `assets/goldarena/` |
| TRP-06 | JADEHALL | `JADEHALL.php` | LANDSCAPE | `assets/jadehall/` |
| TRP-07 | SKYWING | `SKYWING.php` | LANDSCAPE | `assets/skywing/` |
| TRP-08 | TOTOGLOW | `TOTOGLOW.php` | LANDSCAPE | `assets/totoglow/` |
| TRP-09 | VIOLETPLAY | `VIOLETPLAY.php` | LANDSCAPE | `assets/violetplay/` |
| TRP-10 | NEONTOGEL | `NEONTOGEL.php` | LANDSCAPE | `assets/neontogel/` |
| TRP-11 | CYANRESULT | `CYANRESULT.php` | LANDSCAPE | `assets/cyanresult/` |
| TRP-12 | GOLDRUSH | `GOLDRUSH.php` | LANDSCAPE | `assets/goldrush/` |
| TRP-13 | REDLANTERN | `REDLANTERN.php` | LANDSCAPE | `assets/redlantern/` |
| TRP-14 | CRIMSONHALL | `CRIMSONHALL.php` | LANDSCAPE | `assets/crimsonhall/` |
| TRP-15 | AMBERGATE | `AMBERGATE.php` | LANDSCAPE | `assets/ambergate/` |
| TRP-16 | IVORYGOLD | `IVORYGOLD.php` | LANDSCAPE | `assets/ivorygold/` |
| TRP-17 | BRONZEDARK | `BRONZEDARK.php` | LANDSCAPE | `assets/bronzedark/` |
| TRP-18 | LIMEGRID | `LIMEGRID.php` | LANDSCAPE | `assets/limegrid/` |
| TRP-19 | ORANGEBAND | `ORANGEBAND.php` | LANDSCAPE | `assets/orangeband/` |
| TRP-20 | BLACKVAULT | `BLACKVAULT.php` | LANDSCAPE | `assets/blackvault/` |
| TRP-21 | RUBYDECK | `RUBYDECK.php` | LANDSCAPE | `assets/rubydeck/` |
| TRP-22 | TEALHARBOR | `TEALHARBOR.php` | LANDSCAPE | `assets/tealharbor/` |
| TRP-24 | AURUMHUB | `AURUMHUB.php` | LANDSCAPE | `assets/aurumhub/` |
| TRP-25 | PURPLEGATE | `PURPLEGATE.php` | LANDSCAPE | `assets/purplegate/` |

### FHR

| Kode | Template | Berkas | Banner | Aset |
|---|---|---|---|---|
| FHR-01 | FHR01 | `FHR01.php` | LANDSCAPE | `assets/fhr01/` |
| FHR-02 | FHR02 | `FHR02.php` | LANDSCAPE | `assets/fhr02/` |

### PK

Ditambahkan 23 Des 2026. Angka jackpot dan bilah persen PK-05 hanya tampilan.

| Kode | Template | Berkas | Banner | Aset |
|---|---|---|---|---|
| PK-01 | PK01 | `PK01.php` | LANDSCAPE | `assets/pk01/` |
| PK-02 | PK02 | `PK02.php` | LANDSCAPE | `assets/pk02/` |
| PK-03 | PK03 | `PK03.php` | LANDSCAPE | `assets/pk03/` |
| PK-04 | PK04 | `PK04.php` | LANDSCAPE | `assets/pk04/` |
| PK-05 | PK05 | `PK05.php` | LANDSCAPE | `assets/pk05/` |
| PK-06 | PK06 | `PK06.php` | LANDSCAPE | `assets/pk06/` |

## Daftar template AMP

| Bahasa | Template |
|---|---|
| Indonesia | `amp/id/T1` sampai `amp/id/T7` (T7 punya folder `img/` sendiri) |
| Vietnam | `amp/vn/T1` sampai `amp/vn/T6` |

Penanda yang diisi sistem, sama di semua template AMP: `${keyword}`, `${titleFinal}`, `${descFinal}`, `${canonicalUrl}`, `${pagesUrl}`, `${ctaUrl}`, `${logoUrl}`, `${bannerUrl}`, `${faviconUrl}`, `${cleanArtikel}`, `${datePublished}`, `${dateModified}`, `${footerYear}`.

## Pemasangan template PHP

```text
public_html/
├── index.php          # salinan template yang dipilih
├── data/data.json     # mengikuti data.example.json
├── img/               # logo, favicon, banner, asset-game-1..5.jpg
└── assets/<nama>/     # hanya bila template punya folder aset
```

Pretty URL membutuhkan rewrite ke `index.php?id=<slug>`:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^([a-zA-Z0-9\-]+)/?$ index.php?id=$1 [L,QSA]
```

## Menambah template baru

1. Taruh `<NAMA>.php` di folder utama dan asetnya di `assets/<nama>/` (nama sama, huruf kecil semua).
2. Template memakai kontrak `data.example.json`, punya tepat satu `<h1>`, dan lolos `php -l`.
3. Buang merek, pelacak, form login, dan testimoni dari sumber asal. Aset disimpan di repo, tidak memanggil domain lain.
4. Push. `MANIFEST.json` diperbarui otomatis, jangan diedit manual.
5. Tambahkan barisnya di README ini dan di sheet template.
6. **Buat URL pratinjaunya.** Template belum dianggap selesai sebelum pratinjau dicek.

## Keamanan

Repository ini publik. Jangan menyimpan credential, token, data produksi, atau konfigurasi hosting di sini.
