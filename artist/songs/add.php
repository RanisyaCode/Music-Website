
<?php
require_once __DIR__ . '/../auth-artis.php';

$menuAktif = 'lagu';
$judulHalaman = 'Tambah Lagu';
$jenisHalaman = 'artist';

$pesanError = [];

$daftarGenre = ['Pop', 'Rock', 'R&B', 'Jazz'];

if (empty($_SESSION['token_lagu'])) {
    $_SESSION['token_lagu'] = bin2hex(random_bytes(32));
}

function amanTambah($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function hapusFileSementara($audio, $cover) {
    if ($audio && is_file($audio)) {
        unlink($audio);
    }

    if ($cover && is_file($cover)) {
        unlink($cover);
    }
}

/* ALBUM MILIK ARTIS */
$stmt = $conn->prepare("
    SELECT id, album_name
    FROM albums
    WHERE artist_id = ?
    ORDER BY album_name ASC
");
$stmt->execute([$idArtis]);
$daftarAlbum = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* NILAI FORM */
$judul = '';
$lirik = '';
$durasi = '';
$albumId = 0;
$genre = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $judul = trim($_POST['title'] ?? '');
    $lirik = trim($_POST['lyrics'] ?? '');
    $durasiInput = trim($_POST['duration'] ?? '');
    $albumId = (int) ($_POST['album_id'] ?? 0);
    $genre = trim($_POST['genre'] ?? '');

    $namaAudio = null;
    $namaCover = null;
    $fileAudioBaru = null;
    $fileCoverBaru = null;

    /* TOKEN KEAMANAN */
    $tokenForm = $_POST['token_lagu'] ?? '';

    if (
        !is_string($tokenForm) ||
        !hash_equals($_SESSION['token_lagu'], $tokenForm)
    ) {
        $pesanError[] = "Permintaan tidak valid. Silakan muat ulang halaman.";
    }

    /* JUDUL */
    if ($judul === '') {
        $pesanError[] = "Judul lagu wajib diisi.";
    } elseif (mb_strlen($judul) > 150) {
        $pesanError[] = "Judul lagu maksimal 150 karakter.";
    }

    /* GENRE */
    if (!in_array($genre, $daftarGenre, true)) {
        $pesanError[] = "Silakan pilih genre lagu yang tersedia.";
    }

    /* DURASI */
    if (
        $durasiInput === '' ||
        !ctype_digit($durasiInput) ||
        (int) $durasiInput < 1
    ) {
        $pesanError[] = "Durasi audio belum berhasil dibaca. Silakan pilih ulang file audio.";
    } elseif ((int) $durasiInput > 86400) {
        $pesanError[] = "Durasi lagu tidak valid.";
    } else {
        $durasi = (int) $durasiInput;
    }

    /* ALBUM */
    if ($albumId > 0) {
        $cekAlbum = $conn->prepare("
            SELECT id
            FROM albums
            WHERE id = ? AND artist_id = ?
            LIMIT 1
        ");
        $cekAlbum->execute([$albumId, $idArtis]);

        if (!$cekAlbum->fetch(PDO::FETCH_ASSOC)) {
            $pesanError[] = "Album yang dipilih tidak valid.";
        }
    } else {
        $albumId = null;
    }

    /* AUDIO */
    if (!isset($_FILES['audio_file'])) {
        $pesanError[] = "File audio wajib diunggah.";
    } elseif ($_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
        $pesanError[] = "File audio gagal diunggah.";
    } elseif (!is_uploaded_file($_FILES['audio_file']['tmp_name'])) {
        $pesanError[] = "File audio tidak valid.";
    } elseif ($_FILES['audio_file']['size'] > 50 * 1024 * 1024) {
        $pesanError[] = "Ukuran audio maksimal 50 MB.";
    } else {
        $infoFile = new finfo(FILEINFO_MIME_TYPE);
        $mimeAudio = $infoFile->file($_FILES['audio_file']['tmp_name']);

        $formatAudio = [
            'audio/mpeg'      => 'mp3',
            'audio/mp3'       => 'mp3',
            'audio/x-mpeg'    => 'mp3',
            'audio/wav'       => 'wav',
            'audio/x-wav'     => 'wav',
            'audio/wave'      => 'wav',
            'audio/ogg'       => 'ogg',
            'application/ogg' => 'ogg',
            'audio/mp4'       => 'm4a',
            'audio/x-m4a'     => 'm4a'
        ];

        if (!isset($formatAudio[$mimeAudio])) {
            $pesanError[] = "Format audio harus MP3, WAV, OGG, atau M4A.";
        } else {
            $namaAudio = bin2hex(random_bytes(16)) . '.' . $formatAudio[$mimeAudio];
        }
    }

    /* COVER */
    if (
        isset($_FILES['cover_image']) &&
        $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES['cover_image']['error'] !== UPLOAD_ERR_OK) {
            $pesanError[] = "Cover lagu gagal diunggah.";
        } elseif (!is_uploaded_file($_FILES['cover_image']['tmp_name'])) {
            $pesanError[] = "File cover tidak valid.";
        } elseif ($_FILES['cover_image']['size'] > 5 * 1024 * 1024) {
            $pesanError[] = "Ukuran cover maksimal 5 MB.";
        } else {
            $infoFile = new finfo(FILEINFO_MIME_TYPE);
            $mimeCover = $infoFile->file($_FILES['cover_image']['tmp_name']);

            $formatCover = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatCover[$mimeCover])) {
                $pesanError[] = "Cover harus berformat JPG, PNG, atau WEBP.";
            } else {
                $namaCover = bin2hex(random_bytes(16)) . '.' . $formatCover[$mimeCover];
            }
        }
    }

    /* SIMPAN FILE DAN DATABASE */
    if (empty($pesanError)) {

        $folderAudio = __DIR__ . '/../../assets/music/';
        $folderCover = __DIR__ . '/../../assets/images/';

        try {
            if (!is_dir($folderAudio) && !mkdir($folderAudio, 0755, true)) {
                throw new RuntimeException("Folder audio gagal dibuat.");
            }

            if (!is_dir($folderCover) && !mkdir($folderCover, 0755, true)) {
                throw new RuntimeException("Folder gambar gagal dibuat.");
            }

            $fileAudioBaru = $folderAudio . $namaAudio;

            if (!move_uploaded_file($_FILES['audio_file']['tmp_name'], $fileAudioBaru)) {
                throw new RuntimeException("File audio gagal disimpan.");
            }

            if ($namaCover !== null) {
                $fileCoverBaru = $folderCover . $namaCover;

                if (!move_uploaded_file($_FILES['cover_image']['tmp_name'], $fileCoverBaru)) {
                    throw new RuntimeException("Cover lagu gagal disimpan.");
                }
            }

            $stmt = $conn->prepare("
                INSERT INTO songs (
                    artist_id,
                    album_id,
                    title,
                    genre,
                    lyrics,
                    duration,
                    audio_file,
                    cover_image,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')
            ");

            $stmt->execute([
                $idArtis,
                $albumId,
                $judul,
                $genre,
                $lirik !== '' ? $lirik : null,
                $durasi,
                $namaAudio,
                $namaCover
            ]);

            $_SESSION['token_lagu'] = bin2hex(random_bytes(32));

            header("Location: index.php?pesan=berhasil_tambah");
            exit;

        } catch (Throwable $e) {
            hapusFileSementara($fileAudioBaru, $fileCoverBaru);

            error_log("Gagal menambahkan lagu: " . $e->getMessage());

            $pesanError[] = "Lagu gagal disimpan. Silakan periksa kembali data dan file yang diunggah.";
        }
    }
}

/* PENGATURAN HALAMAN */
include __DIR__ . '/../../includes/header.php';
?>

<div class="admin-wrapper">

    <?php include __DIR__ . '/../../includes/sidebar_artist.php'; ?>

    <main class="main-content">

        <?php include __DIR__ . '/../../includes/navbar.php'; ?>

        <section class="dashboard-content halaman-tambah-lagu">

            <div class="hero-tambah-lagu">
                <div class="hero-tambah-teks">
                    <div class="hero-tambah-label">
                        <i class="bi bi-soundwave"></i>
                        RUANG KREASI SONORA
                    </div>

                    <h1>Bagikan Karya Musikmu.</h1>

                    <p>
                        Tambahkan lagu baru ke koleksimu. Lagu akan diperiksa
                        admin sebelum bisa didengarkan oleh pengguna.
                    </p>

                    <a href="index.php" class="hero-tambah-kembali">
                        <i class="bi bi-arrow-left"></i>
                        Kembali ke koleksi lagu
                    </a>
                </div>

                <div class="hero-tambah-ikon">
                    <div class="hero-ikon-lingkaran">
                        <i class="bi bi-music-note-beamed"></i>
                    </div>
                    <span class="hero-gelombang"></span>
                </div>
            </div>

            <div class="info-pemeriksaan-lagu">
                <i class="bi bi-info-circle-fill"></i>
                <div>
                    <strong>Informasi pemeriksaan lagu</strong>
                    <p>
                        Setelah disimpan, lagu akan berstatus Menunggu.
                        Lagu baru dapat diputar pengguna setelah disetujui admin.
                    </p>
                </div>
            </div>

            <?php if (!empty($pesanError)): ?>
                <div class="alert alert-danger alert-tambah-lagu">
                    <div class="d-flex align-items-start gap-2">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <div>
                            <strong>Lagu belum berhasil ditambahkan</strong>
                            <ul class="mb-0 mt-2">
                                <?php foreach ($pesanError as $error): ?>
                                    <li><?= amanTambah($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="form-tambah-lagu">

                <input
                    type="hidden"
                    name="token_lagu"
                    value="<?= amanTambah($_SESSION['token_lagu']) ?>"
                >

                <div class="form-tambah-layout">

                    <div class="form-tambah-kiri">

                        <div class="kartu-form-lagu">
                            <div class="judul-kartu-form">
                                <div class="ikon-judul-form">
                                    <i class="bi bi-music-note-list"></i>
                                </div>
                                <div>
                                    <h5>Informasi Lagu</h5>
                                    <p>Lengkapi informasi dasar karya musikmu.</p>
                                </div>
                            </div>

                            <div class="form-group-artis">
                                <label for="judulLagu">
                                    Judul Lagu <span class="wajib-artis">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="judulLagu"
                                    name="title"
                                    maxlength="150"
                                    placeholder="Contoh: Melodi Senja"
                                    value="<?= amanTambah($judul) ?>"
                                    required
                                >
                            </div>

                            <div class="form-group-artis">
                                <label for="genreLagu">
                                    Genre Lagu <span class="wajib-artis">*</span>
                                </label>

                                <select id="genreLagu" name="genre" required>
                                    <option value="">Pilih genre lagu</option>

                                    <?php foreach ($daftarGenre as $itemGenre): ?>
                                        <option
                                            value="<?= amanTambah($itemGenre) ?>"
                                            <?= $genre === $itemGenre ? 'selected' : '' ?>
                                        >
                                            <?= amanTambah($itemGenre) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <small>Pilih genre yang paling sesuai dengan lagumu.</small>
                            </div>

                            <div class="form-dua-kolom">

                                <div class="form-group-artis">
                                    <label for="albumLagu">Album</label>
                                    <select id="albumLagu" name="album_id">
                                        <option value="0">Single / Tanpa Album</option>

                                        <?php foreach ($daftarAlbum as $album): ?>
                                            <option
                                                value="<?= (int) $album['id'] ?>"
                                                <?= ((int) $albumId === (int) $album['id']) ? 'selected' : '' ?>
                                            >
                                                <?= amanTambah($album['album_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small>Pilih album jika lagu termasuk dalam album tertentu.</small>
                                </div>

                                <div class="form-group-artis">
                                    <label for="durasiLagu">
                                        Durasi Audio <span class="wajib-artis">*</span>
                                    </label>
                                    <div class="input-durasi-lagu">
                                        <input
                                            type="number"
                                            id="durasiLagu"
                                            name="duration"
                                            min="1"
                                            max="86400"
                                            placeholder="Otomatis dari audio"
                                            value="<?= amanTambah($durasi) ?>"
                                            readonly
                                            required
                                        >
                                        <span>DETIK</span>
                                    </div>
                                    <small id="statusDurasi">
                                        Durasi akan terisi otomatis setelah audio dipilih.
                                    </small>
                                </div>

                            </div>

                            <div class="form-group-artis">
                                <label for="lirikLagu">Lirik Lagu</label>
                                <textarea
                                    id="lirikLagu"
                                    name="lyrics"
                                    rows="8"
                                    placeholder="Tuliskan lirik lagu di sini..."
                                ><?= amanTambah($lirik) ?></textarea>
                                <small>Bagian ini opsional.</small>
                            </div>
                        </div>

                        <div class="kartu-form-lagu">
                            <div class="judul-kartu-form">
                                <div class="ikon-judul-form ikon-audio-form">
                                    <i class="bi bi-file-earmark-music"></i>
                                </div>
                                <div>
                                    <h5>File Audio</h5>
                                    <p>Unggah file musik yang akan diperiksa admin.</p>
                                </div>
                            </div>

                            <label for="audioLagu" class="area-upload-audio">
                                <div class="ikon-upload-audio">
                                    <i class="bi bi-cloud-arrow-up"></i>
                                </div>

                                <strong id="namaAudioTerpilih">Pilih file audio</strong>
                                <span id="infoAudioTerpilih">
                                    Klik untuk memilih file dari perangkatmu
                                </span>
                                <small>MP3, WAV, OGG, atau M4A · Maksimal 50 MB</small>

                                <input
                                    type="file"
                                    id="audioLagu"
                                    name="audio_file"
                                    accept=".mp3,.wav,.ogg,.m4a,audio/*"
                                    required
                                >
                            </label>
                        </div>
                    </div>

                    <div class="form-tambah-kanan">

                        <div class="kartu-form-lagu kartu-cover-lagu">
                            <div class="judul-kartu-form">
                                <div class="ikon-judul-form ikon-cover-form">
                                    <i class="bi bi-image"></i>
                                </div>
                                <div>
                                    <h5>Cover Lagu</h5>
                                    <p>Tambahkan gambar untuk karya musikmu.</p>
                                </div>
                            </div>

                            <label for="coverLagu" class="area-upload-cover">
                                <div class="preview-cover-lagu" id="previewCover">
                                    <i class="bi bi-image"></i>
                                </div>

                                <strong id="namaCoverTerpilih">Pilih gambar cover</strong>
                                <span>Klik untuk mengganti gambar</span>

                                <input
                                    type="file"
                                    id="coverLagu"
                                    name="cover_image"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                >
                            </label>

                            <div class="info-cover-lagu">
                                <i class="bi bi-info-circle"></i>
                                <span>
                                    Format JPG, PNG, atau WEBP.
                                    Maksimal 5 MB. Cover bersifat opsional.
                                </span>
                            </div>
                        </div>

                        <div class="kartu-tips-lagu">
                            <div class="ikon-tips-lagu">
                                <i class="bi bi-lightbulb"></i>
                            </div>
                            <h6>Tips sebelum menyimpan</h6>
                            <ul>
                                <li>Gunakan judul lagu yang sesuai.</li>
                                <li>Pilih genre yang sesuai dengan lagu.</li>
                                <li>Pastikan file audio dapat diputar.</li>
                                <li>Gunakan cover yang sesuai dengan lagumu.</li>
                                <li>Durasi akan terisi otomatis dari audio.</li>
                            </ul>
                        </div>

                    </div>
                </div>

                <div class="aksi-tambah-lagu">
                    <a href="index.php" class="tombol-batal-lagu">Batal</a>

                    <button type="submit" class="tombol-simpan-lagu">
                        <i class="bi bi-cloud-check"></i>
                        Kirim untuk Pemeriksaan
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

<script src="../../assets/js/admin.js"></script>
<script src="../../assets/js/artist.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const inputAudio = document.getElementById("audioLagu");
    const namaAudio = document.getElementById("namaAudioTerpilih");
    const infoAudio = document.getElementById("infoAudioTerpilih");
    const inputDurasi = document.getElementById("durasiLagu");
    const statusDurasi = document.getElementById("statusDurasi");

    const inputCover = document.getElementById("coverLagu");
    const namaCover = document.getElementById("namaCoverTerpilih");
    const previewCover = document.getElementById("previewCover");

    const form = document.querySelector(".form-tambah-lagu");

    let durasiBerhasil = false;
    let urlAudioAktif = null;

    function formatWaktu(detik) {
        const menit = Math.floor(detik / 60);
        const sisa = detik % 60;
        return menit + ":" + String(sisa).padStart(2, "0");
    }

    inputAudio.addEventListener("change", function () {
        const file = this.files[0];

        inputDurasi.value = "";
        durasiBerhasil = false;

        if (urlAudioAktif) {
            URL.revokeObjectURL(urlAudioAktif);
            urlAudioAktif = null;
        }

        if (!file) {
            namaAudio.textContent = "Pilih file audio";
            infoAudio.textContent = "Klik untuk memilih file dari perangkatmu";
            statusDurasi.textContent = "Durasi akan terisi otomatis setelah audio dipilih.";
            return;
        }

        namaAudio.textContent = file.name;
        infoAudio.textContent = (file.size / (1024 * 1024)).toFixed(2) + " MB";

        if (file.size > 50 * 1024 * 1024) {
            statusDurasi.textContent = "Ukuran audio maksimal 50 MB.";
            return;
        }

        statusDurasi.textContent = "Sedang membaca durasi audio...";

        urlAudioAktif = URL.createObjectURL(file);

        const audio = new Audio();
        audio.preload = "metadata";

        audio.addEventListener("loadedmetadata", function () {
            const totalDetik = audio.duration;

            if (!Number.isFinite(totalDetik) || totalDetik <= 0 || totalDetik > 86400) {
                statusDurasi.textContent = "Durasi audio tidak dapat dibaca. Coba file lain.";
                durasiBerhasil = false;
            } else {
                const detikBulat = Math.round(totalDetik);
                inputDurasi.value = detikBulat;
                durasiBerhasil = true;
                statusDurasi.textContent = "Durasi berhasil dibaca: " + formatWaktu(detikBulat);
            }

            URL.revokeObjectURL(urlAudioAktif);
            urlAudioAktif = null;
        });

        audio.addEventListener("error", function () {
            inputDurasi.value = "";
            durasiBerhasil = false;
            statusDurasi.textContent = "Gagal membaca durasi. Pastikan file audio tidak rusak.";

            if (urlAudioAktif) {
                URL.revokeObjectURL(urlAudioAktif);
                urlAudioAktif = null;
            }
        });

        audio.src = urlAudioAktif;
    });

    inputCover.addEventListener("change", function () {
        const file = this.files[0];

        if (!file) {
            namaCover.textContent = "Pilih gambar cover";
            previewCover.innerHTML = '<i class="bi bi-image"></i>';
            return;
        }

        if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
            this.value = "";
            namaCover.textContent = "Pilih gambar cover";
            previewCover.innerHTML = '<i class="bi bi-image"></i>';
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            this.value = "";
            namaCover.textContent = "Pilih gambar cover";
            previewCover.innerHTML = '<i class="bi bi-image"></i>';
            alert("Ukuran cover maksimal 5 MB.");
            return;
        }

        namaCover.textContent = file.name;

        const pembaca = new FileReader();

        pembaca.onload = function (event) {
            previewCover.innerHTML = "";

            const gambar = document.createElement("img");
            gambar.src = event.target.result;
            gambar.alt = "Preview cover lagu";

            previewCover.appendChild(gambar);
        };

        pembaca.readAsDataURL(file);
    });

    form.addEventListener("submit", function (event) {
        if (!inputAudio.files.length || !durasiBerhasil || !inputDurasi.value) {
            event.preventDefault();
            statusDurasi.textContent = "Pilih audio dan tunggu sampai durasinya berhasil dibaca.";
            inputAudio.focus();
        }
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
