<?php
session_start();
require_once __DIR__ . '/../config/database.php';

date_default_timezone_set('Asia/Jakarta');

// ==========================================
// 1. CEK AKSES
// ==========================================

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'user'
) {
    header("Location: ../auth/login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];

$judulHalaman = 'Riwayat Putar - SONORA';
$jenisHalaman = 'user';
$halamanAktif = 'riwayat';
$fileCssTambahan = 'assets/css/riwayat-putar.css';

// ==========================================
// 2. FUNGSI BANTU
// ==========================================

function amanRiwayat($teks)
{
    return htmlspecialchars(
        (string) $teks,
        ENT_QUOTES,
        'UTF-8'
    );
}

function formatDurasiRiwayat($durasi)
{
    $detik = max(0, (int) $durasi);

    return floor($detik / 60) . ':' .
        str_pad($detik % 60, 2, '0', STR_PAD_LEFT);
}

function formatWaktuRiwayat($tanggal)
{
    if (!$tanggal) {
        return '-';
    }

    $waktu = strtotime($tanggal);

    if ($waktu === false) {
        return '-';
    }

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr',
        'Mei', 'Jun', 'Jul', 'Agu',
        'Sep', 'Okt', 'Nov', 'Des'
    ];

    return date('d', $waktu) . ' ' .
        $bulan[(int) date('n', $waktu)] . ' ' .
        date('Y, H:i', $waktu);
}

function formatTanggalPanjang($tanggal)
{
    $hari = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret',
        'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober',
        'November', 'Desember'
    ];

    $waktu = strtotime($tanggal);

    if ($waktu === false) {
        return '-';
    }

    return $hari[date('l', $waktu)] . ', ' .
        date('d', $waktu) . ' ' .
        $bulan[(int) date('n', $waktu)] . ' ' .
        date('Y', $waktu);
}

function formatTanggalPendek($tanggal)
{
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr',
        'Mei', 'Jun', 'Jul', 'Agu',
        'Sep', 'Okt', 'Nov', 'Des'
    ];

    $waktu = strtotime($tanggal);

    if ($waktu === false) {
        return '-';
    }

    return date('d', $waktu) . ' ' .
        $bulan[(int) date('n', $waktu)];
}

// ==========================================
// 3. MENGAMBIL COVER LAGU DAN FOTO ARTIS
// ==========================================

function resolveCoverRiwayat($coverImage)
{
    global $sonoraUrl;

    $cover = trim((string) $coverImage);

    if ($cover === '') {
        return null;
    }

    // URL gambar eksternal.
    if (preg_match('#^https?://#i', $cover)) {
        return $cover;
    }

    $cover = ltrim($cover, '/');
    $baseDir = dirname(__DIR__);

    $kandidat = [$cover];

    if (strpos($cover, '/') === false) {
        $kandidat[] = 'assets/img/covers/' . $cover;
        $kandidat[] = 'assets/images/covers/' . $cover;
        $kandidat[] = 'assets/images/artists/' . $cover;
        $kandidat[] = 'assets/images/' . $cover;
        $kandidat[] = 'assets/covers/' . $cover;
        $kandidat[] = 'uploads/covers/' . $cover;
        $kandidat[] = 'uploads/artists/' . $cover;
        $kandidat[] = 'uploads/' . $cover;
    }

    foreach ($kandidat as $relatif) {
        $lokasi = $baseDir . '/' . $relatif;

        if (is_file($lokasi)) {
            return $sonoraUrl . '/' .
                implode(
                    '/',
                    array_map('rawurlencode', explode('/', $relatif))
                );
        }
    }

    return $sonoraUrl . '/' .
        implode(
            '/',
            array_map('rawurlencode', explode('/', $cover))
        );
}

// ==========================================
// 4. DATA PENGGUNA
// ==========================================

$namaLengkap = $_SESSION['name'] ?? 'Pengguna';

$namaSapaan = trim(
    explode(' ', $namaLengkap)[0]
);

// ==========================================
// 5. STATISTIK MENDENGARKAN
// ==========================================

