<?php
session_start();

require_once "../../config/database.php";

// Pastikan hanya admin yang bisa masuk
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$adminName = $_SESSION['name'] ?? 'Administrator';
$kataKunci = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? '';

// Fungsi untuk mengamankan tulisan
function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Mengambil data pengguna
$sql = "
    SELECT
        id,
        name,
        username,
        email,
        role,
        created_at
    FROM users
";

if ($kataKunci !== '') {
    $sql .= "
        WHERE name LIKE :cari
        OR username LIKE :cari
        OR email LIKE :cari
    ";
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);

if ($kataKunci !== '') {
    $stmt->bindValue(':cari', '%' . $kataKunci . '%');
}

$stmt->execute();
$daftarPengguna = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Menghitung jumlah seluruh pengguna
$totalPengguna = (int) $conn->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();

// Menghitung jumlah admin
$totalAdmin = (int) $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
)->fetchColumn();

// Menghitung jumlah user
$totalUser = (int) $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'user'"
)->fetchColumn();

// Menghitung jumlah artis
$totalArtis = (int) $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'artist'"
)->fetchColumn();

// Menghitung nomor urut
$nomorAwal = 1;

$fileCssTambahan = 'assets/css/kelola-pengguna.css';
$fileJsTambahan = 'assets/js/kelola-pengguna.js';


include "../../includes/header.php";

