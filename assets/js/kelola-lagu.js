
document.addEventListener("DOMContentLoaded", function () {

    // ==========================================
    // FORM PENOLAKAN
    // ==========================================

    const tombolTolak = document.querySelectorAll("[data-toggle-reject]");

    tombolTolak.forEach(function (tombol) {

        tombol.addEventListener("click", function () {

            const id = this.dataset.toggleReject;
            const form = document.getElementById("formTolak" + id);

            if (!form) return;

            const sedangTerbuka = !form.hidden;

            // Tutup form penolakan lain
            document.querySelectorAll(".form-penolakan").forEach(function (item) {
                item.hidden = true;
            });

            if (!sedangTerbuka) {
                form.hidden = false;

                const textarea = form.querySelector("textarea");

                if (textarea) {
                    textarea.focus();
                }
            }

        });

    });


    // ==========================================
    // KONFIRMASI PERSETUJUAN
    // ==========================================

    document.querySelectorAll(".form-aksi-setuju").forEach(function (form) {

        form.addEventListener("submit", function (event) {

            event.preventDefault();

            const lanjut = function () {
                form.submit();
            };

            if (typeof Swal !== "undefined") {

                Swal.fire({
                    title: "Setujui lagu ini?",
                    text: "Lagu akan dapat ditampilkan kepada pengguna SONORA.",
                    icon: "question",
                    showCancelButton: true,
                    confirmButtonText: "Ya, setujui",
                    cancelButtonText: "Batal",
                    confirmButtonColor: "#299b72",
                    cancelButtonColor: "#64748b",
                    reverseButtons: true
                }).then(function (hasil) {

                    if (hasil.isConfirmed) {
                        lanjut();
                    }

                });

            } else {

                if (confirm("Apakah kamu yakin ingin menyetujui lagu ini?")) {
                    lanjut();
                }

            }

        });

    });


    // ==========================================
    // KONFIRMASI PENOLAKAN
    // ==========================================

    document.querySelectorAll(".form-penolakan form").forEach(function (form) {

        form.addEventListener("submit", function (event) {

            const textarea = form.querySelector("textarea");

            if (!textarea || textarea.value.trim() === "") {
                event.preventDefault();

                if (typeof Swal !== "undefined") {
                    Swal.fire({
                        icon: "warning",
                        title: "Alasan belum diisi",
                        text: "Tuliskan alasan penolakan terlebih dahulu."
                    });
                } else {
                    alert("Tuliskan alasan penolakan terlebih dahulu.");
                }

                return;
            }

            event.preventDefault();

            const lanjut = function () {
                form.submit();
            };

            if (typeof Swal !== "undefined") {

                Swal.fire({
                    title: "Tolak lagu ini?",
                    text: "Alasan penolakan akan disimpan agar artis dapat memperbaiki lagunya.",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Ya, tolak lagu",
                    cancelButtonText: "Periksa kembali",
                    confirmButtonColor: "#d95363",
                    cancelButtonColor: "#64748b",
                    reverseButtons: true
                }).then(function (hasil) {

                    if (hasil.isConfirmed) {
                        lanjut();
                    }

                });

            } else {

                if (confirm("Apakah kamu yakin ingin menolak lagu ini?")) {
                    lanjut();
                }

            }

        });

    });


    // ==========================================
    // KONFIRMASI HAPUS LAGU
    // ==========================================

    document.querySelectorAll(".form-hapus-lagu").forEach(function (form) {

        form.addEventListener("submit", function (event) {

            event.preventDefault();

            const lanjut = function () {
                form.submit();
            };

            if (typeof Swal !== "undefined") {

                Swal.fire({
                    title: "Hapus lagu?",
                    text: "Lagu yang dihapus tidak dapat dikembalikan.",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Ya, hapus",
                    cancelButtonText: "Batal",
                    confirmButtonColor: "#d95363",
                    cancelButtonColor: "#64748b",
                    reverseButtons: true
                }).then(function (hasil) {

                    if (hasil.isConfirmed) {
                        lanjut();
                    }

                });

            } else {

                if (confirm("Apakah kamu yakin ingin menghapus lagu ini?")) {
                    lanjut();
                }

            }

        });

    });


    // ==========================================
    // HANYA SATU AUDIO DIPUTAR
    // ==========================================

    const semuaAudio = document.querySelectorAll(".item-lagu audio");

    semuaAudio.forEach(function (audio) {

        audio.addEventListener("play", function () {

            semuaAudio.forEach(function (audioLain) {

                if (audioLain !== audio) {
                    audioLain.pause();
                }

            });

        });

    });


    // ==========================================
    // TOMBOL BATAL PENOLAKAN
    // ==========================================

    document.querySelectorAll(".batal-tolak").forEach(function (tombol) {

        tombol.addEventListener("click", function () {

            const id = this.dataset.toggleReject;
            const form = document.getElementById("formTolak" + id);

            if (form) {
                form.hidden = true;
            }

        });

    });

});


