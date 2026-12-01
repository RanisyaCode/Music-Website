
<?php
session_start();
require_once "../../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$pesanError = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaArtis = trim($_POST['artist_name'] ?? '');
    $biografi = trim($_POST['bio'] ?? '');
    $namaFoto = null;

    if ($namaArtis === '') {
        $pesanError = "Nama artis wajib diisi.";
    } else {
        try {
            if (!empty($_FILES['image']['name'])) {
                $file = $_FILES['image'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception("Foto gagal diunggah.");
                }

                $mime = mime_content_type($file['tmp_name']);
                $daftarTipe = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($daftarTipe[$mime])) {
                    throw new Exception("Format foto harus JPG, PNG, atau WEBP.");
                }

                if ($file['size'] > 2 * 1024 * 1024) {
                    throw new Exception("Ukuran foto maksimal 2 MB.");
                }

                $namaFoto = uniqid('artis_', true) . '.' . $daftarTipe[$mime];
                $folderFoto = "../../assets/images/";

                if (!move_uploaded_file($file['tmp_name'], $folderFoto . $namaFoto)) {
                    throw new Exception("Foto gagal disimpan.");
                }
            }

            $sql = "INSERT INTO artists (artist_name, bio, image)
                    VALUES (:nama, :bio, :image)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':nama' => $namaArtis,
                ':bio' => $biografi,
                ':image' => $namaFoto
            ]);

            header("Location: index.php?status=berhasil_tambah");
            exit;

        } catch (Exception $e) {
            $pesanError = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Artis - SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/kelola-artis.css">
</head>
<body>

<div class="admin-wrapper">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-icon"><i class="bi bi-soundwave"></i></div>
            <span>SONORA</span>
        </div>

        <div class="sidebar-label">MENU UTAMA</div>
        <nav class="sidebar-menu">
            <a href="../dashboard.php" class="menu-link">
                <i class="bi bi-grid"></i><span>Dashboard</span>
            </a>
            <a href="../songs/index.php" class="menu-link">
                <i class="bi bi-music-note-list"></i><span>Kelola Lagu</span>
            </a>
            <a href="index.php" class="menu-link active">
                <i class="bi bi-mic"></i><span>Kelola Artis</span>
            </a>
            <a href="../albums.php" class="menu-link">
                <i class="bi bi-disc"></i><span>Kelola Album</span>
            </a>
            <a href="../users.php" class="menu-link">
                <i class="bi bi-people"></i><span>Data Pengguna</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="../../auth/logout.php" class="menu-link logout-link" id="logoutButton">
                <i class="bi bi-box-arrow-left"></i><span>Keluar</span>
            </a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="bi bi-list"></i>
                </button>
                <div class="breadcrumb-text">Kelola Artis / Tambah Artis</div>
            </div>
            <div class="topbar-right">
                <div class="admin-status"><span class="status-dot"></span> Administrator</div>
                <div class="topbar-avatar"><i class="bi bi-person-fill"></i></div>
            </div>
        </header>

        <section class="dashboard-content">
            <div class="welcome-section">
                <div>
                    <span class="welcome-date">MANAJEMEN MUSIK</span>
                    <h2>Tambah Artis</h2>
                    <p>Tambahkan informasi artis baru ke koleksi SONORA.</p>
                </div>
            </div>

            <div class="form-artis-card">
                <div class="form-artis-heading">
                    <div>
                        <h4>Informasi Artis</h4>
                        <p>Lengkapi informasi artis di bawah ini.</p>
                    </div>
                    <a href="index.php" class="tombol-kembali-artis">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>
                </div>

                <?php if ($pesanError): ?>
                    <div id="pesanErrorArtis" data-pesan="<?= htmlspecialchars($pesanError) ?>"></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="kelompok-form-artis">
                        <label for="artist_name">Nama Artis <span>*</span></label>
                        <input type="text" id="artist_name" name="artist_name"
                               value="<?= htmlspecialchars($_POST['artist_name'] ?? '') ?>"
                               placeholder="Masukkan nama artis" required>
                    </div>

                    <div class="kelompok-form-artis">
                        <label for="bio">Biografi</label>
                        <textarea id="bio" name="bio" rows="5"
                                  placeholder="Ceritakan sedikit tentang artis..."><?= htmlspecialchars($_POST['bio'] ?? '') ?></textarea>
                    </div>

                    <div class="kelompok-form-artis">
                        <label for="image">Foto Artis</label>
                        <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                        <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
                    </div>

                    <div class="aksi-form-artis">
                        <a href="index.php" class="tombol-batal-artis">Batal</a>
                        <button type="submit" class="tombol-simpan-artis">
                            <i class="bi bi-check2-circle"></i> Simpan Artis
                        </button>
                    </div>
                </form>
            </div>

            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> SONORA Music Website</span>
                <span>Dibuat untuk pecinta musik</span>
            </footer>
        </section>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/admin.js"></script>
<script src="../../assets/js/kelola-artis.js"></script>
</body>
</html>