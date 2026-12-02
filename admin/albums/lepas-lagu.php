<?php
session_start();

require_once "../../config/database.php";

// Cek apakah yang masuk adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Proses hanya jika tombol diklik
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Ambil ID album dan ID lagu
$idAlbum = (int) ($_POST['album_id'] ?? 0);
$idLagu = (int) ($_POST['lagu_id'] ?? 0);

// Cek apakah ID tersedia
if ($idAlbum <= 0 || $idLagu <= 0) {
    header("Location: index.php?status=invalid");
    exit;
}

try {

    // Cek apakah lagu benar-benar ada di album tersebut
    $stmt = $conn->prepare("
        SELECT id
        FROM songs
        WHERE id = ? AND album_id = ?
    ");

    $stmt->execute([$idLagu, $idAlbum]);

    if (!$stmt->fetch()) {
        header("Location: detail.php?id=$idAlbum&status=lagu_tidak_ditemukan");
        exit;
    }

    // Lepaskan lagu dari album
    $stmt = $conn->prepare("
        UPDATE songs
        SET album_id = NULL
        WHERE id = ? AND album_id = ?
    ");

    $stmt->execute([$idLagu, $idAlbum]);

    // Jika berhasil
    if ($stmt->rowCount() > 0) {
        header("Location: detail.php?id=$idAlbum&status=berhasil_lepas");
        exit;
    }

    // Jika gagal
    header("Location: detail.php?id=$idAlbum&status=gagal_lepas");
    exit;

} catch (PDOException $e) {

    header("Location: detail.php?id=$idAlbum&status=gagal_lepas");
    exit;
}
