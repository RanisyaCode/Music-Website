<?php

// =====================================
// JENIS HALAMAN
// =====================================
$jenisHalaman = $jenisHalaman ?? ($_SESSION['role'] ?? 'user');

// =====================================
// LOKASI FILE JAVASCRIPT
// =====================================
$userJsPath    = __DIR__ . '/../assets/js/user.js';
$adminJsPath   = __DIR__ . '/../assets/js/admin.js';
$riwayatJsPath = __DIR__ . '/../assets/js/riwayat-putar.js';
$artistJsPath  = __DIR__ . '/../assets/js/artist.js';

?>

<?php
// =====================================
// MINI PLAYER UNTUK HALAMAN USER
// =====================================
if ($jenisHalaman === 'user') {
    include_once __DIR__ . '/player_user.php';
}
?>

<!-- =====================================
     BOOTSTRAP JS
===================================== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- =====================================
     SWEETALERT2
===================================== -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php
// =====================================
// JAVASCRIPT BERDASARKAN ROLE
// =====================================
?>

<?php if ($jenisHalaman === 'admin'): ?>

    <!-- JAVASCRIPT ADMIN -->
    <?php if (is_file($adminJsPath)): ?>
        <script
            src="<?= htmlspecialchars(urlAsset('assets/js/admin.js'), ENT_QUOTES, 'UTF-8'); ?>?v=<?= filemtime($adminJsPath); ?>">
        </script>
    <?php endif; ?>

<?php elseif ($jenisHalaman === 'user'): ?>

    <!-- JAVASCRIPT USER -->
    <?php if (is_file($userJsPath)): ?>
        <script
            src="<?= htmlspecialchars(urlAsset('assets/js/user.js'), ENT_QUOTES, 'UTF-8'); ?>?v=<?= filemtime($userJsPath); ?>">
        </script>
    <?php endif; ?>

    <!-- JAVASCRIPT RIWAYAT PUTAR -->
    <?php if (is_file($riwayatJsPath)): ?>
        <script
            src="<?= htmlspecialchars(urlAsset('assets/js/riwayat-putar.js'), ENT_QUOTES, 'UTF-8'); ?>?v=<?= filemtime($riwayatJsPath); ?>">
        </script>
    <?php endif; ?>

<?php elseif (in_array($jenisHalaman, ['artist', 'artis'], true)): ?>

    <!-- JAVASCRIPT ARTIST -->
    <?php if (is_file($artistJsPath)): ?>
        <script
            src="<?= htmlspecialchars(urlAsset('assets/js/artist.js'), ENT_QUOTES, 'UTF-8'); ?>?v=<?= filemtime($artistJsPath); ?>">
        </script>
    <?php endif; ?>

<?php endif; ?>


<!-- =====================================
     JAVASCRIPT TAMBAHAN
===================================== -->
<?php if (!empty($fileJsTambahan)): ?>

    <?php
    $fileJsTambahan = ltrim($fileJsTambahan, '/');
    $lokasiJsTambahan = __DIR__ . '/../' . $fileJsTambahan;
    ?>

    <?php if (is_file($lokasiJsTambahan)): ?>
        <script
            src="<?= htmlspecialchars(urlAsset($fileJsTambahan), ENT_QUOTES, 'UTF-8'); ?>?v=<?= filemtime($lokasiJsTambahan); ?>">
        </script>
    <?php endif; ?>

<?php endif; ?>

</body>
</html>
