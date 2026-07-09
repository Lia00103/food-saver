# FoodSaver — Setup & Menjalankan Proyek

Stack: **HTML + CSS (Bootstrap only) + Vanilla JS + PHP + MySQL**

## Struktur File
```
foodsaver/
├── database.sql        <- import ini dulu
├── config.php           <- koneksi database
├── auth.php              <- modul PHP: register/login/logout/sesi
├── donations.php     <- modul PHP: CRUD donasi
├── claims.php           <- modul PHP: klaim donasi
├── index.html            <- frontend (Bootstrap + Vanilla JS, tanpa localStorage)
└── uploads/              <- folder otomatis menyimpan foto donasi
```

## Cara Menjalankan (XAMPP / Laragon)

1. Salin folder `foodsaver/` ke `htdocs/` (XAMPP) atau `www/` (Laragon).
2. Buka phpMyAdmin, buat database dengan menjalankan isi `database.sql`
   (ini otomatis membuat database `foodsaver_db` beserta tabel `users`, `donations`, `claims`).
3. Sesuaikan kredensial di `config.php` bila perlu (default: host `localhost`, user `root`, password kosong).
4. Pastikan folder `uploads/` dapat ditulis (writable) oleh web server.
5. Akses lewat browser: `http://localhost/foodsaver/index.html`

## Akun Demo
- Donatur: `donatur@test.com` / `123456`
- Penerima: `penerima@test.com` / `123456`

> Catatan: hash password contoh di `database.sql` mungkin perlu digenerate ulang sesuai versi PHP Anda.
> Cara generate hash baru: jalankan `php -r "echo password_hash('123456', PASSWORD_DEFAULT);"` lalu update kolom `password` di tabel `users`.

## Modul yang tercakup
- **HTML** — struktur halaman (`index.html`)
- **CSS** — Bootstrap 5 + CSS vanilla kustom (variabel warna, kartu, badge status) — tidak ada framework CSS lain
- **JS (Vanilla)** — navigasi SPA, `fetch()` ke backend, render dinamis, tanpa library JS tambahan
- **PHP** — `auth.php`, `donations.php`, `claims.php` menangani logika bisnis dan akses database
- **MySQL** — penyimpanan data permanen (`database.sql`)

## Fitur yang sudah dilengkapi (update terakhir)
- **CRUD lengkap**: Create (tambah donasi), Read (lihat daftar/detail), Update (status donasi via terima/tolak klaim), **Delete** (hapus donasi milik sendiri, hanya jika belum ada klaim aktif)
- **Session**: login/logout memakai `$_SESSION` PHP
- **Cookie**: fitur "Ingat saya selama 30 hari" di halaman login — menyimpan token acak di kolom `remember_token`/`remember_expires` pada tabel `users`, dan cookie `foodsaver_remember` (httponly) di browser. Saat sesi habis/browser ditutup, sistem otomatis login ulang lewat cookie ini (lihat `tryAutoLoginFromCookie()` di `config.php`)
- **Error handling & validasi**: validasi email, nomor telepon, panjang input, ukuran & format file foto, waktu pengambilan tidak boleh di masa lalu — semua dengan pesan spesifik, ditampilkan sebagai notifikasi Bootstrap inline (bukan `alert()` browser), plus `try/catch` di sisi PHP untuk menangani error database
