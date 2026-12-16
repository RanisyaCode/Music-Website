
<?php
session_start();

require_once "../../config/database.php";

// ==========================================
// CEK AKSES ADMIN
// ==========================================
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../../auth/login.php");
    exit;
}

// ==========================================
// FUNGSI KEAMANAN OUTPUT
// ==========================================
function amanArtis($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// ==========================================
// PENCARIAN ARTIS
// ==========================================
$kataKunci = trim($_GET['cari'] ?? '');

// ==========================================
// AMBIL SELURUH DATA ARTIS
// ==========================================
$sql = "
    SELECT *
    FROM artists
    WHERE artist_name LIKE :cari
    ORDER BY
        CASE
            WHEN status = 'menunggu' THEN 1
            WHEN status = 'disetujui' THEN 2
            WHEN status = 'ditolak' THEN 3
            ELSE 4
        END,
        id DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute([
    ':cari' => '%' . $kataKunci . '%'
]);

$daftarArtis = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// HITUNG JUMLAH ARTIS BERDASARKAN STATUS
// ==========================================
$totalArtis = (int) $conn->query("
    SELECT COUNT(*)
    FROM artists
")->fetchColumn();

$totalMenunggu = (int) $conn->query("
    SELECT COUNT(*)
    FROM artists
    WHERE status = 'menunggu'
    AND user_id IS NOT NULL
")->fetchColumn();

$totalDisetujui = (int) $conn->query("
    SELECT COUNT(*)
    FROM artists
    WHERE status = 'disetujui'
")->fetchColumn();

$totalDitolak = (int) $conn->query("
    SELECT COUNT(*)
    FROM artists
    WHERE status = 'ditolak'
")->fetchColumn();

// ==========================================
// PESAN SETELAH AKSI
// ==========================================
$pesan = $_GET['pesan'] ?? '';

// ==========================================
// PENGATURAN HALAMAN
// ==========================================
$judulHalaman = 'Kelola Artis';
$jenisHalaman = 'admin';
$fileCssTambahan = 'assets/css/kelola-artis.css';
$fileJsTambahan = 'assets/js/kelola-artis.js';

include "../../includes/header.php";
?>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <?php include "../../includes/sidebar_admin.php"; ?>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <!-- NAVBAR -->
        <?php include "../../includes/navbar.php"; ?>

        <!-- ISI HALAMAN -->
        <section class="dashboard-content">

            <!-- ==================================
                 HEADER HALAMAN
            =================================== -->
            <div class="welcome-section">

                <div>
                    <p class="welcome-date">
                        <i class="bi bi-stars"></i>
                        MANAJEMEN MUSIK SONORA
                    </p>

                    <h1>Kelola Artis</h1>

                    <p>
                        Kelola informasi artis dan persetujuan
                        pendaftaran artis di SONORA.
                    </p>
                </div>

                <div class="welcome-decoration">
                    <i class="bi bi-mic-fill"></i>
                    <span>ARTISTS</span>
                </div>

            </div>

            <!-- ==================================
                 RINGKASAN ARTIS
            =================================== -->
            <div class="section-heading">

                <div>
                    <h5>Ringkasan Artis</h5>
                    <p>
                        Informasi jumlah artis berdasarkan status pendaftaran.
                    </p>
                </div>

                <span class="update-label">
                    <i class="bi bi-arrow-repeat"></i>
                    Data terbaru
                </span>

            </div>

            <div class="stats-grid">

                <!-- TOTAL ARTIS -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-pink">
                            <i class="bi bi-mic-fill"></i>
                        </div>

                        <span class="stat-tag">Total</span>
                    </div>

                    <h2><?= number_format($totalArtis) ?></h2>

                    <p>Total artis terdaftar</p>

                    <div class="stat-bottom">
                        <i class="bi bi-person-music"></i>
                        Data artis SONORA
                    </div>

                </div>

                <!-- MENUNGGU -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-orange">
                            <i class="bi bi-clock-history"></i>
                        </div>

                        <span class="stat-tag">Menunggu</span>
                    </div>

                    <h2><?= number_format($totalMenunggu) ?></h2>

                    <p>Menunggu persetujuan</p>

                    <div class="stat-bottom">
                        <i class="bi bi-hourglass-split"></i>
                        Pendaftaran baru
                    </div>

                </div>

                <!-- DISETUJUI -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-blue">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>

                        <span class="stat-tag">Disetujui</span>
                    </div>

                    <h2><?= number_format($totalDisetujui) ?></h2>

                    <p>Artis aktif</p>

                    <div class="stat-bottom">
                        <i class="bi bi-patch-check-fill"></i>
                        Dapat mengelola lagu
                    </div>

                </div>

                <!-- DITOLAK -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-red">
                            <i class="bi bi-x-circle-fill"></i>
                        </div>

                        <span class="stat-tag">Ditolak</span>
                    </div>

                    <h2><?= number_format($totalDitolak) ?></h2>

                    <p>Pendaftaran ditolak</p>

                    <div class="stat-bottom">
                        <i class="bi bi-info-circle"></i>
                        Tidak dapat masuk
                    </div>

                </div>

            </div>

            <!-- ==================================
                 DAFTAR ARTIS
            =================================== -->
            <div class="section-heading users-heading">

                <div>
                    <h5>Daftar Artis</h5>
                    <p>
                        Kelola informasi dan status pendaftaran artis.
                    </p>
                </div>

                <a href="add.php" class="tombol-tambah-artis">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Artis
                </a>

            </div>

            <!-- ==================================
                 PENCARIAN
            =================================== -->
            <div class="pencarian-artis">

                <form action="" method="GET">

                    <div class="input-pencarian-artis">

                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="cari"
                            placeholder="Cari nama artis..."
                            value="<?= amanArtis($kataKunci) ?>"
                        >

                        <?php if ($kataKunci !== ''): ?>
                            <a
                                href="index.php"
                                class="hapus-pencarian-artis"
                                aria-label="Hapus pencarian"
                            >
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>

                    </div>

                    <button type="submit" class="tombol-cari-artis">
                        Cari
                    </button>

                </form>

            </div>

            <!-- ==================================
                 TABEL DESKTOP
            =================================== -->
            <div class="table-card desktop-artis">

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Artis</th>
                                <th>Biografi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($daftarArtis)): ?>

                                <?php foreach ($daftarArtis as $nomor => $artis): ?>

                                    <?php
                                    $statusArtis = $artis['status'] ?? '';
                                    $namaArtis = $artis['artist_name'] ?? '';
                                    $fotoArtis = !empty($artis['image'])
                                        ? '../../assets/images/' . rawurlencode(basename($artis['image']))
                                        : '';
                                    ?>

                                    <tr>

                                        <td><?= $nomor + 1 ?></td>

                                        <!-- IDENTITAS ARTIS -->
                                        <td>
                                            <div class="artis-cell">

                                                <?php if ($fotoArtis !== ''): ?>

                                                    <img
                                                        src="<?= amanArtis($fotoArtis) ?>"
                                                        alt="Foto <?= amanArtis($namaArtis) ?>"
                                                        class="foto-artis"
                                                    >

                                                <?php else: ?>

                                                    <div class="avatar-artis">
                                                        <i class="bi bi-person-fill"></i>
                                                    </div>

                                                <?php endif; ?>

                                                <strong>
                                                    <?= amanArtis($namaArtis) ?>
                                                </strong>

                                            </div>
                                        </td>

                                        <!-- BIOGRAFI -->
                                        <td>
                                            <span class="teks-biografi-artis">
                                                <?= !empty($artis['bio'])
                                                    ? amanArtis(mb_strimwidth($artis['bio'], 0, 90, '...'))
                                                    : 'Belum ada biografi' ?>
                                            </span>
                                        </td>

                                        <!-- STATUS -->
                                        <td>

                                            <?php if ($statusArtis === 'menunggu'): ?>

                                                <span class="status-artis status-menunggu">
                                                    <i class="bi bi-clock"></i>
                                                    Menunggu
                                                </span>

                                            <?php elseif ($statusArtis === 'disetujui'): ?>

                                                <span class="status-artis status-disetujui">
                                                    <i class="bi bi-check-circle"></i>
                                                    Disetujui
                                                </span>

                                            <?php else: ?>

                                                <span class="status-artis status-ditolak">
                                                    <i class="bi bi-x-circle"></i>
                                                    Ditolak
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <!-- AKSI -->
                                        <td>
                                            <div class="aksi-artis">

                                                <?php if (!empty($artis['user_id'])): ?>

                                                    <?php if ($statusArtis !== 'disetujui'): ?>

                                                        <form
                                                            action="approve.php"
                                                            method="POST"
                                                            class="form-konfirmasi-status"
                                                            data-judul="Setujui pendaftaran artis?"
                                                            data-pesan="Artis ini akan mendapatkan akses ke dashboard Artis SONORA."
                                                        >

                                                            <input
                                                                type="hidden"
                                                                name="id"
                                                                value="<?= (int) $artis['id'] ?>"
                                                            >

                                                            <button
                                                                type="submit"
                                                                class="tombol-setujui-artis"
                                                                title="Setujui artis"
                                                            >
                                                                <i class="bi bi-check-lg"></i>
                                                            </button>

                                                        </form>

                                                    <?php endif; ?>

                                                    <?php if ($statusArtis !== 'ditolak'): ?>

                                                        <form
                                                            action="reject.php"
                                                            method="POST"
                                                            class="form-konfirmasi-status"
                                                            data-judul="Tolak pendaftaran artis?"
                                                            data-pesan="Artis ini tidak akan dapat masuk ke dashboard Artis SONORA."
                                                        >

                                                            <input
                                                                type="hidden"
                                                                name="id"
                                                                value="<?= (int) $artis['id'] ?>"
                                                            >

                                                            <button
                                                                type="submit"
                                                                class="tombol-tolak-artis"
                                                                title="Tolak artis"
                                                            >
                                                                <i class="bi bi-x-lg"></i>
                                                            </button>

                                                        </form>

                                                    <?php endif; ?>

                                                <?php else: ?>

                                                    <a
                                                        href="edit.php?id=<?= (int) $artis['id'] ?>"
                                                        class="tombol-edit-artis"
                                                        title="Edit artis"
                                                    >
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>

                                                    <form
                                                        action="delete.php"
                                                        method="POST"
                                                        class="form-hapus-artis"
                                                    >

                                                        <input
                                                            type="hidden"
                                                            name="id"
                                                            value="<?= (int) $artis['id'] ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            class="tombol-hapus-artis"
                                                            title="Hapus artis"
                                                        >
                                                            <i class="bi bi-trash3"></i>
                                                        </button>

                                                    </form>

                                                <?php endif; ?>

                                            </div>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="5" class="empty-data">

                                        <i class="bi bi-mic"></i>

                                        <p>
                                            <?= $kataKunci !== ''
                                                ? 'Artis tidak ditemukan.'
                                                : 'Belum ada data artis.' ?>
                                        </p>

                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <div class="table-footer">

                    <span>
                        Menampilkan <?= count($daftarArtis) ?> dari
                        <?= $totalArtis ?> artis
                    </span>

                    <span class="table-footer-brand">
                        <i class="bi bi-soundwave"></i>
                        SONORA
                    </span>

                </div>

            </div>

            <!-- ==================================
                 TAMPILAN MOBILE
            =================================== -->
            <div class="mobile-artis">

                <?php if (!empty($daftarArtis)): ?>

                    <?php foreach ($daftarArtis as $nomor => $artis): ?>

                        <?php
                        $statusArtis = $artis['status'] ?? '';
                        $namaArtis = $artis['artist_name'] ?? '';
                        $fotoArtis = !empty($artis['image'])
                            ? '../../assets/images/' . rawurlencode(basename($artis['image']))
                            : '';
                        ?>

                        <div class="mobile-artis-card">

                            <!-- IDENTITAS ARTIS -->
                            <div class="mobile-artis-top">

                                <div class="mobile-artis-info">

                                    <?php if ($fotoArtis !== ''): ?>

                                        <img
                                            src="<?= amanArtis($fotoArtis) ?>"
                                            alt="Foto <?= amanArtis($namaArtis) ?>"
                                            class="mobile-foto-artis"
                                        >

                                    <?php else: ?>

                                        <div class="mobile-avatar-artis">
                                            <i class="bi bi-person-fill"></i>
                                        </div>

                                    <?php endif; ?>

                                    <div>
                                        <strong>
                                            <?= amanArtis($namaArtis) ?>
                                        </strong>

                                        <span>Artis SONORA</span>
                                    </div>

                                </div>

                                <span class="nomor-artis">
                                    #<?= $nomor + 1 ?>
                                </span>

                            </div>

                            <!-- STATUS -->
                            <div class="mobile-status-artis">

                                <span>Status</span>

                                <?php if ($statusArtis === 'menunggu'): ?>

                                    <span class="status-artis status-menunggu">
                                        <i class="bi bi-clock"></i>
                                        Menunggu
                                    </span>

                                <?php elseif ($statusArtis === 'disetujui'): ?>

                                    <span class="status-artis status-disetujui">
                                        <i class="bi bi-check-circle"></i>
                                        Disetujui
                                    </span>

                                <?php else: ?>

                                    <span class="status-artis status-ditolak">
                                        <i class="bi bi-x-circle"></i>
                                        Ditolak
                                    </span>

                                <?php endif; ?>

                            </div>

                            <!-- BIOGRAFI -->
                            <div class="mobile-artis-bio">

                                <span>Biografi</span>

                                <p>
                                    <?= !empty($artis['bio'])
                                        ? amanArtis(mb_strimwidth($artis['bio'], 0, 120, '...'))
                                        : 'Belum ada biografi.' ?>
                                </p>

                            </div>

                            <!-- AKSI -->
                            <div class="mobile-artis-aksi">

                                <?php if (!empty($artis['user_id'])): ?>

                                    <?php if ($statusArtis !== 'disetujui'): ?>

                                        <form
                                            action="approve.php"
                                            method="POST"
                                            class="form-konfirmasi-status"
                                            data-judul="Setujui pendaftaran artis?"
                                            data-pesan="Artis ini akan mendapatkan akses ke dashboard Artis SONORA."
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $artis['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="tombol-setujui-artis"
                                            >
                                                <i class="bi bi-check-lg"></i>
                                                Setujui
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                    <?php if ($statusArtis !== 'ditolak'): ?>

                                        <form
                                            action="reject.php"
                                            method="POST"
                                            class="form-konfirmasi-status"
                                            data-judul="Tolak pendaftaran artis?"
                                            data-pesan="Artis ini tidak akan dapat masuk ke dashboard Artis SONORA."
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $artis['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="tombol-tolak-artis"
                                            >
                                                <i class="bi bi-x-lg"></i>
                                                Tolak
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                <?php else: ?>

                                    <a href="edit.php?id=<?= (int) $artis['id'] ?>">
                                        <i class="bi bi-pencil-square"></i>
                                        Edit
                                    </a>

                                    <form
                                        action="delete.php"
                                        method="POST"
                                        class="form-hapus-artis"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $artis['id'] ?>"
                                        >

                                        <button type="submit">
                                            <i class="bi bi-trash3"></i>
                                            Hapus
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="mobile-empty-artis">
                        <i class="bi bi-mic"></i>

                        <p>
                            <?= $kataKunci !== ''
                                ? 'Artis tidak ditemukan.'
                                : 'Belum ada data artis.' ?>
                        </p>
                    </div>

                <?php endif; ?>

            </div>

            <!-- ==================================
                 FOOTER
            =================================== -->
            <footer class="dashboard-footer">

                <span>
                    © <?= date('Y') ?> SONORA Music Website.
                </span>

                <span>
                    Dibuat dengan
                    <i class="bi bi-heart-fill"></i>
                    untuk pecinta musik.
                </span>

            </footer>

        </section>

    </main>

</div>

<?php include "../../includes/footer.php"; ?>

<!-- ==========================================
     NOTIFIKASI SETELAH AKSI
=========================================== -->
<?php if ($pesan === 'berhasil_disetujui'): ?>

    <script>
        Swal.fire({
            icon: "success",
            title: "Pendaftaran Disetujui!",
            text: "Artis berhasil disetujui dan sekarang dapat mengakses dashboard.",
            background: "#111c30",
            color: "#f4f7ff",
            confirmButtonColor: "#1b9b68",
            confirmButtonText: "Oke"
        });
    </script>

<?php elseif ($pesan === 'berhasil_ditolak'): ?>

    <script>
        Swal.fire({
            icon: "success",
            title: "Pendaftaran Ditolak!",
            text: "Status pendaftaran artis berhasil diubah.",
            background: "#111c30",
            color: "#f4f7ff",
            confirmButtonColor: "#477cff",
            confirmButtonText: "Oke"
        });
    </script>

<?php elseif ($pesan === 'gagal'): ?>

    <script>
        Swal.fire({
            icon: "error",
            title: "Gagal Memproses!",
            text: "Terjadi kesalahan saat mengubah status artis.",
            background: "#111c30",
            color: "#f4f7ff",
            confirmButtonColor: "#d94b4b",
            confirmButtonText: "Tutup"
        });
    </script>

<?php endif; ?>
</body>
</html>
