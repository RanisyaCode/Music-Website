
<?php
// Menentukan jenis halaman jika belum diatur oleh halaman utama.
$jenisHalaman = $jenisHalaman ?? ($_SESSION['role'] ?? 'user');
?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if ($jenisHalaman === 'admin'): ?>
    <script src="<?= SONORA_URL; ?>/assets/js/admin.js"></script>
<?php elseif ($jenisHalaman === 'user'): ?>
    <script src="<?= SONORA_URL; ?>/assets/js/user.js"></script>
<?php endif; ?>

<?php if (!empty($fileJsTambahan)): ?>
    <script src="<?= SONORA_URL . '/' . ltrim($fileJsTambahan, '/'); ?>"></script>
<?php endif; ?>

</body>
</html>
