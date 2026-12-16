
<?php
/*
|--------------------------------------------------------------------------
| SESSION DAN ALAMAT SONORA
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('SONORA_URL')) {
    $folderProject = realpath(__DIR__ . '/../');
    $folderServer = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $alamatDasar = '';

    if ($folderProject && $folderServer) {
        $folderProject = str_replace('\\', '/', $folderProject);
        $folderServer = rtrim(str_replace('\\', '/', $folderServer), '/');

        if ($folderProject !== $folderServer &&
            strpos($folderProject, $folderServer . '/') === 0) {
            $alamatDasar = substr($folderProject, strlen($folderServer));
        }
    }

    define('SONORA_URL', rtrim($alamatDasar, '/'));
}

require_once __DIR__ . '/auth-artis.php';

function amanProfil($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function formatAngkaArtis($angka)
{
    return number_format((int) $angka, 0, ',', '.');
}

$error = '';
$berhasil = '';

$menuAktif = 'profil';
$jenisHalaman = 'artist';
$judulHalaman = 'Profil Saya';
$fileCssTambahan = 'assets/css/profil-artis.css';

$idPengguna = (int) $_SESSION['user_id'];
$idArtis = (int) $idArtis;

/*
|--------------------------------------------------------------------------
| AMBIL PROFIL ARTIS
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        u.id AS user_id,
        u.name,
        u.username,
        u.email,
        u.password,
        a.id AS artist_id,
        a.artist_name,
        a.bio,
        a.image
    FROM users u
    INNER JOIN artists a ON a.user_id = u.id
    WHERE u.id = ? AND a.id = ?
    LIMIT 1
");

$stmt->execute([$idPengguna, $idArtis]);
$profilArtis = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profilArtis) {
    header("Location: dashboard.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| STATISTIK ARTIS
|--------------------------------------------------------------------------
*/

