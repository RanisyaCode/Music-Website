
<?php
session_start();

require_once "../../config/database.php";

// Cek hak akses admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

$id = (int) ($_GET['id'] ?? 0);

// Ambil data lagu
$stmt = $conn->prepare("SELECT * FROM songs WHERE id = ?");
$stmt->execute([$id]);
$lagu = $stmt->fetch();

if (!$lagu) {
    header("Location: index.php");
    exit;
}

// Ambil daftar artis dan album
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

    $namaAudio = $lagu['audio_file'];
    $namaCover = $lagu['cover_image'];

    if ($judul === '') {
        $pesanError = 'Judul lagu wajib diisi.';
    } elseif ($durasi < 0) {
        $pesanError = 'Durasi lagu tidak boleh negatif.';
    }

    $audioBaru = null;
    $coverBaru = null;

    // Validasi audio
    if ($pesanError === '' && !empty($_FILES['audio_file']['name'])) {
        $fileAudio = $_FILES['audio_file'];
        $ekstensiAudio = strtolower(pathinfo($fileAudio['name'], PATHINFO_EXTENSION));
        $ekstensiDiizinkan = ['mp3', 'wav', 'ogg', 'm4a'];

        if ($fileAudio['error'] !== UPLOAD_ERR_OK) {
            $pesanError = 'Gagal mengunggah file audio.';
        } elseif (!in_array($ekstensiAudio, $ekstensiDiizinkan, true)) {
            $pesanError = 'Format audio tidak diizinkan.';
        } elseif ($fileAudio['size'] > 50 * 1024 * 1024) {
            $pesanError = 'Ukuran audio maksimal 50 MB.';
        } else {
            $audioBaru = bin2hex(random_bytes(16)) . '.' . $ekstensiAudio;
        }
    }

    // Validasi cover
    if ($pesanError === '' && !empty($_FILES['cover_image']['name'])) {
        $fileCover = $_FILES['cover_image'];
        $ekstensiCover = strtolower(pathinfo($fileCover['name'], PATHINFO_EXTENSION));
        $ekstensiGambarDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

        if ($fileCover['error'] !== UPLOAD_ERR_OK) {
            $pesanError = 'Gagal mengunggah cover.';
        } elseif (!in_array($ekstensiCover, $ekstensiGambarDiizinkan, true)) {
            $pesanError = 'Format cover tidak diizinkan.';
        } elseif ($fileCover['size'] > 5 * 1024 * 1024) {
            $pesanError = 'Ukuran cover maksimal 5 MB.';
        } elseif (getimagesize($fileCover['tmp_name']) === false) {
            $pesanError = 'File cover bukan gambar yang valid.';
        } else {
            $coverBaru = bin2hex(random_bytes(16)) . '.' . $ekstensiCover;
        }
    }

    if ($pesanError === '') {
        $folderAudio = "../../assets/music/";
        $folderCover = "../../assets/images/";

        if (!is_dir($folderAudio)) {
            mkdir($folderAudio, 0755, true);
        }

        if (!is_dir($folderCover)) {
            mkdir($folderCover, 0755, true);
        }

        if ($audioBaru !== null) {
            if (!move_uploaded_file($_FILES['audio_file']['tmp_name'], $folderAudio . $audioBaru)) {
                $pesanError = 'File audio baru gagal disimpan.';
            } else {
                $namaAudio = $audioBaru;
            }
        }

        if ($pesanError === '' && $coverBaru !== null) {
            if (!move_uploaded_file($_FILES['cover_image']['tmp_name'], $folderCover . $coverBaru)) {
                $pesanError = 'Cover baru gagal disimpan.';
            } else {
                $namaCover = $coverBaru;
            }
        }

        if ($pesanError === '') {
            try {
                $query = "UPDATE songs SET
                    artist_id = :artist_id,
                    album_id = :album_id,
                    title = :title,
                    duration = :duration,
                    audio_file = :audio_file,
                    cover_image = :cover_image
                    WHERE id = :id";

                $stmt = $conn->prepare($query);

                $stmt->execute([
                    ':artist_id' => $artistId,
                    ':album_id' => $albumId,
                    ':title' => $judul,
                    ':duration' => $durasi,
                    ':audio_file' => $namaAudio,
                    ':cover_image' => $namaCover,
                    ':id' => $id
                ]);

                // Hapus file lama jika file baru berhasil disimpan
                if ($audioBaru !== null && !empty($lagu['audio_file'])) {
                    $fileLama = $folderAudio . basename($lagu['audio_file']);

                    if (is_file($fileLama)) {
                        unlink($fileLama);
                    }
                }

                if ($coverBaru !== null && !empty($lagu['cover_image'])) {
                    $fileLama = $folderCover . basename($lagu['cover_image']);

                    if (is_file($fileLama)) {
                        unlink($fileLama);
                    }
                }

                header("Location: index.php?status=berhasil_edit");
                exit;

            } catch (PDOException $e) {
                if ($audioBaru !== null && is_file($folderAudio . $audioBaru)) {
                    unlink($folderAudio . $audioBaru);
                }

                if ($coverBaru !== null && is_file($folderCover . $coverBaru)) {
                    unlink($folderCover . $coverBaru);
                }

                $pesanError = 'Data lagu gagal diperbarui.';
            }
        }
    }
}

