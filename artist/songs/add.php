<?php
require_once "../auth-artis.php";

$menuAktif = 'lagu';
$pesanError = [];

$stmt = $conn->prepare("
    SELECT id, album_name
    FROM albums
    WHERE artist_id = ?
    ORDER BY album_name ASC
");
$stmt->execute([$idArtis]);
$daftarAlbum = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $judul = trim($_POST['title'] ?? '');
    $lirik = trim($_POST['lyrics'] ?? '');
    $durasi = (int) ($_POST['duration'] ?? 0);
    $albumId = (int) ($_POST['album_id'] ?? 0);

    $namaAudio = '';
    $namaCover = '';
    $fileAudioBaru = null;
    $fileCoverBaru = null;

    if ($judul === '') {
        $pesanError[] = "Judul lagu wajib diisi.";
    }

    if (mb_strlen($judul) > 150) {
        $pesanError[] = "Judul lagu maksimal 150 karakter.";
    }

    if ($durasi < 0) {
        $pesanError[] = "Durasi lagu tidak valid.";
    }

    // Pastikan album milik Artis yang sedang login
    if ($albumId > 0) {
        $cekAlbum = $conn->prepare("
            SELECT id FROM albums
            WHERE id = ? AND artist_id = ?
        ");
        $cekAlbum->execute([$albumId, $idArtis]);

        if (!$cekAlbum->fetch()) {
            $pesanError[] = "Album yang dipilih tidak valid.";
        }
    } else {
        $albumId = null;
    }

    // Validasi audio
    if (
        !isset($_FILES['audio_file']) ||
        $_FILES['audio_file']['error'] !== UPLOAD_ERR_OK
    ) {
        $pesanError[] = "File audio wajib diunggah.";
    } elseif ($_FILES['audio_file']['size'] > 50 * 1024 * 1024) {
        $pesanError[] = "Ukuran audio maksimal 50 MB.";
    } else {

        $info = new finfo(FILEINFO_MIME_TYPE);
        $mimeAudio = $info->file($_FILES['audio_file']['tmp_name']);

        $formatAudio = [
            'audio/mpeg' => 'mp3',
            'audio/wav' => 'wav',
            'audio/x-wav' => 'wav',
            'audio/ogg' => 'ogg',
            'application/ogg' => 'ogg',
            'audio/mp4' => 'm4a',
            'audio/x-m4a' => 'm4a'
        ];

        if (!isset($formatAudio[$mimeAudio])) {
            $pesanError[] = "Format audio harus MP3, WAV, OGG, atau M4A.";
        } else {
            $namaAudio = bin2hex(random_bytes(16)) . '.' . $formatAudio[$mimeAudio];
        }
    }

    // Validasi cover jika diunggah
    if (
        isset($_FILES['cover_image']) &&
        $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['cover_image']['error'] !== UPLOAD_ERR_OK) {
            $pesanError[] = "Cover gagal diunggah.";
        } elseif ($_FILES['cover_image']['size'] > 5 * 1024 * 1024) {
            $pesanError[] = "Ukuran cover maksimal 5 MB.";
        } else {

            $info = new finfo(FILEINFO_MIME_TYPE);
            $mimeCover = $info->file($_FILES['cover_image']['tmp_name']);

            $formatCover = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatCover[$mimeCover])) {
                $pesanError[] = "Cover harus JPG, PNG, atau WEBP.";
            } else {
                $namaCover = bin2hex(random_bytes(16)) . '.' . $formatCover[$mimeCover];
            }
        }
    }

    if (empty($pesanError)) {

        $folderAudio = __DIR__ . '/../../assets/music/';
        $folderCover = __DIR__ . '/../../assets/images/';

        try {

            if (!is_dir($folderAudio) || !is_dir($folderCover)) {
                throw new Exception("Folder penyimpanan lagu atau gambar tidak ditemukan.");
            }

            $fileAudioBaru = $folderAudio . $namaAudio;

            if (!move_uploaded_file($_FILES['audio_file']['tmp_name'], $fileAudioBaru)) {
                throw new Exception("File audio gagal disimpan.");
            }

            if ($namaCover !== '') {

                $fileCoverBaru = $folderCover . $namaCover;

                if (!move_uploaded_file($_FILES['cover_image']['tmp_name'], $fileCoverBaru)) {
                    throw new Exception("Cover lagu gagal disimpan.");
                }
            }

            $stmt = $conn->prepare("
                INSERT INTO songs
                    (artist_id, album_id, title, lyrics, duration, audio_file, cover_image)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $idArtis,
                $albumId,
                $judul,
                $lirik !== '' ? $lirik : null,
                $durasi,
                $namaAudio,
                $namaCover !== '' ? $namaCover : null
            ]);

            header("Location: index.php?pesan=berhasil_tambah");
            exit;

        } catch (Exception $e) {

            if ($fileAudioBaru && is_file($fileAudioBaru)) {
                unlink($fileAudioBaru);
            }

            if ($fileCoverBaru && is_file($fileCoverBaru)) {
                unlink($fileCoverBaru);
            }

            $pesanError[] = $e->getMessage();

        } catch (PDOException $e) {

            if ($fileAudioBaru && is_file($fileAudioBaru)) {
                unlink($fileAudioBaru);
            }

            if ($fileCoverBaru && is_file($fileCoverBaru)) {
                unlink($fileCoverBaru);
            }

            $pesanError[] = "Lagu gagal disimpan. Silakan coba kembali.";
        }
    }
}

