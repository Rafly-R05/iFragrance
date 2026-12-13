# iFragrance

Website e-commerce parfum berbasis PHP dan MySQL untuk proyek Pemrograman Web Kelompok 7.

## Fitur utama

- Katalog parfum, pencarian, filter, dan pengurutan.
- Detail produk dengan notes, stok, wishlist, dan perbandingan.
- Fragrance Finder berbasis preferensi.
- Bag, checkout, voucher, pembayaran demo, invoice, dan tracking.
- Registrasi, login, pemulihan password OTP, dan pengelolaan profil.
- Panel admin untuk produk, kategori, voucher, pesanan, ulasan, dan ekspor.
- Navigasi mobile dengan ikon, bottom navigation, kartu produk dua kolom, dan filter yang lebih terstruktur.

## Struktur penting

```text
api/          Endpoint JSON
assets/       CSS, JavaScript, gambar, dan logo
config/       config.php dan config.local.php
database/     Skema dan data awal
includes/     Helper inti, autentikasi, pesanan, dan notifikasi
admin/        Panel administrasi
uploads/      Gambar produk dan bukti pembayaran
storage/      Penyimpanan privat aplikasi
```

## Menjalankan di XAMPP

1. Letakkan folder di `C:/xampp/htdocs/iFragrance-web`.
2. Nyalakan Apache dan MySQL.
3. Buat database `ifragrance` lalu impor skema/data proyek.
4. Periksa `config/config.local.php`:

```php
'db' => [
    'host' => 'localhost',
    'port' => 3306,
    'name' => 'ifragrance',
    'user' => 'root',
    'pass' => '',
],
'base_url' => 'http://localhost/iFragrance-web',
```

5. Buka `http://localhost/iFragrance-web/`.

## Catatan hosting

Gunakan hostname, nama database, username, dan password yang diberikan panel hosting. Jangan mengunggah kredensial lokal XAMPP ke hosting. Untuk InfinityFree, koneksi MySQL menggunakan hostname server yang tercantum pada panel database, bukan `localhost`.

## Pengujian mobile

- Buka situs pada lebar layar sekitar 360–430 piksel.
- Pastikan bottom navigation menampilkan ikon Shop, Finder, Wishlist, Bag, dan Akun.
- Pastikan katalog menampilkan dua produk per baris.
- Pastikan filter terbaca dan kontrolnya mudah disentuh.
- Pastikan banner perbandingan tidak tampil pada Bag, Checkout, dan Payment.
- Pastikan menu Akun menyediakan akses ke profil, pesanan, dan logout.

## Status notifikasi

Email SMTP dan Fonnte bersifat opsional dan dikonfigurasi melalui `config.local.php`. Untuk hosting gratis yang membatasi SMTP, gunakan Fonnte atau layanan email berbasis HTTPS API.

## Perubahan mobile terbaru

- `assets/css/style.css`: navigasi bawah berikon, grid produk dua kolom, filter mobile, spacing, dan penyembunyian compare bar pada alur pembelian.
- `includes/footer.php`: ikon SVG dan label navigasi mobile.
- `includes/header.php`: class halaman untuk aturan khusus cart, checkout, dan payment.
- `config/config.local.php`: konfigurasi lokal XAMPP.

## Catatan keamanan

Jangan menyimpan token Fonnte, password database, atau password email di repository publik. Gunakan `config.local.php` dan ganti semua kredensial yang pernah dibagikan saat proyek dipindahkan ke server.
