
<?php
require_once "auth-artis.php";

$menuAktif = 'profil';
$error = '';
$berhasil = '';

function amanProfil($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Ambil data akun dan profil Artis.
$stmt = $conn->prepare("
    SELECT
        users.id AS user_id,
        users.name,
        users.username,
        users.email,
        users.password,
        artists.id AS artist_id,
        artists.artist_name,
        artists.bio,
        artists.image
    FROM users
    INNER JOIN artists ON artists.user_id = users.id
    WHERE users.id = ? AND artists.id = ?
    LIMIT 1
");

$stmt->execute([
    $_SESSION['user_id'],
    $idArtis
]);

$profilArtis = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profilArtis) {
    header("Location: dashboard.php");
    exit;
}

// Token keamanan formulir.
if (empty($_SESSION['token_profil_artis'])) {
    $_SESSION['token_profil_artis'] = bin2hex(random_bytes(32));
}

// Nilai awal formulir.
$namaAkun = $profilArtis['name'];
$username = $profilArtis['username'];
$email = $profilArtis['email'];
$namaPanggung = $profilArtis['artist_name'];
$bioArtis = $profilArtis['bio'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Ambil data dari formulir.
    $namaAkun = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $namaPanggung = trim($_POST['artist_name'] ?? '');
    $bioArtis = trim($_POST['bio'] ?? '');

    $passwordLama = $_POST['password_lama'] ?? '';
    $passwordBaru = $_POST['password_baru'] ?? '';
    $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

    $token = $_POST['token_profil_artis'] ?? '';

    $lokasiFotoBaru = null;
    $namaFotoBaru = null;

    try {

        // Validasi token.
        if (
            !hash_equals(
                $_SESSION['token_profil_artis'],
                $token
            )
        ) {
            throw new Exception(
                "Permintaan tidak valid. Silakan muat ulang halaman."
            );
        }

        // Validasi data akun.
        if (
            $namaAkun === '' ||
            $username === '' ||
            $email === '' ||
            $namaPanggung === ''
        ) {
            throw new Exception(
                "Nama akun, username, email, dan nama panggung wajib diisi."
            );
        }

        if (mb_strlen($namaAkun) > 100) {
            throw new Exception("Nama akun maksimal 100 karakter.");
        }

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
            throw new Exception(
                "Username harus 3-30 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung."
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Format email tidak valid.");
        }

        if (mb_strlen($namaPanggung) > 100) {
            throw new Exception("Nama panggung maksimal 100 karakter.");
        }

        // Pastikan username dan email tidak dipakai akun lain.
        $cekAkun = $conn->prepare("
            SELECT id
            FROM users
            WHERE (username = ? OR email = ?)
            AND id != ?
            LIMIT 1
        ");

        $cekAkun->execute([
            $username,
            $email,
            $_SESSION['user_id']
        ]);

        if ($cekAkun->fetch()) {
            throw new Exception(
                "Username atau email sudah digunakan oleh akun lain."
            );
        }

        // Validasi ubah password jika diisi.
        $passwordHashBaru = null;

        $inginUbahPassword =
            $passwordLama !== '' ||
            $passwordBaru !== '' ||
            $konfirmasiPassword !== '';

        if ($inginUbahPassword) {

            if (
                $passwordLama === '' ||
                $passwordBaru === '' ||
                $konfirmasiPassword === ''
            ) {
                throw new Exception(
                    "Isi semua kolom password jika ingin mengubah password."
                );
            }

            if (!password_verify(
                $passwordLama,
                $profilArtis['password']
            )) {
                throw new Exception("Password lama tidak sesuai.");
            }

            if (strlen($passwordBaru) < 8) {
                throw new Exception(
                    "Password baru minimal 8 karakter."
                );
            }

            if ($passwordBaru !== $konfirmasiPassword) {
                throw new Exception(
                    "Konfirmasi password baru tidak cocok."
                );
            }

            $passwordHashBaru = password_hash(
                $passwordBaru,
                PASSWORD_DEFAULT
            );
        }

        // Siapkan foto lama sebagai nilai default.
        $namaFoto = $profilArtis['image'];

        // Proses foto baru jika dipilih.
        if (
            isset($_FILES['image']) &&
            $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("Foto gagal diunggah.");
            }

            if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                throw new Exception("Ukuran foto maksimal 2 MB.");
            }

            $info = new finfo(FILEINFO_MIME_TYPE);
            $mime = $info->file($_FILES['image']['tmp_name']);

            $formatDiizinkan = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatDiizinkan[$mime])) {
                throw new Exception(
                    "Format foto harus JPG, PNG, atau WEBP."
                );
            }

            $folderFoto = __DIR__ . '/../assets/images/';

            if (!is_dir($folderFoto)) {
                throw new Exception(
                    "Folder penyimpanan foto tidak ditemukan."
                );
            }

            $namaFotoBaru = bin2hex(random_bytes(16))
                . '.' . $formatDiizinkan[$mime];

            $lokasiFotoBaru = $folderFoto . $namaFotoBaru;

            if (!move_uploaded_file(
                $_FILES['image']['tmp_name'],
                $lokasiFotoBaru
            )) {
                throw new Exception("Foto gagal disimpan.");
            }

            $namaFoto = $namaFotoBaru;
        }

        // Simpan perubahan akun dan profil secara bersamaan.
        $conn->beginTransaction();

        if ($passwordHashBaru !== null) {

            $updateAkun = $conn->prepare("
                UPDATE users
                SET name = ?, username = ?, email = ?, password = ?
                WHERE id = ?
            ");

            $updateAkun->execute([
                $namaAkun,
                $username,
                $email,
                $passwordHashBaru,
                $_SESSION['user_id']
            ]);

        } else {

            $updateAkun = $conn->prepare("
                UPDATE users
                SET name = ?, username = ?, email = ?
                WHERE id = ?
            ");

            $updateAkun->execute([
                $namaAkun,
                $username,
                $email,
                $_SESSION['user_id']
            ]);
        }

        $updateProfil = $conn->prepare("
            UPDATE artists
            SET artist_name = ?, bio = ?, image = ?
            WHERE id = ? AND user_id = ?
        ");

        $updateProfil->execute([
            $namaPanggung,
            $bioArtis !== '' ? $bioArtis : null,
            $namaFoto,
            $idArtis,
            $_SESSION['user_id']
        ]);

        $conn->commit();

        // Perbarui session agar nama dan email terbaru langsung digunakan.
        $_SESSION['name'] = $namaAkun;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;

        // Hapus foto lama setelah data baru berhasil disimpan.
        if (
            $namaFotoBaru !== null &&
            !empty($profilArtis['image'])
        ) {
            $fotoLama = __DIR__ . '/../assets/images/' .
                basename($profilArtis['image']);

            if (is_file($fotoLama)) {
                unlink($fotoLama);
            }
        }

        // Buat token baru setelah berhasil menyimpan.
        $_SESSION['token_profil_artis'] = bin2hex(random_bytes(32));

        header("Location: profile.php?status=berhasil");
        exit;

    } catch (PDOException $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        if (
            $lokasiFotoBaru !== null &&
            is_file($lokasiFotoBaru)
        ) {
            unlink($lokasiFotoBaru);
        }

        $error = "Profil gagal diperbarui. Silakan coba lagi.";

    } catch (Exception $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        if (
            $lokasiFotoBaru !== null &&
            is_file($lokasiFotoBaru)
        ) {
            unlink($lokasiFotoBaru);
        }

        $error = $e->getMessage();
    }
}

// Ambil ulang data profil terbaru setelah proses.
$stmt = $conn->prepare("
    SELECT
        users.name,
        users.username,
        users.email,
        artists.artist_name,
        artists.bio,
        artists.image
    FROM users
    INNER JOIN artists ON artists.user_id = users.id
    WHERE users.id = ? AND artists.id = ?
    LIMIT 1
");

$stmt->execute([
    $_SESSION['user_id'],
    $idArtis
]);

$dataTerbaru = $stmt->fetch(PDO::FETCH_ASSOC);

if ($dataTerbaru) {
    $profilArtis = array_merge($profilArtis, $dataTerbaru);

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $namaAkun = $profilArtis['name'];
        $username = $profilArtis['username'];
        $email = $profilArtis['email'];
        $namaPanggung = $profilArtis['artist_name'];
        $bioArtis = $profilArtis['bio'] ?? '';
    }
}

if (($_GET['status'] ?? '') === 'berhasil') {
    $berhasil = "Profil berhasil diperbarui.";
}

$fotoProfil = !empty($profilArtis['image'])
    ? '../assets/images/' . basename($profilArtis['image'])
    : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profil Artis | SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/artist.css">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css"
    >

    <link rel="stylesheet" href="../assets/css/profil-artis.css">
</head>

<body>

<div class="admin-wrapper">

    <?php include "../includes/sidebar_artist.php"; ?>

    <main class="main-content">

        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="bi bi-list"></i>
                </button>

                <div>
                    <div class="breadcrumb-text">Halaman / Profil Artis</div>
                    <h4>Profil Artis</h4>
                </div>
            </div>

            <div class="topbar-right">
                <div class="admin-status">
                    <span class="status-dot"></span>
                    Artis Aktif
                </div>

                <div class="topbar-avatar">
                    <i class="bi bi-mic-fill"></i>
                </div>
            </div>
        </header>

        <section class="dashboard-content">

            <div class="welcome-section">
                <div>
                    <p class="welcome-date">
                        <i class="bi bi-person-circle"></i>
                        IDENTITAS ARTIS
                    </p>

                    <h1>Profil Artis</h1>

                    <p>Kelola informasi akun dan identitas musikmu.</p>
                </div>

                <div class="welcome-decoration">
                    <i class="bi bi-person-badge"></i>
                    <span>MY PROFILE</span>
                </div>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger">
                    <?= amanProfil($error) ?>
                </div>
            <?php endif; ?>

            <form
                method="POST"
                enctype="multipart/form-data"
                id="form-profil-artis"
            >

                <input
                    type="hidden"
                    name="token_profil_artis"
                    value="<?= amanProfil($_SESSION['token_profil_artis']) ?>"
                >

                <!-- KARTU FOTO DAN IDENTITAS ARTIS -->
                <div class="form-artis-card kartu-profil-edit">

                    <div class="judul-bagian-profil">
                        <div class="ikon-bagian-profil">
                            <i class="bi bi-person-badge"></i>
                        </div>

                        <div>
                            <h5>Identitas Artis</h5>
                            <p>Foto profil dan informasi nama panggungmu.</p>
                        </div>
                    </div>

                    <div class="profil-artis-atas">

                        <?php if ($fotoProfil !== ''): ?>
                            <img
                                src="<?= amanProfil($fotoProfil) ?>"
                                class="foto-profil-artis"
                                alt="Foto profil Artis"
                            >
                        <?php else: ?>
                            <div class="foto-profil-artis foto-profil-kosong">
                                <i class="bi bi-person-fill"></i>
                            </div>
                        <?php endif; ?>

                        <div>
                            <h5><?= amanProfil($namaPanggung) ?></h5>
                            <p>Foto dan identitas publik Artis SONORA.</p>
                        </div>

                    </div>

                    <div class="form-group-artis">
                        <label for="artist_name">
                            Nama Panggung
                            <span class="wajib-artis">*</span>
                        </label>

                        <input
                            type="text"
                            id="artist_name"
                            name="artist_name"
                            maxlength="100"
                            value="<?= amanProfil($namaPanggung) ?>"
                            placeholder="Masukkan nama panggung"
                            required
                        >
                    </div>

                    <div class="form-group-artis">
                        <label for="bio">Biografi</label>

                        <textarea
                            id="bio"
                            name="bio"
                            rows="5"
                            placeholder="Ceritakan sedikit tentang dirimu dan musikmu..."
                        ><?= amanProfil($bioArtis) ?></textarea>
                    </div>

                    <div class="form-group-artis">
                        <label for="pilih-foto-artis">Foto Profil</label>

                        <input
                            type="file"
                            id="pilih-foto-artis"
                            name="image"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <small>
                            Pilih foto JPG, PNG, atau WEBP. Maksimal 2 MB.
                            Foto dapat dipotong sebelum disimpan.
                        </small>

                        <div id="area-crop-artis" class="area-crop-artis" hidden>
                            <p class="judul-crop-artis">Atur Potongan Foto</p>

                            <div class="wadah-gambar-crop">
                                <img
                                    id="gambar-crop-artis"
                                    alt="Foto yang akan dipotong"
                                >
                            </div>

                            <div class="aksi-crop-artis">
                                <button type="button" id="putar-crop-artis">
                                    <i class="bi bi-arrow-clockwise"></i>
                                    Putar
                                </button>

                                <button type="button" id="ulang-crop-artis">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                    Atur Ulang
                                </button>
                            </div>

                            <p class="petunjuk-crop-artis">
                                Geser foto dan atur ukurannya sampai sesuai
                                dengan bingkai.
                            </p>
                        </div>

                        <div id="hasil-crop-artis" class="hasil-crop-artis" hidden>
                            <p>Hasil Foto Profil</p>
                            <img
                                id="pratinjau-crop-artis"
                                alt="Hasil foto profil"
                            >
                        </div>
                    </div>

                </div>


                <!-- KARTU INFORMASI AKUN -->
                <div class="form-artis-card kartu-profil-edit">

                    <div class="judul-bagian-profil">
                        <div class="ikon-bagian-profil">
                            <i class="bi bi-person-lines-fill"></i>
                        </div>

                        <div>
                            <h5>Informasi Akun</h5>
                            <p>Ubah nama, username, dan email akunmu.</p>
                        </div>
                    </div>

                    <div class="form-group-artis">
                        <label for="name">
                            Nama Lengkap
                            <span class="wajib-artis">*</span>
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            maxlength="100"
                            value="<?= amanProfil($namaAkun) ?>"
                            placeholder="Masukkan nama lengkap"
                            required
                        >
                    </div>

                    <div class="form-group-artis">
                        <label for="username">
                            Username
                            <span class="wajib-artis">*</span>
                        </label>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            minlength="3"
                            maxlength="30"
                            value="<?= amanProfil($username) ?>"
                            placeholder="Masukkan username"
                            required
                        >

                        <small>
                            3-30 karakter. Gunakan huruf, angka, titik,
                            garis bawah, atau tanda hubung.
                        </small>
                    </div>

                    <div class="form-group-artis">
                        <label for="email">
                            Email
                            <span class="wajib-artis">*</span>
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            maxlength="150"
                            value="<?= amanProfil($email) ?>"
                            placeholder="nama@email.com"
                            required
                        >
                    </div>

                </div>


                <!-- KARTU UBAH PASSWORD -->
                <div class="form-artis-card kartu-profil-edit">

                    <div class="judul-bagian-profil">
                        <div class="ikon-bagian-profil">
                            <i class="bi bi-shield-lock"></i>
                        </div>

                        <div>
                            <h5>Ubah Password</h5>
                            <p>
                                Kosongkan jika tidak ingin mengganti password.
                            </p>
                        </div>
                    </div>

                    <div class="form-group-artis">
                        <label for="password_lama">Password Lama</label>

                        <input
                            type="password"
                            id="password_lama"
                            name="password_lama"
                            autocomplete="current-password"
                            placeholder="Masukkan password lama"
                        >
                    </div>

                    <div class="form-group-artis">
                        <label for="password_baru">Password Baru</label>

                        <input
                            type="password"
                            id="password_baru"
                            name="password_baru"
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                        >
                    </div>

                    <div class="form-group-artis">
                        <label for="konfirmasi_password">
                            Konfirmasi Password Baru
                        </label>

                        <input
                            type="password"
                            id="konfirmasi_password"
                            name="konfirmasi_password"
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Ulangi password baru"
                        >
                    </div>

                </div>


                <!-- TOMBOL SIMPAN -->
                <div class="aksi-simpan-profil">
                    <button type="submit" class="tombol-artis-utama">
                        <i class="bi bi-save"></i>
                        Simpan Semua Perubahan
                    </button>
                </div>

            </form>

            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> SONORA Music Website.</span>
                <span>Ruang kreasi musikmu.</span>
            </footer>

        </section>

    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/admin.js"></script>
<script src="../assets/js/artist.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
<script src="../assets/js/crop-foto-artis.js"></script>

<?php if ($berhasil !== ''): ?>
<script>
Swal.fire({
    icon: 'success',
    title: 'Profil Diperbarui!',
    text: 'Informasi akun dan profil Artis berhasil disimpan.',
    background: '#111c30',
    color: '#f4f7ff',
    confirmButtonColor: '#477cff',
    confirmButtonText: 'Oke'
});
</script>
<?php endif; ?>

</body>
</html>
