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
    header("Location: index.php?pesan=gagal");
    exit;
}

try {

    $stmt = $conn->prepare("
        UPDATE artists
        SET status = 'disetujui'
        WHERE id = ?
        AND user_id IS NOT NULL
    ");

    $stmt->execute([$id]);

    header("Location: index.php?pesan=berhasil_disetujui");
    exit;

} catch (PDOException $e) {

    header("Location: index.php?pesan=gagal");
    exit;

}