?>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <?php include "../../includes/sidebar_admin.php"; ?>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOPBAR -->
        <?php include "../../includes/navbar.php"; ?>

        <!-- CONTENT -->
        <section class="dashboard-content">

            <!-- HEADER HALAMAN -->
            <div class="welcome-section">

                <div>
                    <p class="welcome-date">
                        <i class="bi bi-stars"></i>
                        MANAJEMEN AKUN SONORA
                    </p>

                    <h1>Data Pengguna</h1>

                    <p>
                        Kelola akun pengguna, pantau informasi anggota,
                        dan atur hak akses akun SONORA.
                    </p>
                </div>

                <div class="welcome-decoration">
                    <i class="bi bi-people-fill"></i>
                    <span>SONORA MEMBERS</span>
                </div>

            </div>

            <!-- RINGKASAN -->
            <div class="section-heading">

                <div>
                    <h5>Ringkasan Pengguna</h5>
                    <p>Informasi jumlah akun yang terdaftar di SONORA.</p>
                </div>

                <span class="update-label">
                    <i class="bi bi-arrow-repeat"></i>
                    Data terbaru
                </span>

            </div>

            <div class="stats-grid pengguna-stats">

                <!-- TOTAL PENGGUNA -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-purple">
                            <i class="bi bi-people-fill"></i>
                        </div>

                        <span class="stat-tag">Pengguna</span>
                    </div>

                    <h2><?= number_format($totalPengguna); ?></h2>

                    <p>Total akun terdaftar</p>

                    <div class="stat-bottom">
                        <i class="bi bi-person-lines-fill"></i>
                        Seluruh anggota SONORA
                    </div>

                </div>

                <!-- TOTAL ARTIS -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-purple">
                            <i class="bi bi-mic-fill"></i>
                        </div>

                        <span class="stat-tag">Artis</span>
                    </div>

                    <h2><?= number_format($totalArtis); ?></h2>

                    <p>Total akun artis</p>

                    <div class="stat-bottom">
                        <i class="bi bi-music-note-beamed"></i>
                        Kreator musik SONORA
                    </div>

                </div>

                <!-- TOTAL ADMIN -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-blue">
                            <i class="bi bi-shield-lock-fill"></i>
                        </div>

                        <span class="stat-tag">Admin</span>
                    </div>

                    <h2><?= number_format($totalAdmin); ?></h2>

                    <p>Total akun admin</p>

                    <div class="stat-bottom">
                        <i class="bi bi-shield-check"></i>
                        Pengelola website
                    </div>

                </div>

                <!-- TOTAL USER -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-green">
                            <i class="bi bi-person-fill"></i>
                        </div>

                        <span class="stat-tag">User</span>
                    </div>

                    <h2><?= number_format($totalUser); ?></h2>

                    <p>Total akun pengguna</p>

                    <div class="stat-bottom">
                        <i class="bi bi-headphones"></i>
                        Anggota SONORA
                    </div>

                </div>

            </div>

            <!-- DAFTAR PENGGUNA -->
            <div class="section-heading users-heading">

                <div>
                    <h5>Daftar Pengguna</h5>
                    <p>Kelola seluruh akun yang terdaftar di SONORA.</p>
                </div>

                <a href="add.php" class="tombol-tambah-pengguna">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Pengguna
                </a>

            </div>

            <!-- PENCARIAN -->
            <div class="pencarian-pengguna">

                <form action="" method="GET">

                    <div class="input-pencarian-pengguna">
                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="cari"
                            placeholder="Cari nama, username, atau email..."
                            value="<?= aman($kataKunci); ?>"
                        >

                        <?php if ($kataKunci !== ''): ?>
                            <a href="index.php" class="hapus-pencarian-pengguna">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>

                    </div>

                    <button type="submit" class="tombol-cari-pengguna">
                        Cari
                    </button>

                </form>

            </div>

            <!-- TABEL DESKTOP -->
            <div class="table-card desktop-pengguna">

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Pengguna</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Peran</th>
                                <th>Bergabung</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (!empty($daftarPengguna)): ?>

                            <?php foreach ($daftarPengguna as $nomor => $pengguna): ?>

                                <tr>

                                    <td><?= $nomor + 1; ?></td>

                                    <td>
                                        <div class="pengguna-cell">

                                            <div class="avatar-pengguna">
                                                <i class="bi bi-person-fill"></i>
                                            </div>

                                            <strong>
                                                <?= aman($pengguna['name']); ?>
                                            </strong>

                                        </div>
                                    </td>

                                    <td>
                                        @<?= aman($pengguna['username']); ?>
                                    </td>

                                    <td>
                                        <?= aman($pengguna['email']); ?>
                                    </td>

                                    <td>
                                        <span class="label-peran <?= 
                                            $pengguna['role'] === 'admin' ? 'peran-admin' : 
                                            ($pengguna['role'] === 'artist' ? 'peran-artis' : 'peran-user'); 
                                        ?>">
                                            <?= 
                                                $pengguna['role'] === 'admin' ? 'Admin' : 
                                                ($pengguna['role'] === 'artist' ? 'Artis' : 'User'); 
                                            ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= !empty($pengguna['created_at'])
                                            ? date('d M Y', strtotime($pengguna['created_at']))
                                            : '-'; ?>
                                    </td>

                                    <td>
                                        <div class="aksi-pengguna">

                                            <a
                                                href="edit.php?id=<?= (int) $pengguna['id']; ?>"
                                                class="tombol-edit-pengguna"
                                                title="Ubah peran"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            <form
                                                action="delete.php"
                                                method="POST"
                                                class="form-hapus-pengguna"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $pengguna['id']; ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="tombol-hapus-pengguna"
                                                    title="Hapus pengguna"
                                                >
                                                    <i class="bi bi-trash3"></i>
                                                </button>

                                            </form>

                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="empty-data">
                                    <i class="bi bi-people"></i>
                                    <p>
                                        <?= $kataKunci !== ''
                                            ? 'Pengguna tidak ditemukan.'
                                            : 'Belum ada pengguna yang terdaftar.'; ?>
                                    </p>
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <div class="table-footer">

                    <span>
                        Menampilkan <?= count($daftarPengguna); ?>
                        dari <?= number_format($totalPengguna); ?> pengguna
                    </span>

                    <span class="table-footer-brand">
                        <i class="bi bi-soundwave"></i> SONORA
                    </span>

                </div>

            </div>

            <!-- TAMPILAN MOBILE -->
            <div class="mobile-pengguna">

                <?php if (!empty($daftarPengguna)): ?>

                    <?php foreach ($daftarPengguna as $nomor => $pengguna): ?>

                        <div class="mobile-pengguna-card">

                            <div class="mobile-pengguna-atas">

                                <div class="mobile-pengguna-info">

                                    <div class="mobile-avatar-pengguna">
                                        <i class="bi bi-person-fill"></i>
                                    </div>

                                    <div class="mobile-pengguna-nama">

                                        <strong>
                                            <?= aman($pengguna['name']); ?>
                                        </strong>

                                        <span>
                                            @<?= aman($pengguna['username']); ?>
                                        </span>

                                    </div>

                                </div>

                                <span class="label-peran <?= 
                                    $pengguna['role'] === 'admin' ? 'peran-admin' : 
                                    ($pengguna['role'] === 'artist' ? 'peran-artis' : 'peran-user'); 
                                ?>">
                                    <?= 
                                        $pengguna['role'] === 'admin' ? 'Admin' : 
                                        ($pengguna['role'] === 'artist' ? 'Artis' : 'User'); 
                                    ?>
                                </span>

                            </div>

                            <div class="mobile-pengguna-detail">

                                <div>
                                    <span>Email</span>
                                    <strong><?= aman($pengguna['email']); ?></strong>
                                </div>

                                <div>
                                    <span>Tanggal Bergabung</span>
                                    <strong>
                                        <?= !empty($pengguna['created_at'])
                                            ? date('d M Y', strtotime($pengguna['created_at']))
                                            : '-'; ?>
                                    </strong>
                                </div>

                            </div>

                            <div class="mobile-pengguna-aksi">

                                <a href="edit.php?id=<?= (int) $pengguna['id']; ?>">
                                    <i class="bi bi-pencil-square"></i>
                                    Ubah Peran
                                </a>

                                <form action="delete.php" method="POST" class="form-hapus-pengguna">

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $pengguna['id']; ?>"
                                    >

                                    <button type="submit">
                                        <i class="bi bi-trash3"></i>
                                        Hapus
                                    </button>

                                </form>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="mobile-empty-pengguna">
                        <i class="bi bi-people"></i>
                        <p>
                            <?= $kataKunci !== ''
                                ? 'Pengguna tidak ditemukan.'
                                : 'Belum ada pengguna yang terdaftar.'; ?>
                        </p>
                    </div>

                <?php endif; ?>

            </div>

            <!-- FOOTER -->
            <footer class="dashboard-footer">

                <span>
                    © <?= date('Y'); ?> SONORA Music Website.
                </span>

                <span>
                    Dibuat dengan <i class="bi bi-heart-fill"></i>
                    untuk pecinta musik.
                </span>

            </footer>

        </section>

    </main>

</div>

<!-- SWEETALERT -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php include "../../includes/footer.php"; ?>

</body>
</html>
