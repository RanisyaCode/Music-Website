<?php
session_start();

require_once "../../config/database.php";

// Cek hak akses admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Mengamankan teks
function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Mengubah format MM:SS menjadi detik
function konversiDurasiKeDetik($durasi) {
    if (!preg_match('/^(\d{1,3}):([0-5]\d)$/', $durasi, $hasil)) {
        return false;
    }

    $menit = (int) $hasil[1];
    $detik = (int) $hasil[2];

    $totalDetik = ($menit * 60) + $detik;

    return $totalDetik > 0 ? $totalDetik : false;
}

// Mengubah detik menjadi format MM:SS
function formatDurasi($durasi) {
    $durasi = trim((string) $durasi);

    // Mendukung data lama yang sudah berbentuk MM:SS
    if (strpos($durasi, ':') !== false) {
        $bagian = explode(':', $durasi);

        if (count($bagian) === 2) {
            return sprintf('%02d:%02d', (int) $bagian[0], (int) $bagian[1]);
        }

        return '00:00';
    }

    $totalDetik = (int) $durasi;

    if ($totalDetik < 0) {
        $totalDetik = 0;
    }

    $menit = floor($totalDetik / 60);
    $detik = $totalDetik % 60;

    return sprintf('%02d:%02d', $menit, $detik);
}

// Mengambil ID lagu
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Mengambil data lagu
$stmt = $conn->prepare("SELECT * FROM songs WHERE id = ?");
$stmt->execute([$id]);
$lagu = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lagu) {
    header("Location: index.php");
    exit;
}

// Menyimpan nama file lama
$audioLama = $lagu['audio_file'] ?? '';
$coverLama = $lagu['cover_image'] ?? '';

// Cek apakah kolom lyrics tersedia
$cekKolomLirik = $conn->query(
    "SHOW COLUMNS FROM songs LIKE 'lyrics'"
)->fetch(PDO::FETCH_ASSOC);

$adaKolomLirik = !empty($cekKolomLirik);

