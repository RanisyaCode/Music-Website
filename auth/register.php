<?php
session_start();
require_once "../config/database.php";

if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? "");
    $username = trim($_POST['username'] ?? "");
    $email = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";
    $confirm_password = $_POST['confirm_password'] ?? "";

    if ($name === "" || $username === "" || $email === "" ||
        $password === "" || $confirm_password === "") {

        $error = "Semua kolom wajib diisi.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Format email tidak valid.";

    } elseif (strlen($password) < 8) {

        $error = "Password minimal 8 karakter.";

    } elseif ($password !== $confirm_password) {

        $error = "Konfirmasi password tidak cocok.";

    } else {

        // Periksa apakah username atau email sudah digunakan
        $check = $conn->prepare(
            "SELECT id FROM users WHERE username = ? OR email = ?"
        );

        $check->execute([$username, $email]);

        if ($check->rowCount() > 0) {

            $error = "Username atau email sudah terdaftar.";

        } else {

            // Enkripsi password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Role pendaftaran otomatis menjadi user
            $role = "user";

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

            $success = "Pendaftaran berhasil! Silakan masuk ke akunmu.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar - SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>

<div class="auth-page">

    <a href="../index.php" class="auth-logo">
        <i class="bi bi-soundwave"></i> SONORA
    </a>

    <div class="auth-container">

        <div class="auth-info">
            <span class="auth-label">MULAI PERJALANAN MUSIKMU</span>

            <h1>
                Temukan irama
                <span>versi dirimu.</span>
            </h1>

            <p>
                Buat akun SONORA dan mulai jelajahi berbagai
                musik yang siap menemani setiap harimu.
            </p>

            <div class="auth-decoration">
                <i class="bi bi-vinyl"></i>
            </div>
        </div>


        <div class="auth-form-wrapper">

            <div class="auth-form">

                <div class="form-heading">
                    <h2>Buat Akun</h2>
                    <p>Daftar sekarang dan nikmati musik favoritmu.</p>
                </div>

                <?php if ($error !== ""): ?>
                    <div class="alert-message error-message">
                        <i class="bi bi-exclamation-circle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success !== ""): ?>
                    <div class="alert-message success-message">
                        <i class="bi bi-check-circle"></i>
                        <?= htmlspecialchars($success) ?>
                        <a href="login.php">Masuk sekarang</a>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">

                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <div class="input-wrapper">
                            <i class="bi bi-person"></i>
                            <input
                                type="text"
                                name="name"
                                placeholder="Masukkan nama lengkap"
                                value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                                maxlength="100"
                                required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Username</label>
                        <div class="input-wrapper">
                            <i class="bi bi-at"></i>
                            <input
                                type="text"
                                name="username"
                                placeholder="Buat username"
                                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                maxlength="50"
                                required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <div class="input-wrapper">
                            <i class="bi bi-envelope"></i>
                            <input
                                type="email"
                                name="email"
                                placeholder="nama@email.com"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                maxlength="100"
                                required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-wrapper">
                            <i class="bi bi-lock"></i>
                            <input
                                type="password"
                                name="password"
                                id="password"
                                placeholder="Minimal 8 karakter"
                                minlength="8"
                                required>

                            <button type="button" class="toggle-password"
                                data-target="password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Konfirmasi Password</label>
                        <div class="input-wrapper">
                            <i class="bi bi-shield-lock"></i>
                            <input
                                type="password"
                                name="confirm_password"
                                id="confirm_password"
                                placeholder="Ulangi password"
                                minlength="8"
                                required>

                            <button type="button" class="toggle-password"
                                data-target="confirm_password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-auth">
                        Daftar Sekarang
                        <i class="bi bi-arrow-right"></i>
                    </button>

                </form>

                <div class="auth-switch">
                    Sudah punya akun?
                    <a href="login.php">Masuk di sini</a>
                </div>

            </div>

        </div>

    </div>

    <p class="auth-footer">
        © 2026 SONORA. Semua Hak Dilindungi.
    </p>

</div>

<script src="../assets/js/auth.js"></script>

</body>
</html>
