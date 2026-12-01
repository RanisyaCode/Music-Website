<?php
session_start();

require_once "../../config/database.php";

// Pastikan hanya admin yang bisa masuk
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Penghapusan hanya boleh melalui POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Mengambil ID pengguna
$id = (int) ($_POST['id'] ?? 0);

// Memeriksa ID
if ($id <= 0) {
    header("Location: index.php?status=hapus_gagal");
    exit;
}

// Admin tidak boleh menghapus akunnya sendiri
if ($id === (int) $_SESSION['user_id']) {
    header("Location: index.php?status=hapus_diri_sendiri");
    exit;
}

try {

    // Memeriksa apakah pengguna tersedia
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$id]);

    if (!$stmt->fetch()) {
        header("Location: index.php?status=tidak_ditemukan");
        exit;
    }

    // Menghapus pengguna
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);

    header("Location: index.php?status=berhasil_hapus");
    exit;

} catch (PDOException $e) {

    header("Location: index.php?status=hapus_gagal");
    exit;
}