
<?php
$judulHalaman = $judulHalaman ?? 'Dashboard';

$peranPengguna = $_SESSION['role'] ?? 'user';
$idPengguna = $_SESSION['user_id'] ?? null;

$namaPengguna = $_SESSION['name'] ?? 'Pengguna';
$fotoPengguna = null;

// Ambil profil sesuai akun yang sedang login.
if (isset($conn, $idPengguna)) {
    try {

        // Khusus role artis: ambil foto dari tabel artists.
        if (in_array($peranPengguna, ['artist', 'artis'], true)) {

            $stmtProfil = $conn->prepare("
                SELECT 
                    u.name,
                    a.image AS foto_profil
                FROM users u
                LEFT JOIN artists a ON a.user_id = u.id
                WHERE u.id = :id
                LIMIT 1
            ");

            $stmtProfil->execute([
                ':id' => $idPengguna
            ]);

            $dataProfil = $stmtProfil->fetch(PDO::FETCH_ASSOC);

            if ($dataProfil) {
                $namaPengguna = $dataProfil['name'];
                $fotoPengguna = $dataProfil['foto_profil'];
            }

        } else {

            // Admin dan user tetap menggunakan query sebelumnya.
            $stmtProfil = $conn->prepare("
                SELECT name, avatar
                FROM users
                WHERE id = :id AND role = :role
                LIMIT 1
            ");

            $stmtProfil->execute([
                ':id' => $idPengguna,
                ':role' => $peranPengguna
            ]);

            $dataProfil = $stmtProfil->fetch(PDO::FETCH_ASSOC);

            if ($dataProfil) {
                $namaPengguna = $dataProfil['name'];
                $fotoPengguna = $dataProfil['avatar'];
            }
        }

    } catch (PDOException $e) {
        // Gunakan data dari session jika query gagal.
    }
}

// Tentukan label dan alamat profil.
if ($peranPengguna === 'admin') {
    $labelPeran = 'Administrator';
    $alamatProfil = SONORA_URL . '/admin/profile.php';

} elseif (in_array($peranPengguna, ['artist', 'artis'], true)) {
    $labelPeran = 'Artis SONORA';
    $alamatProfil = SONORA_URL . '/artist/profile.php';

} else {
    $labelPeran = 'Member SONORA';
    $alamatProfil = SONORA_URL . '/user/profile.php';
}

// Inisial nama pengguna.
$inisialPengguna = mb_strtoupper(
    mb_substr(trim($namaPengguna), 0, 1, 'UTF-8'),
    'UTF-8'
);

// Alamat foto profil.
$alamatFoto = '';

if (!empty($fotoPengguna)) {
    $alamatFoto = SONORA_URL . '/assets/images/' .
        rawurlencode(basename($fotoPengguna));
}
?>

<?php if ($peranPengguna === 'admin'): ?>

    <header class="navbar-admin">

        <div class="navbar-admin-kiri">

            <button
                type="button"
                class="menu-toggle"
                id="menuToggle"
                aria-label="Buka menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <div class="judul-halaman-admin">
                <div class="breadcrumb-admin">
                    <span>Halaman</span>
                    <span>/</span>
                    <span><?= htmlspecialchars($judulHalaman, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>

                <h5><?= htmlspecialchars($judulHalaman, ENT_QUOTES, 'UTF-8'); ?></h5>
            </div>

        </div>

        <div class="navbar-admin-kanan">

            <div class="status-admin">
                <span class="titik-status-admin"></span>
                <span>Admin Aktif</span>
            </div>

            <a href="<?= htmlspecialchars($alamatProfil, ENT_QUOTES, 'UTF-8'); ?>"
               class="ikon-admin tautan-profil-admin"
               title="Profil Admin">
               title="Profil Admin">

                <?php if ($alamatFoto !== ''): ?>
                    <img
                        src="<?= htmlspecialchars($alamatFoto, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="Foto profil"
                        class="foto-profil-navbar-admin"
                    >
                <?php else: ?>
                    <span class="inisial-profil-admin">
                        <?= htmlspecialchars($inisialPengguna, ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                <?php endif; ?>

            </a>

        </div>

    </header>

<?php else: ?>

    <header class="bilah-atas">

        <div class="bilah-atas-kiri">

            <button
                type="button"
                class="tombol-menu"
                id="tombolMenu"
                aria-label="Buka menu"
            >
                <i class="bi bi-list"></i>
            </button>

            <div class="judul-halaman">
                <span>RUANG MUSIKMU</span>
                <h2><?= htmlspecialchars($judulHalaman, ENT_QUOTES, 'UTF-8'); ?></h2>
            </div>

        </div>

        <a href="<?= htmlspecialchars($alamatProfil, ENT_QUOTES, 'UTF-8'); ?>"
            class="profil-pengguna"
            style="<?= $judulHalaman === 'Dashboard' ? 'position: relative; left: 90px;' : ''; ?>">

            <div class="foto-pengguna">

                <?php if ($alamatFoto !== ''): ?>
                    <img
                        src="<?= htmlspecialchars($alamatFoto, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="Foto profil pengguna"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                    >

                    <span class="inisial-pengguna" style="display:none;">
                        <?= htmlspecialchars($inisialPengguna, ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                <?php else: ?>
                    <span class="inisial-pengguna">
                        <?= htmlspecialchars($inisialPengguna, ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                <?php endif; ?>

            </div>

            <div class="info-pengguna">
                <strong><?= htmlspecialchars($namaPengguna, ENT_QUOTES, 'UTF-8'); ?></strong>
                <span><?= htmlspecialchars($labelPeran, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>

        </a>

    </header>

<?php endif; ?>
