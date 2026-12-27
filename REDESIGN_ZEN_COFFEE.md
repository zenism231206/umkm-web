# REDESIGN ZEN COFFEE — Dokumentasi Rebranding & Pengembangan

> **Catatan pembaruan:** Dokumen ini mencatat rebranding awal dari `UMKM STORE` ke `ZEN COFFEE`. Identitas visual, tagline, dan sistem desain telah diperbarui ke konsep **Premium Retro-Industrial Coffee House** dengan tagline *GOOD COFFEE. GOOD MOOD.* — lihat [design.md](design.md) dan [README.md](README.md) untuk kondisi terkini (termasuk migrasi `migrations/002_zen_coffee_redesign.sql`). Seluruh fungsi backend, keamanan, dan alur pembayaran yang dijelaskan di bawah tetap berlaku.

> **Brand:** ZEN COFFEE  
> **Tagline:** *Good Coffee. Better Mood.* (historis; kini *GOOD COFFEE. GOOD MOOD.*)  
> **Konsep Desain:** Modern Retro Coffee House (Editorial Minimalis × Elemen Grafis Retro)  
> **Lokasi Project:** `C:\xampp\htdocs\umkm-web`  

---

## 1. Ringkasan Perubahan

Proyek e-commerce PHP Native + MySQLi OOP sebelumnya (`UMKM STORE`) telah direbranding dan didesain ulang secara menyeluruh menjadi **ZEN COFFEE** tanpa membangun ulang dari nol dan tanpa menghapus data database yang sudah ada (`users`, `categories`, `products`, `orders`, `order_details`).

Seluruh antarmuka storefront pelanggan, halaman autentikasi, alur kustomisasi minuman, checkout multi-layanan, pembayaran QRIS & Virtual Account, serta 11 modul dashboard admin telah diperbarui agar konsisten dengan identitas **ZEN COFFEE** sekaligus menjaga seluruh standar keamanan (prepared statements, CSRF token, `password_hash()`, `htmlspecialchars()`, transaksi MySQLi `FOR UPDATE`, serta validasi upload MIME).

---

## 2. Identitas Visual Baru

Spesifikasi lengkap tertulis pada [design.md](design.md). Ringkasan sistem visual:

| Elemen | Spesifikasi |
| --- | --- |
| **Warna Utama** | Hitam `#111111` (navbar strip, footer, sidebar admin, border), Putih `#FFFFFF` (kanvas utama & kartu produk), Kuning `#FFC928` (tombol CTA, badge, label harga, indikator menu aktif) |
| **Warna Pendukung** | Off-white `#F5F3EC`, Dark Charcoal `#242424`, Light Gray `#EAEAEA` |
| **Tipografi** | `Playfair Display` (heading & display editorial), `DM Sans` / `Manrope` (teks UI & body), angka harga memakai `font-variant-numeric: tabular-nums` |
| **Aksen Retro** | Strip *checkerboard* kuning-hitam, border tegas `2px–3px solid #111111`, *hard offset shadow*, ilustrasi geometris kopi modern retro |

---

## 3. Daftar Halaman yang Diubah & Ditambahkan

