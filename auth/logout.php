<?php
session_start();

// Hapus seluruh data login
$_SESSION = [];

// Perbarui ID session
session_regenerate_id(true);

// Simpan notifikasi logout
$_SESSION['flash_swal'] = [
    'icon' => 'success',
    'title' => 'Berhasil Keluar!',
    'text' => 'Kamu telah berhasil keluar dari akun SONORA.'
];

// Simpan session agar notifikasi bisa dibaca login.php
session_write_close();

// Kembali ke halaman login
header("Location: login.php");
exit;
?>