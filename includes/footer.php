
<?php
$jenisHalaman = $jenisHalaman ?? ($_SESSION['role'] ?? 'user');

$userJsPath = __DIR__ . '/../assets/js/user.js';
$adminJsPath = __DIR__ . '/../assets/js/admin.js';
$riwayatJsPath = __DIR__ . '/../assets/js/riwayat-putar.js';
?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if ($jenisHalaman === 'admin'): ?>

    <?php if (is_file($adminJsPath)): ?>
        <script src="<?= SONORA_URL ?>/assets/js/admin.js?v=<?= filemtime($adminJsPath) ?>"></script>
    <?php endif; ?>

<?php elseif ($jenisHalaman === 'user'): ?>

    <?php if (is_file($userJsPath)): ?>
        <script src="<?= SONORA_URL ?>/assets/js/user.js?v=<?= filemtime($userJsPath) ?>"></script>
    <?php endif; ?>

    <?php if (is_file($riwayatJsPath)): ?>
        <script src="<?= SONORA_URL ?>/assets/js/riwayat-putar.js?v=<?= filemtime($riwayatJsPath) ?>"></script>
    <?php endif; ?>

<?php endif; ?>

<!-- JavaScript Tambahan -->
<?php if (!empty($fileJsTambahan)): ?>
    <?php
    $fileJs = __DIR__ . '/../' . ltrim($fileJsTambahan, '/');
    $versiJs = is_file($fileJs) ? filemtime($fileJs) : null;
    ?>
    <script src="<?= SONORA_URL . '/' . ltrim($fileJsTambahan, '/') ?><?= $versiJs !== null ? '?v=' . $versiJs : '' ?>"></script>
<?php endif; ?>

</body>
</html>
