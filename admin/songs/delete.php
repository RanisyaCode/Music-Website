
<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Mengambil informasi file lagu
$stmt = $conn->prepare("SELECT audio_file, cover_image FROM songs WHERE id = ?");
$stmt->execute([$id]);
$lagu = $stmt->fetch();

if (!$lagu) {
    header("Location: index.php");
    exit;
}

try {
    // Menghapus data lagu dari database
    $stmt = $conn->prepare("DELETE FROM songs WHERE id = ?");
    $stmt->execute([$id]);

    // Menghapus file audio
    if (!empty($lagu['audio_file'])) {
        $fileAudio = "../../assets/music/" . basename($lagu['audio_file']);

        if (is_file($fileAudio)) {
            unlink($fileAudio);
        }
    }

    // Menghapus cover lagu
    if (!empty($lagu['cover_image'])) {
        $fileCover = "../../assets/images/" . basename($lagu['cover_image']);

        if (is_file($fileCover)) {
            unlink($fileCover);
        }
    }

    header("Location: index.php?status=berhasil_hapus");
    exit;

} catch (PDOException $e) {
    header("Location: index.php?status=gagal_hapus");
    exit;
}
?>
