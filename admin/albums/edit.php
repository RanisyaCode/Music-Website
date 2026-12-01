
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

if (empty($_SESSION['token_album'])) {
    $_SESSION['token_album'] = bin2hex(random_bytes(32));
}

$id = (int) ($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM albums WHERE id = ?");
$stmt->execute([$id]);
$album = $stmt->fetch();

if (!$album) {
    header("Location: index.php?status=notfound");
    exit;
}

$daftarArtis = $conn->query("
    SELECT id, artist_name
    FROM artists
    ORDER BY artist_name ASC
")->fetchAll();

$pesanError = [];

$namaAlbum = $album['album_name'];
$idArtis = $album['artist_id'];
$tanggalRilis = $album['release_date'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['token_album'], $_POST['token'] ?? '')) {
        $pesanError[] = "Permintaan tidak valid. Silakan coba lagi.";
    }

    $namaAlbum = trim($_POST['album_name'] ?? '');
    $idArtis = (int) ($_POST['artist_id'] ?? 0);
    $tanggalRilis = trim($_POST['release_date'] ?? '');

    if ($namaAlbum === '') {
        $pesanError[] = "Nama album wajib diisi.";
    }

    if ($idArtis <= 0) {
        $pesanError[] = "Silakan pilih artis.";
    }

    $cekArtis = $conn->prepare("SELECT id FROM artists WHERE id = ?");
    $cekArtis->execute([$idArtis]);

    if (!$cekArtis->fetch()) {
        $pesanError[] = "Artis yang dipilih tidak ditemukan.";
    }

    $namaFile = $album['cover_image'];

    // Jika admin memilih cover baru
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['cover_image']['error'] !== UPLOAD_ERR_OK) {
            $pesanError[] = "Cover album gagal diunggah.";
        } elseif ($_FILES['cover_image']['size'] > 5 * 1024 * 1024) {
            $pesanError[] = "Ukuran cover maksimal 5 MB.";
        } else {
            $mime = mime_content_type($_FILES['cover_image']['tmp_name']);

            $formatDiizinkan = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatDiizinkan[$mime])) {
                $pesanError[] = "Format cover harus JPG, PNG, atau WEBP.";
            } else {
                $namaFile = 'album_' . uniqid() . '.' . $formatDiizinkan[$mime];
            }
        }
    }

    $fileBaruBerhasil = false;

    if (empty($pesanError) && $namaFile !== $album['cover_image']) {

        $folderUpload = "../../assets/images/";

        if (!is_dir($folderUpload)) {
            mkdir($folderUpload, 0775, true);
        }

        if (move_uploaded_file(
            $_FILES['cover_image']['tmp_name'],
            $folderUpload . $namaFile
        )) {
            $fileBaruBerhasil = true;
        } else {
            $pesanError[] = "Cover album tidak dapat disimpan.";
        }
    }

    if (empty($pesanError)) {
        try {
            $sql = "
                UPDATE albums
                SET
                    artist_id = :artist_id,
                    album_name = :album_name,
                    release_date = :release_date,
                    cover_image = :cover_image
                WHERE id = :id
            ";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':artist_id' => $idArtis,
                ':album_name' => $namaAlbum,
                ':release_date' => $tanggalRilis !== '' ? $tanggalRilis : null,
                ':cover_image' => $namaFile,
                ':id' => $id
            ]);

            // Hapus cover lama setelah cover baru berhasil disimpan
            if ($fileBaruBerhasil && !empty($album['cover_image'])) {
                $coverLama = "../../assets/images/" . basename($album['cover_image']);

                if (is_file($coverLama)) {
                    unlink($coverLama);
                }
            }

            header("Location: index.php?status=updated");
            exit;

        } catch (PDOException $e) {
            if ($fileBaruBerhasil) {
                $fileBaru = "../../assets/images/" . $namaFile;

                if (is_file($fileBaru)) {
                    unlink($fileBaru);
                }
            }

            $pesanError[] = "Album gagal diperbarui. Silakan coba lagi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Album | SONORA Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/form-album.css">
</head>
<body>

<div class="admin-wrapper">

    <aside class="sidebar" id="sidebar">
        <a href="../../index.php" class="brand">
            <div class="brand-icon"><i class="bi bi-soundwave"></i></div>
            <span>SONORA</span>
        </a>

        <div class="sidebar-label">MENU UTAMA</div>

        <nav class="sidebar-menu">
            <a href="../dashboard.php" class="menu-link">
                <i class="bi bi-grid"></i><span>Dashboard</span>
            </a>
            <a href="../songs/index.php" class="menu-link">
                <i class="bi bi-music-note-list"></i><span>Kelola Lagu</span>
            </a>
            <a href="../artists/index.php" class="menu-link">
                <i class="bi bi-mic"></i><span>Kelola Artis</span>
            </a>
            <a href="index.php" class="menu-link active">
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
                <div>
                    <h5>Kelola Album</h5>
                    <small>Perbarui informasi album</small>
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

        <section class="dashboard-content">

            <div class="form-heading">
                <div>
                    <span class="form-eyebrow">MANAJEMEN MUSIK</span>
                    <h2>Edit Album</h2>
                    <p>Perbarui informasi album yang sudah tersedia.</p>
                </div>

                <a href="index.php" class="btn-kembali">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>

            <?php if (!empty($pesanError)): ?>
                <div class="alert alert-danger">
                    <strong>Terjadi kesalahan:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($pesanError as $pesan): ?>
                            <li><?= aman($pesan) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="form-album-card">

                <div class="form-card-heading">
                    <div class="form-icon">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <div>
                        <h5>Informasi Album</h5>
                        <p>Ubah detail album sesuai kebutuhan.</p>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data">

                    <input type="hidden" name="token" value="<?= aman($_SESSION['token_album']) ?>">

                    <div class="row g-4">

                        <div class="col-md-7">
                            <label class="form-label">Nama Album <span>*</span></label>
                            <input
                                type="text"
                                name="album_name"
                                class="form-control"
                                value="<?= aman($namaAlbum) ?>"
                                required
                            >
                        </div>

                        <div class="col-md-5">
                            <label class="form-label">Artis <span>*</span></label>
                            <select name="artist_id" class="form-select" required>
                                <option value="">Pilih artis</option>

                                <?php foreach ($daftarArtis as $artis): ?>
                                    <option
                                        value="<?= (int) $artis['id'] ?>"
                                        <?= (int) $idArtis === (int) $artis['id'] ? 'selected' : '' ?>
                                    >
                                        <?= aman($artis['artist_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tanggal Rilis</label>
                            <input
                                type="date"
                                name="release_date"
                                class="form-control"
                                value="<?= aman($tanggalRilis) ?>"
                            >
                            <small class="form-hint">Tanggal rilis album (opsional).</small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Ganti Cover Album</label>
                            <input
                                type="file"
                                name="cover_image"
                                class="form-control"
                                accept="image/jpeg,image/png,image/webp"
                            >
                            <small class="form-hint">Kosongkan jika tidak ingin mengganti cover.</small>
                        </div>

                        <?php if (!empty($album['cover_image'])): ?>
                            <div class="col-12">
                                <label class="form-label">Cover Saat Ini</label>
                                <div class="cover-preview">
                                    <img
                                        src="../../assets/images/<?= aman(basename($album['cover_image'])) ?>"
                                        alt="Cover album"
                                    >
                                </div>
                            </div>
                        <?php endif; ?>

                    </div>

                    <div class="form-actions">
                        <a href="index.php" class="btn-batal">Batal</a>
                        <button type="submit" class="btn-simpan">
                            <i class="bi bi-check-circle"></i> Simpan Perubahan
                        </button>
                    </div>

                </form>
            </div>

        </section>

    </main>
</div>

<script src="../../assets/js/admin.js"></script>
</body>
</html>
