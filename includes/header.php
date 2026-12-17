<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =====================================
   DETEKSI URL DASAR PROYEK OTOMATIS
===================================== */

if (!defined('SONORA_URL')) {

    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $projectRoot = realpath(__DIR__ . '/..');

    $baseUrl = '';

    if ($documentRoot && $projectRoot) {

        $documentRoot = str_replace('\\', '/', $documentRoot);
        $projectRoot = str_replace('\\', '/', $projectRoot);

        // Jika proyek berada di dalam document root.
        if (strpos($projectRoot, $documentRoot) === 0) {

            $baseUrl = substr(
                $projectRoot,
                strlen($documentRoot)
            );

        }
    }

    define(
        'SONORA_URL',
        rtrim($baseUrl, '/')
    );
}

/* =====================================
   PENGATURAN HALAMAN
===================================== */

$jenisHalaman = strtolower(
    $jenisHalaman ?? ($_SESSION['role'] ?? 'user')
);

$judulHalaman = $judulHalaman ?? 'SONORA';

$fileCssTambahan = $fileCssTambahan ?? '';

/* =====================================
   DETEKSI LOKASI FILE ASSET
===================================== */

if (!function_exists('lokasiAsset')) {

    function lokasiAsset($path) {

        $path = ltrim($path, '/');

        return dirname(__DIR__) . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $path);
    }
}

/* =====================================
   VERSI OTOMATIS ASSET
===================================== */

if (!function_exists('versiAsset')) {

    function versiAsset($path) {

        $lokasiFile = lokasiAsset($path);

        if (is_file($lokasiFile)) {
            return filemtime($lokasiFile);
        }

        return '1.0.0';
    }
}

/* =====================================
   URL ASSET OTOMATIS
===================================== */

if (!function_exists('cssAsset')) {

    function cssAsset($path) {

        $path = ltrim($path, '/');

        return SONORA_URL . '/' . $path
            . '?v=' . versiAsset($path);
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($judulHalaman, ENT_QUOTES, 'UTF-8'); ?> - SONORA
    </title>

    <!-- =====================================
         BOOTSTRAP
    ====================================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    >

    <!-- =====================================
         BOOTSTRAP ICONS
    ====================================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- =====================================
         GOOGLE FONTS
    ====================================== -->

    <link
        rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap"
    >

    <!-- =====================================
         CSS UTAMA
    ====================================== -->

    <link
        rel="stylesheet"
        href="<?= htmlspecialchars(cssAsset('assets/css/style.css'), ENT_QUOTES, 'UTF-8'); ?>"
    >

    <!-- =====================================
         CSS ADMIN
    ====================================== -->

    <?php if ($jenisHalaman === 'admin'): ?>

        <link
            rel="stylesheet"
            href="<?= htmlspecialchars(cssAsset('assets/css/admin.css'), ENT_QUOTES, 'UTF-8'); ?>"
        >

    <?php endif; ?>

    <!-- =====================================
         CSS ARTIS
    ====================================== -->

    <?php if (in_array($jenisHalaman, ['artis', 'artist'], true)): ?>

        <link
            rel="stylesheet"
            href="<?= htmlspecialchars(cssAsset('assets/css/admin.css'), ENT_QUOTES, 'UTF-8'); ?>"
        >

        <link
            rel="stylesheet"
            href="<?= htmlspecialchars(cssAsset('assets/css/artist.css'), ENT_QUOTES, 'UTF-8'); ?>"
        >

        <link
            rel="stylesheet"
            href="<?= htmlspecialchars(cssAsset('assets/css/user.css'), ENT_QUOTES, 'UTF-8'); ?>"
        >

    <?php endif; ?>

    <!-- =====================================
         CSS USER
    ====================================== -->

    <?php if ($jenisHalaman === 'user'): ?>

        <link
            rel="stylesheet"
            href="<?= htmlspecialchars(cssAsset('assets/css/user.css'), ENT_QUOTES, 'UTF-8'); ?>"
        >

    <?php endif; ?>

    <!-- =====================================
         CSS TAMBAHAN
    ====================================== -->

    <?php if (!empty($fileCssTambahan)): ?>

        <link
            rel="stylesheet"
            href="<?= htmlspecialchars(cssAsset($fileCssTambahan), ENT_QUOTES, 'UTF-8'); ?>"
        >

    <?php endif; ?>

    <!-- =====================================
         CROPPER CSS
    ====================================== -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css"
    >

</head>

<body>
