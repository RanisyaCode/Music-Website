
<?php
session_start();

require_once "../../config/database.php";

// ==========================================
// CEK AKSES ADMIN
// ==========================================
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../../auth/login.php");
    exit;
}

// ==========================================
// INISIALISASI
// ==========================================
$pesanError = "";

// ==========================================
// PROSES TAMBAH ARTIS
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $namaArtis = trim($_POST['artist_name'] ?? '');
    $biografi = trim($_POST['bio'] ?? '');
    $namaFoto = null;

    if ($namaArtis === '') {

        $pesanError = "Nama artis wajib diisi.";

    } else {

        try {

            // ==================================
            // UPLOAD FOTO ARTIS
            // ==================================
            if (!empty($_FILES['image']['name'])) {

                $file = $_FILES['image'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception("Foto gagal diunggah.");
                }

                $mime = mime_content_type($file['tmp_name']);

                $daftarTipe = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($daftarTipe[$mime])) {
                    throw new Exception("Format foto harus JPG, PNG, atau WEBP.");
                }

                if ($file['size'] > 2 * 1024 * 1024) {
                    throw new Exception("Ukuran foto maksimal 2 MB.");
                }

                $namaFoto = uniqid('artis_', true) . '.' . $daftarTipe[$mime];

                $folderFoto = "../../assets/images/";

                if (!move_uploaded_file(
                    $file['tmp_name'],
                    $folderFoto . $namaFoto
                )) {
                    throw new Exception("Foto gagal disimpan.");
                }
            }

            // ==================================
            // SIMPAN DATA ARTIS
            // ==================================
            $sql = "
                INSERT INTO artists (artist_name, bio, image)
                VALUES (:nama, :bio, :image)
            ";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':nama' => $namaArtis,
                ':bio' => $biografi,
                ':image' => $namaFoto
            ]);

            header("Location: index.php?status=berhasil_tambah");
            exit;

        } catch (Exception $e) {

            $pesanError = $e->getMessage();

        }
    }
}

// ==========================================
// PENGATURAN HALAMAN
// ==========================================
$judulHalaman = 'Tambah Artis';
$jenisHalaman = 'admin';
$fileCssTambahan = 'assets/css/kelola-artis.css';
$fileJsTambahan = 'assets/js/kelola-artis.js';

include "../../includes/header.php";
?>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <?php include "../../includes/sidebar_admin.php"; ?>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <!-- NAVBAR -->
        <?php include "../../includes/navbar.php"; ?>

        <!-- ISI HALAMAN -->
        <section class="dashboard-content">

            <!-- HEADER HALAMAN -->
            <div class="welcome-section">

                <div>
                    <span class="welcome-date">
                        <i class="bi bi-stars"></i>
                        MANAJEMEN MUSIK SONORA
                    </span>

                    <h1>Tambah Artis</h1>

                    <p>
                        Tambahkan informasi artis baru ke koleksi SONORA.
                    </p>
                </div>

            </div>

            <!-- FORM TAMBAH ARTIS -->
            <div class="form-artis-card">

                <div class="form-artis-heading">

                    <div>
                        <h4>Informasi Artis</h4>
                        <p>
                            Lengkapi informasi artis di bawah ini.
                        </p>
                    </div>

                    <a href="index.php" class="tombol-kembali-artis">
                        <i class="bi bi-arrow-left"></i>
                        Kembali
                    </a>

                </div>

                <!-- PESAN ERROR -->
                <?php if ($pesanError !== ''): ?>

                    <div
                        id="pesanErrorArtis"
                        data-pesan="<?= htmlspecialchars($pesanError, ENT_QUOTES, 'UTF-8') ?>"
                    ></div>

                <?php endif; ?>

                <!-- FORM -->
                <form method="POST" enctype="multipart/form-data">

                    <!-- NAMA ARTIS -->
                    <div class="kelompok-form-artis">

                        <label for="artist_name">
                            Nama Artis <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="artist_name"
                            name="artist_name"
                            value="<?= htmlspecialchars($_POST['artist_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Masukkan nama artis"
                            required
                        >

                    </div>

                    <!-- BIOGRAFI -->
                    <div class="kelompok-form-artis">

                        <label for="bio">
                            Biografi
                        </label>

                        <textarea
                            id="bio"
                            name="bio"
                            rows="5"
                            placeholder="Ceritakan sedikit tentang artis..."
                        ><?= htmlspecialchars($_POST['bio'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                    </div>

                    <!-- FOTO ARTIS -->
                    <div class="kelompok-form-artis">

                        <label for="image">
                            Foto Artis
                        </label>

                        <input
                            type="file"
                            id="image"
                            name="image"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <small>
                            Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                        </small>

                    </div>

                    <!-- TOMBOL AKSI -->
                    <div class="aksi-form-artis">

                        <a href="index.php" class="tombol-batal-artis">
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="tombol-simpan-artis"
                        >
                            <i class="bi bi-check2-circle"></i>
                            Simpan Artis
                        </button>

                    </div>

                </form>

            </div>

            <!-- FOOTER -->
            <footer class="dashboard-footer">

                <span>
                    © <?= date('Y') ?> SONORA Music Website.
                </span>

                <span>
                    Dibuat untuk pecinta musik.
                </span>

            </footer>

        </section>

    </main>

</div>

<?php include "../../includes/footer.php"; ?>
