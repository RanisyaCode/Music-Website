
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

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php?status=gagal_hapus");
    exit;
}

try {
    $stmt = $conn->prepare("SELECT image FROM artists WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $artis = $stmt->fetch();

    if (!$artis) {
        header("Location: index.php?status=gagal_hapus");
        exit;
    }

    // Lepaskan relasi artis dari lagu dan album terlebih dahulu.
    $stmt = $conn->prepare("UPDATE songs SET artist_id = NULL WHERE artist_id = :id");
    $stmt->execute([':id' => $id]);

    $stmt = $conn->prepare("UPDATE albums SET artist_id = NULL WHERE artist_id = :id");
    $stmt->execute([':id' => $id]);

    $stmt = $conn->prepare("DELETE FROM artists WHERE id = :id");
    $stmt->execute([':id' => $id]);

    if (!empty($artis['image'])) {
        $foto = "../../assets/images/" . basename($artis['image']);
        if (is_file($foto)) {
            unlink($foto);
        }
    }

    header("Location: index.php?status=berhasil_hapus");
    exit;

} catch (PDOException $e) {
    header("Location: index.php?status=gagal_hapus");
    exit;
}
