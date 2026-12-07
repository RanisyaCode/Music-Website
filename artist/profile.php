<?php
require_once "auth-artis.php";

$menuAktif = 'profil';
$error = '';
$berhasil = '';

function amanProfil($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Ambil data akun dan profil artis.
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

$stmt->execute([$_SESSION['user_id'], $idArtis]);
$profilArtis = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profilArtis) {
    header("Location: dashboard.php");
    exit;
}

// Token keamanan.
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

        // Cek username dan email.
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

        // Validasi password.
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

        // Foto lama menjadi nilai default.
        $namaFoto = $profilArtis['image'];

        // Proses foto baru.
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

        // Simpan perubahan.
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

        // Perbarui session.
        $_SESSION['name'] = $namaAkun;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;

        // Hapus foto lama setelah berhasil.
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

// Ambil ulang data terbaru.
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

$stmt->execute([$_SESSION['user_id'], $idArtis]);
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">
    <link rel="stylesheet" href="../assets/css/profil-artis.css">
</head>

<body>

<div class="admin-wrapper">

    <?php include "../includes/sidebar_artist.php"; ?>

    <main class="main-content">

        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle" type="button">
                    <i class="bi bi-list"></i>
                </button>

                <div>
                    <div class="breadcrumb-text">Pengaturan Akun</div>
                    <h4>Profil Saya</h4>
                </div>
            </div>

            <div class="topbar-right">
                <div class="identitas-topbar-artis">
                    <div class="avatar-topbar-artis">
                        <i class="bi bi-person-fill"></i>
                    </div>

                    <div>
                        <strong><?= amanProfil($username) ?></strong>
                        <small>Artis SONORA</small>
                    </div>
                </div>
            </div>
        </header>

        <section class="dashboard-content isi-profil-artis">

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

                <div class="susunan-profil-artis">

                    <!-- IDENTITAS ARTIS -->
                    <aside class="kolom-identitas-artis">
                        <div class="kartu-identitas-artis">

                            <div class="latar-identitas-artis"></div>

                            <div class="isi-identitas-artis">

                                <div class="bungkus-avatar-artis">

                                    <?php if ($fotoProfil !== ''): ?>
                                        <img
                                            src="<?= amanProfil($fotoProfil) ?>"
                                            class="foto-profil-artis"
                                            alt="Foto profil artis"
                                        >
                                    <?php else: ?>
                                        <div class="foto-profil-artis foto-profil-kosong">
                                            <i class="bi bi-person-fill"></i>
                                        </div>
                                    <?php endif; ?>

                                    <span class="ikon-kamera-artis">
                                        <i class="bi bi-camera-fill"></i>
                                    </span>

                                </div>

                                <h3 class="nama-identitas-artis">
                                    <?= amanProfil($namaPanggung) ?>
                                </h3>

                                <span class="username-identitas-artis">
                                    @<?= amanProfil($username) ?>
                                </span>

                                <p class="bio-identitas-artis">
                                    <?= $bioArtis !== ''
                                        ? nl2br(amanProfil($bioArtis))
                                        : 'Belum ada deskripsi profil. Ceritakan tentang dirimu di formulir sebelah!' ?>
                                </p>

                                <div class="pemisah-identitas-artis"></div>

                                <div class="ringkasan-identitas-artis">

                                    <div class="item-identitas-artis">
                                        <i class="bi bi-music-note-beamed"></i>
                                        <strong>Artis</strong>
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
                                        <small>Jenis Profil</small>
                                    </div>

                                </div>

                            </div>
                        </div>
                    </aside>

                    <!-- FORM PROFIL -->
                    <div class="kolom-form-profil-artis">

                        <div class="form-artis-card kartu-profil-edit">

                            <div class="judul-bagian-profil">
                                <div>
                                    <span class="label-bagian-artis">
                                        <i class="bi bi-person-lines-fill"></i>
                                        INFORMASI PRIBADI
                                    </span>

                                    <h5>Edit Profil & Identitas Artis</h5>
                                </div>
                            </div>

                            <div class="garis-pemisah-artis"></div>

                            <!-- PILIH FOTO -->
                            <div class="pilihan-foto-artis">
                                <div>
                                    <strong>Foto Profil</strong>
                                    <small>Format JPG, PNG, atau WEBP. Ukuran maksimal 2 MB.</small>
                                </div>

                                <input
                                    type="file"
                                    id="pilih-foto-artis"
                                    name="image"
                                    accept=".jpg,.jpeg,.png,.webp"
                                    hidden
                                >

                                <button
                                    type="button"
                                    id="tombol-pilih-foto"
                                    class="tombol-pilih-foto-artis"
                                >
                                    <i class="bi bi-upload"></i>
                                    Pilih Foto
                                </button>
                            </div>

                            <!-- PRATINJAU FOTO HASIL CROP -->
                            <div id="pratinjau-foto-baru" class="pratinjau-foto-baru" hidden>
                                <p>Pratinjau Foto Profil</p>
                                <img id="gambar-hasil-crop" alt="Hasil foto profil">
                            </div>

                            <!-- NAMA DAN USERNAME -->
                            <div class="baris-form-artis">

                                <div class="form-group-artis">
                                    <label for="name">Nama Lengkap *</label>

                                    <div class="bungkus-input-artis">
                                        <i class="bi bi-person"></i>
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
                                </div>

                                <div class="form-group-artis">
                                    <label for="username">Username *</label>

                                    <div class="bungkus-input-artis">
                                        <i class="bi bi-at"></i>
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
                                    </div>

                                    <small>3-30 karakter. Huruf, angka, titik, garis bawah, atau tanda hubung.</small>
                                </div>

                            </div>

                            <!-- EMAIL -->
                            <div class="form-group-artis">
                                <label for="email">Alamat Email *</label>

                                <div class="bungkus-input-artis">
                                    <i class="bi bi-envelope"></i>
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

                            <!-- NAMA PANGGUNG -->
                            <div class="form-group-artis">
                                <label for="artist_name">Nama Panggung *</label>

                                <div class="bungkus-input-artis">
                                    <i class="bi bi-music-note-beamed"></i>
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
                            </div>

                            <!-- BIO -->
                            <div class="form-group-artis">
                                <div class="label-bio-artis">
                                    <label for="bio">Deskripsi / Bio Singkat</label>
                                    <small id="jumlah-karakter-bio">0 / 250</small>
                                </div>

                                <textarea
                                    id="bio"
                                    name="bio"
                                    rows="4"
                                    maxlength="250"
                                    placeholder="Ceritakan sedikit tentang dirimu atau genre musik favoritmu..."
                                ><?= amanProfil($bioArtis) ?></textarea>
                            </div>

                            <div class="aksi-simpan-profil">
                                <button type="submit" class="tombol-artis-utama">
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
                                    <p>Kosongkan jika tidak ingin mengganti password.</p>
                                </div>
                            </div>

                            <div class="garis-pemisah-artis"></div>

                            <div class="form-group-artis">
                                <label for="password_lama">Password Lama</label>

                                <div class="bungkus-input-artis">
                                    <i class="bi bi-lock"></i>
                                    <input
                                        type="password"
                                        id="password_lama"
                                        name="password_lama"
                                        autocomplete="current-password"
                                        placeholder="Masukkan password lama"
                                    >
                                </div>
                            </div>

                            <div class="baris-form-artis">

                                <div class="form-group-artis">
                                    <label for="password_baru">Password Baru</label>

                                    <div class="bungkus-input-artis">
                                        <i class="bi bi-lock-fill"></i>
                                        <input
                                            type="password"
                                            id="password_baru"
                                            name="password_baru"
                                            minlength="8"
                                            autocomplete="new-password"
                                            placeholder="Minimal 8 karakter"
                                        >
                                    </div>
                                </div>

                                <div class="form-group-artis">
                                    <label for="konfirmasi_password">Konfirmasi Password</label>

                                    <div class="bungkus-input-artis">
                                        <i class="bi bi-shield-check"></i>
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

                            </div>

                            <div class="catatan-password-artis">
                                <i class="bi bi-info-circle"></i>
                                Password baru harus terdiri dari minimal 8 karakter.
                            </div>

                        </div>

                    </div>
                </div>

                <!-- MODAL CROP FOTO -->
                <div id="modal-crop-artis" class="modal-crop-artis" hidden>

                    <div id="latar-modal-crop" class="latar-modal-crop"></div>

                    <div class="isi-modal-crop-artis">

                        <div class="header-modal-crop">
                            <div>
                                <span>FOTO PROFIL</span>
                                <h5>Atur Foto Profil</h5>
                            </div>

                            <button type="button" id="tutup-modal-crop" aria-label="Tutup">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        <div class="area-gambar-crop">
                            <img
                                id="gambar-crop-artis"
                                alt="Foto yang akan dipotong"
                            >
                        </div>

                        <p class="petunjuk-modal-crop">
                            Geser foto untuk mengatur posisi. Gunakan tombol di bawah untuk memperbesar atau memutar foto.
                        </p>

                        <div class="kontrol-crop-artis">

                            <button type="button" id="putar-crop-artis">
                                <i class="bi bi-arrow-clockwise"></i>
                                Putar
                            </button>

                            <button type="button" id="ulang-crop-artis">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                Atur Ulang
                            </button>

                            <button type="button" id="zoom-kurang" aria-label="Perkecil">
                                <i class="bi bi-zoom-out"></i>
                            </button>

                            <button type="button" id="zoom-tambah" aria-label="Perbesar">
                                <i class="bi bi-zoom-in"></i>
                            </button>

                        </div>

                        <div class="footer-modal-crop">
                            <button type="button" id="batal-crop-artis">
                                Batal
                            </button>

                            <button type="button" id="terapkan-crop-artis">
                                <i class="bi bi-check-circle"></i>
                                Terapkan Foto
                            </button>
                        </div>

                    </div>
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const bio = document.getElementById('bio');
    const jumlah = document.getElementById('jumlah-karakter-bio');

    if (bio && jumlah) {
        function perbaruiJumlahBio() {
            jumlah.textContent = bio.value.length + ' / 250';
        }

        perbaruiJumlahBio();
        bio.addEventListener('input', perbaruiJumlahBio);
    }
});
</script>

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