### A. Storefront & Pelanggan
1. **Homepage (`index.php`):** Hero `"Good Coffee. Better Mood."` dengan CTA `Explore Menu` & `Order Now`, strip 3 keunggulan (*Biji Kopi Pilihan*, *Racikan Spesial*, *Pelayanan Terbaik*), seksi *Signature Coffee*, *Best Seller*, dan *Tentang ZEN COFFEE*.
2. **Navbar & Footer (`includes/header.php`, `includes/footer.php`):** Wordmark ZEN COFFEE + ikon cangkir retro, menu *Beranda, Menu, Tentang Kami, Lokasi*, tombol ikon *Search* (drawer pencarian cepat), ikon keranjang berjumlah real-time, tombol *Login/Logout*, serta footer hitam berisi info kedai Kemang dan media sosial.
3. **Katalog Menu (`pages/catalog.php`):** Filter kategori (*Coffee, Non Coffee, Tea, Signature, Best Seller* beserta kategori database yang tetap dipertahankan), pencarian `SQL LIKE`, kartu produk dengan badge `SIGNATURE`/`BEST SELLER`, serta tombol *Detail* dan *+ Tambah*.
4. **Detail Produk & Kustomisasi (`pages/product.php`):** Pilihan *Ukuran Gelas (Size)*, *Tingkat Gula (Sugar)*, *Pilihan Es/Suhu (Ice)*, *Topping / Add-on*, serta kalkulator harga real-time JavaScript sebelum ditambahkan ke keranjang.
5. **Tentang Kami (`pages/story.php`) & Lokasi (`pages/location.php`):** Kisah roastery ZEN COFFEE, jam operasional, alamat kedai, dan fasilitas bar dari tabel `store_settings`.
6. **Keranjang Belanja (`customer/cart.php`):** Item berbasis kunci kombinasi varian & topping (*unit base + extra price*), pembaruan jumlah dengan batas stok agregat per produk, serta rincian subtotal.
7. **Checkout (`customer/checkout.php`):** Pilihan jenis pesanan (*Dine In*, *Take Away*, *Delivery* dengan ongkos kirim dinamis dari `store_settings`), data pelanggan, catatan barista, dan pilihan metode pembayaran (*QRIS Instan*, *VA BCA*, *VA Mandiri*, *VA BNI*).
8. **Pembayaran & Webhook (`customer/payment.php`, `api/payment_webhook.php`):** Halaman instruksi pembayaran menampilkan QRIS SVG deterministik atau nomor Virtual Account, tombol konfirmasi/simulasi pelunasan (`POST` + CSRF), serta endpoint webhook lokal ber-HMAC-SHA256.
9. **Riwayat & Status Pesanan (`customer/orders.php`, `customer/order_detail.php`):** Stepper 4 tahap (Pembayaran Berhasil -> Diracik Barista -> Siap/Pengantaran -> Selesai), rincian varian/topping, dan status pembayaran.
10. **Autentikasi & Setup (`auth/login.php`, `auth/register.php`, `setup.php`):** Seluruh tampilan form menggunakan gaya ZEN COFFEE.

### B. Dashboard Admin (`admin/*` & `includes/admin_header.php`)
Sidebar hitam (`#111111`), teks putih, indikator aktif kuning (`#FFC928`), memuat seluruh 11 menu:
1. **Dashboard (`admin/index.php`):** 4 KPI SQL (*Total Pesanan, Total Pendapatan Lunas, Transaksi Berhasil, Pesanan Pending*), grafik batang penjualan 7 hari terakhir dari SQL nyata, *Pesanan Terbaru*, dan *Produk Terlaris*.
2. **Kelola Menu (`admin/products.php`, `admin/product_form.php`):** CRUD menu dengan flag `is_signature`, `is_best_seller`, `allow_customization`, dan unggah gambar aman.
3. **Kategori (`admin/categories.php`):** CRUD kategori dengan proteksi foreign key.
4. **Variasi Produk (`admin/variants.php`):** CRUD opsi Size, Sugar, Ice & harga tambahannya.
5. **Topping (`admin/toppings.php`):** CRUD topping/add-on minuman & harga tambahannya.
6. **Pesanan (`admin/orders.php`, `admin/order_detail.php`):** Menampilkan jenis layanan (`Dine In`/`Take Away`/`Delivery`), metode & status pembayaran, serta racikan varian & topping per item.
7. **Pembayaran (`admin/payments.php`):** Daftar transaksi QRIS/VA beserta verifikasi pelunasan manual admin.
8. **Pelanggan (`admin/customers.php`):** Daftar pelanggan terdaftar, jumlah pesanan, nomor telepon terakhir dari pesanan, dan total belanja.
9. **Laporan Penjualan (`admin/reports.php`):** Filter rentang tanggal, pendapatan lunas, rata-rata keranjang, rincian per metode pembayaran, dan menu terlaris.
10. **Pengaturan (`admin/settings.php`):** Pengaturan brand, alamat, jam buka, kontak, biaya delivery, dan tautan media sosial.

---

## 4. File yang Dimodifikasi dan Dibuat

### File Baru
- `migrations/001_zen_coffee_upgrade.sql`
- `pages/location.php`
- `customer/payment.php`
- `api/payment_webhook.php`
- `admin/variants.php`
- `admin/toppings.php`
- `admin/payments.php`
- `admin/customers.php`
- `admin/reports.php`
- `admin/settings.php`
- `assets/uploads/zen_hero_coffee.png`, `zen_oat_flat_white.png`, `zen_butterscotch_latte.png`, `zen_cold_brew_yuzu.png`, `zen_v60_pourover.png`, `zen_kyoto_matcha.png`, `zen_dark_chocolate.png`, `zen_hojicha_cloud.png`, `zen_peach_oolong.png`
- `REDESIGN_ZEN_COFFEE.md`

