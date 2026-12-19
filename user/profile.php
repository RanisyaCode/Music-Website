
<?php
session_start();

date_default_timezone_set('Asia/Jakarta');

// =====================================
// CEK AKSES
// =====================================
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'user'
) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

// =====================================
// PENGATURAN HALAMAN
// =====================================
$jenisHalaman = 'user';
$judulHalaman = 'Profil Saya';
$halamanAktif = 'profil';

// =====================================
// FUNGSI AMAN
// =====================================
function aman($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// =====================================
// DATA USER
// =====================================
$userId = (int) $_SESSION['user_id'];

// =====================================
// PASTIKAN KOLOM AVATAR & BIO TERSEDIA
// =====================================
$kolomAvatar = $conn->query("
    SHOW COLUMNS FROM users LIKE 'avatar'
")->fetch();

if (!$kolomAvatar) {
    $conn->exec("
        ALTER TABLE users
        ADD COLUMN avatar VARCHAR(255) NULL AFTER role
    ");
}

$kolomBio = $conn->query("
    SHOW COLUMNS FROM users LIKE 'bio'
")->fetch();

if (!$kolomBio) {
    $conn->exec("
        ALTER TABLE users
        ADD COLUMN bio TEXT NULL AFTER avatar
    ");
}

// =====================================
// AMBIL DATA LENGKAP USER
// =====================================
$stmtUser = $conn->prepare("
    SELECT
        id,
        name,
        username,
        email,
        password,
        avatar,
        bio,
        created_at
    FROM users
    WHERE id = ?
");

$stmtUser->execute([$userId]);
$dataUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$dataUser) {
    header("Location: ../auth/logout.php");
    exit;
}

// =====================================
// PESAN
// =====================================
$pesanSukses = '';
$pesanError = '';

// =====================================
// PROSES UPDATE PROFIL / FOTO / PASSWORD
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    // =====================================
    // 1. UPDATE INFORMASI PROFIL & FOTO
    // =====================================
    if ($aksi === 'update_profil') {

        $namaBaru = trim($_POST['name'] ?? '');
        $usernameBaru = trim($_POST['username'] ?? '');
        $emailBaru = trim($_POST['email'] ?? '');
        $bioBaru = trim($_POST['bio'] ?? '');

        $namaAvatarBaru = $dataUser['avatar'];

        if (
            $namaBaru === '' ||
            $usernameBaru === '' ||
            $emailBaru === ''
        ) {

            $pesanError = 'Nama, username, dan email wajib diisi.';

        } elseif (!filter_var($emailBaru, FILTER_VALIDATE_EMAIL)) {

            $pesanError = 'Format alamat email tidak valid.';

        } else {

            // Cek duplikasi username atau email milik user lain
            $cekDuplikat = $conn->prepare("
                SELECT id
                FROM users
                WHERE (
                    username = :username
                    OR email = :email
                )
                AND id != :id
            ");

            $cekDuplikat->execute([
                ':username' => $usernameBaru,
                ':email' => $emailBaru,
                ':id' => $userId
            ]);

            if ($cekDuplikat->fetch()) {
                $pesanError = 'Username atau email sudah digunakan oleh akun lain.';
            }
        }

        // =====================================
        // PROSES UPLOAD FOTO PROFIL
        // =====================================
        if (
            $pesanError === '' &&
            isset($_FILES['avatar']) &&
            $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES['avatar'];

            if ($file['error'] !== UPLOAD_ERR_OK) {

                $pesanError = 'Terjadi kesalahan saat mengunggah foto profil.';

            } elseif ($file['size'] > 2 * 1024 * 1024) {

                $pesanError = 'Ukuran foto profil maksimal 2 MB.';

            } else {

                $mime = mime_content_type($file['tmp_name']);

                $formatValid = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($formatValid[$mime])) {

                    $pesanError = 'Format foto harus JPG, PNG, atau WEBP.';

                } else {

                    $folderUpload = "../assets/images/";

                    if (!is_dir($folderUpload)) {
                        mkdir($folderUpload, 0755, true);
                    }

                    $namaFileUnik = 'user_' . $userId . '_' .
                        bin2hex(random_bytes(8)) . '.' .
                        $formatValid[$mime];

                    if (
                        move_uploaded_file(
                            $file['tmp_name'],
                            $folderUpload . $namaFileUnik
                        )
                    ) {

                        // Hapus foto lama jika ada
                        if (
                            !empty($dataUser['avatar']) &&
                            file_exists(
                                $folderUpload . basename($dataUser['avatar'])
                            )
                        ) {
                            @unlink(
                                $folderUpload . basename($dataUser['avatar'])
                            );
                        }

                        $namaAvatarBaru = $namaFileUnik;

                    } else {

                        $pesanError = 'Gagal menyimpan file foto profil ke server.';

                    }
                }
            }
        }

        // =====================================
        // SIMPAN KE DATABASE
        // =====================================
        if ($pesanError === '') {

            $update = $conn->prepare("
                UPDATE users
                SET
                    name = :name,
                    username = :username,
                    email = :email,
                    bio = :bio,
                    avatar = :avatar
                WHERE id = :id
            ");

            $update->execute([
                ':name' => $namaBaru,
                ':username' => $usernameBaru,
                ':email' => $emailBaru,
                ':bio' => $bioBaru !== '' ? $bioBaru : null,
                ':avatar' => $namaAvatarBaru,
                ':id' => $userId
            ]);

            $_SESSION['name'] = $namaBaru;
            $_SESSION['username'] = $usernameBaru;
            $_SESSION['avatar'] = $namaAvatarBaru;

            header("Location: profile.php?status=profil_ok");
            exit;
        }
    }

    // =====================================
    // 2. HAPUS FOTO PROFIL
    // =====================================
    if ($aksi === 'hapus_foto') {

        if (!empty($dataUser['avatar'])) {

            $pathFoto = "../assets/images/" .
                basename($dataUser['avatar']);

            if (file_exists($pathFoto)) {
                @unlink($pathFoto);
            }

            $conn->prepare("
                UPDATE users
                SET avatar = NULL
                WHERE id = ?
            ")->execute([$userId]);

            $_SESSION['avatar'] = null;
        }

        header("Location: profile.php?status=foto_dihapus");
        exit;
    }

    // =====================================
    // 3. UBAH PASSWORD
    // =====================================
    if ($aksi === 'ubah_password') {

        $passwordLama = $_POST['password_lama'] ?? '';
        $passwordBaru = $_POST['password_baru'] ?? '';
        $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

        if (
            $passwordLama === '' ||
            $passwordBaru === '' ||
            $konfirmasiPassword === ''
        ) {

            $pesanError = 'Semua kolom password wajib diisi.';

        } elseif (
            !password_verify($passwordLama, $dataUser['password'])
        ) {

            $pesanError = 'Password saat ini tidak sesuai.';

        } elseif (strlen($passwordBaru) < 6) {

            $pesanError = 'Password baru minimal terdiri dari 6 karakter.';

        } elseif ($passwordBaru !== $konfirmasiPassword) {

            $pesanError = 'Konfirmasi password baru tidak cocok.';

        } else {

            $hashBaru = password_hash(
                $passwordBaru,
                PASSWORD_DEFAULT
            );

            $conn->prepare("
                UPDATE users
                SET password = ?
                WHERE id = ?
            ")->execute([
                $hashBaru,
                $userId
            ]);

            header("Location: profile.php?status=password_ok");
            exit;
        }
    }
}

// =====================================
// HITUNG STATISTIK AKTIVITAS USER
// =====================================
$totalPlaylistUser = 0;

$cekTabelPl = $conn->query("
    SHOW TABLES LIKE 'playlists'
")->fetch();

if ($cekTabelPl) {

    $stmtCountPl = $conn->prepare("
        SELECT COUNT(*)
        FROM playlists
        WHERE user_id = ?
    ");

    $stmtCountPl->execute([$userId]);

    $totalPlaylistUser = (int) $stmtCountPl->fetchColumn();
}

// =====================================
// TOTAL FAVORIT
// =====================================
$totalFavoritUser = 0;

$cekTabelFav = $conn->query("
    SHOW TABLES LIKE 'favorites'
")->fetch();

if ($cekTabelFav) {

    $stmtCountFav = $conn->prepare("
        SELECT COUNT(*)
        FROM favorites
        WHERE user_id = ?
    ");

    $stmtCountFav->execute([$userId]);

    $totalFavoritUser = (int) $stmtCountFav->fetchColumn();
}

// =====================================
// STATUS
// =====================================
$status = $_GET['status'] ?? '';

// =====================================
// FOTO PROFIL
// =====================================
$fotoProfilUrl = !empty($dataUser['avatar'])
    ? '../assets/images/' . aman(basename($dataUser['avatar']))
    : '';

// =====================================
// HEADER
// =====================================
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bungkus-dashboard">

    <!-- SIDEBAR -->
    <?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>

    <!-- KONTEN UTAMA -->
    <main class="konten-utama konten-dengan-player">

        <!-- NAVBAR -->
        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <!-- ISI HALAMAN PROFIL -->
        <div class="isi-dashboard">

            <?php if ($pesanError !== ''): ?>

                <div class="alert-profil-error">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= aman($pesanError) ?></span>
                </div>

            <?php endif; ?>

            <div class="grid-halaman-profil">

                <!-- =====================================
                     KOLOM KIRI: KARTU IDENTITAS & STATISTIK
                ====================================== -->
                <div class="kolom-kiri-profil">

                    <div class="kartu-profil-utama">

                        <div class="sampul-banner-profil"></div>

                        <div class="isi-kartu-profil">

                            <div class="wadah-avatar-besar">

                                <?php if ($fotoProfilUrl !== ''): ?>

                                    <img
                                        src="<?= $fotoProfilUrl ?>"
                                        alt="Avatar"
                                        id="previewAvatarUtama"
                                    >

                                <?php else: ?>

                                    <div
                                        class="avatar-default-besar"
                                        id="placeholderAvatarUtama"
                                    >
                                        <i class="bi bi-person-fill"></i>
                                    </div>

                                    <img
                                        src=""
                                        alt="Preview"
                                        id="previewAvatarUtama"
                                        class="d-none"
                                    >

                                <?php endif; ?>

                                <label
                                    for="inputFotoProfil"
                                    class="tombol-kamera-avatar"
                                    title="Ganti foto profil"
                                >
                                    <i class="bi bi-camera-fill"></i>
                                </label>

                            </div>

                            <h3><?= aman($dataUser['name']) ?></h3>

                            <span class="username-badge">
                                @<?= aman($dataUser['username']) ?>
                            </span>

                            <p class="bio-user-tampil">

                                <?= !empty($dataUser['bio'])
                                    ? nl2br(aman($dataUser['bio']))
                                    : 'Belum ada deskripsi profil. Ceritakan selera musikmu di formulir sebelah!' ?>

                            </p>

                            <?php if ($fotoProfilUrl !== ''): ?>

                                <form
                                    action="profile.php"
                                    method="POST"
                                    id="formHapusFoto"
                                >

                                    <input
                                        type="hidden"
                                        name="aksi"
                                        value="hapus_foto"
                                    >

                                    <button
                                        type="submit"
                                        class="tombol-hapus-foto-profil"
                                    >
                                        <i class="bi bi-trash3"></i>
                                        Hapus Foto Profil
                                    </button>

                                </form>

                            <?php endif; ?>

                            <div class="garis-pemisah-profil"></div>

                            <div class="statistik-akun-grid">

                                <div class="item-stat-profil">
                                    <strong><?= $totalPlaylistUser ?></strong>
                                    <span>Playlist</span>
                                </div>

                                <div class="item-stat-profil">
                                    <strong><?= $totalFavoritUser ?></strong>
                                    <span>Favorit</span>
                                </div>

                                <div class="item-stat-profil">

                                    <strong>
                                        <?= !empty($dataUser['created_at'])
                                            ? date('M Y', strtotime($dataUser['created_at']))
                                            : date('M Y') ?>
                                    </strong>

                                    <span>Bergabung</span>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- =====================================
                     KOLOM KANAN: FORM EDIT PROFIL & KEAMANAN
                ====================================== -->
                <div class="kolom-kanan-profil">

                    <!-- FORM 1: BIODATA & FOTO PROFIL -->
                    <div class="kartu-form-profil">

                        <div class="header-kartu-form">

                            <div>
                                <span>
                                    <i class="bi bi-person-badge-fill"></i>
                                    INFORMASI PRIBADI
                                </span>

                                <h4>Edit Profil & Deskripsi</h4>
                            </div>

                        </div>

                        <form
                            action="profile.php"
                            method="POST"
                            enctype="multipart/form-data"
                            class="form-profil-sonora"
                        >

                            <input
                                type="hidden"
                                name="aksi"
                                value="update_profil"
                            >

                            <!-- INPUT UPLOAD FOTO -->
                            <div class="grup-upload-foto">

                                <div class="info-upload-foto">

                                    <strong>Foto Profil</strong>

                                    <span>
                                        Format JPG, PNG, atau WEBP.
                                        Ukuran maksimal 2 MB.
                                    </span>

                                    <small
                                        id="namaFileTerpilih"
                                        class="teks-file-terpilih"
                                    ></small>

                                </div>

                                <div class="aksi-upload-foto">

                                    <input
                                        type="file"
                                        name="avatar"
                                        id="inputFotoProfil"
                                        accept="image/jpeg,image/png,image/webp"
                                        hidden
                                    >

                                    <label
                                        for="inputFotoProfil"
                                        class="tombol-pilih-foto"
                                    >
                                        <i class="bi bi-upload"></i>
                                        Pilih Foto
                                    </label>

                                </div>

                            </div>

                            <div class="baris-dua-kolom">

                                <div class="grup-field-profil">

                                    <label for="inputNama">
                                        Nama Lengkap *
                                    </label>

                                    <div class="input-dengan-ikon">

                                        <i class="bi bi-person"></i>

                                        <input
                                            type="text"
                                            id="inputNama"
                                            name="name"
                                            value="<?= aman($dataUser['name']) ?>"
                                            required
                                            maxlength="100"
                                        >

                                    </div>

                                </div>

                                <div class="grup-field-profil">

                                    <label for="inputUsername">
                                        Username *
                                    </label>

                                    <div class="input-dengan-ikon">

                                        <i class="bi bi-at"></i>

                                        <input
                                            type="text"
                                            id="inputUsername"
                                            name="username"
                                            value="<?= aman($dataUser['username']) ?>"
                                            required
                                            maxlength="60"
                                        >

                                    </div>

                                </div>

                            </div>

                            <div class="grup-field-profil">

                                <label for="inputEmail">
                                    Alamat Email *
                                </label>

                                <div class="input-dengan-ikon">

                                    <i class="bi bi-envelope"></i>

                                    <input
                                        type="email"
                                        id="inputEmail"
                                        name="email"
                                        value="<?= aman($dataUser['email']) ?>"
                                        required
                                        maxlength="120"
                                    >

                                </div>

                            </div>

                            <div class="grup-field-profil">

                                <div class="d-flex justify-content-between align-items-center">

                                    <label for="inputBio">
                                        Deskripsi / Bio Singkat
                                    </label>

                                    <small
                                        class="penghitung-karakter"
                                        id="hitungBio"
                                    >
                                        0 / 250
                                    </small>

                                </div>

                                <textarea
                                    id="inputBio"
                                    name="bio"
                                    rows="3"
                                    maxlength="250"
                                    placeholder="Tulis deskripsi singkat tentang dirimu atau genre musik favoritmu..."
                                ><?= aman($dataUser['bio'] ?? '') ?></textarea>

                            </div>

                            <div class="footer-form-profil">

                                <button
                                    type="submit"
                                    class="tombol-simpan-profil"
                                >
                                    <i class="bi bi-check2-circle"></i>
                                    Simpan Perubahan Profil
                                </button>

                            </div>

                        </form>

                    </div>

                    <!-- FORM 2: GANTI PASSWORD -->
                    <div class="kartu-form-profil">

                        <div class="header-kartu-form">

                            <div>
                                <span>
                                    <i class="bi bi-shield-lock-fill"></i>
                                    KEAMANAN AKUN
                                </span>

                                <h4>Ubah Password</h4>
                            </div>

                        </div>

                        <form
                            action="profile.php"
                            method="POST"
                            class="form-profil-sonora"
                        >

                            <input
                                type="hidden"
                                name="aksi"
                                value="ubah_password"
                            >

                            <div class="grup-field-profil">

                                <label for="passLama">
                                    Password Saat Ini *
                                </label>

                                <div class="input-dengan-ikon">

                                    <i class="bi bi-key"></i>

                                    <input
                                        type="password"
                                        id="passLama"
                                        name="password_lama"
                                        placeholder="Masukkan password saat ini"
                                        required
                                    >

                                </div>

                            </div>

                            <div class="baris-dua-kolom">

                                <div class="grup-field-profil">

                                    <label for="passBaru">
                                        Password Baru *
                                    </label>

                                    <div class="input-dengan-ikon">

                                        <i class="bi bi-lock"></i>

                                        <input
                                            type="password"
                                            id="passBaru"
                                            name="password_baru"
                                            placeholder="Minimal 6 karakter"
                                            required
                                            minlength="6"
                                        >

                                    </div>

                                </div>

                                <div class="grup-field-profil">

                                    <label for="passKonfirmasi">
                                        Konfirmasi Password Baru *
                                    </label>

                                    <div class="input-dengan-ikon">

                                        <i class="bi bi-lock-fill"></i>

                                        <input
                                            type="password"
                                            id="passKonfirmasi"
                                            name="konfirmasi_password"
                                            placeholder="Ulangi password baru"
                                            required
                                            minlength="6"
                                        >

                                    </div>

                                </div>

                            </div>

                            <div class="footer-form-profil">

                                <button
                                    type="submit"
                                    class="tombol-ubah-password"
                                >
                                    <i class="bi bi-shield-check"></i>
                                    Perbarui Password
                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>

            <!-- FOOTER -->
            <footer class="footer-dashboard">
                <p>
                    © <?= date('Y') ?> SONORA. Made for music lovers.
                </p>
            </footer>

        </div>

    </main>

</div>

<!-- OVERLAY SIDEBAR MOBILE -->
<div class="lapisan-sidebar" id="lapisanSidebar"></div>

<!-- SWEETALERT -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- JAVASCRIPT PROFIL -->
<script>
(function () {

    window.initProfilePage = function () {

        const halamanProfil = document.querySelector('.grid-halaman-profil');

        if (!halamanProfil) return;

        if (halamanProfil.dataset.initialized === 'true') return;

        halamanProfil.dataset.initialized = 'true';

        // =====================================
        // NOTIFIKASI SWEETALERT
        // =====================================
        const status = <?= json_encode($status) ?>;

        const notifMap = {

            profil_ok: {
                icon: 'success',
                title: 'Profil Diperbarui!',
                text: 'Data profil dan fotomu berhasil disimpan.'
            },

            foto_dihapus: {
                icon: 'info',
                title: 'Foto Dihapus',
                text: 'Foto profil dikembalikan ke avatar default.'
            },

            password_ok: {
                icon: 'success',
                title: 'Password Diperbarui!',
                text: 'Password akunmu berhasil diubah.'
            }

        };

        if (notifMap[status] && typeof Swal !== 'undefined') {

            Swal.fire({
                icon: notifMap[status].icon,
                title: notifMap[status].title,
                text: notifMap[status].text,
                background: '#111c32',
                color: '#ffffff',
                confirmButtonColor: '#4778ff',
                timer: 2300,
                showConfirmButton: false
            });

        }

        // =====================================
        // LIVE PREVIEW FOTO PROFIL
        // =====================================
        const inputFoto = document.getElementById('inputFotoProfil');

        const previewImg = document.getElementById('previewAvatarUtama');

        const placeholderAvatar = document.getElementById(
            'placeholderAvatarUtama'
        );

        const labelNamaFile = document.getElementById('namaFileTerpilih');

        if (inputFoto) {

            inputFoto.addEventListener('change', function () {

                const file = this.files[0];

                if (!file) return;

                // Cek ukuran file
                if (file.size > 2 * 1024 * 1024) {

                    if (typeof Swal !== 'undefined') {

                        Swal.fire({
                            icon: 'warning',
                            title: 'Ukuran Terlalu Besar',
                            text: 'Maksimal ukuran foto profil adalah 2 MB.',
                            background: '#111c32',
                            color: '#ffffff',
                            confirmButtonColor: '#4778ff'
                        });

                    }

                    this.value = '';

                    if (labelNamaFile) {
                        labelNamaFile.textContent = '';
                    }

                    return;
                }

                // Cek tipe file
                const tipeValid = [
                    'image/jpeg',
                    'image/png',
                    'image/webp'
                ];

                if (!tipeValid.includes(file.type)) {

                    if (typeof Swal !== 'undefined') {

                        Swal.fire({
                            icon: 'warning',
                            title: 'Format Tidak Didukung',
                            text: 'Pilih foto dengan format JPG, PNG, atau WEBP.',
                            background: '#111c32',
                            color: '#ffffff',
                            confirmButtonColor: '#4778ff'
                        });

                    }

                    this.value = '';

                    if (labelNamaFile) {
                        labelNamaFile.textContent = '';
                    }

                    return;
                }

                if (labelNamaFile) {
                    labelNamaFile.textContent = 'File dipilih: ' + file.name;
                }

                // Preview foto sebelum upload
                const reader = new FileReader();

                reader.onload = function (e) {

                    if (previewImg) {

                        previewImg.src = e.target.result;

                        previewImg.classList.remove('d-none');

                    }

                    if (placeholderAvatar) {
                        placeholderAvatar.classList.add('d-none');
                    }

                };

                reader.readAsDataURL(file);

            });

        }

        // =====================================
        // PENGHITUNG KARAKTER BIO
        // =====================================
        const inputBio = document.getElementById('inputBio');

        const hitungBio = document.getElementById('hitungBio');

        function updateHitunganBio() {

            if (!inputBio || !hitungBio) return;

            hitungBio.textContent = inputBio.value.length + ' / 250';

        }

        if (inputBio) {

            updateHitunganBio();

            inputBio.addEventListener('input', updateHitunganBio);

        }

        // =====================================
        // KONFIRMASI HAPUS FOTO PROFIL
        // =====================================
        const formHapusFoto = document.getElementById('formHapusFoto');

        if (formHapusFoto) {

            formHapusFoto.addEventListener('submit', function (e) {

                e.preventDefault();

                if (typeof Swal === 'undefined') {
                    return;
                }

                Swal.fire({

                    title: 'Hapus foto profil?',

                    text: 'Foto profilmu akan dihapus dan kembali ke ikon default.',

                    icon: 'warning',

                    background: '#111c32',

                    color: '#ffffff',

                    showCancelButton: true,

                    confirmButtonText: 'Ya, Hapus',

                    cancelButtonText: 'Batal',

                    confirmButtonColor: '#e74c3c',

                    cancelButtonColor: '#34425f'

                }).then(res => {

                    if (res.isConfirmed) {
                        formHapusFoto.submit();
                    }

                });

            });

        }

    };

    // Inisialisasi saat halaman dibuka langsung
    window.initProfilePage();

})();
</script>

<!-- FOOTER -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
