<?php
session_start();

require_once "../../config/database.php";

// Pastikan hanya admin yang bisa masuk
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Mengambil ID pengguna
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Mengambil data pengguna
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$pengguna = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pengguna) {
    header("Location: index.php?status=tidak_ditemukan");
    exit;
}

$pesanError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $peran = $_POST['role'] ?? '';

    if ($nama === '' || $username === '' || $email === '') {
        $pesanError = 'Nama, username, dan email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesanError = 'Format email tidak valid.';
    } elseif (!in_array($peran, ['admin', 'user'], true)) {
        $pesanError = 'Peran pengguna tidak valid.';
    } elseif ($id === (int) $_SESSION['user_id'] && $peran !== 'admin') {
        $pesanError = 'Kamu tidak bisa mengubah peran akun sendiri menjadi User.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $pesanError = 'Password baru minimal 8 karakter.';
    } else {

        // Memeriksa username dan email milik akun lain
        $stmt = $conn->prepare("
            SELECT id FROM users
            WHERE (username = ? OR email = ?)
            AND id != ?
        ");

        $stmt->execute([$username, $email, $id]);

        if ($stmt->fetch()) {
            $pesanError = 'Username atau email sudah digunakan akun lain.';
        } else {

            try {

                if ($password !== '') {

                    // Jika password diisi, password ikut diubah
                    $passwordAman = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $conn->prepare("
                        UPDATE users
                        SET name = ?, username = ?, email = ?,
                            password = ?, role = ?
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $nama,
                        $username,
                        $email,
                        $passwordAman,
                        $peran,
                        $id
                    ]);

                } else {

                    // Jika password kosong, password lama tetap digunakan
                    $stmt = $conn->prepare("
                        UPDATE users
                        SET name = ?, username = ?, email = ?, role = ?
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $nama,
                        $username,
                        $email,
                        $peran,
                        $id
                    ]);
                }

                // Memperbarui nama dan peran session jika admin mengedit akunnya sendiri
                if ($id === (int) $_SESSION['user_id']) {
                    $_SESSION['name'] = $nama;
                    $_SESSION['role'] = $peran;
                }

                header("Location: index.php?status=berhasil_edit");
                exit;

            } catch (PDOException $e) {
                $pesanError = 'Data pengguna gagal diperbarui.';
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

    <title>Ubah Pengguna | SONORA</title>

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

                    <h1>Ubah Pengguna</h1>

                    <p>
                        Perbarui informasi dan hak akses akun pengguna.
                    </p>
                </div>

                <div class="welcome-decoration">
                    <i class="bi bi-person-gear"></i>
                    <span>EDIT MEMBER</span>
                </div>
            </div>

            <div class="form-pengguna-card">

                <div class="judul-form-pengguna">
                    <div class="ikon-form-pengguna">
                        <i class="bi bi-pencil-square"></i>
                    </div>

                    <div>
                        <h5>Informasi Pengguna</h5>
                        <p>Ubah data akun yang dipilih.</p>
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
                                value="<?= htmlspecialchars($_POST['name'] ?? $pengguna['name']); ?>"
                                required
                            >
                        </div>

                        <div class="form-group-pengguna">
                            <label>Username</label>

                            <input
                                type="text"
                                name="username"
                                value="<?= htmlspecialchars($_POST['username'] ?? $pengguna['username']); ?>"
                                required
                            >
                        </div>

                        <div class="form-group-pengguna">
                            <label>Email</label>

                            <input
                                type="email"
                                name="email"
                                value="<?= htmlspecialchars($_POST['email'] ?? $pengguna['email']); ?>"
                                required
                            >
                        </div>

                        <div class="form-group-pengguna">
                            <label>Password Baru</label>

                            <input
                                type="password"
                                name="password"
                                placeholder="Kosongkan jika tidak diubah"
                                minlength="8"
                            >

                            <small>
                                Isi hanya jika ingin mengganti password.
                            </small>
                        </div>

                        <div class="form-group-pengguna form-penuh">
                            <label>Peran Pengguna</label>

                            <select name="role" required>

                                <option value="user"
                                    <?= ($_POST['role'] ?? $pengguna['role']) === 'user' ? 'selected' : ''; ?>>
                                    User
                                </option>

                                <option value="admin"
                                    <?= ($_POST['role'] ?? $pengguna['role']) === 'admin' ? 'selected' : ''; ?>>
                                    Admin
                                </option>

                            </select>
                        </div>

                    </div>

                    <div class="aksi-form-pengguna">

                        <a href="index.php" class="tombol-batal-pengguna">
                            <i class="bi bi-arrow-left"></i>
                            Kembali
                        </a>

                        <button type="submit" class="tombol-simpan-pengguna">
                            <i class="bi bi-check-lg"></i>
                            Simpan Perubahan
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
