
<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php?status=invalid");
    exit;
}

try {
    $conn->beginTransaction();

    // Ambil informasi album
    $stmt = $conn->prepare("SELECT id FROM albums WHERE id = ?");
    $stmt->execute([$id]);

    $album = $stmt->fetch();

    if (!$album) {
        $conn->rollBack();
        header("Location: index.php?status=notfound");
        exit;
    }

    // Lepaskan lagu dari album yang akan dihapus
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
