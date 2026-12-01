
// =====================================
// SIDEBAR MOBILE
// =====================================

const tombolMenu = document.getElementById('tombolMenu');
const sidebar = document.getElementById('sidebar');
const lapisanSidebar = document.getElementById('lapisanSidebar');

tombolMenu.addEventListener('click', function () {
    sidebar.classList.toggle('tampil');
    lapisanSidebar.classList.toggle('tampil');
});

// Menutup sidebar ketika area luar diklik
lapisanSidebar.addEventListener('click', function () {
    sidebar.classList.remove('tampil');
    lapisanSidebar.classList.remove('tampil');
});

// Menutup sidebar setelah memilih menu
document.querySelectorAll('.sidebar .tautan-menu').forEach(function (tautan) {
    tautan.addEventListener('click', function () {
        sidebar.classList.remove('tampil');
        lapisanSidebar.classList.remove('tampil');
    });
});


// =====================================
// KONFIRMASI KELUAR
// =====================================

const tombolKeluar = document.getElementById('tombolKeluar');

tombolKeluar.addEventListener('click', function (event) {

    event.preventDefault();

    Swal.fire({
        title: 'Yakin ingin keluar?',
        text: 'Kamu harus login kembali untuk masuk ke akunmu.',
        icon: 'warning',
        background: '#111c32',
        color: '#ffffff',
        showCancelButton: true,
        confirmButtonText: 'Ya, Keluar',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#34425f',
        reverseButtons: true,
        customClass: {
            popup: 'peringatan-sonora'
        }
    }).then((hasil) => {

        if (hasil.isConfirmed) {
            window.location.href = tombolKeluar.href;
        }

    });

});
