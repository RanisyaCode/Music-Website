
<?php
require_once __DIR__ . "/../auth-artis.php";

// Proses hanya melalui POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$idAlbum = (int) ($_POST['album_id'] ?? 0);
$idLagu = (int) ($_POST['lagu_id'] ?? 0);

if ($idAlbum <= 0 || $idLagu <= 0) {
    header("Location: index.php?status=invalid");
    exit;
}

try {

    // Pastikan album milik artis login
    $stmt = $conn->prepare("
        SELECT id
        FROM albums
        WHERE id = ?
        AND artist_id = ?
        LIMIT 1
    ");

    $stmt->execute([$idAlbum, $idArtis]);

    if (!$stmt->fetch()) {
        header("Location: index.php?status=notfound");
        exit;
    }

    // Pastikan lagu milik artis login dan belum punya album
    $stmt = $conn->prepare("
        SELECT id
        FROM songs
        WHERE id = ?
        AND artist_id = ?
        AND album_id IS NULL
        LIMIT 1
    ");

    $stmt->execute([$idLagu, $idArtis]);

    if (!$stmt->fetch()) {
        header("Location: detail.php?id={$idAlbum}&status=lagu_tidak_tersedia");
        exit;
    }

    // Masukkan lagu ke album
    $stmt = $conn->prepare("
        UPDATE songs
        SET album_id = ?
        WHERE id = ?
        AND artist_id = ?
        AND album_id IS NULL
    ");

    $stmt->execute([$idAlbum, $idLagu, $idArtis]);

    if ($stmt->rowCount() > 0) {
        header("Location: detail.php?id={$idAlbum}&status=lagu_berhasil_ditambahkan");
        exit;
    }

    header("Location: detail.php?id={$idAlbum}&status=gagal_tambah");
    exit;

} catch (PDOException $e) {

    header("Location: detail.php?id={$idAlbum}&status=gagal_tambah");
    exit;
}
