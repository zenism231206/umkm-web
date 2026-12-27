# ZEN COFFEE — Good Coffee. Good Mood.

> *Premium Retro-Industrial Coffee House berbasis PHP 8 Native & MySQLi OOP untuk XAMPP.*

**ZEN COFFEE** adalah platform e-commerce kedai kopi dengan identitas visual *premium retro-industrial*: tipografi editorial, hard offset shadow, palet krem–arang–kuning retro, serta interaksi modern tanpa framework. Seluruh alur backend lama tetap dipertahankan — kustomisasi minuman (*Size, Sugar, Ice, Toppings*), layanan *Dine In / Take Away / Delivery*, pembayaran *QRIS & Virtual Account* (simulasi), pelacakan status pesanan 4 tahap, dan dashboard admin — dengan tambahan promo tervalidasi server, newsletter, pelacakan publik, pencarian instan, wishlist, dan keranjang AJAX untuk tamu.

---

## Fitur Utama

### 1. Pelanggan & Pengunjung
- **Homepage Editorial:** Hero *GOOD COFFEE. GOOD MOOD.* dengan subjudul *"Nikmati setiap tegukan, untuk hari yang lebih baik."* dan aksen tulisan tangan *Brew Your Own Moment*, dilanjutkan **Promotion & Order Tracking**, **Product Showcase** *FIND YOUR FAVORITE BREW.* (filter kategori & pencarian instan tanpa reload), **About** *MORE THAN JUST COFFEE.*, **Why Choose Us** (Biji Kopi Berkualitas, Racikan Profesional, Transaksi Aman, Pelayanan Terbaik), **Newsletter**, dan **Footer**.
- **Navigasi:** Navbar sticky yang berubah saat scroll — Home, Menu, About, Promo, Blog, Contact, Search, Cart, Account; indikator halaman aktif, badge jumlah keranjang, dan menu mobile animatif.
- **Katalog & Pencarian:** Halaman *OUR MENU* dengan breadcrumb, filter kategori (*Coffee, Non Coffee, Tea, Signature, Best Seller*), pencarian, dan pengurutan (*Rekomendasi, Terbaru, Harga Terendah, Harga Tertinggi, Terlaris*) yang bekerja instan di sisi klien.
- **Detail Produk:** Foto dengan efek zoom (hover + klik/keyboard), harga, deskripsi, stok real-time, stepper jumlah, chip kustomisasi dengan total harga langsung, dan produk terkait.
- **Interaksi Toko:** Cart drawer AJAX (tambah/ubah/hapus, termasuk untuk tamu), quick-view modal, wishlist (`localStorage`), search autocomplete via API, toast notification, scroll reveal, parallax ringan, loading state/skeleton, smooth scroll, serta dukungan `prefers-reduced-motion`.
- **Promo Nyata:** Kode `ZEN10` (diskon 10%, min. belanja Rp 50.000, maks. Rp 25.000) dan `FIRSTBREW` (potongan Rp 10.000, min. belanja Rp 40.000). Divalidasi server saat diterapkan di checkout (`api/promo.php`) dan diverifikasi ulang di dalam transaksi pesanan.
- **Halaman Informasi:** Promo, Blog & Journal, About (*MORE THAN JUST COFFEE.*), Contact/Location (Samarinda), serta halaman publik **Lacak Pesanan** (`pages/track.php` + `api/track.php`) yang hanya menampilkan data non-pribadi.
- **Newsletter:** Form langganan di footer yang tersimpan ke tabel `newsletter_subscribers` melalui `api/newsletter.php`.
- **Kustomisasi Menu:** Ukuran (*Regular/Large*), tingkat gula, es/suhu, topping tambahan, dan estimasi harga real-time.
- **Keranjang & Checkout Transaksional:** Penguncian stok (`SELECT ... FOR UPDATE`), perhitungan subtotal, diskon promo, dan ongkos kirim *Delivery* di server, serta pemulihan stok otomatis saat pesanan dibatalkan admin. Keranjang & checkout tetap memerlukan login pelanggan; sesi keranjang dipertahankan saat login.
- **Pembayaran QRIS & Virtual Account (Simulasi):** Instruksi QRIS SVG atau nomor VA (BCA, Mandiri, BNI), tombol simulasi konfirmasi bayar, dan endpoint `api/payment_webhook.php` ber-HMAC-SHA256. Tidak ada kunci rahasia pembayaran di sisi frontend.
- **Pelacakan Status Pesanan:** Progres 4 tahap (*Pembayaran Berhasil → Diracik Barista → Siap/Pengantaran → Selesai*) di halaman pesanan pelanggan dan halaman lacak publik.

