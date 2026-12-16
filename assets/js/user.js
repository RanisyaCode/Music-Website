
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


/* =========================================
   GRAFIK DASHBOARD SONORA
========================================= */

document.addEventListener('DOMContentLoaded', function () {

    // ======================================
    // GRAFIK AKTIVITAS MINGGUAN
    // ======================================

    const elemenAktivitas = document.getElementById('grafikAktivitasMingguan');

    if (elemenAktivitas && typeof Chart !== 'undefined') {

        let labelAktivitas = [];
        let nilaiAktivitas = [];

        try {
            labelAktivitas = JSON.parse(
                elemenAktivitas.dataset.label || '[]'
            );

            nilaiAktivitas = JSON.parse(
                elemenAktivitas.dataset.nilai || '[]'
            );
        } catch (error) {
            console.error('Data grafik aktivitas tidak valid:', error);
        }

        new Chart(elemenAktivitas, {
            type: 'line',

            data: {
                labels: labelAktivitas,

                datasets: [{
                    label: 'Pemutaran',
                    data: nilaiAktivitas,

                    borderColor: '#3998ff',
                    backgroundColor: function (context) {
                        const chart = context.chart;
                        const area = chart.chartArea;

                        if (!area) {
                            return 'rgba(57, 152, 255, 0.12)';
                        }

                        const gradient = chart.ctx.createLinearGradient(
                            0,
                            area.top,
                            0,
                            area.bottom
                        );

                        gradient.addColorStop(0, 'rgba(57, 152, 255, 0.25)');
                        gradient.addColorStop(1, 'rgba(57, 152, 255, 0.01)');

                        return gradient;
                    },

                    fill: true,
                    tension: 0.4,
                    borderWidth: 2.5,

                    pointRadius: 4,
                    pointHoverRadius: 7,
                    pointBackgroundColor: '#63b3ff',
                    pointBorderColor: '#111c30',
                    pointBorderWidth: 2
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                interaction: {
                    intersect: false,
                    mode: 'index'
                },

                plugins: {
                    legend: {
                        display: false
                    },

                    tooltip: {
                        backgroundColor: '#17243b',
                        titleColor: '#ffffff',
                        bodyColor: '#c5d5eb',
                        padding: 12,
                        cornerRadius: 9,
                        displayColors: false,

                        callbacks: {
                            label: function (context) {
                                return context.parsed.y + ' pemutaran';
                            }
                        }
                    }
                },

                scales: {
                    x: {
                        grid: {
                            display: false
                        },

                        border: {
                            display: false
                        },

                        ticks: {
                            color: '#8d9bb3',
                            font: {
                                family: 'DM Sans',
                                size: 11
                            }
                        }
                    },

                    y: {
                        beginAtZero: true,

                        ticks: {
                            precision: 0,
                            color: '#8d9bb3',
                            padding: 10,
                            font: {
                                family: 'DM Sans',
                                size: 10
                            }
                        },

                        grid: {
                            color: 'rgba(255,255,255,0.055)',
                            drawTicks: false
                        },

                        border: {
                            display: false,
                            dash: [4, 4]
                        }
                    }
                }
            }
        });
    }

    // ======================================
    // GRAFIK KOLEKSI MUSIK
    // ======================================

    const elemenKoleksi = document.getElementById('grafikKoleksiUser');

    if (elemenKoleksi && typeof Chart !== 'undefined') {

        const totalPlaylist = Number(
            elemenKoleksi.dataset.playlist
        ) || 0;

        const totalFavorit = Number(
            elemenKoleksi.dataset.favorit
        ) || 0;

        new Chart(elemenKoleksi, {
            type: 'doughnut',

            data: {
                labels: [
                    'Playlist',
                    'Lagu Favorit'
                ],

                datasets: [{
                    data: [
                        totalPlaylist,
                        totalFavorit
                    ],

                    backgroundColor: [
                        '#3998ff',
                        '#ff668d'
                    ],

                    borderColor: '#111c30',
                    borderWidth: 5,
                    hoverOffset: 7
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',

                plugins: {
                    legend: {
                        position: 'bottom',

                        labels: {
                            color: '#aebed5',
                            padding: 18,
                            usePointStyle: true,
                            pointStyle: 'circle',

                            font: {
                                family: 'DM Sans',
                                size: 11
                            }
                        }
                    },

                    tooltip: {
                        backgroundColor: '#17243b',
                        titleColor: '#ffffff',
                        bodyColor: '#c5d5eb',
                        padding: 11,
                        cornerRadius: 8
                    }
                }
            }
        });
    }

});
