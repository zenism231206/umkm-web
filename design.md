# ZEN COFFEE — Design System & Visual Guidelines

> **Konsep:** Modern Premium × Retro Industrial Coffee House (Editorial Layout)  
> **Tagline:** *GOOD COFFEE. GOOD MOOD.*  
> **Hero Subheadline:** *"Nikmati setiap tegukan, untuk hari yang lebih baik."*  
> **Aksen Tulisan Tangan:** *Brew Your Own Moment*

---

## 1. Palet Warna

Token didefinisikan di `:root` pada `assets/css/style.css` dan dipakai bersama oleh storefront serta admin.

| Token | Hex | Penggunaan Utama |
| --- | --- | --- |
| `--ink` / `--black` | `#171513` | Teks utama, border tegas, tombol gelap, sidebar admin |
| `--deep` | `#0D0C0A` | Footer, overlay, permukaan tergelap |
| `--cream` / `--offwhite` | `#F3EBDD` | Kanvas latar utama storefront & admin |
| `--paper` / `--white` | `#FBF7EF` | Kartu produk, panel form, kartu KPI |
| `--yellow` | `#E9B52C` | CTA utama, highlight, badge, grafik penjualan, aksen aktif |
| `--yellow-soft` | `#F6E7B9` | Latar ikon/badge lembut |
| `--brown` | `#765139` | Aksen kafein/ earthy, border aksen kartu |
| `--brown-dark` | `#4A3324` | Latar gambar produk, kontras hangat |
| `--muted` | `#6E685F` | Teks sekunder |
| `--muted-light` | `#AAA49A` | Teks redup, garis bantu |
| `--success` / `--success-bg` | `#2F6B3D` / `#E3EEDD` | Status berhasil / pesan sukses |
| `--danger` / `--danger-bg` | `#A1352C` / `#F6E1DC` | Error, penghapusan, peringatan |

Tidak menggunakan neon, gradien berat, atau desain serba gelap. Permukaan gelap dipakai terukur (hero frame, footer, sidebar admin).

---

## 2. Tipografi

| Peran | Font | Fallback |
| --- | --- | --- |
| Display & Headings | `Bebas Neue` | `Oswald`, `Arial Narrow`, Impact, sans-serif |
| Body & Interface | `DM Sans` | `Inter`, system UI |
| Aksen tulisan tangan | `Caveat` | `Segoe Script`, cursive |
| Harga & angka | `tabular-nums` | — |

- Judul section menggunakan display font kapital dengan skala besar dan ritme editorial.
- Angka harga, total, dan statistik memakai `font-variant-numeric: tabular-nums`.
- Font dimuat via Google Fonts CDN dengan fallback sistem bila offline.

---

## 3. Bahasa Bentuk & Kedalaman

- **Border:** garis tinta tegas (`--border-lg: 1.5px solid var(--ink)`, `--border-subtle: 1px solid rgba(23,21,19,.16)`).
- **Sudut:** kecil dan tegas (`--radius-sm: 4px`, `--radius-md: 8px`, `--radius-lg: 12px`); pill (`999px`) untuk tombol CTA dan chip.
- **Hard Offset Shadow:** `--shadow-hard: 6px 6px 0 var(--ink)` dan `--shadow-hard-yellow: 7px 7px 0 var(--yellow)` pada kartu/elemen hero.
- **Tombol Utama:** kuning retro `#E9B52C` dengan teks tinta gelap, border tegas, dan offset shadow; tombol sekunder krem/outline tinta.
- **Komponen Khas:** label eyebrow kapital, garis pemisah editorial, badge promo kuning, *handwritten accent* Caveat, kartu produk dengan footer harga + tombol tambah cepat.

---

## 4. Struktur Halaman Utama

1. **Hero** — *GOOD COFFEE. GOOD MOOD.*, subjudul, aksen *Brew Your Own Moment*, CTA, tanpa tombol video (belum ada aset video).
2. **Promotion & Order Tracking** — kartu promo aktif dari database + form lacak pesanan.
3. **Product Showcase** — *FIND YOUR FAVORITE BREW.*, filter kategori, pencarian, grid produk.
4. **About** — *MORE THAN JUST COFFEE.*
5. **Why Choose Us** — Biji Kopi Berkualitas, Racikan Profesional, Transaksi Aman, Pelayanan Terbaik.
6. **Newsletter + Footer**

---

## 5. Dashboard Admin

- Sidebar gelap (`#171513`) dengan indikator aktif kuning retro dan ikon garis.
- Kanvas konten krem dengan kartu KPI kertas (`#FBF7EF`), border tinta, dan grafik area SVG kuning 7 hari terakhir berbasis data SQL nyata.
- Tipografi, token warna, radius, dan shadow mengikuti `assets/css/style.css`; tata letak dan komponen khusus admin diatur di `assets/css/admin.css`.

---

## 6. Aksesibilitas & Gerak

- Fokus keyboard terlihat (`:focus-visible`), tautan *skip to content*, atribut ARIA pada modal/drawer/nav.
- Semua animasi dinonaktifkan atau disederhanakan di bawah `@media (prefers-reduced-motion: reduce)`.
- Target sentuh nyaman untuk mobile; diuji tanpa overflow horizontal pada 1440, 1024, 768, 390, dan 360 px.
