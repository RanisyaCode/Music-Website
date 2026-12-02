<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/database.php";

// Pastikan akun sudah login sebagai Artis
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'artist'
) {
    header("Location: ../auth/login.php");
    exit;
}

// Ambil profil Artis yang terhubung dengan akun
$stmt = $conn->prepare("
    SELECT
        artists.id AS artist_id,
        artists.artist_name,
        artists.bio,
        artists.image,
        artists.status,
        users.name,
        users.email
    FROM artists
    INNER JOIN users ON users.id = artists.user_id
    WHERE artists.user_id = ?
    LIMIT 1
");

$stmt->execute([$_SESSION['user_id']]);
$profilArtis = $stmt->fetch(PDO::FETCH_ASSOC);

// Pastikan profil Artis tersedia dan sudah disetujui
if (!$profilArtis || $profilArtis['status'] !== 'disetujui') {
    session_unset();
    session_destroy();

    header("Location: ../auth/login.php");
    exit;
}

$idArtis = (int) $profilArtis['artist_id'];
$namaArtis = $profilArtis['artist_name'];
?>