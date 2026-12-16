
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
// VALIDASI TOKEN DAN ID LAGU
// ==========================================
$token = $_POST['token'] ?? '';
$idLagu = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (
    !$idLagu ||
    empty($_SESSION['token_persetujuan_lagu']) ||
    !hash_equals($_SESSION['token_persetujuan_lagu'], $token)
) {
    header("Location: index.php?hasil=gagal");
    exit;
}

// ==========================================
// PROSES PERSETUJUAN LAGU
// ==========================================
try {
    $stmt = $conn->prepare("
        UPDATE songs
        SET
            status = 'disetujui',
            alasan_penolakan = NULL,
            approved_at = NOW(),
            approved_by = ?
        WHERE id = ?
          AND status IN ('menunggu', 'ditolak')
    ");

    $stmt->execute([
        $_SESSION['user_id'],
        $idLagu
    ]);

    if ($stmt->rowCount() > 0) {
        header("Location: index.php?hasil=berhasil_setuju");
    } else {
        header("Location: index.php?hasil=gagal");
    }

    exit;

} catch (PDOException $e) {
    header("Location: index.php?hasil=gagal");
    exit;
}
