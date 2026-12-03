<?php
session_start();

require_once "../auth-artis.php";

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$idLagu = (int) ($_POST['id'] ?? 0);

if ($idLagu <= 0) {
    header("Location: index.php");
    exit;
}

try {

    // Ambil file lagu yang memang dimiliki Artis ini
    $stmt = $conn->prepare("
        SELECT audio_file, cover_image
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

    // Hapus hanya data milik Artis yang login
    $stmt = $conn->prepare("
        DELETE FROM songs
        WHERE id = ? AND artist_id = ?
    ");

    $stmt->execute([$idLagu, $idArtis]);

    if ($stmt->rowCount() > 0) {

        $folderAudio = __DIR__ . '/../../assets/music/';
        $folderCover = __DIR__ . '/../../assets/images/';

        if (!empty($lagu['audio_file'])) {
            $fileAudio = $folderAudio . basename($lagu['audio_file']);

            if (is_file($fileAudio)) {
                unlink($fileAudio);
            }
        }

        if (!empty($lagu['cover_image'])) {
            $fileCover = $folderCover . basename($lagu['cover_image']);

            if (is_file($fileCover)) {
                unlink($fileCover);
            }
        }

        header("Location: index.php?pesan=berhasil_hapus");
        exit;
    }

    header("Location: index.php");
    exit;

} catch (PDOException $e) {

    header("Location: index.php");
    exit;

}