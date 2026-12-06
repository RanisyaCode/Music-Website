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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <a href="../index.php" class="brand">
            <span class="brand-icon"><i class="bi bi-soundwave"></i></span>
            <span>SONORA</span>
        </a>

        <div class="sidebar-label">MENU UTAMA</div>

        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-link active">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
            </a>

            <a href="songs/index.php" class="menu-link">
                <i class="bi bi-music-note-list"></i>
                <span>Kelola Lagu</span>
            </a>

            <a href="artists/index.php" class="menu-link">
                <i class="bi bi-mic-fill"></i>
                <span>Kelola Artis</span>
            </a>

            <a href="albums/index.php" class="menu-link">
                <i class="bi bi-disc-fill"></i>
                <span>Kelola Album</span>
            </a>

            <a href="users/index.php" class="menu-link">
                <i class="bi bi-people-fill"></i>
                <span>Data Pengguna</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="../auth/logout.php"
                class="menu-link logout-link"
                id="logoutButton">

                    <i class="bi bi-box-arrow-left"></i>
                    <span>Keluar</span>

            </a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="bi bi-list"></i>
                </button>

                <div>
                    <div class="breadcrumb-text">Halaman / Dashboard</div>
                    <h4>Dashboard</h4>
                </div>
            </div>

            <div class="topbar-right">
                <div class="admin-status">
                    <span class="status-dot"></span>
                    Admin Aktif
                </div>

                <div class="topbar-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>
            </div>
        </header>

        <!-- CONTENT -->
        <section class="dashboard-content">

            <div class="welcome-section">
                <div>
                    <p class="welcome-date">
                        <i class="bi bi-stars"></i> PANEL ADMIN SONORA
                    </p>

                    <h1>Halo, <?= htmlspecialchars($adminName) ?>! 👋</h1>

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

            <!-- TABLE -->
            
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
                                            <strong><?= htmlspecialchars($user['name']) ?></strong>
                                        </div>
                                    </td>

                                    <td><?= htmlspecialchars($user['username']) ?></td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>

                                    <td>
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <span class="role-badge role-admin">Admin</span>
                                        <?php elseif ($user['role'] === 'artist'): ?>
                                            <span class="role-badge role-artist">Artis</span>
                                        <?php else: ?>
                                            <span class="role-badge role-user">User</span>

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
                    <span>Menampilkan maksimal 5 pengguna terbaru</span>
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
                                    <span class="role-badge role-admin">Admin</span>
                                <?php elseif ($user['role'] === 'artist'): ?>
                                    <span class="role-badge role-artist">Artis</span>
                                <?php else: ?>
                                    <span class="role-badge role-user">User</span>
                                <?php endif; ?>

                            </div>

                            <div class="mobile-user-details">

                                <div class="mobile-detail">
                                    <i class="bi bi-envelope"></i>
                                    <span><?= htmlspecialchars($user['email']) ?></span>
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

            <!-- FOOTER -->
            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> SONORA Music Website.</span>
                <span>Dibuat dengan <i class="bi bi-heart-fill"></i> untuk pecinta musik.</span>
            </footer>

        </section>
    </main>

</div>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Admin JavaScript -->
<script src="../assets/js/admin.js"></script>
</body>
</html>