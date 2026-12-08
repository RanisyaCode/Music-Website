
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| MENENTUKAN ALAMAT DASAR SONORA
|--------------------------------------------------------------------------
| Otomatis menyesuaikan jika dibuka melalui:
| http://localhost/Music-Website/
| atau
| http://localhost:8000/
*/

if (!defined('SONORA_URL')) {
    $folderProject = realpath(__DIR__ . '/../');
    $folderServer = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');

    $alamatDasar = '';

    if ($folderProject && $folderServer) {
        $folderProject = str_replace('\\', '/', $folderProject);
        $folderServer = rtrim(str_replace('\\', '/', $folderServer), '/');

        if ($folderProject === $folderServer) {
            $alamatDasar = '';
        } elseif (strpos($folderProject, $folderServer . '/') === 0) {
            $alamatDasar = substr($folderProject, strlen($folderServer));
        }
    }

    define('SONORA_URL', rtrim($alamatDasar, '/'));
}

require_once __DIR__ . '/../includes/admin_check.php';
require_once __DIR__ . '/../config/database.php';

// Pastikan hanya admin yang bisa mengakses halaman ini.
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: " . SONORA_URL . "/auth/login.php");
    exit;
}

$idAdmin = (int) $_SESSION['user_id'];
$pesanError = '';
$status = $_GET['status'] ?? '';

