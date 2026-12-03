
<?php
require_once __DIR__ . "/../auth-artis.php";

$idAlbum = (int) ($_GET['id'] ?? 0);

if ($idAlbum <= 0) {
    header("Location: index.php?status=gagal_hapus");
    exit;
}

try {
    $conn->beginTransaction();

    // Pastikan album benar-benar milik artis login
    $stmt = $conn->prepare("
        SELECT id, cover_image
        FROM albums
        WHERE id = ?
        AND artist_id = ?
        LIMIT 1
    ");
    $stmt->execute([$idAlbum, $idArtis]);

    $album = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$album) {
        $conn->rollBack();
        header("Location: index.php?status=gagal_hapus");
        exit;
    }

    // Lepaskan lagu milik artis ini dari album
    $stmt = $conn->prepare("
        UPDATE songs
        SET album_id = NULL
        WHERE album_id = ?
        AND artist_id = ?
    ");
    $stmt->execute([$idAlbum, $idArtis]);

    // Hapus album dengan pemeriksaan kepemilikan
    $stmt = $conn->prepare("
        DELETE FROM albums
        WHERE id = ?
        AND artist_id = ?
    ");
    $stmt->execute([$idAlbum, $idArtis]);

    if ($stmt->rowCount() === 0) {
        $conn->rollBack();
        header("Location: index.php?status=gagal_hapus");
        exit;
    }

    $conn->commit();

    // Hapus cover setelah database berhasil diperbarui
    if (!empty($album['cover_image'])) {
        $lokasiCover = __DIR__ . "/../../assets/images/" .
            basename($album['cover_image']);

        if (is_file($lokasiCover)) {
            unlink($lokasiCover);
        }
    }

    header("Location: index.php?status=berhasil_hapus");
    exit;

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    header("Location: index.php?status=gagal_hapus");
    exit;
}
