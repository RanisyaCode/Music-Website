<?php
session_start();
require_once "../config/database.php";

if (isset($_SESSION['user_id'])) {

    if ($_SESSION['role'] === 'admin') {
        header("Location: ../admin/dashboard.php");

    } elseif ($_SESSION['role'] === 'artist') {
        header("Location: ../artist/dashboard.php");

    } else {
        header("Location: ../user/dashboard.php");
    }

    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";

    if ($email === "" || $password === "") {

        $error = "Email dan password wajib diisi.";

    } else {

        // Cari akun berdasarkan email
        $query = $conn->prepare(
            "SELECT * FROM users WHERE email = ? LIMIT 1"
        );

        $query->execute([$email]);
        $user = $query->fetch();

        if ($user && password_verify($password, $user['password'])) {

            // Buat session login
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Notifikasi login berhasil
            $_SESSION['flash_swal'] = [
                'icon' => 'success',
                'title' => 'Login Berhasil!',
                'text' => 'Selamat datang kembali di SONORA.'
            ];

            // Arahkan sesuai role
            if ($user['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } elseif ($user['role'] === 'artist') {
                header("Location: ../artist/dashboard.php");
            } else {
                header("Location: ../user/dashboard.php");
            }

            exit;

        } else {

            $error = "Email atau password salah.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Masuk - SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>

<div class="auth-page">

    <a href="../index.php" class="auth-logo">
        <i class="bi bi-soundwave"></i> SONORA
    </a>

    <div class="auth-container">

        <div class="auth-info">

            <span class="auth-label">SELAMAT DATANG KEMBALI</span>

            <h1>
                Musik favoritmu
                <span>menunggumu.</span>
            </h1>

            <p>
                Masuk ke akun SONORA dan lanjutkan perjalanan
                musikmu bersama lagu-lagu kesukaanmu.
            </p>

            <div class="auth-decoration">
                <i class="bi bi-headphones"></i>
            </div>

        </div>


        <div class="auth-form-wrapper">

            <div class="auth-form">

                <div class="form-heading">
                    <h2>Selamat Datang!</h2>
                    <p>Masukkan informasi akun untuk melanjutkan.</p>
                </div>

                <?php if ($error !== ""): ?>
                    <div class="alert-message error-message">
                        <i class="bi bi-exclamation-circle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">

                    <div class="form-group">
                        <label>Email</label>

                        <div class="input-wrapper">
                            <i class="bi bi-envelope"></i>
                            <input
                                type="email"
                                name="email"
                                placeholder="nama@email.com"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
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
                                placeholder="Masukkan password"
                                required>

                            <button type="button" class="toggle-password"
                                data-target="password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>


                    <button type="submit" class="btn-auth">
                        Masuk Sekarang
                        <i class="bi bi-arrow-right"></i>
                    </button>

                </form>

                <div class="auth-switch">
                    Belum punya akun?
                    <a href="register.php">Daftar sekarang</a>
                </div>

                <div class="back-home">
                    <a href="../index.php">
                        <i class="bi bi-arrow-left"></i>
                        Kembali ke Beranda
                    </a>
                </div>

            </div>

        </div>

    </div>

    <p class="auth-footer">
        © 2026 SONORA. Semua Hak Dilindungi.
    </p>

</div>

<script src="../assets/js/auth.js"></script>

<?php if (!empty($_SESSION['flash_swal'])): ?>
    <script>
        Swal.fire({
            icon: <?= json_encode($_SESSION['flash_swal']['icon']); ?>,
            title: <?= json_encode($_SESSION['flash_swal']['title']); ?>,
            text: <?= json_encode($_SESSION['flash_swal']['text']); ?>,
            background: "#111c30",
            color: "#f4f7ff",
            confirmButtonColor: "#477cff",
            confirmButtonText: "Oke",
            timer: 2500,
            timerProgressBar: true
        });
    </script>
    <?php unset($_SESSION['flash_swal']); ?>
<?php endif; ?>

</body>
</html>