### File yang Dimodifikasi
- `config/app.php`
- `includes/functions.php`, `includes/header.php`, `includes/footer.php`, `includes/admin_header.php`
- `assets/css/style.css`, `assets/css/admin.css`, `assets/js/app.js`, `assets/img/placeholder.svg`
- `index.php`, `setup.php`, `database.sql`, `design.md`, `README.md`
- `auth/login.php`, `auth/register.php`
- `pages/catalog.php`, `pages/product.php`, `pages/story.php`
- `customer/cart.php`, `customer/checkout.php`, `customer/orders.php`, `customer/order_detail.php`
- `admin/index.php`, `admin/products.php`, `admin/product_form.php`, `admin/categories.php`, `admin/orders.php`, `admin/order_detail.php`

---

## 5. Database yang Terdampak (Tanpa Reset Data)

Migrasi aditif diterapkan melalui [migrations/001_zen_coffee_upgrade.sql](migrations/001_zen_coffee_upgrade.sql) pada database `umkm_store`:

1. **Kolom baru di tabel eksisting:**
   - `products`: `is_signature`, `is_best_seller`, `allow_customization`
   - `orders`: `order_type` (`dine_in`/`take_away`/`delivery`), `delivery_fee`, `payment_method` (`qris`/`va_bca`/`va_mandiri`/`va_bni`/`manual`), `payment_status` (`unpaid`/`paid`/`expired`/`failed`)
   - `order_details`: `size_option`, `sugar_option`, `ice_option`, `toppings_json`, `extra_price`
2. **Tabel baru:**
   - `product_variants` (Size, Sugar, Ice)
   - `toppings` (Addon & Extra Shot/Oat Milk/Foam)
   - `payments` (Referensi QRIS & Virtual Account per `order_id`)
   - `store_settings` (Konfigurasi kedai & biaya pengantaran)
3. **Data yang dipertahankan:** Seluruh akun `users` (termasuk `admin@umkmstore.local`, `pembeli@umkmstore.local`, dan akun pelanggan `zenrofif123@gmail.com`), kategori awal, produk awal, serta pesanan historis (`UMKM-20261214-B0E394`) tetap utuh di database. 8 menu kopi/teh ZEN COFFEE ditambahkan secara aman tanpa menghapus data lama.

---

## 6. Fitur yang Berhasil Diuji

1. **Pemeriksaan Sintaks PHP (`php -l`):** Seluruh **35 file PHP** diperiksa dan bebas error sintaks.
2. **Audit Brand:** Pemindaian regex pada seluruh `.php`, `.css`, `.js` memastikan tidak ada teks brand lama (`UMKM STORE`, `LOCAL GOODS`, `Bukan sekadar produk`) yang tertinggal di antarmuka.
3. **Pengujian E2E HTTP & Transaksi (`e2e_zen_test.mjs` terhadap `http://localhost/umkm-web`):**
   - Akses halaman publik (`index.php`, `pages/catalog.php` seluruh filter `Coffee`, `Non Coffee`, `Tea`, `Signature`, `Best Seller`, `pages/catalog.php?q=Butterscotch`, `pages/product.php?id=9`, `pages/story.php`, `pages/location.php`).
   - Proteksi akses tamu & pelanggan ke `/admin/*` dan penolakan CSRF tidak valid (`HTTP 403`).
   - Alur kustomisasi penuh: *Butterscotch Sea Salt Latte* (`Rp 42.000`) + *Large (16 oz)* (`+Rp 6.000`) + *Less Sugar* + *Less Ice* + *Extra Espresso Shot* (`+Rp 7.000`) + *Oat Milk Upgrade* (`+Rp 8.000`) = `Rp 63.000/cup` × 2 = `Rp 126.000`, ditambah *Delivery* (`+Rp 10.000`) = **`Rp 136.000`** via **QRIS**.
   - Verifikasi webhook HMAC-SHA256 (`api/payment_webhook.php`): signature salah ditolak (`403`), signature valid mengubah status menjadi `paid` & pesanan menjadi `diproses` (`200`).
   - Alur **Dine In + Virtual Account BCA** (`3901...`) dan konfirmasi pelunasan melalui `customer/payment.php`.
   - Seluruh **11 halaman admin** + `order_detail.php` terbuka dengan `HTTP 200` tanpa warning/error PHP (termasuk setelah perbaikan query `admin/customers.php` yang sempat gagal karena kolom `no_telepon` berada pada `orders`, bukan `users`).
