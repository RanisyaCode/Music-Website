
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['notifikasi_akses'])):

    $notifikasi = $_SESSION['notifikasi_akses'];

    unset($_SESSION['notifikasi_akses']);

?>

<script>
document.addEventListener('DOMContentLoaded', function () {

    Swal.fire({
        icon: <?= json_encode($notifikasi['ikon']); ?>,
        title: <?= json_encode($notifikasi['judul']); ?>,
        text: <?= json_encode($notifikasi['pesan']); ?>,
        confirmButtonText: 'Mengerti',
        confirmButtonColor: '#3998ff',
        background: '#111c30',
        color: '#f4f7ff'
    });

});
</script>

<?php endif; ?>
