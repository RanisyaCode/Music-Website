
document.addEventListener("DOMContentLoaded", function () {

    const semuaPlayer = document.querySelectorAll("[data-audio-player]");

    function formatWaktu(detik) {
        if (!Number.isFinite(detik)) return "0:00";

        const menit = Math.floor(detik / 60);
        const sisaDetik = Math.floor(detik % 60);

        return menit + ":" + String(sisaDetik).padStart(2, "0");
    }

    function perbaruiSlider(slider, persen) {
        slider.style.background = `linear-gradient(
            to right,
            #3998ff 0%,
            #3998ff ${persen}%,
            #263951 ${persen}%,
            #263951 100%
        )`;
    }

    function perbaruiTampilan(player) {
        const audio = player.querySelector("[data-audio]");
        const tombol = player.querySelector("[data-player-toggle]");
        const waktuSekarang = player.querySelector("[data-current-time]");
        const waktuTotal = player.querySelector("[data-duration]");
        const slider = player.querySelector("[data-seek]");
        const status = player.querySelector("[data-player-status]");

        const kartu = player.closest("[data-song-card]");
        const tombolKartu = kartu.querySelector("[data-play-button]");

        const sedangMemutar = !audio.paused && !audio.ended;

        tombol.innerHTML = sedangMemutar
            ? '<i class="bi bi-pause-fill"></i>'
            : '<i class="bi bi-play-fill"></i>';

        tombolKartu.innerHTML = sedangMemutar
            ? '<i class="bi bi-pause-fill"></i>'
            : '<i class="bi bi-play-fill"></i>';

        player.classList.toggle("memutar", sedangMemutar);
        kartu.classList.toggle("sedang-diputar", sedangMemutar);

        if (sedangMemutar) {
            status.textContent = "Sedang diputar";
        } else if (audio.ended) {
            status.textContent = "Lagu selesai";
        } else if (audio.currentTime > 0) {
            status.textContent = "Dijeda";
        } else {
            status.textContent = "Siap diputar";
        }

        waktuSekarang.textContent = formatWaktu(audio.currentTime);

        if (Number.isFinite(audio.duration)) {
            waktuTotal.textContent = formatWaktu(audio.duration);
            slider.max = audio.duration;
            slider.value = audio.currentTime;

            const persen = audio.duration > 0
                ? (audio.currentTime / audio.duration) * 100
                : 0;

            perbaruiSlider(slider, persen);
        }
    }

    function hentikanPlayerLain(playerAktif) {
        semuaPlayer.forEach(function (player) {
            if (player === playerAktif) return;

            const audio = player.querySelector("[data-audio]");

            audio.pause();

            perbaruiTampilan(player);
        });
    }

    semuaPlayer.forEach(function (player) {
        const audio = player.querySelector("[data-audio]");
        const tombolPlay = player.querySelector("[data-player-toggle]");
        const slider = player.querySelector("[data-seek]");
        const volume = player.querySelector("[data-volume]");

        const kartu = player.closest("[data-song-card]");
        const tombolKartu = kartu.querySelector("[data-play-button]");

        // Volume awal
        audio.volume = 0.8;
        volume.value = 0.8;
        perbaruiSlider(volume, 80);

        // Tampilkan player saat tombol utama diklik
        function tampilkanPlayer() {
            player.classList.add("aktif");
        }

        // Fungsi play dan pause
        function putarAtauJeda() {
            tampilkanPlayer();

            if (!audio.paused) {
                audio.pause();
                perbaruiTampilan(player);
                return;
            }

            hentikanPlayerLain(player);

            audio.play()
                .then(function () {
                    perbaruiTampilan(player);
                })
                .catch(function () {
                    const status = player.querySelector("[data-player-status]");
                    status.textContent = "Audio tidak dapat diputar";
                    perbaruiTampilan(player);
                });
        }

        tombolKartu.addEventListener("click", putarAtauJeda);
        tombolPlay.addEventListener("click", putarAtauJeda);

        // Update ketika audio siap
        audio.addEventListener("loadedmetadata", function () {
            const waktuTotal = player.querySelector("[data-duration]");

            waktuTotal.textContent = formatWaktu(audio.duration);
            slider.max = audio.duration || 100;

            perbaruiTampilan(player);
        });

        // Update progres selama lagu berjalan
        audio.addEventListener("timeupdate", function () {
            perbaruiTampilan(player);
        });

        // Jika lagu selesai
        audio.addEventListener("ended", function () {
            audio.currentTime = 0;
            perbaruiTampilan(player);
        });

        // Geser progres lagu
        slider.addEventListener("input", function () {
            if (Number.isFinite(audio.duration)) {
                audio.currentTime = Number(slider.value);
                perbaruiTampilan(player);
            }
        });

        // Atur volume
        volume.addEventListener("input", function () {
            audio.volume = Number(volume.value);

            const persen = Number(volume.value) * 100;
            perbaruiSlider(volume, persen);

            const ikon = player.querySelector(".pemutar-volume i");

            if (audio.volume === 0) {
                ikon.className = "bi bi-volume-mute-fill";
            } else if (audio.volume < 0.5) {
                ikon.className = "bi bi-volume-down-fill";
            } else {
                ikon.className = "bi bi-volume-up-fill";
            }
        });

        // Jika browser menghentikan audio
        audio.addEventListener("pause", function () {
            perbaruiTampilan(player);
        });

        audio.addEventListener("play", function () {
            perbaruiTampilan(player);
        });

        perbaruiTampilan(player);
    });

    // Bagikan profil artis
    const tombolBagikan = document.getElementById("tombolBagikan");

    if (tombolBagikan) {
        tombolBagikan.addEventListener("click", async function () {
            const url = tombolBagikan.dataset.url;

            try {
                if (navigator.share) {
                    await navigator.share({
                        title: document.title,
                        text: "Lihat profil artis ini di SONORA!",
                        url: url
                    });
                } else if (navigator.clipboard) {
                    await navigator.clipboard.writeText(url);
                    alert("Link profil artis berhasil disalin!");
                } else {
                    prompt("Salin link profil artis:", url);
                }
            } catch (error) {
                if (error.name !== "AbortError") {
                    alert("Link belum berhasil dibagikan.");
                }
            }
        });
    }

    // Sesuaikan pilihan karya berdasarkan jenisnya
    const pilihanJenis = document.getElementById("target_type");
    const pilihanKarya = document.getElementById("target_id");

    if (pilihanJenis && pilihanKarya) {
        function filterPilihanKarya() {
            const jenis = pilihanJenis.value;
            const semuaPilihan = Array.from(pilihanKarya.options);

            semuaPilihan.forEach(function (opsi) {
                opsi.hidden = opsi.dataset.type !== jenis;
            });

            const pilihanTersedia = semuaPilihan.find(function (opsi) {
                return opsi.dataset.type === jenis;
            });

            if (pilihanTersedia) {
                pilihanKarya.value = pilihanTersedia.value;
            }
        }

        pilihanJenis.addEventListener("change", filterPilihanKarya);
        filterPilihanKarya();
    }

});
