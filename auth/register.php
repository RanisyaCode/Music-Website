
<?php
session_start();
require_once "../config/database.php";

// Jika sudah login, arahkan sesuai role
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
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Ambil data formulir
    $name = trim($_POST['name'] ?? "");
    $username = trim($_POST['username'] ?? "");
    $email = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";
    $confirm_password = $_POST['confirm_password'] ?? "";
    $role = $_POST['role'] ?? "user";

    $artist_name = trim($_POST['artist_name'] ?? "");
    $bio = trim($_POST['bio'] ?? "");

    $nama_foto = null;
    $lokasi_foto = null;

    // Validasi data umum
    if (
        $name === "" || $username === "" || $email === "" ||
        $password === "" || $confirm_password === ""
    ) {

        $error = "Semua kolom wajib diisi.";

    } elseif (!in_array($role, ['user', 'artist'], true)) {

        $error = "Jenis akun tidak valid.";

    } elseif ($role === 'artist' && $artist_name === "") {

        $error = "Nama panggung wajib diisi.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Format email tidak valid.";

    } elseif (strlen($password) < 8) {

        $error = "Password minimal 8 karakter.";

    } elseif ($password !== $confirm_password) {

        $error = "Konfirmasi password tidak cocok.";

    } else {

        // Periksa username dan email
        $check = $conn->prepare(
            "SELECT id FROM users
             WHERE username = ? OR email = ?
             LIMIT 1"
        );

        $check->execute([$username, $email]);
        $akun_lama = $check->fetch();

        if ($akun_lama) {

            $error = "Username atau email sudah terdaftar.";

        } else {

            // Proses foto hanya untuk pendaftaran Artis
            if ($role === 'artist' &&
                isset($_FILES['image']) &&
                $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

                    $error = "Foto profil gagal diunggah.";

                } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {

                    $error = "Ukuran foto maksimal 2 MB.";

                } else {

                    $info_foto = getimagesize($_FILES['image']['tmp_name']);

                    if ($info_foto === false) {

                        $error = "File harus berupa gambar.";

                    } else {

                        $tipe_foto = $info_foto['mime'];

                        $daftar_tipe = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp'
                        ];

                        if (!isset($daftar_tipe[$tipe_foto])) {

                            $error = "Format foto harus JPG, PNG, atau WEBP.";

                        } else {

                            $nama_foto = "artis_" . bin2hex(random_bytes(8))
                                . "." . $daftar_tipe[$tipe_foto];

                            $lokasi_foto = "../assets/images/" . $nama_foto;
                        }
                    }
                }
            }

            // Simpan akun jika tidak ada error
            if ($error === "") {

                try {

                    $conn->beginTransaction();

                    // Enkripsi password
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Simpan akun pengguna
                    $query_user = $conn->prepare(
                        "INSERT INTO users
                        (name, username, email, password, role)
                        VALUES (?, ?, ?, ?, ?)"
                    );

                    $query_user->execute([
                        $name,
                        $username,
                        $email,
                        $password_hash,
                        $role
                    ]);

                    // Ambil ID akun yang baru dibuat
                    $user_id = $conn->lastInsertId();

                    // Jika memilih Artis
                    if ($role === 'artist') {

                        // Pindahkan foto ke folder images
                        if ($nama_foto !== null) {

                            if (!move_uploaded_file(
                                $_FILES['image']['tmp_name'],
                                $lokasi_foto
                            )) {
                                throw new Exception("Foto gagal disimpan.");
                            }
                        }

                        // Simpan profil Artis dengan status menunggu
                        $query_artis = $conn->prepare(
                            "INSERT INTO artists
                            (user_id, artist_name, bio, image, status)
                            VALUES (?, ?, ?, ?, 'menunggu')"
                        );

                        $query_artis->execute([
                            $user_id,
                            $artist_name,
                            $bio !== "" ? $bio : null,
                            $nama_foto
                        ]);

                        $pesan = "Pendaftaran berhasil! Akun Artis kamu sedang menunggu persetujuan Admin.";

                    } else {

                        $pesan = "Pendaftaran berhasil! Silakan masuk ke akunmu.";
                    }

                    $conn->commit();

                    $success = $pesan;

                } catch (Exception $e) {

                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }

                    // Hapus foto jika penyimpanan gagal
                    if ($lokasi_foto !== null && file_exists($lokasi_foto)) {
                        unlink($lokasi_foto);
                    }

                    $error = "Pendaftaran gagal. Silakan coba kembali.";
                }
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

    <title>Daftar - SONORA</title>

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

                <form method="POST" action="" enctype="multipart/form-data">

                    <!-- PILIH JENIS AKUN -->
                    <div class="form-group">
                        <label>Daftar Sebagai</label>

                        <div class="input-wrapper pilihan-jenis-akun">
                            <i class="bi bi-person-badge"></i>

                            <select name="role" id="jenis-akun" required>
                                <option value="user"
                                    <?= ($_POST['role'] ?? 'user') === 'user' ? 'selected' : '' ?>>
                                    User
                                </option>

                                <option value="artist"
                                    <?= ($_POST['role'] ?? '') === 'artist' ? 'selected' : '' ?>>
                                    Artis
                                </option>
                            </select>

                            <i class="bi bi-chevron-down ikon-panah"></i>
                        </div>
                    </div>

                    <!-- DATA AKUN -->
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
                                autocomplete="off"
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

                    <!-- DATA TAMBAHAN ARTIS -->
                    <div id="form-data-artis" hidden>

                        <div class="form-group">
                            <label>Nama Panggung</label>

                            <div class="input-wrapper">
                                <i class="bi bi-mic"></i>

                                <input
                                    type="text"
                                    name="artist_name"
                                    id="nama-panggung"
                                    placeholder="Masukkan nama panggung"
                                    maxlength="100"
                                    value="<?= htmlspecialchars($_POST['artist_name'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Bio Artis</label>

                            <textarea
                                name="bio"
                                class="form-control"
                                rows="4"
                                maxlength="2000"
                                placeholder="Ceritakan sedikit tentang dirimu dan musikmu..."><?= htmlspecialchars($_POST['bio'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Foto Profil</label>

                            <input
                                type="file"
                                name="image"
                                class="form-control"
                                accept=".jpg,.jpeg,.png,.webp">

                            <small class="keterangan-form">
                                Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                            </small>
                        </div>

                        <div class="info-pendaftaran-artis">
                            <i class="bi bi-info-circle"></i>
                            Pendaftaran Artis akan diperiksa dan disetujui oleh Admin terlebih dahulu.
                        </div>

                    </div>

                    <!-- PASSWORD -->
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
<script src="../assets/js/register.js"></script>

<?php if ($success !== ""): ?>
    <script>
        Swal.fire({
            icon: "success",
            title: "Pendaftaran Berhasil!",
            text: <?= json_encode($success); ?>,
            background: "#111c30",
            color: "#f4f7ff",
            confirmButtonColor: "#477cff",
            confirmButtonText: "Oke"
        });
    </script>

    <?php elseif ($error !== ""): ?>

    <script>
        Swal.fire({
            icon: "error",
            title: "Pendaftaran Gagal!",
            text: <?= json_encode($error); ?>,
            background: "#111c30",
            color: "#f4f7ff",
            confirmButtonColor: "#d94b4b",
            confirmButtonText: "Coba Lagi"
        });
    </script>
<?php endif; ?>

</body>
</html>
