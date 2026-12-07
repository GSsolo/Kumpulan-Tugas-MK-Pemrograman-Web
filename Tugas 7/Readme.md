# Modul Buku Tamu Digital Perpustakaan (Berbasis PDO)

Tugas Mandiri Mata Kuliah Pemrograman Web — Implementasi sistem buku tamu digital perpustakaan menggunakan PHP OOP, koneksi basis data PDO, serta mekanisme pertahanan keamanan aplikasi web berlapis.

## Identitas Mahasiswa
- **Nama:** Muhammad Nur Ichsan Putra Adnan
- **NIM:** D121241105
- **Program Studi:** S1 Teknik Informatika — Universitas Hasanuddin

## Struktur Berkas
- `GuestBook.php` — Kelas model yang menangani koneksi PDO, pembuatan & verifikasi token CSRF, validasi masukan, serta operasi `INSERT` dan `SELECT` dengan *prepared statements*.
- `guestbook.php` — Halaman antarmuka pengguna sekaligus kontroler yang menangani formulir input, pola *Post-Redirect-Get* (PRG), sanitasi keluaran HTML, dan tabel daftar pesan.
- `database.sql` — Skrip SQL untuk membuat basis data dan tabel `buku_tamu`.

## Struktur Tabel Basis Data (`buku_tamu`)

| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `INT UNSIGNED AUTO_INCREMENT` | Primary Key |
| `nama` | `VARCHAR(100) NOT NULL` | Nama pengunjung (wajib diisi) |
| `email` | `VARCHAR(150) NOT NULL` | Alamat email pengunjung (tervalidasi) |
| `pesan` | `TEXT NOT NULL` | Isi pesan/kesan (minimal 5 karakter) |
| `tanggal_kirim` | `TIMESTAMP` | Waktu pengiriman otomatis (`CURRENT_TIMESTAMP`) |

## Fitur Keamanan & Standar Kode
1. **Proteksi CSRF:** Token acak kriptografis (`random_bytes(32)`) yang diverifikasi menggunakan perbandingan waktu konstan (`hash_equals`).
2. **Pencegahan SQL Injection:** Menggunakan PDO *Prepared Statements* dengan `PDO::ATTR_EMULATE_PREPARES => false` pada seluruh kueri `INSERT` dan `SELECT`.
3. **Pencegahan Stored XSS:** Seluruh keluaran data pengguna disanitasi menggunakan `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
4. **Validasi Masukan Sisi Server:** Memastikan nama tidak kosong, format email valid (`FILTER_VALIDATE_EMAIL`), dan panjang pesan minimal 5 karakter (`mb_strlen`).
5. **Pola Post-Redirect-Get (PRG):** Mencegah pengiriman ulang formulir ganda saat halaman dimuat ulang (*refresh*).

## Cara Menjalankan Proyek Secara Lokal
1. Kloning repositori ini ke direktori web server lokal (Laragon, XAMPP, atau Laravel Herd).
2. Jalankan kueri yang terdapat pada `database.sql` di MySQL/MariaDB untuk membuat tabel `buku_tamu`.
3. Sesuaikan kredensial basis data (`$dbHost`, `$dbName`, `$dbUser`, `$dbPass`) di dalam berkas `guestbook.php` jika diperlukan.
4. Buka browser dan akses `http://localhost/<nama-folder-repo>/guestbook.php`.

## Referensi
- Dokumentasi Resmi PHP PDO: https://www.php.net/manual/en/book.pdo.php
- OWASP Cross-Site Request Forgery (CSRF) Prevention Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html
- Dokumentasi Bootstrap 5.3: https://getbootstrap.com/docs/5.3/