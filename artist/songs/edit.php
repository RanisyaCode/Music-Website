<?php
require_once "../auth-artis.php";

$menuAktif = 'lagu';
$pesanError = [];

$idLagu = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT *
    FROM songs
    WHERE id = ? AND artist_id = ?
    LIMIT 1
");

$stmt->execute([$idLagu, $idArtis]);
$lagu = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lagu) {
    header("Location: index.php");
    exit;
}

// Ambil album milik Artis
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

    if ($judul === '') {
        $pesanError[] = "Judul lagu wajib diisi.";
    }

    if (mb_strlen($judul) > 150) {
        $pesanError[] = "Judul lagu maksimal 150 karakter.";
    }

    if ($durasi < 0) {
        $pesanError[] = "Durasi lagu tidak valid.";
    }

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

    $namaAudio = $lagu['audio_file'];
    $namaCover = $lagu['cover_image'];

    $audioBaru = null;
    $coverBaru = null;

    // Audio baru opsional
    if (
        isset($_FILES['audio_file']) &&
        $_FILES['audio_file']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
            $pesanError[] = "Audio gagal diunggah.";
        } elseif ($_FILES['audio_file']['size'] > 50 * 1024 * 1024) {
            $pesanError[] = "Ukuran audio maksimal 50 MB.";
        } else {

            $info = new finfo(FILEINFO_MIME_TYPE);
            $mime = $info->file($_FILES['audio_file']['tmp_name']);

            $format = [
                'audio/mpeg' => 'mp3',
                'audio/wav' => 'wav',
                'audio/x-wav' => 'wav',
                'audio/ogg' => 'ogg',
                'application/ogg' => 'ogg',
                'audio/mp4' => 'm4a',
                'audio/x-m4a' => 'm4a'
            ];

            if (!isset($format[$mime])) {
                $pesanError[] = "Format audio tidak didukung.";
            } else {
                $namaAudio = bin2hex(random_bytes(16)) . '.' . $format[$mime];
            }
        }
    }

    // Cover baru opsional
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
            $mime = $info->file($_FILES['cover_image']['tmp_name']);

            $format = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($format[$mime])) {
                $pesanError[] = "Format cover tidak didukung.";
            } else {
                $namaCover = bin2hex(random_bytes(16)) . '.' . $format[$mime];
            }
        }
    }

    if (empty($pesanError)) {

        $folderAudio = __DIR__ . '/../../assets/music/';
        $folderCover = __DIR__ . '/../../assets/images/';

        try {

            if (!is_dir($folderAudio) || !is_dir($folderCover)) {
                throw new Exception("Folder penyimpanan tidak ditemukan.");
            }

            if (
                isset($_FILES['audio_file']) &&
                $_FILES['audio_file']['error'] === UPLOAD_ERR_OK
            ) {
                $audioBaru = $folderAudio . $namaAudio;

                if (!move_uploaded_file($_FILES['audio_file']['tmp_name'], $audioBaru)) {
                    throw new Exception("Audio baru gagal disimpan.");
                }
            }

            if (
                isset($_FILES['cover_image']) &&
                $_FILES['cover_image']['error'] === UPLOAD_ERR_OK
            ) {
                $coverBaru = $folderCover . $namaCover;

                if (!move_uploaded_file($_FILES['cover_image']['tmp_name'], $coverBaru)) {
                    throw new Exception("Cover baru gagal disimpan.");
                }
            }

            $stmt = $conn->prepare("
                UPDATE songs
                SET
                    album_id = ?,
                    title = ?,
                    lyrics = ?,
                    duration = ?,
                    audio_file = ?,
                    cover_image = ?
                WHERE id = ? AND artist_id = ?
            ");

            $stmt->execute([
                $albumId,
                $judul,
                $lirik !== '' ? $lirik : null,
                $durasi,
                $namaAudio,
                $namaCover,
                $idLagu,
                $idArtis
            ]);

            // Hapus file lama jika sudah diganti
            if ($audioBaru && !empty($lagu['audio_file'])) {
                $audioLama = $folderAudio . $lagu['audio_file'];

                if (is_file($audioLama)) {
                    unlink($audioLama);
                }
            }

            if ($coverBaru && !empty($lagu['cover_image'])) {
                $coverLama = $folderCover . $lagu['cover_image'];

                if (is_file($coverLama)) {
                    unlink($coverLama);
                }
            }

            header("Location: index.php?pesan=berhasil_edit");
            exit;

        } catch (Exception $e) {

            if ($audioBaru && is_file($audioBaru)) {
                unlink($audioBaru);
            }

            if ($coverBaru && is_file($coverBaru)) {
                unlink($coverBaru);
            }

            $pesanError[] = $e->getMessage();

        } catch (PDOException $e) {

            if ($audioBaru && is_file($audioBaru)) {
                unlink($audioBaru);
            }

            if ($coverBaru && is_file($coverBaru)) {
                unlink($coverBaru);
            }

            $pesanError[] = "Lagu gagal diperbarui. Silakan coba lagi.";
        }
    }

    // Pertahankan nilai input setelah validasi gagal
    $lagu['title'] = $judul;
    $lagu['lyrics'] = $lirik;
    $lagu['duration'] = $durasi;
    $lagu['album_id'] = $albumId;
    $lagu['audio_file'] = $namaAudio;
    $lagu['cover_image'] = $namaCover;
}

