
<?php
session_start();

require_once "../../config/database.php";

// Cek hak akses admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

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

    // Pastikan album tersedia
    $stmt = $conn->prepare("SELECT id FROM albums WHERE id = ?");
    $stmt->execute([$idAlbum]);

    if (!$stmt->fetch()) {
        header("Location: index.php?status=notfound");
        exit;
    }

    // Pastikan lagu tersedia dan belum memiliki album
    $stmt = $conn->prepare("
        SELECT id
        FROM songs
        WHERE id = ? AND album_id IS NULL
    ");
    $stmt->execute([$idLagu]);

    if (!$stmt->fetch()) {
        header("Location: detail.php?id=$idAlbum&status=lagu_tidak_tersedia");
        exit;
    }

    // Masukkan lagu ke album
    $stmt = $conn->prepare("
        UPDATE songs
        SET album_id = ?
        WHERE id = ? AND album_id IS NULL
    ");

    $stmt->execute([$idAlbum, $idLagu]);

    if ($stmt->rowCount() > 0) {
        header("Location: detail.php?id=$idAlbum&status=lagu_berhasil_ditambahkan");
        exit;
    }

    header("Location: detail.php?id=$idAlbum&status=gagal_tambah");
    exit;

} catch (PDOException $e) {

    header("Location: detail.php?id=$idAlbum&status=gagal_tambah");
    exit;

}
