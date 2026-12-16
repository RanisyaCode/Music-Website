
document.addEventListener('DOMContentLoaded', function () {

    // ==================================
    // GRAFIK AKTIVITAS MINGGUAN
    // ==================================
    const elemenAktivitas = document.getElementById(
        'grafikAktivitasMingguan'
    );

    const dataGrafikElement = document.getElementById(
        'dataGrafikAktivitas'
    );

    if (elemenAktivitas && dataGrafikElement && typeof Chart !== 'undefined') {

        const dataGrafik = JSON.parse(dataGrafikElement.textContent);

        new Chart(elemenAktivitas, {
            type: 'line',

            data: {
                labels: dataGrafik.labels,

                datasets: [{
                    label: 'Jumlah Pemutaran',
                    data: dataGrafik.values,

                    borderColor: '#3998ff',
                    backgroundColor: 'rgba(57, 152, 255, 0.13)',

                    borderWidth: 3,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    pointBackgroundColor: '#63b3ff',
                    pointBorderColor: '#111c30',
                    pointBorderWidth: 2,

                    fill: true,
                    tension: 0.4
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
                        bodyColor: '#dce8ff',
                        padding: 12,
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

                        ticks: {
                            color: '#8d9bb3',
                            font: {
                                family: 'DM Sans'
                            }
                        },

                        border: {
                            display: false
                        }
                    },

                    y: {
                        beginAtZero: true,

                        ticks: {
                            precision: 0,
                            color: '#8d9bb3',
                            padding: 10
                        },

                        grid: {
                            color: 'rgba(255,255,255,0.06)'
                        },

                        border: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // ==================================
    // GRAFIK KOLEKSI MUSIK
    // ==================================
    const elemenKoleksi = document.getElementById(
        'grafikKoleksiUser'
    );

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
                            color: '#dce8ff',
                            padding: 20,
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
                        padding: 12
                    }
                }
            }
        });
    }

});


// ==========================================
// GRAFIK KOLEKSI MUSIK USER
// ==========================================

const kanvasKoleksi = document.getElementById("grafikKoleksiUser");

if (kanvasKoleksi && typeof Chart !== "undefined") {
    const totalPlaylist = Number(kanvasKoleksi.dataset.playlist || 0);
    const totalFavorit = Number(kanvasKoleksi.dataset.favorit || 0);

    new Chart(kanvasKoleksi, {
        type: "doughnut",
        data: {
            labels: ["Playlist", "Lagu Favorit"],
            datasets: [{
                data: [totalPlaylist, totalFavorit],
                backgroundColor: [
                    "#3998ff",
                    "#ff7196"
                ],
                borderColor: "#111c30",
                borderWidth: 5,
                hoverOffset: 9,
                borderRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "70%",
            plugins: {
                legend: {
                    position: "bottom",
                    labels: {
                        color: "#c4cee0",
                        padding: 20,
                        usePointStyle: true,
                        pointStyle: "circle",
                        font: {
                            family: "DM Sans",
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: "#17243b",
                    titleColor: "#ffffff",
                    bodyColor: "#dce7f8",
                    padding: 12,
                    cornerRadius: 9
                }
            }
        }
    });
}