4. **Pengujian Browser Headless Chrome & Responsivitas (`browser_check.mjs`):**
   - Verifikasi `scrollWidth <= clientWidth` (nol *horizontal overflow*) pada lebar layar **1440px, 1024px, 768px, 390px, dan 360px** untuk storefront & admin dashboard.
   - Seluruh gambar produk & hero termuat utuh (`naturalWidth > 0`).
   - Toggle menu mobile (`[data-nav-toggle]`), search drawer navbar (`[data-search-toggle]`), highlight aktif `.option-chip.is-selected`, dan kalkulator harga dinamis (`Rp 42.000` -> `Rp 63.000`) terverifikasi berjalan.
   - Perbaikan pengkodean karakter pada `store_hours` agar tampil bersih (`Senin - Minggu, 07:00 - 22:00 WIB`).

---

## 7. Catatan & Kondisi Saat Ini

1. **Integrasi Pembayaran:** Project awal sebelum redesign **belum** memiliki SDK atau kredensial Midtrans. Oleh karena itu, sistem pembayaran **QRIS & Virtual Account (BCA, Mandiri, BNI)** beserta webhook lokal (`api/payment_webhook.php`) dibangun murni menggunakan **PHP Native + MySQLi OOP** agar dapat langsung diuji penuh di XAMPP lokal tanpa ketergantungan eksternal (kunci webhook default ada di `ZEN_WEBHOOK_SECRET` pada `config/app.php`). Jika nantinya ingin disambungkan ke Midtrans Snap/Core API, tinggal mengganti pembuatan payload di `customer/checkout.php` dan verifikasi signature key di `api/payment_webhook.php`.
2. **Aset Foto Menu:** 7 foto bergaya studio editorial kopi (`zen_hero_coffee.jpg`, `zen_oat_flat_white.jpg`, `zen_butterscotch_latte.jpg`, `zen_cold_brew_yuzu.jpg`, `zen_v60_pourover.jpg`, `zen_dark_chocolate.jpg`, `zen_hojicha_cloud.jpg`) dihasilkan melalui generator gambar AI, sedangkan 2 menu lainnya (`zen_kyoto_matcha.png` dan `zen_peach_oolong.png`) dirender memakai aset visual bertema pencahayaan kafe gelap-hangat karena batas kuota generator gambar (`HTTP 429`). Seluruh foto tetap dapat diganti kapan saja melalui halaman admin **Kelola Menu -> Edit -> Upload Foto**.
3. **Akun Admin Bawaan:** Akun admin eksisting tetap menggunakan kredensial sebelumnya (`admin@umkmstore.local` / `AdminUMKM#2026`, dengan nama akun database `"Kurator Utama UMKM"` yang tidak direset demi menjaga data eksisting). Anda dapat memperbarui profil/kata sandi admin langsung jika diperlukan.

---

## 8. Panduan Menjalankan Project di XAMPP

1. Pastikan **Apache** dan **MySQL** menyala pada **XAMPP Control Panel**.
2. Folder project berada di `C:\xampp\htdocs\umkm-web\`.
3. **Jika memakai database yang sudah ada:** cukup pastikan migrasi aditif telah dijalankan (sudah diterapkan ke `umkm_store`), atau jalankan:
   ```powershell
   Get-Content -Raw C:\xampp\htdocs\umkm-web\migrations\001_zen_coffee_upgrade.sql | C:\xampp\mysql\bin\mysql.exe --default-character-set=utf8mb4 -u root
   ```
4. **Jika instalasi baru (database kosong):**
   - Impor `database.sql` memakai `--default-character-set=utf8mb4`:
     ```powershell
     Get-Content -Raw C:\xampp\htdocs\umkm-web\database.sql | C:\xampp\mysql\bin\mysql.exe --default-character-set=utf8mb4 -u root
     ```
   - Jalankan inisialisasi akun admin aman: `C:\xampp\php\php.exe C:\xampp\htdocs\umkm-web\setup.php`.
5. Buka browser ke:
   - **Storefront:** `http://localhost/umkm-web/`
   - **Login Admin / Pelanggan:** `http://localhost/umkm-web/auth/login.php`
   - **Dashboard Admin:** `http://localhost/umkm-web/admin/index.php`
