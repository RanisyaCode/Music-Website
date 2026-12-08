
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('SONORA_URL')) {
    define('SONORA_URL', '');
}

$jenisHalaman = $jenisHalaman ?? ($_SESSION['role'] ?? 'user');
$judulHalaman = $judulHalaman ?? 'SONORA';
$fileCssTambahan = $fileCssTambahan ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($judulHalaman, ENT_QUOTES, 'UTF-8'); ?> - SONORA</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- CSS Utama -->
    <
<link rel="stylesheet" href="/assets/css/style.css">

<?php if ($jenisHalaman === 'admin' || $jenisHalaman === 'artist'): ?>
    <link rel="stylesheet" href="/assets/css/admin.css">
<?php elseif ($jenisHalaman === 'user'): ?>
    <link rel="stylesheet" href="/assets/css/user.css">
<?php endif; ?>

<?php if (!empty($fileCssTambahan)): ?>
    <link rel="stylesheet" href="/<?= ltrim($fileCssTambahan, '/'); ?>">
<?php endif; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">

</head>

<body>
