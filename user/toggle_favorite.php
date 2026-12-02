<?php
session_start();
header('Content-Type: application/json');

require_once "../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$songId = (int) ($_POST['song_id'] ?? 0);

if ($songId <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ID lagu tidak valid.']);
    exit;
}

// Pastikan tabel favorites tersedia
$conn->exec("
    CREATE TABLE IF NOT EXISTS favorites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        song_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unik_user_favorit (user_id, song_id),
        INDEX idx_fav_user (user_id),
        INDEX idx_fav_song (song_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// Cek apakah lagu sudah ada di favorit user
$cek = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND song_id = ?");
$cek->execute([$userId, $songId]);
$ada = $cek->fetch();

if ($ada) {
    $hapus = $conn->prepare("DELETE FROM favorites WHERE user_id = ? AND song_id = ?");
    $hapus->execute([$userId, $songId]);
    echo json_encode(['status' => 'removed', 'favorited' => false]);
} else {
    $tambah = $conn->prepare("INSERT INTO favorites (user_id, song_id) VALUES (?, ?)");
    $tambah->execute([$userId, $songId]);
    echo json_encode(['status' => 'added', 'favorited' => true]);
}