function amanEdit($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lagu | SONORA</title>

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
                    <div class="breadcrumb-text">Halaman / Kelola Lagu / Edit</div>
                    <h4>Edit Lagu</h4>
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
                        <i class="bi bi-pencil-square"></i>
                        PERBARUI KOLEKSI MUSIK
                    </p>

                    <h1>Edit Lagu</h1>
                    <p>Perbarui informasi lagu milikmu.</p>
                </div>
            </div>


            <?php if (!empty($pesanError)): ?>
                <div class="alert alert-danger">
                    <strong>Perubahan belum berhasil disimpan:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($pesanError as $error): ?>
                            <li><?= amanEdit($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>


            <div class="form-artis-card">

                <form method="POST" enctype="multipart/form-data">

                    <input type="hidden" name="id" value="<?= $idLagu ?>">

                    <div class="form-group-artis">
                        <label>Judul Lagu</label>

                        <input
                            type="text"
                            name="title"
                            maxlength="150"
                            value="<?= amanEdit($lagu['title']) ?>"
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
                                    <?= ((int) $lagu['album_id'] === (int) $album['id']) ? 'selected' : '' ?>
                                >
                                    <?= amanEdit($album['album_name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>


                    <div class="form-group-artis">
                        <label>Durasi Lagu (detik)</label>

                        <input
                            type="number"
                            name="duration"
                            min="0"
                            value="<?= (int) $lagu['duration'] ?>"
                        >
                    </div>


                    <div class="form-group-artis">
                        <label>Lirik Lagu</label>

                        <textarea
                            name="lyrics"
                            rows="7"
                        ><?= amanEdit($lagu['lyrics']) ?></textarea>
                    </div>


                    <div class="form-group-artis">
                        <label>File Audio Sekarang</label>

                        <small><?= amanEdit($lagu['audio_file']) ?></small>

                        <input
                            type="file"
                            name="audio_file"
                            accept=".mp3,.wav,.ogg,.m4a"
                        >

                        <small>Kosongkan jika tidak ingin mengganti audio. Maksimal 50 MB.</small>
                    </div>


                    <div class="form-group-artis">
                        <label>Cover Sekarang</label>

                        <?php if (!empty($lagu['cover_image'])): ?>
                            <img
                                src="../../assets/images/<?= amanEdit($lagu['cover_image']) ?>"
                                class="cover-edit-artis"
                                alt="Cover lagu"
                            >
                        <?php else: ?>
                            <small>Belum ada cover.</small>
                        <?php endif; ?>

                        <input
                            type="file"
                            name="cover_image"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <small>Kosongkan jika tidak ingin mengganti cover. Maksimal 5 MB.</small>
                    </div>


                    <div class="aksi-form-artis">
                        <a href="index.php" class="tombol-artis-kembali">
                            Batal
                        </a>

                        <button type="submit" class="tombol-artis-utama">
                            <i class="bi bi-save"></i>
                            Simpan Perubahan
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