$stmtStatistik = $conn->prepare("
    SELECT
        COUNT(*) AS total_putar,
        COUNT(DISTINCT lh.song_id) AS total_lagu,
        COALESCE(SUM(s.duration), 0) AS total_durasi,
        COUNT(DISTINCT DATE(lh.played_at)) AS hari_mendengarkan
    FROM listening_history lh
    INNER JOIN songs s ON lh.song_id = s.id
    WHERE lh.user_id = ?
");

$stmtStatistik->execute([$userId]);

$statistik = $stmtStatistik->fetch(PDO::FETCH_ASSOC);

$totalPutar = (int) ($statistik['total_putar'] ?? 0);
$totalLagu = (int) ($statistik['total_lagu'] ?? 0);
$totalDurasi = (int) ($statistik['total_durasi'] ?? 0);
$hariMendengarkan = (int) ($statistik['hari_mendengarkan'] ?? 0);

$jamMendengarkan = floor($totalDurasi / 3600);

$menitMendengarkan = floor(
    ($totalDurasi % 3600) / 60
);

// ==========================================
// 6. AKTIVITAS 7 HARI
// ==========================================

$tanggalMulai = date('Y-m-d', strtotime('-6 days'));
$tanggalAkhir = date('Y-m-d');

$stmtGrafik = $conn->prepare("
    SELECT
        DATE(played_at) AS tanggal,
        COUNT(*) AS jumlah
    FROM listening_history
    WHERE user_id = ?
      AND played_at >= ?
      AND played_at < DATE_ADD(?, INTERVAL 1 DAY)
    GROUP BY DATE(played_at)
");

$stmtGrafik->execute([
    $userId,
    $tanggalMulai,
    $tanggalAkhir
]);

$hasilGrafik = $stmtGrafik->fetchAll(PDO::FETCH_ASSOC);

$dataGrafik = [];

foreach ($hasilGrafik as $baris) {
    $dataGrafik[$baris['tanggal']] = (int) $baris['jumlah'];
}

$namaHari = [
    'Sun' => 'Min',
    'Mon' => 'Sen',
    'Tue' => 'Sel',
    'Wed' => 'Rab',
    'Thu' => 'Kam',
    'Fri' => 'Jum',
    'Sat' => 'Sab'
];

$grafikMingguan = [];
$nilaiMaksimal = 1;

for ($i = 0; $i < 7; $i++) {

    $tanggal = date(
        'Y-m-d',
        strtotime($tanggalMulai . " +$i days")
    );

    $jumlah = $dataGrafik[$tanggal] ?? 0;

    $grafikMingguan[] = [
        'tanggal' => $tanggal,
        'hari' => $namaHari[date('D', strtotime($tanggal))],
        'label' => formatTanggalPendek($tanggal),
        'jumlah' => $jumlah
    ];

    $nilaiMaksimal = max($nilaiMaksimal, $jumlah);
}

$totalMingguIni = array_sum($dataGrafik);

// ==========================================
// 7. LAGU TERAKHIR DIPUTAR
// ==========================================

$stmtTerakhir = $conn->prepare("
    SELECT
        lh.id,
        lh.song_id,
        lh.played_at,
        s.title,
        s.duration,
        s.cover_image,
        a.artist_name,
        al.album_name
    FROM listening_history lh
    INNER JOIN songs s ON lh.song_id = s.id
    LEFT JOIN artists a ON s.artist_id = a.id
    LEFT JOIN albums al ON s.album_id = al.id
    WHERE lh.user_id = ?
    ORDER BY lh.played_at DESC, lh.id DESC
    LIMIT 1
");

$stmtTerakhir->execute([$userId]);

$laguTerakhir = $stmtTerakhir->fetch(PDO::FETCH_ASSOC);

// ==========================================
// 8. BARU SAJA DIPUTAR
// ==========================================

$stmtTerbaru = $conn->prepare("
    SELECT
        lh.id,
        lh.song_id,
        lh.played_at,
        s.title,
        s.duration,
        s.cover_image,
        a.artist_name,
        al.album_name
    FROM listening_history lh
    INNER JOIN songs s ON lh.song_id = s.id
    LEFT JOIN artists a ON s.artist_id = a.id
    LEFT JOIN albums al ON s.album_id = al.id
    WHERE lh.user_id = ?
    ORDER BY lh.played_at DESC, lh.id DESC
    LIMIT 6
");

$stmtTerbaru->execute([$userId]);

$laguTerbaru = $stmtTerbaru->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 9. TOP 5 LAGU
// ==========================================

$stmtTopLagu = $conn->prepare("
    SELECT
        s.id,
        s.title,
        s.cover_image,
        s.duration,
        a.artist_name,
        COUNT(lh.id) AS jumlah_putar,
        MAX(lh.played_at) AS terakhir_diputar
    FROM listening_history lh
    INNER JOIN songs s ON lh.song_id = s.id
    LEFT JOIN artists a ON s.artist_id = a.id
    WHERE lh.user_id = ?
    GROUP BY
        s.id,
        s.title,
        s.cover_image,
        s.duration,
        a.artist_name
    ORDER BY
        jumlah_putar DESC,
        terakhir_diputar DESC
    LIMIT 5
");

$stmtTopLagu->execute([$userId]);

$laguTeratas = $stmtTopLagu->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 10. TOP 5 ARTIS
// ==========================================

$stmtTopArtis = $conn->prepare("
    SELECT
        a.id,
        a.artist_name,
        a.image,
        COUNT(lh.id) AS total_diputar
    FROM listening_history lh
    INNER JOIN songs s ON lh.song_id = s.id
    INNER JOIN artists a ON s.artist_id = a.id
    WHERE lh.user_id = ?
    GROUP BY
        a.id,
        a.artist_name,
        a.image
    ORDER BY
        total_diputar DESC,
        a.artist_name ASC
    LIMIT 5
");

$stmtTopArtis->execute([$userId]);

$topArtis = $stmtTopArtis->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 11. SEMUA RIWAYAT
// ==========================================

$stmtRiwayat = $conn->prepare("
    SELECT
        lh.id,
        lh.song_id,
        lh.played_at,
        s.title,
        s.duration,
        s.cover_image,
        a.artist_name,
        al.album_name
    FROM listening_history lh
    INNER JOIN songs s ON lh.song_id = s.id
    LEFT JOIN artists a ON s.artist_id = a.id
    LEFT JOIN albums al ON s.album_id = al.id
    WHERE lh.user_id = ?
    ORDER BY lh.played_at DESC, lh.id DESC
");

$stmtRiwayat->execute([$userId]);

$daftarRiwayat = $stmtRiwayat->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';

$sonoraUrl = rtrim(SONORA_URL, '/');
?>

<div class="bungkus-dashboard">

    <?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

    <main class="konten-utama">

        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <div class="isi-dashboard">

            <div class="konten-riwayat">

                <!-- HEADER -->

                <section class="riwayat-header">

                    <div class="riwayat-header-konten">

                        <span class="riwayat-label">
                            <i class="bi bi-soundwave"></i>
                            YOUR MUSIC JOURNEY
                        </span>

                        <h1>
                            Riwayat <span>Putar.</span>
                        </h1>

                        <p>
                            Hai, <?= amanRiwayat($namaSapaan); ?>!
                            Semua perjalanan musikmu tersimpan di sini.
                            Temukan kembali lagu-lagu yang pernah menemani harimu.
                        </p>

                        <div class="riwayat-header-info">
                            <span>
                                <i class="bi bi-calendar3"></i>
                                <?= formatTanggalPanjang(date('Y-m-d')); ?>
                            </span>

                            <span class="pemisah-info"></span>

                            <span>
                                <i class="bi bi-headphones"></i>
                                <?= number_format($totalMingguIni); ?>
                                pemutaran minggu ini
                            </span>
                        </div>

                    </div>

                    <div class="riwayat-header-ilustrasi">
                        <div class="lingkaran-header lingkaran-satu"></div>
                        <div class="lingkaran-header lingkaran-dua"></div>

                        <div class="ikon-header-musik">
                            <i class="bi bi-vinyl"></i>
                        </div>

                        <div class="gelombang-header">
                            <?php for ($i = 0; $i < 7; $i++): ?>
                                <span></span>
                            <?php endfor; ?>
                        </div>
                    </div>

                </section>

                <?php if ($totalPutar > 0): ?>

                    <!-- LAGU TERAKHIR -->

                    <?php
                    $coverTerakhir = resolveCoverRiwayat(
                        $laguTerakhir['cover_image'] ?? ''
                    );
                    ?>

                    <section class="bagian-lagu-terakhir">

                        <div class="judul-konten-riwayat">
                            <div>
                                <span class="subjudul-riwayat">
                                    PICK UP WHERE YOU LEFT OFF
                                </span>
                                <h2>Terakhir Kamu Dengarkan</h2>
                            </div>
                        </div>

                        <article class="kartu-lagu-utama">

                            <div class="cover-lagu-utama">

                                <?php if ($coverTerakhir): ?>
                                    <img
                                        src="<?= amanRiwayat($coverTerakhir); ?>"
                                        alt="<?= amanRiwayat($laguTerakhir['title']); ?>"
                                        onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                    >

                                    <div class="cover-fallback" style="display:none">
                                        <i class="bi bi-music-note-beamed"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="cover-fallback">
                                        <i class="bi bi-music-note-beamed"></i>
                                    </div>
                                <?php endif; ?>

                            </div>

                            <div class="info-lagu-utama">

                                <span class="label-lagu-utama">
                                    <i class="bi bi-clock-history"></i>
                                    LAST PLAYED
                                </span>

                                <h2>
                                    <?= amanRiwayat($laguTerakhir['title']); ?>
                                </h2>

                                <p>
                                    <?= amanRiwayat(
                                        $laguTerakhir['artist_name'] ?: 'Artis tidak diketahui'
                                    ); ?>
                                </p>

                                <div class="detail-lagu-utama">
                                    <?php if (!empty($laguTerakhir['album_name'])): ?>
                                        <span>
                                            <i class="bi bi-disc"></i>
                                            <?= amanRiwayat($laguTerakhir['album_name']); ?>
                                        </span>
                                    <?php endif; ?>

                                    <span>
                                        <i class="bi bi-hourglass-split"></i>
                                        <?= formatDurasiRiwayat($laguTerakhir['duration']); ?>
                                    </span>

                                    <span>
                                        <i class="bi bi-calendar3"></i>
                                        <?= amanRiwayat(
                                            formatWaktuRiwayat($laguTerakhir['played_at'])
                                        ); ?>
                                    </span>
                                </div>

                                <a href="#semua-riwayat" class="tombol-lihat-riwayat">
                                    Lihat semua riwayat
                                    <i class="bi bi-arrow-right"></i>
                                </a>

                            </div>

                            <div class="hiasan-lagu-utama">
                                <i class="bi bi-soundwave"></i>
                            </div>

                        </article>

                    </section>

                    <!-- STATISTIK -->

                    <section class="bagian-statistik">

                        <div class="judul-konten-riwayat">
                            <div>
                                <span class="subjudul-riwayat">YOUR OVERVIEW</span>
                                <h2>Statistik Mendengarkan</h2>
                                <p>Ringkasan aktivitas musikmu selama ini.</p>
                            </div>
                        </div>

                        <div class="grid-statistik">

                            <article class="kartu-statistik statistik-biru">
                                <div class="statistik-atas">
                                    <div class="ikon-statistik">
                                        <i class="bi bi-play-circle"></i>
                                    </div>
                                    <span>Total pemutaran</span>
                                </div>
                                <h3><?= number_format($totalPutar); ?></h3>
                                <p>Seluruh pemutaran lagu</p>
                            </article>

                            <article class="kartu-statistik statistik-ungu">
                                <div class="statistik-atas">
                                    <div class="ikon-statistik">
                                        <i class="bi bi-music-note-list"></i>
                                    </div>
                                    <span>Lagu berbeda</span>
                                </div>
                                <h3><?= number_format($totalLagu); ?></h3>
                                <p>Lagu yang pernah didengarkan</p>
                            </article>

                            <article class="kartu-statistik statistik-hijau">
                                <div class="statistik-atas">
                                    <div class="ikon-statistik">
                                        <i class="bi bi-headphones"></i>
                                    </div>
                                    <span>Waktu mendengarkan</span>
                                </div>
                                <h3>
                                    <?= $jamMendengarkan; ?>
                                    <small>jam</small>
                                    <?= $menitMendengarkan; ?>
                                    <small>mnt</small>
                                </h3>
                                <p>Estimasi berdasarkan durasi lagu</p>
                            </article>

                            <article class="kartu-statistik statistik-jingga">
                                <div class="statistik-atas">
                                    <div class="ikon-statistik">
                                        <i class="bi bi-calendar-check"></i>
                                    </div>
                                    <span>Hari aktif</span>
                                </div>
                                <h3><?= number_format($hariMendengarkan); ?></h3>
                                <p>Hari dengan aktivitas musik</p>
                            </article>

                        </div>

                    </section>

                    <!-- GRAFIK -->

                    <section class="bagian-aktivitas">

                        <div class="judul-konten-riwayat">
                            <div>
                                <span class="subjudul-riwayat">YOUR ACTIVITY</span>
                                <h2>Aktivitas Mendengarkan</h2>
                                <p>Perkembangan pemutaran musik selama 7 hari terakhir.</p>
                            </div>

                            <span class="label-periode">
                                <i class="bi bi-calendar-week"></i>
                                7 Hari Terakhir
                            </span>
                        </div>

                        <div class="kartu-grafik">

                            <div class="grafik-ringkasan">
                                <div>
                                    <span>Total pemutaran minggu ini</span>
                                    <h3>
                                        <?= number_format($totalMingguIni); ?>
                                        <small>kali</small>
                                    </h3>
                                </div>

                                <div class="ikon-grafik">
                                    <i class="bi bi-bar-chart-line"></i>
                                </div>
                            </div>

                            <div class="grafik-batang">

                                <?php foreach ($grafikMingguan as $aktivitas): ?>

                                    <?php
                                    $tinggi = $aktivitas['jumlah'] > 0
                                        ? max(
                                            7,
                                            ($aktivitas['jumlah'] / $nilaiMaksimal) * 100
                                        )
                                        : 3;
                                    ?>

                                    <div class="grafik-kolom">

                                        <span class="grafik-nilai">
                                            <?= number_format($aktivitas['jumlah']); ?>
                                        </span>

                                        <div class="grafik-batang-latar">
                                            <div
                                                class="grafik-batang-isi <?= $aktivitas['tanggal'] === date('Y-m-d') ? 'batang-hari-ini' : ''; ?>"
                                                style="height: <?= $tinggi; ?>%"
                                            ></div>
                                        </div>

                                        <span class="grafik-hari">
                                            <?= amanRiwayat($aktivitas['hari']); ?>
                                        </span>

                                        <small class="grafik-tanggal">
                                            <?= amanRiwayat($aktivitas['label']); ?>
                                        </small>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                            <div class="keterangan-grafik">
                                <span></span>
                                Jumlah pemutaran setiap hari
                            </div>

                        </div>

                    </section>

                    <!-- RECENTLY PLAYED -->

                    <section class="bagian-baru-diputar">

                        <div class="judul-konten-riwayat">
                            <div>
                                <span class="subjudul-riwayat">RECENTLY PLAYED</span>
                                <h2>Baru Saja Diputar</h2>
                                <p>Enam aktivitas musik terakhirmu.</p>
                            </div>
                        </div>

                        <div class="grid-terbaru">

                            <?php foreach ($laguTerbaru as $index => $lagu): ?>

                                <?php
                                $cover = resolveCoverRiwayat(
                                    $lagu['cover_image'] ?? ''
                                );
                                ?>

                                <article class="kartu-lagu-terbaru">

                                    <div class="cover-terbaru">

                                        <?php if ($cover): ?>
                                            <img
                                                src="<?= amanRiwayat($cover); ?>"
                                                alt="<?= amanRiwayat($lagu['title']); ?>"
                                                loading="lazy"
                                                onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                            >
                                            <div class="cover-tanpa-gambar" style="display:none">
                                                <i class="bi bi-music-note-beamed"></i>
                                            </div>
                                        <?php else: ?>
                                            <div class="cover-tanpa-gambar">
                                                <i class="bi bi-music-note-beamed"></i>
                                            </div>
                                        <?php endif; ?>

                                        <div class="overlay-cover">
                                            <i class="bi bi-clock-history"></i>
                                        </div>

                                    </div>

                                    <div class="info-lagu-terbaru">
                                        <h3><?= amanRiwayat($lagu['title']); ?></h3>

                                        <p>
                                            <?= amanRiwayat(
                                                $lagu['artist_name'] ?: 'Artis tidak diketahui'
                                            ); ?>
                                        </p>

                                        <span>
                                            <i class="bi bi-clock"></i>
                                            <?= amanRiwayat(
                                                formatWaktuRiwayat($lagu['played_at'])
                                            ); ?>
                                        </span>
                                    </div>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    </section>

                    <!-- TOP LAGU DAN ARTIS -->

                    <section class="bagian-peringkat">

                        <div class="bagian-top-lagu">

                            <div class="judul-konten-riwayat">
                                <div>
                                    <span class="subjudul-riwayat">YOUR FAVORITES</span>
                                    <h2>Top 5 Lagu</h2>
                                    <p>Lagu yang paling sering kamu putar.</p>
                                </div>
                            </div>

                            <div class="kartu-top-lagu">

                                <?php foreach ($laguTeratas as $index => $lagu): ?>

                                    <?php
                                    $cover = resolveCoverRiwayat(
                                        $lagu['cover_image'] ?? ''
                                    );
                                    ?>

                                    <article class="item-top-lagu">

                                        <span class="peringkat-lagu peringkat-<?= $index + 1; ?>">
                                            <?= $index + 1; ?>
                                        </span>

                                        <div class="cover-top-lagu">

                                            <?php if ($cover): ?>
                                                <img
                                                    src="<?= amanRiwayat($cover); ?>"
                                                    alt="<?= amanRiwayat($lagu['title']); ?>"
                                                    loading="lazy"
                                                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                                >
                                                <span class="cover-fallback" style="display:none">
                                                    <i class="bi bi-music-note"></i>
                                                </span>
                                            <?php else: ?>
                                                <span class="cover-fallback">
                                                    <i class="bi bi-music-note"></i>
                                                </span>
                                            <?php endif; ?>

                                        </div>

                                        <div class="info-top-lagu">
                                            <h3><?= amanRiwayat($lagu['title']); ?></h3>
                                            <p>
                                                <?= amanRiwayat(
                                                    $lagu['artist_name'] ?: 'Artis tidak diketahui'
                                                ); ?>
                                            </p>
                                        </div>

                                        <span class="jumlah-top-lagu">
                                            <i class="bi bi-play-fill"></i>
                                            <?= number_format((int) $lagu['jumlah_putar']); ?>
                                            kali
                                        </span>

                                    </article>

                                <?php endforeach; ?>

                            </div>

                        </div>

                        <div class="bagian-top-artis">

                            <div class="judul-konten-riwayat">
                                <div>
                                    <span class="subjudul-riwayat">MOST LISTENED</span>
                                    <h2>Top Artis</h2>
                                    <p>Artis yang paling sering menemani harimu.</p>
                                </div>
                            </div>

                            <div class="kartu-top-artis">

                                <div class="judul-top-artis">
                                    <div>
                                        <h3>Top Artis</h3>
                                        <p>Artis yang paling sering kamu dengarkan</p>
                                    </div>

                                    <i class="bi bi-music-note-list"></i>
                                </div>

                                <div class="daftar-top-artis">

                                    <?php if (!empty($topArtis)): ?>

                                        <?php foreach ($topArtis as $index => $artis): ?>

                                            <?php
                                            $fotoArtis = resolveCoverRiwayat(
                                                $artis['image'] ?? ''
                                            );

                                            $namaArtis = $artis['artist_name'] ?? 'Artis';

                                            $inisialArtis = strtoupper(
                                                substr($namaArtis, 0, 1)
                                            );
                                            ?>

                                            <div class="item-top-artis">

                                                <span class="nomor-top-artis">
                                                    <?= $index + 1; ?>
                                                </span>

                                                <div class="foto-top-artis">

                                                    <?php if ($fotoArtis): ?>

                                                        <img
                                                            src="<?= amanRiwayat($fotoArtis); ?>"
                                                            alt="<?= amanRiwayat($namaArtis); ?>"
                                                            loading="lazy"
                                                            onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                                        >

                                                        <div class="foto-top-artis-fallback" style="display:none;">
                                                            <?= amanRiwayat($inisialArtis); ?>
                                                        </div>

                                                    <?php else: ?>

                                                        <div class="foto-top-artis-fallback">
                                                            <?= amanRiwayat($inisialArtis); ?>
                                                        </div>

                                                    <?php endif; ?>

                                                </div>

                                                <div class="info-top-artis">
                                                    <h4>
                                                        <?= amanRiwayat($namaArtis); ?>
                                                    </h4>

                                                    <span>
                                                        <?= number_format((int) $artis['total_diputar']); ?>
                                                        kali diputar
                                                    </span>
                                                </div>

                                                <i class="bi bi-soundwave ikon-top-artis"></i>

                                            </div>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <div class="top-artis-kosong">
                                            <i class="bi bi-music-note"></i>
                                            <p>Belum ada artis yang masuk daftar favorit putarmu.</p>
                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                    </section>

                    <!-- SEMUA RIWAYAT -->

                    <section class="bagian-daftar-riwayat" id="semua-riwayat">

                        <div class="judul-konten-riwayat judul-semua-riwayat">
                            <div>
                                <span class="subjudul-riwayat">LISTENING HISTORY</span>
                                <h2>Semua Riwayat</h2>
                                <p>Semua lagu yang pernah kamu dengarkan.</p>
                            </div>

                            <span class="jumlah-riwayat">
                                <?= number_format($totalPutar); ?> pemutaran
                            </span>
                        </div>

                        <!-- PENCARIAN DAN FILTER -->

                        <div class="kontrol-riwayat">

                            <div class="pencarian-riwayat">
                                <i class="bi bi-search"></i>

                                <input
                                    type="text"
                                    id="cariRiwayat"
                                    placeholder="Cari judul, artis, atau album..."
                                    autocomplete="off"
                                >

                                <button type="button" id="hapusPencarian" hidden>
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            </div>

                            <div class="filter-riwayat">
                                <i class="bi bi-funnel"></i>

                                <select id="filterRiwayat">
                                    <option value="semua">Semua waktu</option>
                                    <option value="hari-ini">Hari ini</option>
                                    <option value="7-hari">7 hari terakhir</option>
                                    <option value="30-hari">30 hari terakhir</option>
                                </select>
                            </div>

                        </div>

                        <!-- HEADER DAFTAR DESKTOP -->

                        <div class="judul-kolom-riwayat">
                            <span>NO.</span>
                            <span>JUDUL LAGU</span>
                            <span>DURASI</span>
                            <span>WAKTU DIPUTAR</span>
                        </div>

                        <!-- DAFTAR LAGU -->

                        <div class="daftar-riwayat" id="daftarRiwayat">

                            <?php foreach ($daftarRiwayat as $index => $lagu): ?>

                                <?php
                                $cover = resolveCoverRiwayat(
                                    $lagu['cover_image'] ?? ''
                                );

                                $tanggalFilter = date(
                                    'Y-m-d',
                                    strtotime($lagu['played_at'])
                                );
                                ?>

                                <article
                                    class="item-riwayat"
                                    data-judul="<?= amanRiwayat($lagu['title']); ?>"
                                    data-artis="<?= amanRiwayat($lagu['artist_name'] ?? ''); ?>"
                                    data-album="<?= amanRiwayat($lagu['album_name'] ?? ''); ?>"
                                    data-tanggal="<?= amanRiwayat($tanggalFilter); ?>"
                                >

                                    <div class="nomor-riwayat">
                                        <?= $index + 1; ?>
                                    </div>

                                    <div class="identitas-lagu-riwayat">

                                        <div class="gambar-riwayat">

                                            <?php if ($cover): ?>
                                                <img
                                                    src="<?= amanRiwayat($cover); ?>"
                                                    alt="<?= amanRiwayat($lagu['title']); ?>"
                                                    loading="lazy"
                                                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                                >
                                                <span class="fallback-riwayat" style="display:none">
                                                    <i class="bi bi-music-note-beamed"></i>
                                                </span>
                                            <?php else: ?>
                                                <span class="fallback-riwayat">
                                                    <i class="bi bi-music-note-beamed"></i>
                                                </span>
                                            <?php endif; ?>

                                        </div>

                                        <div class="info-riwayat">
                                            <h3><?= amanRiwayat($lagu['title']); ?></h3>

                                            <p>
                                                <?= amanRiwayat(
                                                    $lagu['artist_name'] ?: 'Artis tidak diketahui'
                                                ); ?>

                                                <?php if (!empty($lagu['album_name'])): ?>
                                                    <span>
                                                        · <?= amanRiwayat($lagu['album_name']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </p>
                                        </div>

                                    </div>

                                    <div class="durasi-riwayat">
                                        <i class="bi bi-music-note"></i>
                                        <?= formatDurasiRiwayat($lagu['duration']); ?>
                                    </div>

                                    <div class="waktu-riwayat">
                                        <i class="bi bi-clock"></i>
                                        <?= amanRiwayat(
                                            formatWaktuRiwayat($lagu['played_at'])
                                        ); ?>
                                    </div>

                                </article>

                            <?php endforeach; ?>

                        </div>

                        <!-- HASIL KOSONG -->

                        <div class="hasil-kosong-filter" id="hasilKosongFilter" hidden>
                            <i class="bi bi-search"></i>
                            <h3>Lagu Tidak Ditemukan</h3>
                            <p>Coba gunakan kata kunci atau filter waktu yang berbeda.</p>
                        </div>

                        <!-- FOOTER -->

                        <div class="footer-daftar-riwayat">
                            <span id="jumlahHasilRiwayat">
                                Menampilkan <?= count($daftarRiwayat); ?> riwayat
                            </span>

                            <button type="button" id="resetFilterRiwayat">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                Reset filter
                            </button>
                        </div>

                    </section>

                <?php else: ?>

                    <!-- EMPTY STATE -->

                    <section class="riwayat-kosong">

                        <div class="ilustrasi-kosong">
                            <div class="lingkaran-kosong"></div>
                            <i class="bi bi-vinyl"></i>
                        </div>

                        <span class="subjudul-riwayat">YOUR MUSIC JOURNEY</span>

                        <h2>Belum Ada Riwayat Putar</h2>

                        <p>
                            Perjalanan musikmu di SONORA belum dimulai.
                            Temukan lagu favorit dan mulai dengarkan musik
                            untuk mengisi halaman riwayatmu.
                        </p>

                        <a
                            href="<?= htmlspecialchars(urlAsset('user/explore.php'), ENT_QUOTES, 'UTF-8'); ?>"
                            class="tombol-jelajahi"
                        >
                            <i class="bi bi-compass"></i>
                            Jelajahi Musik
                            <i class="bi bi-arrow-right"></i>
                        </a>

                    </section>

                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

<div class="lapisan-sidebar" id="lapisanSidebar"></div>

<script src="<?= htmlspecialchars(urlAsset('assets/js/riwayat-putar.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>