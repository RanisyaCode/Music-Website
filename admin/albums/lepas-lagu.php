<?php
session_start();

require_once "../../config/database.php";

// Cek hak akses admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Pastikan request berasal dari POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$idAlbum = (int) ($_POST['album_id'] ?? 0);
$idLagu = (int) ($_POST['lagu_id'] ?? 0);

if ($idAlbum <= 0 || $idLagu <= 0) {
    header("Location: index.php?status=gagal_lepas");
    exit;
}

// Pastikan lagu memang berada di album tersebut
$cekLagu = $conn->prepare("
    SELECT id
    FROM songs
    WHERE id = ?
    AND album_id = ?
");

$cekLagu->execute([$idLagu, $idAlbum]);

if (!$cekLagu->fetch()) {
    header("Location: detail.php?id=" . $idAlbum . "&status=lagu_tidak_ditemukan");
    exit;
}

// Lepaskan lagu dari album
try {

    $stmt = $conn->prepare("
        UPDATE songs
        SET album_id = NULL
        WHERE id = ?
        AND album_id = ?
    ");

    $stmt->execute([$idLagu, $idAlbum]);

    if ($stmt->rowCount() > 0) {
        header("Location: detail.php?id=" . $idAlbum . "&status=berhasil_lepas");
        exit;
    }

    header("Location: detail.php?id=" . $idAlbum . "&status=lagu_tidak_ditemukan");
    exit;

} catch (PDOException $e) {

    header("Location: detail.php?id=" . $idAlbum . "&status=gagal_lepas");
    exit;

}
?>