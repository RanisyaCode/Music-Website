
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Menentukan lokasi utama project SONORA
if (!defined('SONORA_URL')) {
    $scriptName = str_replace(
        '\\',
        '/',
        $_SERVER['SCRIPT_NAME'] ?? '/index.php'
    );

    $bagianUrl = explode('/', trim($scriptName, '/'));

    // Folder utama project
    $folderProject = '';

    $folderUtama = ['admin', 'artist', 'user', 'auth'];

    foreach ($bagianUrl as $bagian) {
        if (in_array($bagian, $folderUtama, true)) {
            break;
        }

        $folderProject .= '/' . $bagian;
    }

    define('SONORA_URL', $folderProject);
}

// Menentukan halaman tujuan berdasarkan role
function halamanSesuaiRole()
{
    $role = $_SESSION['role'] ?? '';

    if ($role === 'admin') {
        return SONORA_URL . '/admin/dashboard.php';
    }

    if ($role === 'artist') {
        return SONORA_URL . '/artist/dashboard.php';
    }

    if ($role === 'user') {
        return SONORA_URL . '/user/dashboard.php';
    }

    return SONORA_URL . '/auth/login.php';
}

// Memeriksa hak akses halaman
function cekAkses($roleDiizinkan)
{
    // Jika belum login
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['notifikasi_akses'] = [
            'judul' => 'Login Diperlukan!',
            'pesan' => 'Silakan login terlebih dahulu untuk mengakses halaman ini.',
            'ikon' => 'warning'
        ];

        header('Location: ' . SONORA_URL . '/auth/login.php');
        exit;
    }

    // Jika role tidak sesuai
    $roleSekarang = $_SESSION['role'] ?? '';

    if (!in_array($roleSekarang, $roleDiizinkan, true)) {
        $_SESSION['notifikasi_akses'] = [
            'judul' => 'Akses Ditolak!',
            'pesan' => 'Kamu tidak dapat mengakses halaman ini karena halaman tersebut bukan hak akses akunmu.',
            'ikon' => 'error'
        ];

        header('Location: ' . halamanSesuaiRole());
        exit;
    }
}
