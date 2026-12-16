
<?php
session_start();

require_once "../../config/database.php";

// ==========================================
// KEAMANAN ADMIN
// ==========================================
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// ==========================================
// CEK METODE REQUEST
// ==========================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// ==========================================
// VALIDASI TOKEN
// ==========================================
$token = $_POST['token'] ?? '';
$idLagu = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$alasan = trim($_POST['alasan_penolakan'] ?? '');

if (
    !$idLagu ||
    empty($_SESSION['token_persetujuan_lagu']) ||
    !hash_equals($_SESSION['token_persetujuan_lagu'], $token) ||
    $alasan === '' ||
    mb_strlen($alasan) > 1000
) {
    header("Location: index.php?hasil=gagal");
    exit;
}

// ==========================================
// PROSES PENOLAKAN
// ==========================================
try {
    $stmt = $conn->prepare("
        UPDATE songs
        SET
            status = 'ditolak',
            alasan_penolakan = ?,
            approved_at = NULL,
            approved_by = ?
        WHERE id = ?
          AND status IN ('menunggu', 'disetujui', 'ditolak')
    ");

    $stmt->execute([
        $alasan,
        $_SESSION['user_id'],
        $idLagu
    ]);

    if ($stmt->rowCount() > 0) {
        header("Location: index.php?hasil=berhasil_tolak");
    } else {
        header("Location: index.php?hasil=gagal");
    }

    exit;

} catch (PDOException $e) {
    header("Location: index.php?hasil=gagal");
    exit;
}
