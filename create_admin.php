<?php
require_once "config/database.php";

$name = "Administrator";
$username = "admin";
$email = "admin@sonora.com";
$password = "admin12345";
$role = "admin";

$check = $conn->prepare(
    "SELECT id FROM users WHERE username = ? OR email = ?"
);

$check->execute([$username, $email]);

if ($check->fetch()) {
    die("Akun Admin sudah tersedia atau username/email sudah digunakan.");
}

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$query = $conn->prepare(
    "INSERT INTO users (name, username, email, password, role)
     VALUES (?, ?, ?, ?, ?)"
);

$query->execute([
    $name,
    $username,
    $email,
    $hashed_password,
    $role
]);

echo "Akun Admin berhasil dibuat!";
?>