function amanAdmin($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

/*
|--------------------------------------------------------------------------
| AMBIL DATA ADMIN
|--------------------------------------------------------------------------
*/

$stmtAdmin = $conn->prepare("
    SELECT id, name, username, email, avatar, password
    FROM users
    WHERE id = :id AND role = 'admin'
    LIMIT 1
");

$stmtAdmin->execute([
    ':id' => $idAdmin
]);

$admin = $stmtAdmin->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    session_destroy();
    header("Location: " . SONORA_URL . "/auth/login.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| NILAI AWAL FORMULIR
|--------------------------------------------------------------------------
*/

$namaAdmin = $admin['name'];
$usernameAdmin = $admin['username'];
$emailAdmin = $admin['email'];

/*
|--------------------------------------------------------------------------
| TOKEN KEAMANAN FORMULIR
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['token_profil_admin'])) {
    $_SESSION['token_profil_admin'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| PROSES PERUBAHAN PROFIL
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaAdmin = trim($_POST['name'] ?? '');
    $usernameAdmin = trim($_POST['username'] ?? '');
    $emailAdmin = trim($_POST['email'] ?? '');

    $passwordLama = $_POST['password_lama'] ?? '';
    $passwordBaru = $_POST['password_baru'] ?? '';
    $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

    $token = $_POST['token_profil_admin'] ?? '';

    $avatarLama = $admin['avatar'];
    $avatarBaru = $avatarLama;
    $fileFotoBaru = null;

    try {

        /*
        |--------------------------------------------------------------------------
        | VALIDASI TOKEN
        |--------------------------------------------------------------------------
        */

        if (
            !hash_equals(
                $_SESSION['token_profil_admin'],
                $token
            )
        ) {
            throw new Exception(
                'Permintaan tidak valid. Silakan muat ulang halaman.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI INFORMASI AKUN
        |--------------------------------------------------------------------------
        */

        if (
            $namaAdmin === '' ||
            $usernameAdmin === '' ||
            $emailAdmin === ''
        ) {
            throw new Exception(
                'Nama, username, dan email wajib diisi.'
            );
        }

        if (mb_strlen($namaAdmin) > 100) {
            throw new Exception(
                'Nama lengkap maksimal 100 karakter.'
            );
        }

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $usernameAdmin)) {
            throw new Exception(
                'Username harus 3-30 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.'
            );
        }

        if (!filter_var($emailAdmin, FILTER_VALIDATE_EMAIL)) {
            throw new Exception(
                'Format email tidak valid.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | CEK USERNAME DAN EMAIL
        |--------------------------------------------------------------------------
        */

        $stmtCek = $conn->prepare("
            SELECT id
            FROM users
            WHERE (username = :username OR email = :email)
            AND id != :id
            LIMIT 1
        ");

        $stmtCek->execute([
            ':username' => $usernameAdmin,
            ':email' => $emailAdmin,
            ':id' => $idAdmin
        ]);

        if ($stmtCek->fetch()) {
            throw new Exception(
                'Username atau email sudah digunakan akun lain.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI PASSWORD
        |--------------------------------------------------------------------------
        */

        $passwordHashBaru = null;

        $ubahPassword =
            $passwordLama !== '' ||
            $passwordBaru !== '' ||
            $konfirmasiPassword !== '';

        if ($ubahPassword) {

            if (
                $passwordLama === '' ||
                $passwordBaru === '' ||
                $konfirmasiPassword === ''
            ) {
                throw new Exception(
                    'Lengkapi semua kolom password untuk mengubah password.'
                );
            }

            if (!password_verify($passwordLama, $admin['password'])) {
                throw new Exception(
                    'Password lama yang dimasukkan tidak sesuai.'
                );
            }

            if (strlen($passwordBaru) < 8) {
                throw new Exception(
                    'Password baru minimal 8 karakter.'
                );
            }

            if ($passwordBaru !== $konfirmasiPassword) {
                throw new Exception(
                    'Konfirmasi password baru tidak cocok.'
                );
            }

            $passwordHashBaru = password_hash(
                $passwordBaru,
                PASSWORD_DEFAULT
            );
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI DAN SIMPAN FOTO PROFIL
        |--------------------------------------------------------------------------
        */

        if (
            isset($_FILES['avatar']) &&
            $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            $foto = $_FILES['avatar'];

            if ($foto['error'] !== UPLOAD_ERR_OK) {
                throw new Exception(
                    'Foto gagal diunggah. Silakan coba kembali.'
                );
            }

            if (!is_uploaded_file($foto['tmp_name'])) {
                throw new Exception(
                    'File foto tidak valid.'
                );
            }

            if ($foto['size'] > 2 * 1024 * 1024) {
                throw new Exception(
                    'Ukuran foto maksimal 2 MB.'
                );
            }

            $infoFoto = new finfo(FILEINFO_MIME_TYPE);
            $mimeFoto = $infoFoto->file($foto['tmp_name']);

            $formatDiizinkan = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatDiizinkan[$mimeFoto])) {
                throw new Exception(
                    'Format foto harus JPG, PNG, atau WEBP.'
                );
            }

            $folderFoto = __DIR__ . '/../assets/images/';

            if (!is_dir($folderFoto)) {
                if (!mkdir($folderFoto, 0755, true)) {
                    throw new Exception(
                        'Folder penyimpanan foto tidak dapat dibuat.'
                    );
                }
            }

            $namaFile = 'admin_' . $idAdmin . '_' .
                bin2hex(random_bytes(8)) . '.' .
                $formatDiizinkan[$mimeFoto];

            $tujuanFoto = $folderFoto . $namaFile;

            if (!move_uploaded_file($foto['tmp_name'], $tujuanFoto)) {
                throw new Exception(
                    'Foto gagal disimpan ke folder assets/images/.'
                );
            }

            $avatarBaru = $namaFile;
            $fileFotoBaru = $tujuanFoto;
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN PERUBAHAN KE DATABASE
        |--------------------------------------------------------------------------
        */

        $conn->beginTransaction();

        if ($passwordHashBaru !== null) {
            $stmtUpdate = $conn->prepare("
                UPDATE users
                SET
                    name = :name,
                    username = :username,
                    email = :email,
                    avatar = :avatar,
                    password = :password
                WHERE id = :id AND role = 'admin'
            ");

            $stmtUpdate->execute([
                ':name' => $namaAdmin,
                ':username' => $usernameAdmin,
                ':email' => $emailAdmin,
                ':avatar' => $avatarBaru,
                ':password' => $passwordHashBaru,
                ':id' => $idAdmin
            ]);

        } else {
            $stmtUpdate = $conn->prepare("
                UPDATE users
                SET
                    name = :name,
                    username = :username,
                    email = :email,
                    avatar = :avatar
                WHERE id = :id AND role = 'admin'
            ");

            $stmtUpdate->execute([
                ':name' => $namaAdmin,
                ':username' => $usernameAdmin,
                ':email' => $emailAdmin,
                ':avatar' => $avatarBaru,
                ':id' => $idAdmin
            ]);
        }

        $conn->commit();

        /*
        |--------------------------------------------------------------------------
        | PERBARUI SESSION
        |--------------------------------------------------------------------------
        */

        $_SESSION['name'] = $namaAdmin;
        $_SESSION['username'] = $usernameAdmin;
        $_SESSION['email'] = $emailAdmin;

        /*
        |--------------------------------------------------------------------------
        | HAPUS FOTO LAMA SETELAH BERHASIL
        |--------------------------------------------------------------------------
        */

        if (
            !empty($fileFotoBaru) &&
            !empty($avatarLama)
        ) {
            $fotoLama = __DIR__ . '/../assets/images/' .
                basename($avatarLama);

            if (is_file($fotoLama)) {
                unlink($fotoLama);
            }
        }

        $_SESSION['token_profil_admin'] = bin2hex(random_bytes(32));

        header(
            "Location: " . SONORA_URL .
            "/admin/profile.php?status=berhasil"
        );

        exit;

    } catch (PDOException $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        if (
            !empty($fileFotoBaru) &&
            is_file($fileFotoBaru)
        ) {
            unlink($fileFotoBaru);
        }

        $pesanError = 'Profil gagal diperbarui. Silakan coba kembali.';

    } catch (Exception $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        if (
            !empty($fileFotoBaru) &&
            is_file($fileFotoBaru)
        ) {
            unlink($fileFotoBaru);
        }

        $pesanError = $e->getMessage();
    }

    // Ambil kembali data admin terbaru.
    $stmtAdmin->execute([
        ':id' => $idAdmin
    ]);

    $admin = $stmtAdmin->fetch(PDO::FETCH_ASSOC);
}

/*
|--------------------------------------------------------------------------
| DATA TAMPILAN PROFIL
|--------------------------------------------------------------------------
*/

$inisialAdmin = strtoupper(
    mb_substr(trim($namaAdmin), 0, 1)
);

$fotoAdmin = '';

if (!empty($admin['avatar'])) {
    $namaFileFoto = basename($admin['avatar']);

    $lokasiFoto = __DIR__ . '/../assets/images/' . $namaFileFoto;

    if (is_file($lokasiFoto)) {
        $fotoAdmin = SONORA_URL .
            '/assets/images/' .
            rawurlencode($namaFileFoto);
    }
}

if ($status === 'berhasil') {
    $pesanBerhasil = 'Informasi akun admin berhasil diperbarui.';
} else {
    $pesanBerhasil = '';
}

/*
|--------------------------------------------------------------------------
| PENGATURAN HALAMAN
|--------------------------------------------------------------------------
*/

$jenisHalaman = 'admin';
$judulHalaman = 'Profil Admin';
$halamanAktif = 'profil';

$fileCssTambahan = 'assets/css/profil-admin.css';
$fileJsTambahan = 'assets/js/crop-foto-admin.js';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="admin-wrapper">

    <?php require_once __DIR__ . '/../includes/sidebar_admin.php'; ?>

    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">

            <div class="topbar-left">

                <button
                    class="menu-toggle"
                    id="menuToggle"
                    type="button"
                    aria-label="Buka menu"
                >
                    <i class="bi bi-list"></i>
                </button>

                <div>
                    <div class="breadcrumb-text">
                        Pengaturan Akun
                    </div>

                    <h4>Profil Admin</h4>
                </div>

            </div>

            <div class="topbar-right">

                <div class="identitas-topbar-artis">

                    <div class="avatar-topbar-artis">

                        <?php if ($fotoAdmin !== ''): ?>

                            <img
                                src="<?= amanAdmin($fotoAdmin); ?>"
                                alt="Foto admin"
                            >

                        <?php else: ?>

                            <span>
                                <?= amanAdmin($inisialAdmin); ?>
                            </span>

                        <?php endif; ?>

                    </div>

                    <div>
                        <strong>
                            <?= amanAdmin($usernameAdmin); ?>
                        </strong>

                        <small>Administrator SONORA</small>
                    </div>

                </div>

            </div>

        </header>

        <section class="dashboard-content isi-profil-artis">

            <?php if ($pesanError !== ''): ?>

                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    <?= amanAdmin($pesanError); ?>
                </div>

            <?php endif; ?>

            <form
                action=""
                method="POST"
                enctype="multipart/form-data"
                id="form-profil-admin"
            >

                <input
                    type="hidden"
                    name="token_profil_admin"
                    value="<?= amanAdmin($_SESSION['token_profil_admin']); ?>"
                >

                <div class="susunan-profil-artis">

                    <!-- IDENTITAS ADMIN -->
                    <aside class="kolom-identitas-artis">

                        <div class="kartu-identitas-artis">

                            <div class="latar-identitas-artis"></div>

                            <div class="isi-identitas-artis">

                                <div class="bungkus-avatar-artis">

                                    <?php if ($fotoAdmin !== ''): ?>

                                        <img
                                            src="<?= amanAdmin($fotoAdmin); ?>"
                                            class="foto-profil-artis"
                                            alt="Foto profil admin"
                                            id="foto-identitas-sekarang"
                                        >

                                    <?php else: ?>

                                        <div
                                            class="foto-profil-artis foto-profil-kosong"
                                            id="foto-identitas-sekarang"
                                        >
                                            <span id="inisial-identitas-admin">
                                                <?= amanAdmin($inisialAdmin); ?>
                                            </span>
                                        </div>

                                    <?php endif; ?>

                                    <span class="ikon-kamera-artis">
                                        <i class="bi bi-camera-fill"></i>
                                    </span>

                                </div>

                                <h3 class="nama-identitas-artis">
                                    <?= amanAdmin($namaAdmin); ?>
                                </h3>

                                <span class="username-identitas-artis">
                                    @<?= amanAdmin($usernameAdmin); ?>
                                </span>

                                <p class="bio-identitas-artis">
                                    Administrator SONORA memiliki akses untuk mengelola konten dan informasi pada website.
                                </p>

                                <div class="pemisah-identitas-artis"></div>

                                <div class="ringkasan-identitas-artis">

                                    <div class="item-identitas-artis">
                                        <i class="bi bi-shield-check"></i>
                                        <strong>Admin</strong>
                                        <small>Peran Akun</small>
                                    </div>

                                    <div class="item-identitas-artis">
                                        <i class="bi bi-soundwave"></i>
                                        <strong>SONORA</strong>
                                        <small>Platform Musik</small>
                                    </div>

                                    <div class="item-identitas-artis">
                                        <i class="bi bi-person-check"></i>
                                        <strong>Aktif</strong>
                                        <small>Status Akun</small>
                                    </div>

                                </div>

                            </div>

                        </div>

                    </aside>

                    <!-- KOLOM FORMULIR -->
                    <div class="kolom-form-profil-artis">

                        <!-- INFORMASI PRIBADI -->
                        <div class="form-artis-card kartu-profil-edit">

                            <div class="judul-bagian-profil">

                                <div>
                                    <span class="label-bagian-artis">
                                        <i class="bi bi-person-lines-fill"></i>
                                        INFORMASI PRIBADI
                                    </span>

                                    <h5>Edit Profil Admin</h5>

                                    <p>
                                        Perbarui informasi dasar akun administrator.
                                    </p>
                                </div>

                            </div>

                            <div class="garis-pemisah-artis"></div>

                            <!-- PILIH FOTO -->
                            <div class="pilihan-foto-artis">

                                <div>
                                    <strong>Foto Profil</strong>

                                    <small>
                                        Format JPG, PNG, atau WEBP.
                                        Ukuran maksimal 2 MB.
                                    </small>
                                </div>

                                <input
                                    type="file"
                                    name="avatar"
                                    id="pilih-foto-admin"
                                    accept="image/jpeg,image/png,image/webp"
                                    hidden
                                >

                                <button
                                    type="button"
                                    id="tombol-pilih-foto-admin"
                                    class="tombol-pilih-foto-artis"
                                >
                                    <i class="bi bi-upload"></i>
                                    Pilih Foto
                                </button>

                            </div>

                            <!-- PRATINJAU FOTO -->
                            <div
                                id="pratinjau-foto-baru"
                                class="pratinjau-foto-baru"
                                hidden
                            >
                                <p>Pratinjau Foto Profil</p>

                                <img
                                    id="gambar-hasil-crop"
                                    alt="Hasil foto profil"
                                >
                            </div>

                            <div class="garis-pemisah-artis"></div>

                            <!-- NAMA DAN USERNAME -->
                            <div class="baris-form-artis">

                                <div class="form-group-artis">

                                    <label for="nama-admin">
                                        Nama Lengkap *
                                    </label>

                                    <div class="bungkus-input-artis">
                                        <i class="bi bi-person"></i>

                                        <input
                                            type="text"
                                            id="nama-admin"
                                            name="name"
                                            maxlength="100"
                                            value="<?= amanAdmin($namaAdmin); ?>"
                                            placeholder="Masukkan nama lengkap"
                                            required
                                        >
                                    </div>

                                </div>

                                <div class="form-group-artis">

                                    <label for="username-admin">
                                        Username *
                                    </label>

                                    <div class="bungkus-input-artis">
                                        <i class="bi bi-at"></i>

                                        <input
                                            type="text"
                                            id="username-admin"
                                            name="username"
                                            minlength="3"
                                            maxlength="30"
                                            value="<?= amanAdmin($usernameAdmin); ?>"
                                            placeholder="Masukkan username"
                                            required
                                        >
                                    </div>

                                    <small>
                                        3-30 karakter. Huruf, angka, titik,
                                        garis bawah, atau tanda hubung.
                                    </small>

                                </div>

                            </div>

                            <!-- EMAIL -->
                            <div class="form-group-artis">

                                <label for="email-admin">
                                    Alamat Email *
                                </label>

                                <div class="bungkus-input-artis">
                                    <i class="bi bi-envelope"></i>

                                    <input
                                        type="email"
                                        id="email-admin"
                                        name="email"
                                        maxlength="150"
                                        value="<?= amanAdmin($emailAdmin); ?>"
                                        placeholder="nama@email.com"
                                        required
                                    >
                                </div>

                            </div>

                            <div class="aksi-simpan-profil">
                                <button
                                    type="submit"
                                    class="tombol-artis-utama"
                                >
                                    <i class="bi bi-check2-circle"></i>
                                    Simpan Perubahan Profil
                                </button>
                            </div>

                        </div>

                        <!-- KEAMANAN AKUN -->
                        <div class="form-artis-card kartu-profil-edit kartu-password-artis">

                            <div class="judul-bagian-profil">

                                <div>
                                    <span class="label-bagian-artis">
                                        <i class="bi bi-shield-lock-fill"></i>
                                        KEAMANAN AKUN
                                    </span>

                                    <h5>Ubah Password</h5>

                                    <p>
                                        Kosongkan jika tidak ingin mengganti password.
                                    </p>
                                </div>

                            </div>

                            <div class="garis-pemisah-artis"></div>

                            <div class="form-group-artis">

                                <label for="password-lama-admin">
                                    Password Lama
                                </label>

                                <div class="bungkus-input-artis">
                                    <i class="bi bi-lock"></i>

                                    <input
                                        type="password"
                                        id="password-lama-admin"
                                        name="password_lama"
                                        autocomplete="current-password"
                                        placeholder="Masukkan password lama"
                                    >
                                </div>

                            </div>

                            <div class="baris-form-artis">

                                <div class="form-group-artis">

                                    <label for="password-baru-admin">
                                        Password Baru
                                    </label>

                                    <div class="bungkus-input-artis">
                                        <i class="bi bi-lock-fill"></i>

                                        <input
                                            type="password"
                                            id="password-baru-admin"
                                            name="password_baru"
                                            minlength="8"
                                            autocomplete="new-password"
                                            placeholder="Minimal 8 karakter"
                                        >
                                    </div>

                                </div>

                                <div class="form-group-artis">

                                    <label for="konfirmasi-password-admin">
                                        Konfirmasi Password
                                    </label>

                                    <div class="bungkus-input-artis">
                                        <i class="bi bi-shield-check"></i>

                                        <input
                                            type="password"
                                            id="konfirmasi-password-admin"
                                            name="konfirmasi_password"
                                            minlength="8"
                                            autocomplete="new-password"
                                            placeholder="Ulangi password baru"
                                        >
                                    </div>

                                </div>

                            </div>

                            <div class="catatan-password-artis">
                                <i class="bi bi-info-circle"></i>
                                Password baru harus terdiri dari minimal 8 karakter.
                            </div>

                        </div>

                    </div>

                </div>

                <!-- MODAL CROP FOTO ADMIN -->
                <div
                    class="modal-crop-admin"
                    id="modal-crop-admin"
                    hidden
                >

                    <div class="isi-modal-crop-admin">

                        <div class="kepala-modal-crop-admin">

                            <div>
                                <span>FOTO PROFIL</span>
                                <h3>Atur Foto Profil</h3>
                                <p>
                                    Sesuaikan posisi foto sebelum disimpan.
                                </p>
                            </div>

                            <button
                                type="button"
                                id="tutup-crop-admin"
                                class="tombol-tutup-crop-admin"
                                aria-label="Tutup"
                            >
                                <i class="bi bi-x-lg"></i>
                            </button>

                        </div>

                        <div class="area-crop-admin">
                            <img
                                src=""
                                alt="Foto yang akan dipotong"
                                id="gambar-crop-admin"
                            >
                        </div>

                        <div class="kontrol-crop-admin">

                            <button
                                type="button"
                                id="zoom-kurang-admin"
                                title="Perkecil"
                            >
                                <i class="bi bi-zoom-out"></i>
                            </button>

                            <button
                                type="button"
                                id="zoom-tambah-admin"
                                title="Perbesar"
                            >
                                <i class="bi bi-zoom-in"></i>
                            </button>

                            <button
                                type="button"
                                id="putar-crop-admin"
                                title="Putar foto"
                            >
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>

                            <button
                                type="button"
                                id="ulang-crop-admin"
                                title="Atur ulang"
                            >
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>

                        </div>

                        <div class="aksi-modal-crop-admin">

                            <button
                                type="button"
                                id="batal-crop-admin"
                                class="tombol-batal-crop-admin"
                            >
                                Batal
                            </button>

                            <button
                                type="button"
                                id="terapkan-crop-admin"
                                class="tombol-terapkan-crop-admin"
                            >
                                <i class="bi bi-check-circle"></i>
                                Terapkan Foto
                            </button>

                        </div>

                    </div>

                </div>

            </form>

            <footer class="dashboard-footer">
                <span>
                    © <?= date('Y'); ?> SONORA Music Website.
                </span>

                <span>
                    Ruang kreasi musikmu.
                </span>
            </footer>

        </section>

    </main>

</div>

<!-- LIBRARY CROPPERJS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php if ($pesanBerhasil !== ''): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'success',
            title: 'Profil Diperbarui!',
            text: <?= json_encode($pesanBerhasil); ?>,
            background: '#111c30',
            color: '#f4f7ff',
            confirmButtonColor: '#477cff',
            confirmButtonText: 'Oke'
        });
    }
});
</script>
<?php endif; ?>