function amanTambah($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Lagu | SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/artist.css">
</head>

<body>

<div class="admin-wrapper">

    <?php include "../../includes/sidebar_artist.php"; ?>

    <main class="main-content">

        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="bi bi-list"></i>
                </button>

                <div>
                    <div class="breadcrumb-text">Halaman / Kelola Lagu / Tambah</div>
                    <h4>Tambah Lagu</h4>
                </div>
            </div>

            <div class="topbar-right">
                <div class="admin-status">
                    <span class="status-dot"></span>
                    Artis Aktif
                </div>
            </div>
        </header>


        <section class="dashboard-content">

            <div class="welcome-section">
                <div>
                    <p class="welcome-date">
                        <i class="bi bi-music-note-beamed"></i>
                        KOLEKSI MUSIK SONORA
                    </p>

                    <h1>Tambah Lagu</h1>
                    <p>Masukkan informasi lagu yang ingin kamu tambahkan.</p>
                </div>
            </div>


            <?php if (!empty($pesanError)): ?>
                <div class="alert alert-danger">
                    <strong>Lagu belum berhasil ditambahkan:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($pesanError as $error): ?>
                            <li><?= amanTambah($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>


            <div class="form-artis-card">

                <form method="POST" enctype="multipart/form-data">

                    <div class="form-group-artis">
                        <label>Judul Lagu</label>

                        <input
                            type="text"
                            name="title"
                            maxlength="150"
                            placeholder="Masukkan judul lagu"
                            value="<?= amanTambah($_POST['title'] ?? '') ?>"
                            required
                        >
                    </div>


                    <div class="form-group-artis">
                        <label>Album</label>

                        <select name="album_id">
                            <option value="0">Single / Tanpa Album</option>

                            <?php foreach ($daftarAlbum as $album): ?>
                                <option
                                    value="<?= (int) $album['id'] ?>"
                                    <?= (($_POST['album_id'] ?? '') == $album['id']) ? 'selected' : '' ?>
                                >
                                    <?= amanTambah($album['album_name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>

                        <small>Pilih album milikmu atau biarkan sebagai Single.</small>
                    </div>


                    <div class="form-group-artis">
                        <label>Durasi Lagu (detik)</label>

                        <input
                            type="number"
                            name="duration"
                            min="0"
                            placeholder="Contoh: 240"
                            value="<?= amanTambah($_POST['duration'] ?? '') ?>"
                        >

                        <small>Contoh: 240 detik berarti 4 menit.</small>
                    </div>


                    <div class="form-group-artis">
                        <label>Lirik Lagu</label>

                        <textarea
                            name="lyrics"
                            rows="7"
                            placeholder="Masukkan lirik lagu (opsional)"
                        ><?= amanTambah($_POST['lyrics'] ?? '') ?></textarea>
                    </div>


                    <div class="form-group-artis">
                        <label>File Audio <span class="wajib-artis">*</span></label>

                        <input
                            type="file"
                            name="audio_file"
                            accept=".mp3,.wav,.ogg,.m4a"
                            required
                        >

                        <small>Format MP3, WAV, OGG, atau M4A. Maksimal 50 MB.</small>
                    </div>


                    <div class="form-group-artis">
                        <label>Cover Lagu</label>

                        <input
                            type="file"
                            name="cover_image"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <small>Format JPG, PNG, atau WEBP. Maksimal 5 MB.</small>
                    </div>


                    <div class="aksi-form-artis">
                        <a href="index.php" class="tombol-artis-kembali">
                            Batal
                        </a>

                        <button type="submit" class="tombol-artis-utama">
                            <i class="bi bi-plus-lg"></i>
                            Simpan Lagu
                        </button>
                    </div>

                </form>

            </div>

            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> SONORA Music Website.</span>
                <span>Ruang kreasi musikmu.</span>
            </footer>

        </section>

    </main>
</div>

<script src="../../assets/js/admin.js"></script>
<script src="../../assets/js/artist.js"></script>

</body>
</html>