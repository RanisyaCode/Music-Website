
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json; charset=utf-8');

// ==========================================
// FUNGSI RESPONSE JSON
// ==========================================
function kirimResponse($status, $pesan, $kode = 200)
{
    http_response_code($kode);

    echo json_encode([
        'status' => $status,
        'pesan' => $pesan
    ]);

    exit;
}

// ==========================================
// CEK LOGIN
// ==========================================
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'user'
) {
    kirimResponse('gagal', 'Sesi login tidak valid.', 401);
}

// ==========================================
// CEK METODE REQUEST
// ==========================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimResponse('gagal', 'Metode request tidak diizinkan.', 405);
}

// ==========================================
// AMBIL DATA
// ==========================================
$userId = (int) $_SESSION['user_id'];
$songId = filter_input(INPUT_POST, 'song_id', FILTER_VALIDATE_INT);

if (!$songId || $songId <= 0) {
    kirimResponse('gagal', 'ID lagu tidak valid.', 400);
}

try {

    // ======================================
    // PASTIKAN LAGU TERSEDIA
    // ======================================
    $cekLagu = $conn->prepare("
        SELECT id
        FROM songs
        WHERE id = ?
        LIMIT 1
    ");

    $cekLagu->execute([$songId]);

    if (!$cekLagu->fetch(PDO::FETCH_ASSOC)) {
        kirimResponse('gagal', 'Lagu tidak ditemukan.', 404);
    }

    // ======================================
    // SIMPAN RIWAYAT PUTAR
    // ======================================
    $simpanRiwayat = $conn->prepare("
        INSERT INTO listening_history
            (user_id, song_id, played_at)
        VALUES
            (?, ?, NOW())
    ");

    $simpanRiwayat->execute([
        $userId,
        $songId
    ]);

    // ======================================
    // TAMBAH JUMLAH PEMUTARAN
    // JIKA KOLOM play_count TERSEDIA
    // ======================================
    $cekKolom = $conn->query("
        SHOW COLUMNS FROM songs LIKE 'play_count'
    ");

    if ($cekKolom->fetch(PDO::FETCH_ASSOC)) {

        $updatePutaran = $conn->prepare("
            UPDATE songs
            SET play_count = COALESCE(play_count, 0) + 1
            WHERE id = ?
        ");

        $updatePutaran->execute([$songId]);
    }

    kirimResponse(
        'berhasil',
        'Riwayat pemutaran berhasil disimpan.'
    );

} catch (PDOException $e) {

    error_log('Kesalahan catat riwayat: ' . $e->getMessage());

    kirimResponse(
        'gagal',
        'Terjadi kesalahan saat menyimpan riwayat.'
    );
}
