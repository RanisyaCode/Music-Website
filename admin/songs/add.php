<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

$daftarArtis = $conn->query(
    "SELECT id, artist_name FROM artists ORDER BY artist_name ASC"
)->fetchAll();

$daftarAlbum = $conn->query(
    "SELECT id, album_name FROM albums ORDER BY album_name ASC"
)->fetchAll();

$pesanError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['title'] ?? '');
    $artistId = !empty($_POST['artist_id']) ? (int) $_POST['artist_id'] : null;
    $albumId = !empty($_POST['album_id']) ? (int) $_POST['album_id'] : null;
    $durasi = (int) ($_POST['duration'] ?? 0);

    $namaAudio = null;
    $namaCover = null;

    if ($judul === '') {
        $pesanError = 'Judul lagu wajib diisi.';
    } elseif ($durasi < 0) {
        $pesanError = 'Durasi lagu tidak boleh negatif.';
    } elseif (empty($_FILES['audio_file']['name'])) {
        $pesanError = 'File audio wajib diunggah.';
    }

    // Memproses file audio
    if ($pesanError === '') {
        $fileAudio = $_FILES['audio_file'];
        $ekstensiAudio = strtolower(pathinfo($fileAudio['name'], PATHINFO_EXTENSION));
        $ekstensiDiizinkan = ['mp3', 'wav', 'ogg', 'm4a'];

        if ($fileAudio['error'] !== UPLOAD_ERR_OK) {
            $pesanError = 'Terjadi kesalahan saat mengunggah file audio.';
        } elseif (!in_array($ekstensiAudio, $ekstensiDiizinkan, true)) {
            $pesanError = 'Format audio harus MP3, WAV, OGG, atau M4A.';
        } elseif ($fileAudio['size'] > 50 * 1024 * 1024) {
            $pesanError = 'Ukuran file audio maksimal 50 MB.';
        } else {
            $namaAudio = bin2hex(random_bytes(16)) . '.' . $ekstensiAudio;
        }
    }

    // Memproses cover lagu
    if ($pesanError === '' && !empty($_FILES['cover_image']['name'])) {
        $fileCover = $_FILES['cover_image'];
        $ekstensiCover = strtolower(pathinfo($fileCover['name'], PATHINFO_EXTENSION));
        $ekstensiGambarDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

        if ($fileCover['error'] !== UPLOAD_ERR_OK) {
            $pesanError = 'Terjadi kesalahan saat mengunggah cover.';
        } elseif (!in_array($ekstensiCover, $ekstensiGambarDiizinkan, true)) {
            $pesanError = 'Format cover harus JPG, JPEG, PNG, atau WEBP.';
        } elseif ($fileCover['size'] > 5 * 1024 * 1024) {
            $pesanError = 'Ukuran cover maksimal 5 MB.';
        } elseif (getimagesize($fileCover['tmp_name']) === false) {
            $pesanError = 'File cover bukan gambar yang valid.';
        } else {
            $namaCover = bin2hex(random_bytes(16)) . '.' . $ekstensiCover;
        }
    }

    // Menyimpan data dan file
    if ($pesanError === '') {
        $folderAudio = "../../assets/music/";
        $folderCover = "../../assets/images/";

        $lokasiAudio = $folderAudio . $namaAudio;
        $lokasiCover = $namaCover ? $folderCover . $namaCover : null;

        if (!is_dir($folderAudio)) {
            mkdir($folderAudio, 0755, true);
        }

        if (!is_dir($folderCover)) {
            mkdir($folderCover, 0755, true);
        }

        if (!move_uploaded_file($fileAudio['tmp_name'], $lokasiAudio)) {
            $pesanError = 'File audio gagal disimpan.';
        } elseif ($namaCover && !move_uploaded_file($fileCover['tmp_name'], $lokasiCover)) {
            if (file_exists($lokasiAudio)) {
                unlink($lokasiAudio);
            }

            $pesanError = 'Cover lagu gagal disimpan.';
        } else {
            try {
                $query = "INSERT INTO songs
                            (artist_id, album_id, title, duration, audio_file, cover_image)
                          VALUES
                            (:artist_id, :album_id, :title, :duration, :audio_file, :cover_image)";

                $stmt = $conn->prepare($query);

                $stmt->execute([
                    ':artist_id' => $artistId,
                    ':album_id' => $albumId,
                    ':title' => $judul,
                    ':duration' => $durasi,
                    ':audio_file' => $namaAudio,
                    ':cover_image' => $namaCover
                ]);

                header("Location: index.php?status=berhasil_tambah");
                exit;

            } catch (PDOException $e) {
                if (file_exists($lokasiAudio)) {
                    unlink($lokasiAudio);
                }

                if ($lokasiCover && file_exists($lokasiCover)) {
                    unlink($lokasiCover);
                }

                $pesanError = 'Lagu gagal disimpan ke database.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Lagu - SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/kelola-lagu.css">
</head>

<body>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <div class="brand">
            <div class="brand-icon">
                <i class="bi bi-soundwave"></i>
            </div>
            <span>SONORA</span>
        </div>

        <div class="sidebar-label">MENU UTAMA</div>

        <nav class="sidebar-menu">
            <a href="../dashboard.php" class="menu-link">
                <i class="bi bi-grid"></i>
                <span>Dashboard</span>
            </a>

            <a href="index.php" class="menu-link active">
                <i class="bi bi-music-note-list"></i>
                <span>Kelola Lagu</span>
            </a>

            <a href="../artists/index.php" class="menu-link">
                <i class="bi bi-mic"></i>
                <span>Kelola Artis</span>
            </a>

            <a href="../albums.php" class="menu-link">
                <i class="bi bi-disc"></i>
                <span>Kelola Album</span>
            </a>

            <a href="../users.php" class="menu-link">
                <i class="bi bi-people"></i>
                <span>Data Pengguna</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="../../auth/logout.php" class="menu-link logout-link" id="logoutButton">
                <i class="bi bi-box-arrow-left"></i>
                <span>Keluar</span>
            </a>
        </div>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">

            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="bi bi-list"></i>
                </button>

                <div class="breadcrumb-text">
                    Kelola Lagu / Tambah Lagu
                </div>
            </div>

            <div class="topbar-right">
                <div class="admin-status">
                    <span class="status-dot"></span>
                    Administrator
                </div>

                <div class="topbar-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>
            </div>

        </header>

        <!-- ISI HALAMAN -->
        <section class="dashboard-content">

            <div class="welcome-section">
                <div>
                    <span class="welcome-date">MANAJEMEN MUSIK</span>
                    <h2>Tambah Lagu</h2>
                    <p>Tambahkan lagu baru ke dalam koleksi musik SONORA.</p>
                </div>
            </div>

            <!-- FORM LAGU -->
            <div class="form-lagu-card">

                <div class="form-lagu-heading">
                    <div>
                        <h4>Informasi Lagu</h4>
                        <p>Lengkapi informasi lagu yang ingin ditambahkan.</p>
                    </div>

                    <a href="index.php" class="tombol-kembali-lagu">
                        <i class="bi bi-arrow-left"></i>
                        Kembali
                    </a>
                </div>

                <?php if ($pesanError !== ''): ?>
                    <div
                        id="pesanErrorLagu"
                        data-pesan="<?= aman($pesanError) ?>"
                        hidden
                    ></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">

                    <!-- INFORMASI DASAR -->
                    <div class="bagian-form-lagu">
                        <div class="judul-bagian-lagu">
                            <span class="ikon-bagian-lagu">
                                <i class="bi bi-music-note-beamed"></i>
                            </span>

                            <div>
                                <h5>Informasi Dasar</h5>
                                <p>Masukkan detail lagu terlebih dahulu.</p>
                            </div>
                        </div>

                        <div class="kelompok-input-lagu">
                            <label for="title">
                                Judul Lagu <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="title"
                                name="title"
                                placeholder="Contoh: Sampai Jadi Debu"
                                maxlength="150"
                                value="<?= aman($_POST['title'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="kisi-input-lagu">

                            <div class="kelompok-input-lagu">
                                <label for="artist_id">Artis</label>

                                <select id="artist_id" name="artist_id">
                                    <option value="">Pilih Artis</option>

                                    <?php foreach ($daftarArtis as $artis): ?>
                                        <option
                                            value="<?= (int) $artis['id'] ?>"
                                            <?= (($_POST['artist_id'] ?? '') == $artis['id']) ? 'selected' : '' ?>
                                        >
                                            <?= aman($artis['artist_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="kelompok-input-lagu">
                                <label for="album_id">Album</label>

                                <select id="album_id" name="album_id">
                                    <option value="">Tanpa Album</option>

                                    <?php foreach ($daftarAlbum as $album): ?>
                                        <option
                                            value="<?= (int) $album['id'] ?>"
                                            <?= (($_POST['album_id'] ?? '') == $album['id']) ? 'selected' : '' ?>
                                        >
                                            <?= aman($album['album_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                        </div>

                        <div class="kelompok-input-lagu">
                            <label for="duration">Durasi Lagu (detik)</label>

                            <input
                                type="number"
                                id="duration"
                                name="duration"
                                min="0"
                                placeholder="Contoh: 240"
                                value="<?= aman($_POST['duration'] ?? '0') ?>"
                            >

                            <small>
                                <i class="bi bi-info-circle"></i>
                                Contoh: 240 detik sama dengan 4 menit.
                            </small>
                        </div>

                    </div>

                    <!-- FILE LAGU -->
                    <div class="bagian-form-lagu">

                        <div class="judul-bagian-lagu">
                            <span class="ikon-bagian-lagu">
                                <i class="bi bi-cloud-arrow-up"></i>
                            </span>

                            <div>
                                <h5>File Lagu dan Cover</h5>
                                <p>Unggah file audio dan gambar sampul lagu.</p>
                            </div>
                        </div>

                        <div class="kelompok-input-lagu">
                            <label for="audio_file">
                                File Audio <span>*</span>
                            </label>

                            <input
                                type="file"
                                id="audio_file"
                                name="audio_file"
                                accept=".mp3,.wav,.ogg,.m4a,audio/*"
                                required
                            >

                            <small>
                                Format MP3, WAV, OGG, atau M4A. Maksimal 50 MB.
                            </small>
                        </div>

                        <div class="kelompok-input-lagu">
                            <label for="cover_image">Cover Lagu</label>

                            <input
                                type="file"
                                id="cover_image"
                                name="cover_image"
                                accept=".jpg,.jpeg,.png,.webp,image/*"
                            >

                            <small>
                                Format JPG, JPEG, PNG, atau WEBP. Maksimal 5 MB.
                            </small>
                        </div>

                    </div>

                    <!-- TOMBOL AKSI -->
                    <div class="aksi-form-lagu">
                        <a href="index.php" class="tombol-batal-lagu">
                            Batal
                        </a>

                        <button type="submit" class="tombol-simpan-lagu">
                            <i class="bi bi-check2-circle"></i>
                            Simpan Lagu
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
<script src="../../assets/js/kelola-lagu.js"></script>

</body>
</html>