// Total followers
$stmtFollowers = $conn->prepare("
    SELECT COUNT(*)
    FROM artist_follows
    WHERE artist_id = ?
");
$stmtFollowers->execute([$idArtis]);
$totalFollowers = (int) $stmtFollowers->fetchColumn();

// Jumlah lagu dan total pendengar
$stmtLagu = $conn->prepare("
    SELECT
        COUNT(*) AS total_lagu,
        COALESCE(SUM(play_count), 0) AS total_pendengar
    FROM songs
    WHERE artist_id = ?
");
$stmtLagu->execute([$idArtis]);
$statistikLagu = $stmtLagu->fetch(PDO::FETCH_ASSOC);

$totalLagu = (int) ($statistikLagu['total_lagu'] ?? 0);
$totalPendengar = (int) ($statistikLagu['total_pendengar'] ?? 0);

// Jumlah album
$stmtAlbum = $conn->prepare("
    SELECT COUNT(*)
    FROM albums
    WHERE artist_id = ?
");
$stmtAlbum->execute([$idArtis]);
$totalAlbum = (int) $stmtAlbum->fetchColumn();

// Rating dan jumlah ulasan lagu milik artis
$stmtRating = $conn->prepare("
    SELECT
        COUNT(r.id) AS total_ulasan,
        COALESCE(AVG(r.rating), 0) AS rata_rating
    FROM reviews r
    INNER JOIN songs s ON s.id = r.target_id
    WHERE r.target_type = 'song'
      AND s.artist_id = ?
");
$stmtRating->execute([$idArtis]);
$statistikRating = $stmtRating->fetch(PDO::FETCH_ASSOC);

$totalUlasan = (int) ($statistikRating['total_ulasan'] ?? 0);
$rataRating = (float) ($statistikRating['rata_rating'] ?? 0);

// Ulasan terbaru
$stmtUlasan = $conn->prepare("
    SELECT
        r.id,
        r.rating,
        r.comment,
        r.created_at,
        u.name AS nama_pengguna,
        s.title AS judul_lagu
    FROM reviews r
    INNER JOIN songs s ON s.id = r.target_id
    INNER JOIN users u ON u.id = r.user_id
    WHERE r.target_type = 'song'
      AND s.artist_id = ?
    ORDER BY r.created_at DESC
    LIMIT 5
");
$stmtUlasan->execute([$idArtis]);
$daftarUlasan = $stmtUlasan->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| TOKEN KEAMANAN
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['token_profil_artis'])) {
    $_SESSION['token_profil_artis'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| NILAI FORMULIR
|--------------------------------------------------------------------------
*/

$namaAkun = $profilArtis['name'];
$username = $profilArtis['username'];
$email = $profilArtis['email'];
$namaPanggung = $profilArtis['artist_name'];
$bioArtis = $profilArtis['bio'] ?? '';

/*
|--------------------------------------------------------------------------
| PROSES FORMULIR
|--------------------------------------------------------------------------
*/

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
    $fotoLama = $profilArtis['image'];

    try {
        if (
            empty($_SESSION['token_profil_artis']) ||
            !hash_equals($_SESSION['token_profil_artis'], $token)
        ) {
            throw new Exception('Permintaan tidak valid. Silakan muat ulang halaman.');
        }

        if ($namaAkun === '' || $username === '' ||
            $email === '' || $namaPanggung === '') {
            throw new Exception('Nama akun, username, email, dan nama panggung wajib diisi.');
        }

        if (mb_strlen($namaAkun) > 100) {
            throw new Exception('Nama akun maksimal 100 karakter.');
        }

        if (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
            throw new Exception('Username harus 3-30 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid.');
        }

        if (mb_strlen($namaPanggung) > 100) {
            throw new Exception('Nama panggung maksimal 100 karakter.');
        }

        if (mb_strlen($bioArtis) > 250) {
            throw new Exception('Bio maksimal 250 karakter.');
        }

        // Cek username dan email
        $cekAkun = $conn->prepare("
            SELECT id
            FROM users
            WHERE (username = ? OR email = ?)
              AND id != ?
            LIMIT 1
        ");
        $cekAkun->execute([$username, $email, $idPengguna]);

        if ($cekAkun->fetch()) {
            throw new Exception('Username atau email sudah digunakan akun lain.');
        }

        // Password
        $passwordHashBaru = null;

        $inginUbahPassword =
            $passwordLama !== '' ||
            $passwordBaru !== '' ||
            $konfirmasiPassword !== '';

        if ($inginUbahPassword) {
            if ($passwordLama === '' ||
                $passwordBaru === '' ||
                $konfirmasiPassword === '') {
                throw new Exception('Lengkapi semua kolom password untuk mengganti password.');
            }

            if (!password_verify($passwordLama, $profilArtis['password'])) {
                throw new Exception('Password lama tidak sesuai.');
            }

            if (strlen($passwordBaru) < 8) {
                throw new Exception('Password baru minimal 8 karakter.');
            }

            if ($passwordBaru !== $konfirmasiPassword) {
                throw new Exception('Konfirmasi password baru tidak cocok.');
            }

            $passwordHashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);
        }

        // Upload foto
        $namaFoto = $profilArtis['image'];

        if (isset($_FILES['image']) &&
            $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {

            $foto = $_FILES['image'];

            if ($foto['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Foto gagal diunggah.');
            }

            if (!is_uploaded_file($foto['tmp_name'])) {
                throw new Exception('File foto tidak valid.');
            }

            if ($foto['size'] > 2 * 1024 * 1024) {
                throw new Exception('Ukuran foto maksimal 2 MB.');
            }

            $infoFoto = new finfo(FILEINFO_MIME_TYPE);
            $mimeFoto = $infoFoto->file($foto['tmp_name']);

            $formatDiizinkan = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatDiizinkan[$mimeFoto])) {
                throw new Exception('Format foto harus JPG, PNG, atau WEBP.');
            }

            $folderFoto = __DIR__ . '/../assets/images/';

            if (!is_dir($folderFoto)) {
                throw new Exception('Folder penyimpanan foto tidak ditemukan.');
            }

            $namaFotoBaru = 'artis_' . $idArtis . '_' .
                bin2hex(random_bytes(8)) . '.' .
                $formatDiizinkan[$mimeFoto];

            $lokasiFotoBaru = $folderFoto . $namaFotoBaru;

            if (!move_uploaded_file($foto['tmp_name'], $lokasiFotoBaru)) {
                throw new Exception('Foto gagal disimpan.');
            }

            $namaFoto = $namaFotoBaru;
        }

        // Simpan database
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
                $idPengguna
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
                $idPengguna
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
            $idPengguna
        ]);

        $conn->commit();

        $_SESSION['name'] = $namaAkun;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        $_SESSION['artist_name'] = $namaPanggung;

        // Hapus foto lama setelah database berhasil diperbarui
        if ($namaFotoBaru !== null && !empty($fotoLama)) {
            $lokasiFotoLama = __DIR__ . '/../assets/images/' . basename($fotoLama);

            if (is_file($lokasiFotoLama)) {
                unlink($lokasiFotoLama);
            }
        }

        $_SESSION['token_profil_artis'] = bin2hex(random_bytes(32));

        header("Location: profile.php?status=berhasil");
        exit;

    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        if ($lokasiFotoBaru !== null && is_file($lokasiFotoBaru)) {
            unlink($lokasiFotoBaru);
        }

        $error = ($e instanceof PDOException)
            ? 'Profil gagal diperbarui. Silakan coba kembali.'
            : $e->getMessage();
    }
}

/*
|--------------------------------------------------------------------------
| AMBIL DATA TERBARU
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT
        u.name,
        u.username,
        u.email,
        u.password,
        a.artist_name,
        a.bio,
        a.image
    FROM users u
    INNER JOIN artists a ON a.user_id = u.id
    WHERE u.id = ? AND a.id = ?
    LIMIT 1
");
$stmt->execute([$idPengguna, $idArtis]);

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
    $berhasil = 'Informasi akun dan profil artis berhasil disimpan.';
}

// Foto profil
$fotoProfil = '';

if (!empty($profilArtis['image'])) {
    $namaFileFoto = basename($profilArtis['image']);
    $lokasiFoto = __DIR__ . '/../assets/images/' . $namaFileFoto;

    if (is_file($lokasiFoto)) {
        $fotoProfil = SONORA_URL . '/assets/images/' . rawurlencode($namaFileFoto);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-wrapper">

    <?php require_once __DIR__ . '/../includes/sidebar_artist.php'; ?>

    <main class="main-content">

        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <section class="dashboard-content isi-profil-artis">

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    <?= amanProfil($error); ?>
                </div>
            <?php endif; ?>

            <!-- STATISTIK ARTIS -->
            <div class="statistik-profil-artis">

                <div class="kartu-statistik-artis">
                    <div class="ikon-statistik-artis ikon-followers">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <span>Followers</span>
                        <h3><?= formatAngkaArtis($totalFollowers); ?></h3>
                        <small>Pengikut artis</small>
                    </div>
                </div>

                <div class="kartu-statistik-artis">
                    <div class="ikon-statistik-artis ikon-pendengar">
                        <i class="bi bi-headphones"></i>
                    </div>
                    <div>
                        <span>Total Pendengar</span>
                        <h3><?= formatAngkaArtis($totalPendengar); ?></h3>
                        <small>Total pemutaran lagu</small>
                    </div>
                </div>

                <div class="kartu-statistik-artis">
                    <div class="ikon-statistik-artis ikon-lagu">
                        <i class="bi bi-music-note-beamed"></i>
                    </div>
                    <div>
                        <span>Total Lagu</span>
                        <h3><?= formatAngkaArtis($totalLagu); ?></h3>
                        <small>Lagu yang diunggah</small>
                    </div>
                </div>

                <div class="kartu-statistik-artis">
                    <div class="ikon-statistik-artis ikon-album">
                        <i class="bi bi-vinyl-fill"></i>
                    </div>
                    <div>
                        <span>Total Album</span>
                        <h3><?= formatAngkaArtis($totalAlbum); ?></h3>
                        <small>Album yang dimiliki</small>
                    </div>
                </div>

            </div>

            <!-- RATING DAN ULASAN -->
            <div class="ringkasan-ulasan-artis">

                <div class="kartu-rating-artis">
                    <div class="ikon-rating-artis">
                        <i class="bi bi-star-fill"></i>
                    </div>

                    <div>
                        <span>Rata-rata Rating</span>
                        <h2><?= number_format($rataRating, 1); ?><small>/ 5</small></h2>

                        <div class="bintang-rating-artis">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star-fill <?= $i <= round($rataRating) ? 'aktif' : ''; ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>

                <div class="kartu-jumlah-ulasan-artis">
                    <div class="ikon-ulasan-artis">
                        <i class="bi bi-chat-left-text-fill"></i>
                    </div>

                    <div>
                        <span>Total Ulasan</span>
                        <h2><?= formatAngkaArtis($totalUlasan); ?></h2>
                        <small>Ulasan untuk lagu-lagumu</small>
                    </div>
                </div>

            </div>

            <!-- ULASAN TERBARU -->
            <div class="bagian-ulasan-artis">

                <div class="judul-ulasan-artis">
                    <div>
                        <span class="label-bagian-artis">
                            <i class="bi bi-chat-square-heart-fill"></i>
                            ULASAN PENDENGAR
                        </span>
                        <h5>Ulasan Terbaru</h5>
                        <p>Lihat tanggapan pendengar terhadap karya musikmu.</p>
                    </div>

                    <span class="jumlah-ulasan-artis">
                        <?= formatAngkaArtis($totalUlasan); ?> ulasan
                    </span>
                </div>

                <?php if (!empty($daftarUlasan)): ?>

                    <div class="daftar-ulasan-artis">

                        <?php foreach ($daftarUlasan as $ulasan): ?>

                            <article class="item-ulasan-artis">

                                <div class="avatar-ulasan-artis">
                                    <i class="bi bi-person-fill"></i>
                                </div>

                                <div class="isi-ulasan-artis">

                                    <div class="kepala-ulasan-artis">
                                        <div>
                                            <strong>
                                                <?= amanProfil($ulasan['nama_pengguna']); ?>
                                            </strong>

                                            <small>
                                                <?= amanProfil($ulasan['judul_lagu']); ?>
                                            </small>
                                        </div>

                                        <time>
                                            <?= date('d M Y', strtotime($ulasan['created_at'])); ?>
                                        </time>
                                    </div>

                                    <div class="bintang-ulasan-artis">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="bi bi-star-fill <?= $i <= (int) $ulasan['rating'] ? 'aktif' : ''; ?>"></i>
                                        <?php endfor; ?>

                                        <span><?= (int) $ulasan['rating']; ?>/5</span>
                                    </div>

                                    <p>
                                        <?= $ulasan['comment'] !== ''
                                            ? nl2br(amanProfil($ulasan['comment']))
                                            : 'Pengguna tidak menambahkan komentar.'; ?>
                                    </p>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="ulasan-kosong-artis">
                        <i class="bi bi-chat-square-text"></i>
                        <strong>Belum ada ulasan</strong>
                        <p>Ulasan pendengar untuk lagu-lagumu akan muncul di sini.</p>
                    </div>

                <?php endif; ?>

            </div>

            <!-- FORM PROFIL -->
            <form method="POST" enctype="multipart/form-data" id="form-profil-artis">

                <input
                    type="hidden"
                    name="token_profil_artis"
                    value="<?= amanProfil($_SESSION['token_profil_artis']); ?>"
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
                                            src="<?= amanProfil($fotoProfil); ?>"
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
                                    <?= amanProfil($namaPanggung); ?>
                                </h3>

                                <span class="username-identitas-artis">
                                    @<?= amanProfil($username); ?>
                                </span>

                                <p class="bio-identitas-artis">
                                    <?= $bioArtis !== ''
                                        ? nl2br(amanProfil($bioArtis))
                                        : 'Belum ada deskripsi profil. Ceritakan tentang dirimu!'; ?>
                                </p>

                                <div class="pemisah-identitas-artis"></div>

                                <div class="ringkasan-identitas-artis">

                                    <div class="item-identitas-artis">
                                        <i class="bi bi-people-fill"></i>
                                        <strong><?= formatAngkaArtis($totalFollowers); ?></strong>
                                        <small>Followers</small>
                                    </div>

                                    <div class="item-identitas-artis">
                                        <i class="bi bi-music-note-beamed"></i>
                                        <strong><?= formatAngkaArtis($totalLagu); ?></strong>
                                        <small>Lagu</small>
                                    </div>

                                    <div class="item-identitas-artis">
                                        <i class="bi bi-star-fill"></i>
                                        <strong><?= number_format($rataRating, 1); ?></strong>
                                        <small>Rating</small>
                                    </div>

                                </div>

                            </div>

                        </div>

                    </aside>

                    <!-- FORM EDIT -->
                    <div class="kolom-form-profil-artis">

                        <div class="form-artis-card kartu-profil-edit">

                            <div class="judul-bagian-profil">
                                <div>
                                    <span class="label-bagian-artis">
                                        <i class="bi bi-person-lines-fill"></i>
                                        INFORMASI PRIBADI
                                    </span>
                                    <h5>Edit Profil &amp; Identitas Artis</h5>
                                    <p>Perbarui informasi akun dan identitas artis.</p>
                                </div>
                            </div>

                            <div class="garis-pemisah-artis"></div>

                            <div class="pilihan-foto-artis">
                                <div>
                                    <strong>Foto Profil</strong>
                                    <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
                                </div>

                                <input
                                    type="file"
                                    id="pilih-foto-artis"
                                    name="image"
                                    accept="image/jpeg,image/png,image/webp"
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

                            <div id="pratinjau-foto-baru" class="pratinjau-foto-baru" hidden>
                                <p>Pratinjau Foto Profil</p>
                                <img id="gambar-hasil-crop" alt="Hasil foto profil">
                            </div>

                            <div class="garis-pemisah-artis"></div>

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
                                            value="<?= amanProfil($namaAkun); ?>"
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
                                            value="<?= amanProfil($username); ?>"
                                            required
                                        >
                                    </div>
                                    <small>3-30 karakter. Huruf, angka, titik, garis bawah, atau tanda hubung.</small>
                                </div>

                            </div>

                            <div class="form-group-artis">
                                <label for="email">Alamat Email *</label>
                                <div class="bungkus-input-artis">
                                    <i class="bi bi-envelope"></i>
                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        maxlength="150"
                                        value="<?= amanProfil($email); ?>"
                                        required
                                    >
                                </div>
                            </div>

                            <div class="form-group-artis">
                                <label for="artist_name">Nama Panggung *</label>
                                <div class="bungkus-input-artis">
                                    <i class="bi bi-music-note-beamed"></i>
                                    <input
                                        type="text"
                                        id="artist_name"
                                        name="artist_name"
                                        maxlength="100"
                                        value="<?= amanProfil($namaPanggung); ?>"
                                        required
                                    >
                                </div>
                            </div>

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
                                ><?= amanProfil($bioArtis); ?></textarea>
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
                            <img id="gambar-crop-artis" alt="Foto yang akan dipotong">
                        </div>

                        <p class="petunjuk-modal-crop">
                            Geser foto untuk mengatur posisi. Gunakan tombol di bawah untuk memperbesar atau memutar foto.
                        </p>

                        <div class="kontrol-crop-artis">
                            <button type="button" id="putar-crop-artis">
                                <i class="bi bi-arrow-clockwise"></i> Putar
                            </button>

                            <button type="button" id="ulang-crop-artis">
                                <i class="bi bi-arrow-counterclockwise"></i> Atur Ulang
                            </button>

                            <button type="button" id="zoom-kurang" aria-label="Perkecil">
                                <i class="bi bi-zoom-out"></i>
                            </button>

                            <button type="button" id="zoom-tambah" aria-label="Perbesar">
                                <i class="bi bi-zoom-in"></i>
                            </button>
                        </div>

                        <div class="footer-modal-crop">
                            <button type="button" id="batal-crop-artis">Batal</button>

                            <button type="button" id="terapkan-crop-artis">
                                <i class="bi bi-check-circle"></i>
                                Terapkan Foto
                            </button>
                        </div>

                    </div>
                </div>

            </form>

        </section>

    </main>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>

<script src="<?= amanProfil(SONORA_URL . '/assets/js/admin.js'); ?>"></script>
<script src="<?= amanProfil(SONORA_URL . '/assets/js/artist.js'); ?>"></script>
<script src="<?= amanProfil(SONORA_URL . '/assets/js/crop-foto-artis.js'); ?>"></script>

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
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'success',
            title: 'Profil Diperbarui!',
            text: <?= json_encode($berhasil); ?>,
            background: '#111c30',
            color: '#f4f7ff',
            confirmButtonColor: '#477cff',
            confirmButtonText: 'Oke'
        });
    }
});
</script>
<?php endif; ?>
