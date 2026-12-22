// =====================================
// JAVASCRIPT DETAIL ARTIS SONORA
// Kompatibel dengan navigasi SPA
// Menggunakan MINI PLAYER GLOBAL
// =====================================

(function () {
  "use strict";

  // =====================================
  // INISIALISASI DETAIL ARTIS
  // =====================================

  function initDetailArtis() {
    // =====================================
    // BAGIKAN PROFIL ARTIS
    // =====================================

    const tombolBagikan = document.getElementById("tombolBagikan");

    if (tombolBagikan && tombolBagikan.dataset.initialized !== "true") {
      tombolBagikan.dataset.initialized = "true";

      tombolBagikan.addEventListener("click", async function () {
        const url = tombolBagikan.dataset.url;

        if (!url) return;

        try {
          if (navigator.share) {
            await navigator.share({
              title: document.title,
              text: "Lihat profil artis ini di SONORA!",
              url: url,
            });
          } else if (navigator.clipboard) {
            await navigator.clipboard.writeText(url);

            alert("Link profil artis berhasil disalin!");
          } else {
            prompt("Salin link profil artis:", url);
          }
        } catch (error) {
          if (error.name !== "AbortError") {
            console.error("Gagal membagikan profil:", error);

            alert("Link belum berhasil dibagikan.");
          }
        }
      });
    }

    // =====================================
    // FILTER PILIHAN KARYA
    // =====================================

    const pilihanJenis = document.getElementById("target_type");

    const pilihanKarya = document.getElementById("target_id");

    if (pilihanJenis && pilihanKarya && pilihanJenis.dataset.initialized !== "true") {
      pilihanJenis.dataset.initialized = "true";

      function filterPilihanKarya() {
        const jenis = pilihanJenis.value;

        const semuaPilihan = Array.from(pilihanKarya.options);

        let pilihanTersedia = null;

        semuaPilihan.forEach(function (opsi) {
          if (opsi.value === "") {
            opsi.hidden = false;
            return;
          }

          const sesuaiJenis = opsi.dataset.type === jenis;

          opsi.hidden = !sesuaiJenis;

          if (sesuaiJenis && pilihanTersedia === null) {
            pilihanTersedia = opsi;
          }
        });

        // Pilih karya pertama yang sesuai
        if (pilihanTersedia) {
          pilihanKarya.value = pilihanTersedia.value;
        } else {
          pilihanKarya.value = "";
        }
      }

      pilihanJenis.addEventListener("change", filterPilihanKarya);

      filterPilihanKarya();
    }

    // =====================================
    // FOLLOW ARTIS TANPA RELOAD
    // =====================================

    const formFollow = document.querySelector("[data-follow-form]");

    if (formFollow && formFollow.dataset.initialized !== "true") {
      formFollow.dataset.initialized = "true";

      formFollow.addEventListener("submit", async function (event) {
        event.preventDefault();

        const tombol = formFollow.querySelector('button[type="submit"]');

        const jumlahPengikut = document.getElementById("jumlahPengikutArtis");

        if (!tombol || tombol.disabled) {
          return;
        }

        const teksAwal = tombol.innerHTML;

        tombol.disabled = true;

        try {
          const response = await fetch(window.location.href, {
            method: "POST",

            headers: {
              "X-Requested-With": "XMLHttpRequest",
            },

            body: new FormData(formFollow),

            credentials: "same-origin",
          });

          if (!response.ok) {
            throw new Error("Server merespons dengan status " + response.status);
          }

          const data = await response.json();

          if (data.status !== "berhasil") {
            throw new Error(data.pesan || "Gagal memperbarui status follow.");
          }

          // Perbarui jumlah pengikut
          if (jumlahPengikut) {
            jumlahPengikut.textContent = Number(data.jumlah_pengikut).toLocaleString("id-ID");
          }

          // Perbarui tampilan tombol
          if (data.sudah_follow) {
            tombol.classList.add("sudah-follow");

            tombol.innerHTML = '<i class="bi bi-check-lg"></i> Mengikuti';
          } else {
            tombol.classList.remove("sudah-follow");

            tombol.innerHTML = '<i class="bi bi-plus-lg"></i> Ikuti Artis';
          }
        } catch (error) {
          console.error("Gagal memperbarui follow:", error);

          if (typeof Swal !== "undefined") {
            Swal.fire({
              icon: "error",
              title: "Gagal",
              text: "Gagal memperbarui status mengikuti artis.",
              background: "#111c32",
              color: "#ffffff",
              confirmButtonColor: "#3998ff",
            });
          } else {
            alert("Gagal memperbarui status mengikuti artis.");
          }
        } finally {
          tombol.disabled = false;

          // Jangan menimpa tombol jika status
          // sudah berhasil diperbarui.
          if (tombol.innerHTML === teksAwal) {
            tombol.innerHTML = teksAwal;
          }
        }
      });
    }
  }

  // =====================================
  // HUBUNGKAN DENGAN NAVIGASI SPA
  // =====================================

  // Bisa dipanggil ulang setelah konten halaman diganti
  window.initDetailArtis = initDetailArtis;

  // =====================================
  // LOAD HALAMAN BIASA
  // =====================================

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initDetailArtis, { once: true });
  } else {
    initDetailArtis();
  }
})();
