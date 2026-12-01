
<?php
session_start();

require_once "../../config/database.php";

// Pastikan hanya admin yang bisa masuk
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$pesanError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengambil data dari form
    $nama = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $peran = $_POST['role'] ?? 'user';

    // Memeriksa data
    if ($nama === '' || $username === '' || $email === '' || $password === '') {
        $pesanError = 'Semua data wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesanError = 'Format email tidak valid.';
    } elseif (strlen($password) < 8) {
        $pesanError = 'Password minimal 8 karakter.';
    } elseif (!in_array($peran, ['admin', 'user'], true)) {
        $pesanError = 'Peran pengguna tidak valid.';
    } else {

        // Memeriksa username dan email
        $stmt = $conn->prepare("
            SELECT id FROM users
            WHERE username = ? OR email = ?
        ");

        $stmt->execute([$username, $email]);

        if ($stmt->fetch()) {
            $pesanError = 'Username atau email sudah digunakan.';
        } else {

            // Mengamankan password
            $passwordAman = password_hash($password, PASSWORD_DEFAULT);

            try {

                // Menyimpan pengguna baru
                $stmt = $conn->prepare("
                    INSERT INTO users
                    (name, username, email, password, role)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $nama,
                    $username,
                    $email,
                    $passwordAman,
                    $peran
                ]);

                header("Location: index.php?status=berhasil_tambah");
                exit;

            } catch (PDOException $e) {
                $pesanError = 'Pengguna gagal ditambahkan.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Pengguna | SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/kelola-pengguna.css">
</head>

<body>

<div class="admin-wrapper">

    <?php include "../../includes/sidebar_admin.php"; ?>

    <main class="main-content">
        <section class="dashboard-content">

            <div class="welcome-section">
                <div>
                    <p class="welcome-date">
                        <i class="bi bi-stars"></i>
                        MANAJEMEN AKUN SONORA
                    </p>

                    <h1>Tambah Pengguna</h1>

                    <p>
                        Buat akun baru untuk admin atau pengguna SONORA.
                    </p>
                </div>

                <div class="welcome-decoration">
                    <i class="bi bi-person-plus-fill"></i>
                    <span>NEW MEMBER</span>
                </div>
            </div>

            <div class="form-pengguna-card">

                <div class="judul-form-pengguna">
                    <div class="ikon-form-pengguna">
                        <i class="bi bi-person-plus-fill"></i>
                    </div>

                    <div>
                        <h5>Informasi Pengguna</h5>
                        <p>Isi data akun yang ingin ditambahkan.</p>
                    </div>
                </div>

                <?php if ($pesanError !== ''): ?>
                    <div class="pesan-error-pengguna">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <?= htmlspecialchars($pesanError); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">

                    <div class="form-grid-pengguna">

                        <div class="form-group-pengguna">
                            <label>Nama Lengkap</label>

                            <input
                                type="text"
                                name="name"
                                placeholder="Masukkan nama lengkap"
                                value="<?= htmlspecialchars($_POST['name'] ?? ''); ?>"
                                required
                            >
                        </div>

                        <div class="form-group-pengguna">
                            <label>Username</label>

                            <input
                                type="text"
                                name="username"
                                placeholder="Masukkan username"
                                value="<?= htmlspecialchars($_POST['username'] ?? ''); ?>"
                                required
                            >
                        </div>

                        <div class="form-group-pengguna">
                            <label>Email</label>

                            <input
                                type="email"
                                name="email"
                                placeholder="Masukkan alamat email"
                                value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>"
                                required
                            >
                        </div>

                        <div class="form-group-pengguna">
                            <label>Password</label>

                            <input
                                type="password"
                                name="password"
                                placeholder="Minimal 8 karakter"
                                minlength="8"
                                required
                            >
                        </div>

                        <div class="form-group-pengguna form-penuh">
                            <label>Peran Pengguna</label>

                            <select name="role" required>
                                <option value="user"
                                    <?= ($_POST['role'] ?? 'user') === 'user' ? 'selected' : ''; ?>>
                                    User
                                </option>

                                <option value="admin"
                                    <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>
                                    Admin
                                </option>
                            </select>

                            <small>
                                Admin dapat mengelola isi website, sedangkan User dapat menggunakan fitur musik.
                            </small>
                        </div>

                    </div>

                    <div class="aksi-form-pengguna">

                        <a href="index.php" class="tombol-batal-pengguna">
                            <i class="bi bi-arrow-left"></i>
                            Kembali
                        </a>

                        <button type="submit" class="tombol-simpan-pengguna">
                            <i class="bi bi-check-lg"></i>
                            Simpan Pengguna
                        </button>

                    </div>

                </form>

            </div>

            <footer class="dashboard-footer">
                <span>© <?= date('Y'); ?> SONORA Music Website.</span>

                <span>
                    Dibuat dengan <i class="bi bi-heart-fill"></i>
                    untuk pecinta musik.
                </span>
            </footer>

        </section>

    </main>

</div>

<script src="../../assets/js/admin.js"></script>

</body>
</html>