### 2. Dashboard Admin (11 Modul)
- **Dashboard:** 4 KPI real-time SQL, grafik area SVG penjualan 7 hari terakhir (dengan tooltip), pesanan terbaru, dan produk terlaris.
- **Kelola Menu, Kategori, Variasi Produk, & Topping:** CRUD lengkap + unggah gambar tervalidasi (`finfo` MIME + ekstensi + `getimagesize()`).
- **Pesanan & Pembayaran:** Detail varian/topping per item, info promo/diskon, ubah status pesanan, dan verifikasi transaksi QRIS/VA.
- **Pelanggan, Laporan Penjualan, & Pengaturan Toko:** Statistik pelanggan, laporan rentang tanggal, dan konfigurasi alamat/jam buka/ongkos kirim.
- **Identitas Visual:** Sidebar arang gelap, aksen kuning retro, kartu KPI krem, dan tipografi yang selaras dengan storefront melalui token di `assets/css/style.css` + aturan tata letak di `assets/css/admin.css`.

---

## Teknologi & Standar Keamanan

- **Backend:** PHP 8+ Native & MySQLi OOP (`mysqli` prepared statements + transaksi InnoDB).
- **Frontend:** HTML5 Semantik, CSS3 Native (`assets/css/style.css`, `assets/css/admin.css`), Vanilla JavaScript (`assets/js/app.js`). Font Google Fonts (Bebas Neue, DM Sans, Caveat) via CDN dengan fallback sistem.
- **Keamanan:** `password_hash()` / `password_verify()`, `session_regenerate_id(true)`, cookie sesi `HttpOnly` & `SameSite=Lax`, token CSRF (`random_bytes` + `hash_equals`), `htmlspecialchars()` (`e()`), operasi destruktif wajib `POST` + CSRF, endpoint API POST memeriksa token CSRF (`X-CSRF-TOKEN` atau field `csrf_token`), serta `.htaccess` anti-eksekusi di `assets/uploads/`.

---

## API Internal

| Endpoint | Metode | Fungsi |
| --- | --- | --- |
| `api/cart.php` | GET/POST | Ringkasan keranjang sesi + aksi `add`, `update`, `remove`, `clear` |
| `api/search.php` | GET | Autocomplete pencarian menu |
| `api/promo.php` | POST | Validasi kode promo terhadap subtotal (CSRF) |
| `api/newsletter.php` | POST | Pendaftaran email newsletter (CSRF) |
| `api/track.php` | GET | Status pesanan publik tanpa data pribadi |
| `api/payment_webhook.php` | POST | Webhook pembayaran simulasi ber-HMAC |

---

## Panduan Menjalankan di XAMPP

1. Nyalakan **Apache** dan **MySQL** di **XAMPP Control Panel**.
2. Pastikan proyek berada di `C:\xampp\htdocs\umkm-web\`.
3. **Update database yang sudah ada (tanpa menghapus data lama):** jalankan migrasi secara berurutan.
   ```powershell
   Get-Content -Raw C:\xampp\htdocs\umkm-web\migrations\001_zen_coffee_upgrade.sql | C:\xampp\mysql\bin\mysql.exe --default-character-set=utf8mb4 -u root
   Get-Content -Raw C:\xampp\htdocs\umkm-web\migrations\002_zen_coffee_redesign.sql | C:\xampp\mysql\bin\mysql.exe --default-character-set=utf8mb4 -u root
   ```
   Migrasi `002` bersifat aditif: membuat tabel `promos` dan `newsletter_subscribers`, menambah kolom `orders.promo_code` dan `orders.discount_amount`, serta mengisi dua kode promo awal. Tidak menghapus atau mengubah data pengguna/produk/pesanan yang ada.
   *(Untuk instalasi baru dari database kosong, impor `database.sql`, jalankan `migrations/001_...sql`, `migrations/002_...sql`, lalu `C:\xampp\php\php.exe C:\xampp\htdocs\umkm-web\setup.php`.)*
4. Buka di browser:
   - **Storefront:** `http://localhost/umkm-web/`
   - **Login:** `http://localhost/umkm-web/auth/login.php`
   - **Admin:** `http://localhost/umkm-web/admin/index.php`
   - **Admin Demo:** `admin@umkmstore.local` / `AdminUMKM#2026`
   - **Pelanggan Demo:** `pembeli@umkmstore.local` / `Pembeli#2026`
   - **Lacak Pesanan Publik:** `http://localhost/umkm-web/pages/track.php`

Lihat [design.md](design.md) untuk sistem visual terbaru dan [REDESIGN_ZEN_COFFEE.md](REDESIGN_ZEN_COFFEE.md) untuk catatan historis rebranding awal.
