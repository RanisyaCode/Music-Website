
<?php
session_start();

require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../config/database.php';

// Pastikan hanya admin yang bisa masuk
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$adminName = $_SESSION['name'] ?? 'Administrator';

// Pengaturan halaman
$jenisHalaman = 'admin';
$judulHalaman = 'Dashboard';
$halamanAktif = 'dashboard';

// Menghitung jumlah data dengan aman
function countTable($conn, $tableName) {
    $allowedTables = ['users', 'songs', 'artists', 'albums'];

    if (!in_array($tableName, $allowedTables, true)) {
        return 0;
    }

    $check = $conn->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
        AND table_name = ?
    ");

    $check->execute([$tableName]);

    if ($check->fetchColumn() == 0) {
        return 0;
    }

    return (int) $conn->query("SELECT COUNT(*) FROM `$tableName`")->fetchColumn();
}

$totalUsers   = countTable($conn, 'users');
$totalSongs   = countTable($conn, 'songs');
$totalArtists = countTable($conn, 'artists');
$totalAlbums  = countTable($conn, 'albums');

// Mengambil 5 pengguna terbaru
$recentUsers = [];

try {
    $query = $conn->query("
        SELECT id, name, username, email, role, created_at
        FROM users
        ORDER BY id DESC
        LIMIT 5
    ");

    $recentUsers = $query->fetchAll();

} catch (PDOException $e) {
    $recentUsers = [];
}

// Memanggil header
require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- NAVBAR -->
        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <!-- CONTENT -->
        <section class="dashboard-content">

            <div class="welcome-section">

                <div>
                    <p class="welcome-date">
                        <i class="bi bi-stars"></i> PANEL ADMIN SONORA
                    </p>

                    <h1>
                        Halo, <?= htmlspecialchars($adminName) ?>! 👋
                    </h1>

                    <p>
                        Selamat datang kembali. Kelola seluruh konten musik
                        SONORA dengan mudah melalui dashboard ini.
                    </p>
                </div>

                <div class="welcome-decoration">
                    <i class="bi bi-soundwave"></i>
                    <span>SONORA</span>
                </div>

            </div>

            <!-- STATISTICS -->
            <div class="section-heading">

                <div>
                    <h5>Ringkasan Website</h5>
                    <p>Informasi data yang tersimpan di SONORA.</p>
                </div>

                <span class="update-label">
                    <i class="bi bi-arrow-repeat"></i> Data terbaru
                </span>

            </div>

            <div class="stats-grid">

                <!-- TOTAL PENGGUNA -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-blue">
                            <i class="bi bi-people-fill"></i>
                        </div>

                        <span class="stat-tag">Pengguna</span>
                    </div>

                    <h2><?= number_format($totalUsers) ?></h2>
                    <p>Total pengguna terdaftar</p>

                    <div class="stat-bottom">
                        <i class="bi bi-person-check-fill"></i>
                        Data akun SONORA
                    </div>

                </div>

                <!-- TOTAL LAGU -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-purple">
                            <i class="bi bi-music-note-beamed"></i>
                        </div>

                        <span class="stat-tag">Musik</span>
                    </div>

                    <h2><?= number_format($totalSongs) ?></h2>
                    <p>Total lagu tersedia</p>

                    <div class="stat-bottom">
                        <i class="bi bi-vinyl-fill"></i>
                        Koleksi musik
                    </div>

                </div>

                <!-- TOTAL ARTIS -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-pink">
                            <i class="bi bi-mic-fill"></i>
                        </div>

                        <span class="stat-tag">Artis</span>
                    </div>

                    <h2><?= number_format($totalArtists) ?></h2>
                    <p>Total artis terdaftar</p>

                    <div class="stat-bottom">
                        <i class="bi bi-person-music"></i>
                        Data artis
                    </div>

                </div>

                <!-- TOTAL ALBUM -->
                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-orange">
                            <i class="bi bi-disc-fill"></i>
                        </div>

                        <span class="stat-tag">Album</span>
                    </div>

                    <h2><?= number_format($totalAlbums) ?></h2>
                    <p>Total album tersedia</p>

                    <div class="stat-bottom">
                        <i class="bi bi-collection-fill"></i>
                        Koleksi album
                    </div>

                </div>

            </div>

            <!-- PENGGUNA TERBARU -->
            <div class="section-heading users-heading">

                <div>
                    <h5>Pengguna Terbaru</h5>
                    <p>Lima akun terakhir yang terdaftar di SONORA.</p>
                </div>

            </div>

            <!-- TAMPILAN DESKTOP: TABLE -->
            <div class="table-card desktop-users">

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead>
                            <tr>
                                <th>Pengguna</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Peran</th>
                                <th>Tanggal Daftar</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (!empty($recentUsers)): ?>

                            <?php foreach ($recentUsers as $user): ?>

                                <tr>

                                    <td>
                                        <div class="user-cell">

                                            <div class="user-avatar">
                                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                            </div>

                                            <strong>
                                                <?= htmlspecialchars($user['name']) ?>
                                            </strong>

                                        </div>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($user['username']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($user['email']) ?>
                                    </td>

                                    <td>

                                        <?php if ($user['role'] === 'admin'): ?>

                                            <span class="role-badge role-admin">
                                                Admin
                                            </span>

                                        <?php elseif ($user['role'] === 'artist'): ?>

                                            <span class="role-badge role-artist">
                                                Artis
                                            </span>

                                        <?php else: ?>

                                            <span class="role-badge role-user">
                                                User
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= !empty($user['created_at'])
                                            ? date('d M Y', strtotime($user['created_at']))
                                            : '-' ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" class="empty-data">
                                    Belum ada data pengguna.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <div class="table-footer">

                    <span>
                        Menampilkan maksimal 5 pengguna terbaru
                    </span>

                    <span class="table-footer-brand">
                        <i class="bi bi-soundwave"></i> SONORA
                    </span>

                </div>

            </div>

            <!-- TAMPILAN MOBILE: CARD -->
            <div class="mobile-users">

                <?php if (!empty($recentUsers)): ?>

                    <?php foreach ($recentUsers as $user): ?>

                        <div class="mobile-user-card">

                            <div class="mobile-user-top">

                                <div class="mobile-user-info">

                                    <div class="mobile-user-avatar">
                                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                    </div>

                                    <div class="mobile-user-name">

                                        <strong>
                                            <?= htmlspecialchars($user['name']) ?>
                                        </strong>

                                        <span>
                                            @<?= htmlspecialchars($user['username']) ?>
                                        </span>

                                    </div>

                                </div>

                                <?php if ($user['role'] === 'admin'): ?>

                                    <span class="role-badge role-admin">
                                        Admin
                                    </span>

                                <?php elseif ($user['role'] === 'artist'): ?>

                                    <span class="role-badge role-artist">
                                        Artis
                                    </span>

                                <?php else: ?>

                                    <span class="role-badge role-user">
                                        User
                                    </span>

                                <?php endif; ?>

                            </div>

                            <div class="mobile-user-details">

                                <div class="mobile-detail">
                                    <i class="bi bi-envelope"></i>

                                    <span>
                                        <?= htmlspecialchars($user['email']) ?>
                                    </span>
                                </div>

                                <div class="mobile-detail">
                                    <i class="bi bi-calendar3"></i>

                                    <span>
                                        Terdaftar:
                                        <?= !empty($user['created_at'])
                                            ? date('d M Y', strtotime($user['created_at']))
                                            : '-' ?>
                                    </span>
                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="mobile-empty">
                        <i class="bi bi-people"></i>
                        <p>Belum ada data pengguna.</p>
                    </div>

                <?php endif; ?>

            </div>

            <!-- FOOTER DASHBOARD -->
            <footer class="dashboard-footer">

                <span>
                    © <?= date('Y') ?> SONORA Music Website.
                </span>

                <span>
                    Dibuat dengan <i class="bi bi-heart-fill"></i>
                    untuk pecinta musik.
                </span>

            </footer>

        </section>

    </main>

</div>

<!-- FOOTER WEBSITE -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
