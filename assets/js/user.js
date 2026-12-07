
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

// =====================================
// GRAFIK AKTIVITAS KOLEKSI USER
// =====================================

document.addEventListener('DOMContentLoaded', function () {

    const elemenGrafik = document.getElementById('grafikKoleksiUser');

    if (!elemenGrafik || typeof Chart === 'undefined') return;

    const jumlahPlaylist = Number(elemenGrafik.dataset.playlist) || 0;
    const jumlahFavorit = Number(elemenGrafik.dataset.favorit) || 0;

    new Chart(elemenGrafik, {
        type: 'doughnut',

        data: {
            labels: ['Playlist', 'Lagu Favorit'],

            datasets: [{
                data: [jumlahPlaylist, jumlahFavorit],

                backgroundColor: [
                    '#3998ff',
                    '#f16b91'
                ],

                borderWidth: 0,
                hoverOffset: 8
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            cutout: '70%',

            plugins: {
                legend: {
                    position: 'bottom',

                    labels: {
                        color: '#aebbd0',
                        padding: 22,
                        usePointStyle: true,
                        pointStyle: 'circle',

                        font: {
                            family: 'DM Sans',
                            size: 12
                        }
                    }
                },

                tooltip: {
                    backgroundColor: '#17243b',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    padding: 12
                }
            }
        }
    });

});