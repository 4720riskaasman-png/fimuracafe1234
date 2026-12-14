# Fimura Cafe - GitHub & Vercel Ready (konfigurasi awal)

## 1. GitHub
Ekstrak ZIP dan upload seluruh isi folder ke repository privat, termasuk vercel.json dan folder public. Jangan upload ZIP sebagai satu file.

## 2. Database MySQL online
Buat database MySQL/MariaDB pada penyedia yang mengizinkan koneksi eksternal dari Vercel. Impor Database/fimura_cafe.sql ke database tersebut. Akun DB perlu izin SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER dan INDEX. Gunakan database baru, bukan database produksi lama.

## 3. Vercel
Import repository GitHub melalui Add New > Project. Framework Preset: Other. Root Directory: root repository. Jangan override konfigurasi build/output dari vercel.json. Tambahkan Environment Variables berikut sebelum Deploy:

- DB_HOST: hostname database online (bukan localhost)
- DB_PORT: port database, biasanya 3306
- DB_NAME: nama database
- DB_USER: username database
- DB_PASS: password database
- DB_SSL: 1 jika database menggunakan TLS; DB_SSL_CA jika membutuhkan path CA khusus
- OWNER_EMAIL: email login owner yang diinginkan
- OWNER_PASSWORD: password unik minimal 12 karakter

Runtime PHP komunitas dipasang melalui vercel.json (vercel-php@0.7.4). Runtime dan ketersediaan ekstensi PDO MySQL perlu dikonfirmasi pada build Vercel. Jika runtime tidak didukung, gunakan hosting PHP/MySQL biasa. Setelah deploy, buka URL Vercel, lalu /login.php. Akun owner dibuat saat koneksi pertama; akun admin/kasir dibuat melalui dashboard owner. Password demo tidak dibuat pada Vercel. Mengubah OWNER_PASSWORD tidak mereset akun yang sudah dibuat.

## 4. Uji setelah deploy
Uji halaman utama, CSS/media, login/logout, pemesanan, reservasi, kasir, upload gambar dan bukti pembayaran, serta sesi setelah beberapa request. Sesi dan upload baru disimpan di MySQL, bukan filesystem sementara Vercel. Gambar awal dilayani dari public. Batas upload aplikasi 3 MB; database harus mendukung paket lebih besar dari itu. Akses bukti pembayaran dibatasi untuk pengguna yang login, tetapi otorisasi per transaksi belum diaudit. Jangan gunakan data pelanggan asli sebelum audit keamanan.

## Lokal
Impor SQL di XAMPP, lalu dari folder proyek jalankan `php -S localhost:8000 router-local.php` dengan PHP PDO MySQL aktif. Buka http://localhost:8000. Konfigurasi DB default lokal tetap tersedia.

## Status verifikasi
Sintaks PHP diperiksa lokal. Belum ada deployment Vercel atau pengujian database online. Runtime pihak ketiga, routing aktual, koneksi TLS, session dan upload belum terverifikasi end-to-end. Desain asli dipertahankan; fitur melihat password asli dinonaktifkan demi keamanan. Data pribadi/transaksi lama tidak disertakan. Jangan publikasikan aset atau identitas tanpa izin.
