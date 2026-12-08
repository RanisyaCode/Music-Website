
<?php
$judulHalaman = $judulHalaman ?? 'Dashboard';

$namaAdmin = $_SESSION['name'] ?? 'Administrator';
$fotoAdmin = null;

// Ambil data profil admin.
if (
    isset($conn, $_SESSION['user_id']) &&
    ($_SESSION['role'] ?? '') === 'admin'
) {
    try {
        $stmtAdmin = $conn->prepare("
            SELECT name, avatar
            FROM users
            WHERE id = :id AND role = 'admin'
            LIMIT 1
        ");

        $stmtAdmin->execute([
            ':id' => $_SESSION['user_id']
        ]);

        $dataAdmin = $stmtAdmin->fetch(PDO::FETCH_ASSOC);

        if ($dataAdmin) {
            $namaAdmin = $dataAdmin['name'];
            $fotoAdmin = $dataAdmin['avatar'];
        }
    } catch (PDOException $e) {
        // Gunakan data session jika query gagal.
    }
}

$inisialAdmin = mb_strtoupper(
    mb_substr(trim($namaAdmin), 0, 1, 'UTF-8'),
    'UTF-8'
);

$alamatFotoAdmin = '';

if (!empty($fotoAdmin)) {
    $alamatFotoAdmin = '/assets/images/' .
        rawurlencode(basename($fotoAdmin));
}
?>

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

        <a
            href="/admin/profile.php"
            class="ikon-admin tautan-profil-admin"
            title="Profil Admin"
            aria-label="Buka profil admin"
        >
            <?php if ($alamatFotoAdmin !== ''): ?>

                <img
                    src="<?= htmlspecialchars($alamatFotoAdmin, ENT_QUOTES, 'UTF-8'); ?>"
                    alt="Foto profil admin"
                    class="foto-profil-navbar-admin"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >

                <span
                    class="inisial-profil-admin"
                    style="display:none;"
                >
                    <?= htmlspecialchars($inisialAdmin, ENT_QUOTES, 'UTF-8'); ?>
                </span>

            <?php else: ?>

                <span class="inisial-profil-admin">
                    <?= htmlspecialchars($inisialAdmin, ENT_QUOTES, 'UTF-8'); ?>
                </span>

            <?php endif; ?>
        </a>

    </div>

</header>
