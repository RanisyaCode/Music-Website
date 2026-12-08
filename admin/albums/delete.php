
<?php
session_start();

require_once "../../config/database.php";

// Pastikan hanya admin yang bisa menghapus album
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Penghapusan hanya boleh melalui POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Ambil ID album
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php?status=invalid");
    exit;
}

try {
    $conn->beginTransaction();

    // Pastikan album tersedia
    $stmt = $conn->prepare("SELECT id FROM albums WHERE id = ?");
    $stmt->execute([$id]);

    $album = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$album) {
        $conn->rollBack();
        header("Location: index.php?status=notfound");
        exit;
    }

    // Lepaskan relasi lagu dari album
    $stmt = $conn->prepare("
        UPDATE songs
        SET album_id = NULL
        WHERE album_id = ?
    ");
    $stmt->execute([$id]);

    // Hapus album
    $stmt = $conn->prepare("DELETE FROM albums WHERE id = ?");
    $stmt->execute([$id]);

    $conn->commit();

    header("Location: index.php?status=deleted");
    exit;

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    header("Location: index.php?status=error");
    exit;
}
