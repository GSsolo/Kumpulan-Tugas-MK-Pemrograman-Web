<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/GuestBook.php';

/**
 * Fungsi helper sanitasi keluaran HTML (Pertahanan terhadap XSS).
 */
function e(?string $nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Konfigurasi koneksi basis data PDO
$dbHost = '127.0.0.1';
$dbName = 'db_perpustakaan';
$dbUser = 'root';
$dbPass = '';
$dsn    = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$errors       = [];
$daftarPesan  = [];
$dbError      = null;
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

$old = [
    'nama'  => '',
    'email' => '',
    'pesan' => '',
];

try {
    $pdo       = new PDO($dsn, $dbUser, $dbPass, $pdoOptions);
    $guestBook = new GuestBook($pdo);
    $csrfToken = GuestBook::getCsrfToken();

    // Proses pengiriman formulir (HTTP POST)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $submittedToken = $_POST['csrf_token'] ?? null;

        if (!GuestBook::verifyCsrfToken(is_string($submittedToken) ? $submittedToken : null)) {
            $errors['csrf'] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
        } else {
            $nama  = trim((string) ($_POST['nama'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $pesan = trim((string) ($_POST['pesan'] ?? ''));

            $old = [
                'nama'  => $nama,
                'email' => $email,
                'pesan' => $pesan,
            ];

            $errors = $guestBook->validasiInput($nama, $email, $pesan);

            if (empty($errors)) {
                $guestBook->tambahPesan($nama, $email, $pesan);

                // Regenerasi token CSRF setelah transaksi berhasil
                unset($_SESSION['csrf_token']);
                $_SESSION['flash_success'] = 'Terima kasih! Pesan buku tamu Anda berhasil disimpan.';

                // Terapkan pola Post-Redirect-Get (PRG)
                header('Location: guestbook.php');
                exit;
            }
        }
    }

    // Ambil daftar pesan untuk ditampilkan pada tabel
    $daftarPesan = $guestBook->ambilSemuaPesan();
} catch (PDOException $e) {
    // Sembunyikan detail galat internal basis data dari pengguna akhir
    error_log('Database Error pada guestbook.php: ' . $e->getMessage());
    $dbError = 'Terjadi gangguan koneksi ke basis data. Pastikan layanan MySQL aktif dan tabel buku_tamu tersedia.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Tamu Digital Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <header class="mb-4 border-bottom pb-3">
                <h1 class="h3 fw-bold text-primary mb-1">Buku Tamu Digital Perpustakaan</h1>
                <p class="text-muted mb-0">Silakan isi buku tamu untuk mencatat kunjungan dan saran Anda.</p>
            </header>

            <?php if ($dbError !== null): ?>
                <div class="alert alert-danger" role="alert">
                    <?= e($dbError) ?>
                </div>
            <?php endif; ?>

            <?php if ($flashSuccess !== null): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= e($flashSuccess) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($errors['csrf'])): ?>
                <div class="alert alert-danger" role="alert">
                    <?= e($errors['csrf']) ?>
                </div>
            <?php endif; ?>

            <!-- Bagian 1: Formulir Penulisan Pesan -->
            <section class="card shadow-sm mb-5">
                <div class="card-header bg-white py-3">
                    <h2 class="h5 mb-0 fw-semibold">Tulis Pesan Kunjungan</h2>
                </div>
                <div class="card-body">
                    <form action="guestbook.php" method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? '') ?>">

                        <div class="mb-3">
                            <label for="nama" class="form-label fw-medium">Nama Lengkap <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                class="form-control <?= isset($errors['nama']) ? 'is-invalid' : '' ?>"
                                id="nama"
                                name="nama"
                                value="<?= e($old['nama']) ?>"
                                placeholder="Masukkan nama lengkap Anda"
                                required
                            >
                            <?php if (isset($errors['nama'])): ?>
                                <div class="invalid-feedback"><?= e($errors['nama']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-medium">Alamat Email <span class="text-danger">*</span></label>
                            <input
                                type="email"
                                class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                id="email"
                                name="email"
                                value="<?= e($old['email']) ?>"
                                placeholder="nama@contoh.com"
                                required
                            >
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="pesan" class="form-label fw-medium">Pesan / Kesan <span class="text-danger">*</span></label>
                            <textarea
                                class="form-control <?= isset($errors['pesan']) ? 'is-invalid' : '' ?>"
                                id="pesan"
                                name="pesan"
                                rows="3"
                                placeholder="Tuliskan pesan Anda (minimal 5 karakter)"
                                required
                            ><?= e($old['pesan']) ?></textarea>
                            <?php if (isset($errors['pesan'])): ?>
                                <div class="invalid-feedback"><?= e($errors['pesan']) ?></div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary px-4">Kirim Pesan</button>
                    </form>
                </div>
            </section>

            <!-- Bagian 2: Tabel Daftar Pesan -->
            <section class="card shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-semibold">Daftar Pesan Pengunjung</h2>
                    <span class="badge bg-secondary"><?= count($daftarPesan) ?> Pesan</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($daftarPesan)): ?>
                        <p class="text-muted text-center py-4 mb-0">Belum ada pesan yang tercatat di buku tamu.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="ps-3" style="width: 5%;">No</th>
                                        <th scope="col" style="width: 22%;">Nama</th>
                                        <th scope="col" style="width: 23%;">Email</th>
                                        <th scope="col" style="width: 32%;">Pesan</th>
                                        <th scope="col" class="pe-3" style="width: 18%;">Tanggal Kirim</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($daftarPesan as $index => $row): ?>
                                        <tr>
                                            <td class="ps-3"><?= $index + 1 ?></td>
                                            <td class="fw-medium"><?= e((string) $row['nama']) ?></td>
                                            <td><?= e((string) $row['email']) ?></td>
                                            <td><?= nl2br(e((string) $row['pesan'])) ?></td>
                                            <td class="pe-3 text-muted small"><?= e((string) $row['tanggal_kirim']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>