$pilihanArtis = $_POST['artist_id'] ?? $lagu['artist_id'];
$pilihanAlbum = $_POST['album_id'] ?? $lagu['album_id'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Lagu - SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- CSS Dashboard Admin harus dipanggil terlebih dahulu -->
    <link rel="stylesheet" href="../../assets/css/admin.css?v=3">
    <link rel="stylesheet" href="../../assets/css/kelola-lagu.css?v=3">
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
            <a href="../../auth/logout.php" class="logout-link" id="logoutButton">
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
                    <span>Manajemen Musik</span>
                    <i class="bi bi-chevron-right"></i>
                    <strong>Edit Lagu</strong>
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
                    <p class="welcome-date">MANAJEMEN MUSIK</p>
                    <h1>Edit Lagu</h1>
                    <p>Perbarui informasi lagu yang tersimpan di SONORA.</p>
                </div>
            </div>

            <?php if ($pesanError !== ''): ?>
                <div class="pesan-error-lagu">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?= aman($pesanError) ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="form-lagu-card">

                <div class="form-lagu-heading">
                    <div>
                        <h2>Edit Informasi Lagu</h2>
                        <p>Ubah informasi lagu sesuai kebutuhan.</p>
                    </div>

                    <a href="index.php" class="tombol-kembali-lagu">
                        <i class="bi bi-arrow-left"></i>
                        Kembali
                    </a>
                </div>

                <!-- INFORMASI LAGU -->
                <div class="bagian-form-lagu">

                    <div class="judul-bagian-lagu">
                        <div class="ikon-bagian-lagu">
                            <i class="bi bi-music-note-beamed"></i>
                        </div>
                        <div>
                            <h3>Informasi Lagu</h3>
                            <p>Atur judul, artis, album, dan durasi lagu.</p>
                        </div>
                    </div>

                    <div class="kelompok-input-lagu">
                        <label for="title">Judul Lagu <span>*</span></label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            maxlength="150"
                            value="<?= aman($_POST['title'] ?? $lagu['title']) ?>"
                            placeholder="Masukkan judul lagu"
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
                                        <?= ((string) $pilihanArtis === (string) $artis['id']) ? 'selected' : '' ?>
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
                                        <?= ((string) $pilihanAlbum === (string) $album['id']) ? 'selected' : '' ?>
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
                            value="<?= aman($_POST['duration'] ?? $lagu['duration']) ?>"
                            placeholder="Contoh: 180"
                        >
                    </div>

                </div>

                <!-- FILE LAGU DAN COVER -->
                <div class="bagian-form-lagu">

                    <div class="judul-bagian-lagu">
                        <div class="ikon-bagian-lagu">
                            <i class="bi bi-file-earmark-music"></i>
                        </div>
                        <div>
                            <h3>File Lagu dan Cover</h3>
                            <p>Ganti file jika ingin memperbarui audio atau cover.</p>
                        </div>
                    </div>

                    <div class="kelompok-input-lagu">

                        <label>Audio Saat Ini</label>

                        <div class="file-saat-ini">
                            <i class="bi bi-file-earmark-music"></i>
                            <?= aman($lagu['audio_file']) ?>
                        </div>

                        <label for="audio_file">Ganti File Audio</label>

                        <input
                            type="file"
                            id="audio_file"
                            name="audio_file"
                            accept=".mp3,.wav,.ogg,.m4a,audio/*"
                        >

                        <small>Opsional. Format MP3, WAV, OGG, M4A. Maksimal 50 MB.</small>
                    </div>

                    <div class="kelompok-input-lagu">

                        <label>Cover Saat Ini</label>

                        <?php if (!empty($lagu['cover_image'])): ?>
                            <img
                                src="../../assets/images/<?= aman($lagu['cover_image']) ?>"
                                alt="Cover lagu saat ini"
                                class="pratinjau-cover-lagu"
                            >
                        <?php else: ?>
                            <div class="file-saat-ini">
                                <i class="bi bi-image"></i>
                                Belum ada cover.
                            </div>
                        <?php endif; ?>

                        <label for="cover_image">Ganti Cover Lagu</label>

                        <input
                            type="file"
                            id="cover_image"
                            name="cover_image"
                            accept=".jpg,.jpeg,.png,.webp,image/*"
                        >

                        <small>Opsional. Format JPG, JPEG, PNG, WEBP. Maksimal 5 MB.</small>
                    </div>

                </div>

                <!-- TOMBOL AKSI -->
                <div class="aksi-form-lagu">
                    <a href="index.php" class="tombol-batal-lagu">
                        Batal
                    </a>

                    <button type="submit" class="tombol-simpan-lagu">
                        <i class="bi bi-check-lg"></i>
                        Simpan Perubahan
                    </button>
                </div>

            </form>

            <div class="dashboard-footer">
                <p>© <?= date('Y') ?> SONORA. All rights reserved.</p>
            </div>

        </section>

    </main>

</div>

<?php if ($pesanError !== ''): ?>
    <div
        id="pesanErrorLagu"
        data-pesan="<?= aman($pesanError) ?>"
        hidden
    ></div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/admin.js"></script>
<script src="../../assets/js/kelola-lagu.js"></script>

</body>
</html>
