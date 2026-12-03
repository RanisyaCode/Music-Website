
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

    // Pastikan lagu tersebut milik artis login
    // dan memang berada di album yang dipilih
    $stmt = $conn->prepare("
        SELECT id
        FROM songs
        WHERE id = ?
        AND album_id = ?
        AND artist_id = ?
        LIMIT 1
    ");

    $stmt->execute([$idLagu, $idAlbum, $idArtis]);

    if (!$stmt->fetch()) {
        header("Location: detail.php?id={$idAlbum}&status=lagu_tidak_ditemukan");
        exit;
    }

    // Lepaskan lagu dari album
    $stmt = $conn->prepare("
        UPDATE songs
        SET album_id = NULL
        WHERE id = ?
        AND album_id = ?
        AND artist_id = ?
    ");

    $stmt->execute([$idLagu, $idAlbum, $idArtis]);

    if ($stmt->rowCount() > 0) {
        header("Location: detail.php?id={$idAlbum}&status=berhasil_lepas");
        exit;
    }

    header("Location: detail.php?id={$idAlbum}&status=gagal_lepas");
    exit;

} catch (PDOException $e) {

    header("Location: detail.php?id={$idAlbum}&status=gagal_lepas");
    exit;
}
