
<?php
session_start();
require_once "../../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM artists WHERE id = :id");
$stmt->execute([':id' => $id]);
$artis = $stmt->fetch();

if (!$artis) {
    header("Location: index.php");
    exit;
}

$pesanError = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaArtis = trim($_POST['artist_name'] ?? '');
    $biografi = trim($_POST['bio'] ?? '');
    $namaFoto = $artis['image'];

    if ($namaArtis === '') {
        $pesanError = "Nama artis wajib diisi.";
    } else {
        try {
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

                $fotoBaru = uniqid('artis_', true) . '.' . $daftarTipe[$mime];

                if (!move_uploaded_file($file['tmp_name'], "../../assets/images/" . $fotoBaru)) {
                    throw new Exception("Foto gagal disimpan.");
                }

                if (!empty($artis['image'])) {
                    $fotoLama = "../../assets/images/" . basename($artis['image']);
                    if (is_file($fotoLama)) {
                        unlink($fotoLama);
                    }
                }

                $namaFoto = $fotoBaru;
            }

            $sql = "UPDATE artists
                    SET artist_name = :nama, bio = :bio, image = :image
                    WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':nama' => $namaArtis,
                ':bio' => $biografi,
                ':image' => $namaFoto,
                ':id' => $id
            ]);

            header("Location: index.php?status=berhasil_edit");
            exit;

        } catch (Exception $e) {
            $pesanError = $e->getMessage();
        }
    }
}

$fileCssTambahan = 'assets/css/kelola-artis.css';

include "../../includes/header.php";

?>

<div class="admin-wrapper">
    <?php include "../../includes/sidebar_admin.php"; ?>


    <main class="main-content">
        <?php include "../../includes/navbar.php"; ?>

        <section class="dashboard-content">
            <div class="welcome-section">
                <div>
                    <span class="welcome-date">MANAJEMEN MUSIK</span>
                    <h2>Edit Artis</h2>
                    <p>Perbarui informasi artis yang tersimpan di SONORA.</p>
                </div>
            </div>

            <div class="form-artis-card">
                <div class="form-artis-heading">
                    <div>
                        <h4>Informasi Artis</h4>
                        <p>Ubah informasi yang ingin diperbarui.</p>
                    </div>
                    <a href="index.php" class="tombol-kembali-artis">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>
                </div>

                <?php if ($pesanError): ?>
                    <div id="pesanErrorArtis" data-pesan="<?= htmlspecialchars($pesanError) ?>"></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="kelompok-form-artis">
                        <label for="artist_name">Nama Artis <span>*</span></label>
                        <input type="text" id="artist_name" name="artist_name"
                               value="<?= htmlspecialchars($_POST['artist_name'] ?? $artis['artist_name']) ?>"
                               placeholder="Masukkan nama artis" required>
                    </div>

                    <div class="kelompok-form-artis">
                        <label for="bio">Biografi</label>
                        <textarea id="bio" name="bio" rows="5"
                                  placeholder="Ceritakan sedikit tentang artis..."><?= htmlspecialchars($_POST['bio'] ?? $artis['bio'] ?? '') ?></textarea>
                    </div>

                    <div class="kelompok-form-artis">
                        <label>Foto Saat Ini</label>
                        <?php if (!empty($artis['image'])): ?>
                            <img class="pratinjau-foto-artis"
                                 src="../../assets/images/<?= htmlspecialchars(basename($artis['image'])) ?>"
                                 alt="Foto <?= htmlspecialchars($artis['artist_name']) ?>">
                        <?php else: ?>
                            <p class="foto-artis-kosong">Belum ada foto artis.</p>
                        <?php endif; ?>
                    </div>

                    <div class="kelompok-form-artis">
                        <label for="image">Ganti Foto Artis</label>
                        <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                        <small>Kosongkan jika tidak ingin mengganti foto. Maksimal 2 MB.</small>
                    </div>

                    <div class="aksi-form-artis">
                        <a href="index.php" class="tombol-batal-artis">Batal</a>
                        <button type="submit" class="tombol-simpan-artis">
                            <i class="bi bi-check2-circle"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>

            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> SONORA Music Website</span>
                <span>Dibuat untuk pecinta musik</span>
            </footer>
        </section>
    </main>
</div>

<?php include "../../includes/footer.php"; ?>