// Mengambil daftar artis
$daftarArtis = $conn->query(
    "SELECT id, artist_name FROM artists ORDER BY artist_name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Mengambil daftar album
$daftarAlbum = $conn->query(
    "SELECT id, album_name FROM albums ORDER BY album_name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$pesanError = '';

// Nilai awal form
$judul = $lagu['title'];
$artistId = $lagu['artist_id'];
$albumId = $lagu['album_id'];
$durasi = formatDurasi($lagu['duration']);
$lirik = $lagu['lyrics'] ?? '';

// Folder penyimpanan
$folderAudio = "../../assets/music/";
$folderCover = "../../assets/images/";

// Proses ketika tombol simpan ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $judul = trim($_POST['title'] ?? '');

    $artistId = !empty($_POST['artist_id'])
        ? (int) $_POST['artist_id']
        : null;

    $albumId = !empty($_POST['album_id'])
        ? (int) $_POST['album_id']
        : null;

    $durasiInput = trim($_POST['duration'] ?? '');
    $durasi = konversiDurasiKeDetik($durasiInput);

    $durasiForm = $durasiInput;
    $lirik = trim($_POST['lyrics'] ?? '');

    // File lama tetap digunakan jika tidak ada upload baru
    $namaAudio = $audioLama;
    $namaCover = $coverLama;

    $audioBaru = null;
    $coverBaru = null;

    // =====================================
    // VALIDASI INFORMASI LAGU
    // =====================================

    if ($judul === '') {
        $pesanError = 'Judul lagu wajib diisi.';
    } elseif ($durasi === false) {
        $pesanError = 'Format durasi harus MM:SS, contoh 03:30.';
    }

    // =====================================
    // VALIDASI FILE AUDIO
    // =====================================

    if (
        $pesanError === '' &&
        isset($_FILES['audio_file']) &&
        $_FILES['audio_file']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $fileAudio = $_FILES['audio_file'];

        $ekstensiAudio = strtolower(
            pathinfo($fileAudio['name'], PATHINFO_EXTENSION)
        );

        $ekstensiDiizinkan = ['mp3', 'wav', 'ogg', 'm4a'];

        if ($fileAudio['error'] !== UPLOAD_ERR_OK) {
            $pesanError = 'Gagal mengunggah file audio.';
        } elseif (!in_array($ekstensiAudio, $ekstensiDiizinkan, true)) {
            $pesanError = 'Format audio harus MP3, WAV, OGG, atau M4A.';
        } elseif ($fileAudio['size'] > 50 * 1024 * 1024) {
            $pesanError = 'Ukuran audio maksimal 50 MB.';
        } else {
            $audioBaru = bin2hex(random_bytes(16)) . '.' . $ekstensiAudio;
        }
    }

    // =====================================
    // VALIDASI FILE COVER
    // =====================================

    if (
        $pesanError === '' &&
        isset($_FILES['cover_image']) &&
        $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $fileCover = $_FILES['cover_image'];

        $ekstensiCover = strtolower(
            pathinfo($fileCover['name'], PATHINFO_EXTENSION)
        );

        $ekstensiGambarDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

        if ($fileCover['error'] !== UPLOAD_ERR_OK) {
            $pesanError = 'Gagal mengunggah cover.';
        } elseif (!in_array($ekstensiCover, $ekstensiGambarDiizinkan, true)) {
            $pesanError = 'Format cover harus JPG, JPEG, PNG, atau WEBP.';
        } elseif ($fileCover['size'] > 5 * 1024 * 1024) {
            $pesanError = 'Ukuran cover maksimal 5 MB.';
        } elseif (getimagesize($fileCover['tmp_name']) === false) {
            $pesanError = 'File cover bukan gambar yang valid.';
        } else {
            $coverBaru = bin2hex(random_bytes(16)) . '.' . $ekstensiCover;
        }
    }

    // =====================================
    // PROSES MENYIMPAN FILE
    // =====================================

    if ($pesanError === '') {

        // Membuat folder jika belum tersedia
        if (!is_dir($folderAudio)) {
            mkdir($folderAudio, 0755, true);
        }

        if (!is_dir($folderCover)) {
            mkdir($folderCover, 0755, true);
        }

        // Upload audio baru
        if ($audioBaru !== null) {
            if (
                !move_uploaded_file(
                    $_FILES['audio_file']['tmp_name'],
                    $folderAudio . $audioBaru
                )
            ) {
                $pesanError = 'File audio gagal disimpan ke folder music.';
            } else {
                $namaAudio = $audioBaru;
            }
        }

        // Upload cover baru
        if ($pesanError === '' && $coverBaru !== null) {
            if (
                !move_uploaded_file(
                    $_FILES['cover_image']['tmp_name'],
                    $folderCover . $coverBaru
                )
            ) {
                $pesanError = 'File cover gagal disimpan.';
            } else {
                $namaCover = $coverBaru;
            }
        }

        // =====================================
        // UPDATE DATA KE DATABASE
        // =====================================

        if ($pesanError === '') {
            try {

                $query = "UPDATE songs SET
                    artist_id = :artist_id,
                    album_id = :album_id,
                    title = :title,
                    duration = :duration,
                    audio_file = :audio_file,
                    cover_image = :cover_image";

                // Update lirik jika kolom tersedia
                if ($adaKolomLirik) {
                    $query .= ", lyrics = :lyrics";
                }

                $query .= " WHERE id = :id";

                $stmt = $conn->prepare($query);

                $data = [
                    ':artist_id' => $artistId,
                    ':album_id' => $albumId,
                    ':title' => $judul,
                    ':duration' => $durasi,
                    ':audio_file' => $namaAudio,
                    ':cover_image' => $namaCover,
                    ':id' => $id
                ];

                if ($adaKolomLirik) {
                    $data[':lyrics'] = $lirik;
                }

                $stmt->execute($data);

                // Hapus file lama setelah update berhasil
                if (
                    $audioBaru !== null &&
                    !empty($audioLama) &&
                    basename($audioLama) !== $audioBaru
                ) {
                    $fileAudioLama = $folderAudio . basename($audioLama);

                    if (is_file($fileAudioLama)) {
                        unlink($fileAudioLama);
                    }
                }

                if (
                    $coverBaru !== null &&
                    !empty($coverLama) &&
                    basename($coverLama) !== $coverBaru
                ) {
                    $fileCoverLama = $folderCover . basename($coverLama);

                    if (is_file($fileCoverLama)) {
                        unlink($fileCoverLama);
                    }
                }

                header("Location: index.php?status=berhasil_edit");
                exit;

            } catch (PDOException $e) {

                // Hapus file baru jika database gagal diperbarui
                if (
                    $audioBaru !== null &&
                    is_file($folderAudio . $audioBaru)
                ) {
                    unlink($folderAudio . $audioBaru);
                }

                if (
                    $coverBaru !== null &&
                    is_file($folderCover . $coverBaru)
                ) {
                    unlink($folderCover . $coverBaru);
                }

                $pesanError = 'Data lagu gagal diperbarui. Periksa kembali database.';
            }
        }

        // Jika proses upload gagal, hapus file baru yang sempat tersimpan
        if ($pesanError !== '') {
            if (
                $audioBaru !== null &&
                is_file($folderAudio . $audioBaru)
            ) {
                unlink($folderAudio . $audioBaru);
            }

            if (
                $coverBaru !== null &&
                is_file($folderCover . $coverBaru)
            ) {
                unlink($folderCover . $coverBaru);
            }
        }
    }
}

// Nilai pilihan artis dan album
$pilihanArtis = $_POST['artist_id'] ?? $lagu['artist_id'];
$pilihanAlbum = $_POST['album_id'] ?? $lagu['album_id'];

// Menjaga nilai durasi yang diketik jika validasi gagal
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $durasiForm = $durasi;
}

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

    <link rel="stylesheet" href="../../assets/css/admin.css?v=4">
    <link rel="stylesheet" href="../../assets/css/kelola-lagu.css?v=4">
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

                <!-- HEADING FORM -->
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

                        <label for="title">
                            Judul Lagu <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="title"
                            name="title"
                            maxlength="150"
                            value="<?= aman($judul) ?>"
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

                        <label for="duration">Durasi Lagu (MM:SS)</label>

                        <input
                            type="text"
                            id="duration"
                            name="duration"
                            pattern="[0-9]{1,3}:[0-5][0-9]"
                            title="Gunakan format menit:detik, contoh 03:30"
                            maxlength="6"
                            value="<?= aman($durasiForm) ?>"
                            placeholder="Contoh: 03:30"
                            required
                        >

                        <small>Gunakan format menit:detik, contoh 03:30.</small>

                    </div>


                    <?php if ($adaKolomLirik): ?>

                        <div class="kelompok-input-lagu">

                            <label for="lyrics">Lirik Lagu</label>

                            <textarea
                                id="lyrics"
                                name="lyrics"
                                rows="8"
                                placeholder="Masukkan lirik lagu di sini..."
                            ><?= aman($lirik) ?></textarea>

                            <small>
                                Bagian lirik boleh dikosongkan.
                                Untuk lirik real-time, gunakan format timestamp LRC.
                            </small>

                        </div>

                    <?php endif; ?>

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


                    <!-- AUDIO -->
                    <div class="kelompok-input-lagu">

                        <label>Audio Saat Ini</label>

                        <div class="file-saat-ini">

                            <i class="bi bi-file-earmark-music"></i>

                            <?= $audioLama !== ''
                                ? aman(basename($audioLama))
                                : 'Belum ada file audio.' ?>

                        </div>


                        <label for="audio_file">Ganti File Audio</label>

                        <input
                            type="file"
                            id="audio_file"
                            name="audio_file"
                            accept=".mp3,.wav,.ogg,.m4a,audio/*"
                        >

                        <small>
                            Opsional. Format MP3, WAV, OGG, M4A.
                            Maksimal 50 MB.
                        </small>

                    </div>


                    <!-- COVER -->
                    <div class="kelompok-input-lagu">

                        <label>Cover Saat Ini</label>

                        <?php if ($coverLama !== ''): ?>

                            <img
                                src="../../assets/images/<?= aman(basename($coverLama)) ?>"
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

                        <small>
                            Opsional. Format JPG, JPEG, PNG, WEBP.
                            Maksimal 5 MB.
                        </small>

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


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script src="../../assets/js/admin.js"></script>

<script src="../../assets/js/kelola-lagu.js"></script>

</body>
</html>