/* ==========================================
   CUSTOM AUDIO PLAYER SONORA
========================================== */

document.addEventListener("DOMContentLoaded", function () {
    const semuaPlayer = document.querySelectorAll("[data-audio-player]");

    function formatWaktu(detik) {
        if (!Number.isFinite(detik)) return "0:00";

        const menit = Math.floor(detik / 60);
        const sisaDetik = Math.floor(detik % 60);

        return menit + ":" + String(sisaDetik).padStart(2, "0");
    }

    semuaPlayer.forEach(function (player) {
        const audio = player.querySelector("[data-audio]");
        const tombol = player.querySelector("[data-player-toggle]");
        const ikon = tombol?.querySelector("i");
        const slider = player.querySelector("[data-player-seek]");
        const waktuSekarang = player.querySelector("[data-player-current]");
        const waktuDurasi = player.querySelector("[data-player-duration]");
        const status = player.querySelector("[data-player-status]");

        if (!audio || !tombol || !slider) return;

        function ubahIkon(sedangDiputar) {
            if (!ikon) return;

            ikon.className = sedangDiputar
                ? "bi bi-pause-fill"
                : "bi bi-play-fill";

            tombol.setAttribute(
                "aria-label",
                sedangDiputar ? "Jeda lagu" : "Putar lagu"
            );
        }

        tombol.addEventListener("click", function () {
            if (audio.paused) {
                semuaPlayer.forEach(function (playerLain) {
                    const audioLain = playerLain.querySelector("[data-audio]");

                    if (audioLain && audioLain !== audio) {
                        audioLain.pause();
                    }
                });

                const hasilPutar = audio.play();

                if (hasilPutar && typeof hasilPutar.catch === "function") {
                    hasilPutar.catch(function () {
                        if (status) {
                            status.textContent = "Audio gagal diputar.";
                        }
                    });
                }
            } else {
                audio.pause();
            }
        });

        audio.addEventListener("play", function () {
            ubahIkon(true);

            if (status) {
                status.textContent = "Sedang diputar";
            }
        });

        audio.addEventListener("pause", function () {
            ubahIkon(false);

            if (status && !audio.ended) {
                status.textContent = "Dijeda";
            }
        });

        audio.addEventListener("loadedmetadata", function () {
            if (Number.isFinite(audio.duration)) {
                slider.max = audio.duration;
                waktuDurasi.textContent = formatWaktu(audio.duration);
            }
        });

        audio.addEventListener("timeupdate", function () {
            slider.max = Number.isFinite(audio.duration) ? audio.duration : 0;
            slider.value = audio.currentTime;

            waktuSekarang.textContent = formatWaktu(audio.currentTime);

            const persentase = audio.duration
                ? (audio.currentTime / audio.duration) * 100
                : 0;

            slider.style.background =
                `linear-gradient(to right, #3998ff ${persentase}%, #263951 ${persentase}%)`;
        });

        slider.addEventListener("input", function () {
            if (Number.isFinite(audio.duration)) {
                audio.currentTime = Number(slider.value);
            }
        });

        audio.addEventListener("ended", function () {
            ubahIkon(false);

            if (status) {
                status.textContent = "Lagu selesai diputar";
            }

            audio.currentTime = 0;
            slider.value = 0;
            waktuSekarang.textContent = "0:00";
        });

        audio.addEventListener("error", function () {
            if (status) {
                status.textContent = "File audio tidak dapat dimuat.";
            }
        });
    });
});
