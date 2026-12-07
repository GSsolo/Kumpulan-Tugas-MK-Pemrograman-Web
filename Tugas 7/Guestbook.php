<?php

declare(strict_types=1);

/**
 * Kelas GuestBook
 *
 * Menangani validasi masukan, keamanan token CSRF, serta operasi
 * penyimpanan dan pengambilan data buku tamu menggunakan PDO.
 */
class GuestBook
{
    private PDO $pdo;

    /**
     * Inisialisasi kelas GuestBook dengan instance koneksi PDO.
     */
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Membuat atau mengambil token CSRF dari sesi aktif.
     */
    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Memverifikasi token CSRF menggunakan perbandingan waktu konstan (anti timing-attack).
     */
    public static function verifyCsrfToken(?string $token): bool
    {
        if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Memvalidasi data masukan pengguna sesuai ketentuan tugas:
     * - Nama tidak boleh kosong
     * - Format email valid
     * - Pesan minimal 5 karakter
     *
     * @return array<string, string> Daftar pesan galat berdasarkan nama kolom
     */
    public function validasiInput(string $nama, string $email, string $pesan): array
    {
        $errors = [];

        if ($nama === '') {
            $errors['nama'] = 'Nama pengunjung wajib diisi dan tidak boleh kosong.';
        } elseif (mb_strlen($nama) > 100) {
            $errors['nama'] = 'Nama pengunjung maksimal 100 karakter.';
        }

        if ($email === '') {
            $errors['email'] = 'Alamat email wajib diisi.';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Format alamat email tidak valid (contoh: nama@domain.com).';
        }

        if (mb_strlen($pesan) < 5) {
            $errors['pesan'] = 'Pesan buku tamu minimal terdiri dari 5 karakter.';
        }

        return $errors;
    }

    /**
     * Menyimpan entri buku tamu baru ke basis data menggunakan Prepared Statement.
     */
    public function tambahPesan(string $nama, string $email, string $pesan): bool
    {
        $sql = 'INSERT INTO buku_tamu (nama, email, pesan) VALUES (:nama, :email, :pesan)';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':nama'  => $nama,
            ':email' => $email,
            ':pesan' => $pesan,
        ]);
    }

    /**
     * Mengambil seluruh daftar pesan terbaru menggunakan Prepared Statement.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ambilSemuaPesan(int $batas = 100): array
    {
        $sql = 'SELECT id, nama, email, pesan, tanggal_kirim
                FROM buku_tamu
                ORDER BY tanggal_kirim DESC, id DESC
                LIMIT :batas';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':batas', $batas, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}