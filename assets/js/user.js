// =====================================
// PENCEGAHAN LOAD SCRIPT GANDA
// =====================================
if (!window.sonoraUserJsLoaded) {
  window.sonoraUserJsLoaded = true;

  (function () {
    
  // =====================================
  // SIDEBAR MOBILE SONORA
  // EVENT DELEGATION AGAR TETAP BERFUNGSI
  // SETELAH NAVIGASI SPA
  // =====================================

  document.addEventListener("click", function (e) {

    // Ambil tombol hamburger terbaru
    const tombol = e.target.closest("#tombolMenu");

    // Ambil elemen sidebar dan overlay terbaru
    const sidebar = document.getElementById("sidebar");
    const lapisan = document.getElementById("lapisanSidebar");

    // KLIK HAMBURGER
    if (tombol && sidebar) {
        e.preventDefault();

        const sedangTerbuka = sidebar.classList.contains("tampil");

        sidebar.classList.toggle("tampil", !sedangTerbuka);

        if (lapisan) {
            lapisan.classList.toggle("tampil", !sedangTerbuka);
        }

        tombol.setAttribute(
            "aria-expanded",
            String(!sedangTerbuka)
        );

        tombol.setAttribute(
            "aria-label",
            sedangTerbuka ? "Buka menu" : "Tutup menu"
        );

        return;
    }

    // KLIK OVERLAY
    if (e.target.closest("#lapisanSidebar")) {

        sidebar?.classList.remove("tampil");
        lapisan?.classList.remove("tampil");

        document.getElementById("tombolMenu")
            ?.setAttribute("aria-expanded", "false");

        return;
    }

    // KLIK MENU SIDEBAR
    if (e.target.closest(".sidebar .tautan-menu")) {

        sidebar?.classList.remove("tampil");
        lapisan?.classList.remove("tampil");

        document.getElementById("tombolMenu")
            ?.setAttribute("aria-expanded", "false");
    }

  });


    // =====================================
    // KONFIRMASI KELUAR
    // =====================================
    const tombolKeluar = document.getElementById("tombolKeluar");

    if (tombolKeluar) {
      tombolKeluar.addEventListener("click", function (event) {
        event.preventDefault();

        if (typeof Swal === "undefined") {
          if (confirm("Yakin ingin keluar?")) {
            localStorage.removeItem("sonora_player_state");
            window.location.href = tombolKeluar.href;
          }
          return;
        }

        Swal.fire({
          title: "Yakin ingin keluar?",
          text: "Kamu harus login kembali untuk masuk ke akunmu.",
          icon: "warning",
          background: "#111c32",
          color: "#ffffff",
          showCancelButton: true,
          confirmButtonText: "Ya, Keluar",
          cancelButtonText: "Batal",
          confirmButtonColor: "#e74c3c",
          cancelButtonColor: "#34425f",
          reverseButtons: true,
          customClass: {
            popup: "peringatan-sonora",
          },
        }).then((hasil) => {
          if (hasil.isConfirmed) {
            localStorage.removeItem("sonora_player_state");
            window.location.href = tombolKeluar.href;
          }
        });
      });
    }

    // =====================================
    // MINI AUDIO PLAYER PERSISTEN & QUEUE
    // =====================================
    class SonoraPersistentPlayer {
      constructor() {
        this.audio = document.getElementById("audioUtama");

        if (!this.audio) return;

        this.queue = [];
        this.currentIndex = -1;
        this.isShuffle = false;
        this.repeatMode = "off";
        this.lastVolume = 0.85;
        this.isSeeking = false;
        this.laguSedangDilihat = null;
        this.daftarLirikAktif = [];

        this.cacheDOM();
        this.bindPlayerEvents();
        this.restoreState();
        this.bindPageInteractions();
        this.initSpaNavigation();
      }

      // =====================================
      // AMBIL ELEMEN DOM
      // =====================================
      cacheDOM() {
        this.miniPlayer = document.getElementById("miniPlayer");

        this.btnPlayPause = document.getElementById("btnPlayPause");
        this.iconPlayPause = document.getElementById("iconPlayPause");
        this.btnPrev = document.getElementById("btnPrev");
        this.btnNext = document.getElementById("btnNext");
        this.btnShuffle = document.getElementById("btnShuffle");
        this.btnRepeat = document.getElementById("btnRepeat");
        this.badgeRepeatOne = document.getElementById("badgeRepeatOne");

        this.playerTitle = document.getElementById("playerTitle");
        this.playerArtist = document.getElementById("playerArtist");
        this.playerCover = document.getElementById("playerCover");

        this.seekBar = document.getElementById("seekBar");
        this.waktuSekarang = document.getElementById("waktuSekarang");
        this.waktuTotal = document.getElementById("waktuTotal");

        this.btnMute = document.getElementById("btnMute");
        this.iconVolume = document.getElementById("iconVolume");
        this.volumeBar = document.getElementById("volumeBar");

        this.btnToggleAntrean = document.getElementById("btnToggleAntrean");
        this.drawerAntrean = document.getElementById("drawerAntreanLagu");
        this.daftarAntreanEl = document.getElementById("daftarAntrean");
        this.jumlahAntreanEl = document.getElementById("jumlahAntrean");
        this.badgeAntreanEl = document.getElementById("badgeAntrean");
        this.btnBersihkanAntrean = document.getElementById("btnBersihkanAntrean");

        // Drawer Detail & Lirik
        this.panelDetail = document.getElementById("panelDetailLagu");
        this.lapisanDetail = document.getElementById("lapisanDetailLagu");
        this.tutupDetail = document.getElementById("tutupDetailLagu");

        this.detailCover = document.getElementById("detailCover");
        this.detailJudul = document.getElementById("detailJudul");
        this.detailArtis = document.getElementById("detailArtis");
        this.detailAlbum = document.getElementById("detailAlbum");
        this.detailRilis = document.getElementById("detailRilis");
        this.detailDurasi = document.getElementById("detailDurasi");
        this.detailBio = document.getElementById("detailBio");

        this.wadahBarisLirik = document.getElementById("wadahBarisLirik");
        this.statusLirikBadge = document.getElementById("statusLirikBadge");

        this.btnPutarDariDetail = document.getElementById("btnPutarDariDetail");
        this.iconPutarDetail = document.getElementById("iconPutarDetail");
        this.teksPutarDetail = document.getElementById("teksPutarDetail");
      }

      // =====================================
      // AMBIL DATA LAGU DARI KARTU
      // =====================================
      extractSongFromCard(kartu) {
        return {
          id: String(kartu.dataset.id || ""),
          title: kartu.dataset.title || "Tanpa Judul",
          artist: kartu.dataset.artist || "Artis Tidak Diketahui",
          album: kartu.dataset.album || "Single",
          release: kartu.dataset.release || "Rilisan SONORA",
          duration: kartu.dataset.duration || "00:00",
          bio: kartu.dataset.bio || "",
          lyrics: kartu.dataset.lyrics || "",
          cover: kartu.dataset.cover || "",
          audio: kartu.dataset.audio || "",
        };
      }

      // =====================================
      // EVENT PLAYER
      // =====================================
      bindPlayerEvents() {
        if (this.btnPlayPause) {
          this.btnPlayPause.addEventListener("click", () => this.togglePlay());
        }

        if (this.btnNext) {
          this.btnNext.addEventListener("click", () => this.next(false));
        }

        if (this.btnPrev) {
          this.btnPrev.addEventListener("click", () => this.prev());
        }

        // Shuffle
        if (this.btnShuffle) {
          this.btnShuffle.addEventListener("click", () => {
            this.isShuffle = !this.isShuffle;
            this.btnShuffle.classList.toggle("aktif", this.isShuffle);
            this.saveState();
          });
        }

        // Repeat: off -> all -> one -> off
        if (this.btnRepeat) {
          this.btnRepeat.addEventListener("click", () => {
            const modes = ["off", "all", "one"];

            this.repeatMode = modes[(modes.indexOf(this.repeatMode) + 1) % modes.length];

            this.updateRepeatUI();
            this.saveState();
          });
        }

        // Seek Bar
        if (this.seekBar) {
          this.seekBar.addEventListener("input", () => {
            this.isSeeking = true;

            if (!isNaN(this.audio.duration)) {
              const targetTime = (parseFloat(this.seekBar.value) / 100) * this.audio.duration;

              if (this.waktuSekarang) {
                this.waktuSekarang.textContent = this.formatWaktu(targetTime);
              }

              this.updateSliderGradient(this.seekBar);
            }
          });

          this.seekBar.addEventListener("change", () => {
            if (!isNaN(this.audio.duration)) {
              this.audio.currentTime = (parseFloat(this.seekBar.value) / 100) * this.audio.duration;

              this.sinkronkanLirik(this.audio.currentTime);
            }

            this.isSeeking = false;
            this.saveState();
          });
        }

        // Volume & Mute
        if (this.volumeBar) {
          this.volumeBar.addEventListener("input", () => {
            const vol = parseFloat(this.volumeBar.value);

            this.audio.volume = vol;
            this.audio.muted = vol === 0;

            if (vol > 0) {
              this.lastVolume = vol;
            }

            this.updateVolumeUI();
            this.saveState();
          });
        }

        if (this.btnMute) {
          this.btnMute.addEventListener("click", () => {
            if (this.audio.muted || this.audio.volume === 0) {
              this.audio.muted = false;
              this.audio.volume = this.lastVolume || 0.85;

              if (this.volumeBar) {
                this.volumeBar.value = this.audio.volume;
              }
            } else {
              this.audio.muted = true;

              if (this.volumeBar) {
                this.volumeBar.value = 0;
              }
            }

            this.updateVolumeUI();
            this.saveState();
          });
        }

        // Audio Events
        this.audio.addEventListener("play", () => {
          if (this.iconPlayPause) {
            this.iconPlayPause.className = "bi bi-pause-fill";
          }

          this.syncCardUI();
          this.updateTombolDetail();
        });

        this.audio.addEventListener("pause", () => {
          if (this.iconPlayPause) {
            this.iconPlayPause.className = "bi bi-play-fill";
          }

          this.syncCardUI();
          this.updateTombolDetail();
          this.saveState();
        });

        this.audio.addEventListener("loadedmetadata", () => {
          if (this.waktuTotal) {
            this.waktuTotal.textContent = this.formatWaktu(this.audio.duration);
          }
        });

        this.audio.addEventListener("timeupdate", () => {
          if (!this.isSeeking && !isNaN(this.audio.duration) && this.audio.duration > 0) {
            const persen = (this.audio.currentTime / this.audio.duration) * 100;

            if (this.seekBar) {
              this.seekBar.value = persen;
              this.updateSliderGradient(this.seekBar);
            }

            if (this.waktuSekarang) {
              this.waktuSekarang.textContent = this.formatWaktu(this.audio.currentTime);
            }
          }

          this.sinkronkanLirik(this.audio.currentTime);
        });

        this.audio.addEventListener("ended", () => {
          if (this.repeatMode === "one") {
            this.audio.currentTime = 0;
            this.audio.play();
          } else {
            this.next(true);
          }
        });

        // Queue Drawer
        if (this.btnToggleAntrean && this.drawerAntrean) {
          this.btnToggleAntrean.addEventListener("click", () => {
            this.drawerAntrean.classList.toggle("tampil");
          });
        }

        if (this.btnBersihkanAntrean) {
          this.btnBersihkanAntrean.addEventListener("click", () => {
            if (this.currentIndex >= 0 && this.queue[this.currentIndex]) {
              this.queue = [this.queue[this.currentIndex]];
              this.currentIndex = 0;
            } else {
              this.queue = [];
              this.currentIndex = -1;
            }

            this.renderQueue();
            this.saveState();
          });
        }

        // Detail & Lirik Drawer
        const klikBukaDetailPlayer = document.getElementById("klikBukaDetailPlayer");

        if (klikBukaDetailPlayer) {
          klikBukaDetailPlayer.addEventListener("click", () => {
            const laguAktif = this.queue[this.currentIndex];

            if (laguAktif) {
              this.bukaPanelDetail(laguAktif);
            }
          });
        }

        const btnBukaDetailMini = document.getElementById("btnBukaDetailMini");

        if (btnBukaDetailMini) {
          btnBukaDetailMini.addEventListener("click", () => {
            const laguAktif = this.queue[this.currentIndex];

            if (laguAktif) {
              this.bukaPanelDetail(laguAktif);
            }
          });
        }

        if (this.btnPutarDariDetail) {
          this.btnPutarDariDetail.addEventListener("click", () => {
            if (!this.laguSedangDilihat) return;

            const laguAktif = this.queue[this.currentIndex];

            if (laguAktif && laguAktif.id === this.laguSedangDilihat.id) {
              this.togglePlay();
            } else {
              this.playSingleOrList([this.laguSedangDilihat], 0);
            }
          });
        }

        if (this.tutupDetail) {
          this.tutupDetail.addEventListener("click", () => this.tutupPanelDetail());
        }

        if (this.lapisanDetail) {
          this.lapisanDetail.addEventListener("click", () => this.tutupPanelDetail());
        }

        // Shortcut Keyboard: Spasi untuk Play / Pause
        document.addEventListener("keydown", (e) => {
          if (e.code !== "Space" && e.key !== " ") return;

          const tag = document.activeElement?.tagName;

          if (tag === "INPUT" || tag === "TEXTAREA" || document.activeElement?.isContentEditable) {
            return;
          }

          if (this.audio && this.audio.src) {
            e.preventDefault();
            this.togglePlay();
          }
        });
      }

      // =====================================
      // INTERAKSI KARTU LAGU
      // =====================================
      bindPageInteractions() {
        const semuaKartu = Array.from(document.querySelectorAll(".kartu-lagu-explore"));

        const daftarLaguHalaman = semuaKartu.map((kartu) => this.extractSongFromCard(kartu));

        semuaKartu.forEach((kartu, idx) => {
          const song = daftarLaguHalaman[idx];

          const btnPutar = kartu.querySelector(".tombol-putar-kartu");

          if (btnPutar) {
            btnPutar.addEventListener("click", (e) => {
              e.stopPropagation();
              btnPutar.blur();

              const laguAktif = this.queue[this.currentIndex];

              if (laguAktif && laguAktif.id === song.id) {
                this.togglePlay();
              } else {
                this.playSingleOrList(daftarLaguHalaman, idx);
              }
            });
          }

          const btnAntrean = kartu.querySelector(".tombol-antrean-kartu");

          if (btnAntrean) {
            btnAntrean.addEventListener("click", (e) => {
              e.stopPropagation();
              this.addToQueue(song);
            });
          }

          const btnDetail = kartu.querySelector(".tombol-detail-kartu");

          if (btnDetail) {
            btnDetail.addEventListener("click", (e) => {
              e.stopPropagation();
              this.bukaPanelDetail(song);
            });
          }

          const judulEl = kartu.querySelector(".judul-bisa-diklik");

          if (judulEl) {
            judulEl.addEventListener("click", () => {
              this.bukaPanelDetail(song);
            });
          }
        });

        // Tombol Love (Favorit)
        document.querySelectorAll(".tombol-love-kartu").forEach((btn) => {
          btn.addEventListener("click", function (e) {
            e.stopPropagation();

            const songId = this.dataset.id;
            const ikon = this.querySelector("i");
            const formData = new FormData();

            formData.append("song_id", songId);

            fetch("toggle_favorite.php", {
              method: "POST",
              body: formData,
            })
              .then((res) => res.json())
              .then((data) => {
                if (data.favorited) {
                  btn.classList.add("aktif");
                  btn.title = "Hapus dari Favorit";

                  if (ikon) {
                    ikon.className = "bi bi-heart-fill";
                  }
                } else {
                  btn.classList.remove("aktif");
                  btn.title = "Tambah ke Favorit";

                  if (ikon) {
                    ikon.className = "bi bi-heart";
                  }
                }
              })
              .catch((error) => {
                console.error("Gagal memperbarui favorit:", error);
              });
          });
        });

        this.syncCardUI();
      }

      // =====================================
      // PUTAR SATU LAGU ATAU DAFTAR LAGU
      // =====================================
      playSingleOrList(songs, startIndex = 0) {
        const target = songs[startIndex];

        if (!target || !target.audio) {
          if (typeof Swal !== "undefined") {
            Swal.fire({
              icon: "info",
              title: "Audio tidak tersedia",
              text: "File audio untuk lagu ini belum diunggah.",
              background: "#111c32",
              color: "#ffffff",
              confirmButtonColor: "#4778ff",
            });
          }

          return;
        }

        this.queue = songs.filter((song) => song.audio);

        const validIndex = this.queue.findIndex((song) => song.id === target.id);

        this.loadTrack(validIndex >= 0 ? validIndex : 0, true);
      }

      // =====================================
      // TAMBAHKAN LAGU KE ANTREAN
      // =====================================
      addToQueue(song) {
        if (!song || !song.audio) return;

        this.queue.push(song);

        if (this.currentIndex === -1) {
          this.loadTrack(0, true);
        } else {
          this.renderQueue();
          this.saveState();
        }

        if (typeof Swal !== "undefined") {
          Swal.fire({
            toast: true,
            position: "top-end",
            icon: "success",
            title: `"${song.title}" masuk antrean`,
            showConfirmButton: false,
            timer: 1800,
            background: "#111c32",
            color: "#ffffff",
          });
        }
      }

      // =====================================
      // CATAT RIWAYAT PEMUTARAN
      // =====================================
      async catatRiwayat(songId) {
        if (!songId) return;

        const urlRiwayat = this.audio.dataset.riwayatUrl;

        if (!urlRiwayat) return;

        try {
          const response = await fetch(urlRiwayat, {
            method: "POST",
            headers: {
              "Content-Type": "application/x-www-form-urlencoded",
            },
            body: new URLSearchParams({
              song_id: songId,
            }),
          });

          const hasil = await response.json();

          if (hasil.status === "berhasil") {
            window.dispatchEvent(new CustomEvent("sonora:riwayat-diperbarui"));
          }
        } catch (error) {
          console.error("Gagal mencatat riwayat:", error);
        }
      }

      // =====================================
      // MEMUAT LAGU
      // =====================================
      loadTrack(index, autoPlay = true) {
        if (index < 0 || index >= this.queue.length) return;

        this.currentIndex = index;

        const song = this.queue[index];

        if (this.playerTitle) {
          this.playerTitle.textContent = song.title;
        }

        if (this.playerArtist) {
          this.playerArtist.textContent = song.artist;
        }

        if (this.playerCover) {
          this.playerCover.innerHTML = song.cover ? `<img src="${song.cover}" alt="Cover">` : '<i class="bi bi-music-note-beamed"></i>';
        }

        if (this.seekBar) {
          this.seekBar.value = 0;
          this.updateSliderGradient(this.seekBar);
        }

        if (this.miniPlayer) {
          this.miniPlayer.classList.add("tampil");
        }

        this.audio.src = song.audio;

        if (this.laguSedangDilihat && this.laguSedangDilihat.id === song.id) {
          this.renderLirik(song.lyrics);
        }

        this.renderQueue();
        this.syncCardUI();

        if (autoPlay) {
          this.audio
            .play()
            .then(() => {
              this.catatRiwayat(song.id);
            })
            .catch((error) => {
              console.error("Gagal memutar lagu:", error);
            });
        }

        this.saveState();
      }

      // =====================================
      // PLAY / PAUSE
      // =====================================
      togglePlay() {
        if (!this.audio.src) return;

        if (this.audio.paused) {
          this.audio.play().catch((error) => {
            console.error("Gagal memutar audio:", error);
          });
        } else {
          this.audio.pause();
        }
      }

      // =====================================
      // LAGU SELANJUTNYA
      // =====================================
      next(fromEnded = false) {
        if (this.queue.length === 0) return;

        if (this.isShuffle && this.queue.length > 1) {
          let acak;

          do {
            acak = Math.floor(Math.random() * this.queue.length);
          } while (acak === this.currentIndex);

          this.loadTrack(acak, true);
          return;
        }

        if (this.currentIndex + 1 < this.queue.length) {
          this.loadTrack(this.currentIndex + 1, true);
        } else if (this.repeatMode === "all" || !fromEnded) {
          this.loadTrack(0, true);
        } else {
          if (this.iconPlayPause) {
            this.iconPlayPause.className = "bi bi-play-fill";
          }

          this.syncCardUI();
        }
      }

      // =====================================
      // LAGU SEBELUMNYA
      // =====================================
      prev() {
        if (this.queue.length === 0) return;

        if (this.audio.currentTime > 3) {
          this.audio.currentTime = 0;
          return;
        }

        const prevIdx = (this.currentIndex - 1 + this.queue.length) % this.queue.length;

        this.loadTrack(prevIdx, true);
      }

      // =====================================
      // TAMPILKAN ANTREAN
      // =====================================
      renderQueue() {
        if (!this.jumlahAntreanEl || !this.badgeAntreanEl || !this.daftarAntreanEl) {
          return;
        }

        this.jumlahAntreanEl.textContent = this.queue.length;
        this.badgeAntreanEl.textContent = this.queue.length;

        if (this.queue.length === 0) {
          this.daftarAntreanEl.innerHTML = '<li class="antrean-kosong">Belum ada lagu dalam antrean.</li>';

          return;
        }

        this.daftarAntreanEl.innerHTML = "";

        this.queue.forEach((song, idx) => {
          const li = document.createElement("li");

          li.className = `item-antrean ${idx === this.currentIndex ? "aktif" : ""}`;

          li.innerHTML = `
        <div class="info-item-antrean">
            <strong>${song.title}</strong>
            <small>${song.artist}</small>
        </div>
        <button type="button"
            class="hapus-item-antrean"
            title="Hapus dari antrean">
            <i class="bi bi-x-lg"></i>
        </button>
      `;

          li.addEventListener("click", (e) => {
            if (e.target.closest(".hapus-item-antrean")) {
              e.stopPropagation();
              this.removeFromQueue(idx);
            } else {
              this.loadTrack(idx, true);
            }
          });

          this.daftarAntreanEl.appendChild(li);
        });
      }

      // =====================================
      // HAPUS LAGU DARI ANTREAN
      // =====================================
      removeFromQueue(idx) {
        this.queue.splice(idx, 1);

        if (idx < this.currentIndex) {
          this.currentIndex--;
        } else if (idx === this.currentIndex) {
          if (this.queue.length > 0) {
            this.loadTrack(Math.min(idx, this.queue.length - 1), !this.audio.paused);
          } else {
            this.currentIndex = -1;

            this.audio.pause();
            this.audio.removeAttribute("src");

            if (this.playerTitle) {
              this.playerTitle.textContent = "Pilih lagu untuk diputar";
            }

            if (this.playerArtist) {
              this.playerArtist.textContent = "SONORA Music Player";
            }
          }
        }

        this.renderQueue();
        this.saveState();
      }

      // =====================================
      // SINKRONISASI TOMBOL KARTU LAGU
      // =====================================
      syncCardUI() {
        const laguAktif = this.queue[this.currentIndex];

        document.querySelectorAll(".kartu-lagu-explore").forEach((kartu) => {
          const isAktif = laguAktif && String(kartu.dataset.id) === String(laguAktif.id);

          kartu.classList.toggle("sedang-diputar", Boolean(isAktif));

          const ikon = kartu.querySelector(".tombol-putar-kartu i");

          if (ikon) {
            ikon.className = isAktif && !this.audio.paused ? "bi bi-pause-fill" : "bi bi-play-fill";
          }
        });
      }

      // =====================================
      // UPDATE TOMBOL REPEAT
      // =====================================
      updateRepeatUI() {
        if (!this.btnRepeat) return;

        this.btnRepeat.classList.toggle("aktif", this.repeatMode !== "off");

        this.btnRepeat.classList.toggle("repeat-one", this.repeatMode === "one");

        const label = {
          off: "Mati",
          all: "Semua Antrean",
          one: "Satu Lagu",
        };

        this.btnRepeat.title = `Ulangi: ${label[this.repeatMode]}`;
      }

      // =====================================
      // UPDATE VOLUME
      // =====================================
      updateVolumeUI() {
        if (!this.volumeBar || !this.iconVolume) return;

        this.updateSliderGradient(this.volumeBar);

        if (this.audio.muted || this.audio.volume === 0) {
          this.iconVolume.className = "bi bi-volume-mute-fill";
        } else if (this.audio.volume < 0.5) {
          this.iconVolume.className = "bi bi-volume-down-fill";
        } else {
          this.iconVolume.className = "bi bi-volume-up-fill";
        }
      }

      // =====================================
      // GRADASI SLIDER
      // =====================================
      updateSliderGradient(slider) {
        if (!slider) return;

        const min = parseFloat(slider.min) || 0;
        const max = parseFloat(slider.max) || 100;

        const val = ((parseFloat(slider.value) - min) / (max - min)) * 100;

        slider.style.background = `linear-gradient(to right, #35d5e8 ${val}%, #243352 ${val}%)`;
      }

      // =====================================
      // PARSE LIRIK REAL-TIME LRC
      // =====================================
      parseLirikLRC(teksLirik) {
        if (!teksLirik || teksLirik.trim() === "") {
          return [];
        }

        const baris = teksLirik.split(/\r?\n/);
        const hasil = [];

        const regexWaktu = /\[(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?\]/;

        baris.forEach((line) => {
          const match = line.match(regexWaktu);

          if (match) {
            const menit = parseInt(match[1], 10);
            const detik = parseInt(match[2], 10);

            const ms = match[3] ? parseInt(match[3].padEnd(3, "0"), 10) / 1000 : 0;

            const waktu = menit * 60 + detik + ms;
            const teks = line.replace(regexWaktu, "").trim();

            if (teks !== "") {
              hasil.push({
                waktu,
                teks,
              });
            }
          }
        });

        return hasil.sort((a, b) => a.waktu - b.waktu);
      }

      // =====================================
      // TAMPILKAN LIRIK
      // =====================================
      renderLirik(teksLirik) {
        if (!this.wadahBarisLirik || !this.statusLirikBadge) {
          return;
        }

        this.wadahBarisLirik.innerHTML = "";

        this.daftarLirikAktif = this.parseLirikLRC(teksLirik);

        if (this.daftarLirikAktif.length > 0) {
          this.statusLirikBadge.textContent = "Real-Time Sync";

          this.daftarLirikAktif.forEach((item, idx) => {
            const p = document.createElement("p");

            p.className = "baris-lirik";
            p.dataset.index = idx;
            p.textContent = item.teks;

            p.addEventListener("click", () => {
              const laguAktif = this.queue[this.currentIndex];

              if (!laguAktif || laguAktif.id !== this.laguSedangDilihat.id) {
                this.playSingleOrList([this.laguSedangDilihat], 0);
              }

              this.audio.currentTime = item.waktu;
            });

            this.wadahBarisLirik.appendChild(p);
          });
        } else if (teksLirik && teksLirik.trim() !== "") {
          this.statusLirikBadge.textContent = "Teks Lirik";

          const p = document.createElement("p");

          p.className = "lirik-statis";
          p.textContent = teksLirik;

          this.wadahBarisLirik.appendChild(p);
        } else {
          this.statusLirikBadge.textContent = "Belum Tersedia";

          this.wadahBarisLirik.innerHTML = '<p class="lirik-kosong">Lirik untuk lagu ini belum ditambahkan di database.</p>';
        }
      }

      // =====================================
      // SINKRONISASI LIRIK DENGAN AUDIO
      // =====================================
      sinkronkanLirik(waktuSaatIni) {
        const laguAktif = this.queue[this.currentIndex];

        if (this.daftarLirikAktif.length === 0 || !laguAktif || !this.laguSedangDilihat || laguAktif.id !== this.laguSedangDilihat.id || !this.wadahBarisLirik) {
          return;
        }

        let indeksAktif = -1;

        for (let i = 0; i < this.daftarLirikAktif.length; i++) {
          if (waktuSaatIni >= this.daftarLirikAktif[i].waktu) {
            indeksAktif = i;
          } else {
            break;
          }
        }

        this.wadahBarisLirik.querySelectorAll(".baris-lirik").forEach((el, idx) => {
          if (idx === indeksAktif) {
            if (!el.classList.contains("aktif")) {
              el.classList.add("aktif");

              el.scrollIntoView({
                behavior: "smooth",
                block: "center",
              });
            }
          } else {
            el.classList.remove("aktif");
          }
        });
      }

      // =====================================
      // UPDATE TOMBOL PUTAR DETAIL
      // =====================================
      updateTombolDetail() {
        if (!this.iconPutarDetail || !this.teksPutarDetail) {
          return;
        }

        const laguAktif = this.queue[this.currentIndex];

        const sedangDiputar = laguAktif && this.laguSedangDilihat && laguAktif.id === this.laguSedangDilihat.id && !this.audio.paused;

        this.iconPutarDetail.className = sedangDiputar ? "bi bi-pause-fill" : "bi bi-play-fill";

        this.teksPutarDetail.textContent = sedangDiputar ? "Jeda Lagu" : "Putar Lagu Ini";
      }

      // =====================================
      // BUKA PANEL DETAIL LAGU
      // =====================================
      bukaPanelDetail(song) {
        if (!song || !this.panelDetail || !this.lapisanDetail) {
          return;
        }

        this.laguSedangDilihat = song;

        if (this.detailJudul) {
          this.detailJudul.textContent = song.title;
        }

        if (this.detailArtis) {
          this.detailArtis.textContent = song.artist;
        }

        if (this.detailAlbum) {
          this.detailAlbum.textContent = song.album;
        }

        if (this.detailRilis) {
          this.detailRilis.textContent = song.release;
        }

        if (this.detailDurasi) {
          this.detailDurasi.textContent = song.duration;
        }

        if (this.detailBio) {
          this.detailBio.textContent = song.bio;
        }

        if (this.detailCover) {
          this.detailCover.innerHTML = song.cover ? `<img src="${song.cover}" alt="Cover">` : '<i class="bi bi-music-note-beamed"></i>';
        }

        this.renderLirik(song.lyrics);
        this.updateTombolDetail();

        this.panelDetail.classList.add("tampil");
        this.lapisanDetail.classList.add("tampil");
      }

      // =====================================
      // TUTUP PANEL DETAIL LAGU
      // =====================================
      tutupPanelDetail() {
        if (this.panelDetail) {
          this.panelDetail.classList.remove("tampil");
        }

        if (this.lapisanDetail) {
          this.lapisanDetail.classList.remove("tampil");
        }
      }

      // =====================================
      // FORMAT WAKTU AUDIO
      // =====================================
      formatWaktu(detik) {
        if (isNaN(detik) || detik < 0) {
          return "00:00";
        }

        const m = Math.floor(detik / 60);
        const s = Math.floor(detik % 60);

        return String(m).padStart(2, "0") + ":" + String(s).padStart(2, "0");
      }

      // =====================================
      // SIMPAN STATUS PLAYER
      // =====================================
      saveState() {
        localStorage.setItem(
          "sonora_player_state",
          JSON.stringify({
            queue: this.queue,
            currentIndex: this.currentIndex,
            isShuffle: this.isShuffle,
            repeatMode: this.repeatMode,
            volume: this.audio.volume,
            currentTime: this.audio.currentTime || 0,
          })
        );
      }

      // =====================================
      // PULIHKAN STATUS PLAYER
      // =====================================
      restoreState() {
        this.updateVolumeUI();

        const raw = localStorage.getItem("sonora_player_state");

        if (!raw) return;

        try {
          const state = JSON.parse(raw);

          this.queue = state.queue || [];
          this.isShuffle = Boolean(state.isShuffle);
          this.repeatMode = state.repeatMode || "off";

          this.audio.volume = state.volume ?? 0.85;

          if (this.volumeBar) {
            this.volumeBar.value = this.audio.volume;
          }

          if (this.btnShuffle) {
            this.btnShuffle.classList.toggle("aktif", this.isShuffle);
          }

          this.updateRepeatUI();
          this.updateVolumeUI();

          if (state.currentIndex >= 0 && this.queue[state.currentIndex]) {
            this.loadTrack(state.currentIndex, false);

            this.audio.addEventListener(
              "loadedmetadata",
              () => {
                if (state.currentTime && state.currentTime < this.audio.duration) {
                  this.audio.currentTime = state.currentTime;
                }
              },
              { once: true }
            );
          }
        } catch (err) {
          console.error("Gagal memulihkan player:", err);
        }
      }

      // =====================================
      // NAVIGASI SPA-LITE
      // Agar audio tidak berhenti saat pindah halaman
      // =====================================
      initSpaNavigation() {
        document.addEventListener("click", async (e) => {
          const link = e.target.closest("a");

          if (!link || !link.href || link.target === "_blank" || link.hasAttribute("download")) {
            return;
          }

          if (link.id === "tombolKeluar" || link.href.includes("logout.php")) {
            return;
          }

          const url = new URL(link.href);

          if (url.origin !== window.location.origin || !url.pathname.includes("/user/")) {
            return;
          }

          // Abaikan link yang hanya mengarah ke halaman saat ini
          if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) {
            return;
          }

          e.preventDefault();

          await this.navigateTo(url.href, true);
        });

        window.addEventListener("popstate", () => {
          this.navigateTo(window.location.href, false);
        });
      }

      // =====================================
      // PINDAH HALAMAN TANPA RELOAD PLAYER
      // PLAYER TETAP BERJALAN SAAT NAVIGASI
      // =====================================
      async navigateTo(url, pushHistory = true) {
        const mainLama = document.querySelector("main.konten-utama");

        if (!mainLama) {
          window.location.href = url;
          return;
        }

        try {
          const res = await fetch(url, {
            method: "GET",
            cache: "no-store",
            credentials: "same-origin",
          });

          if (!res.ok) {
            console.error("Gagal mengambil halaman:", res.status);
            return;
          }

          const html = await res.text();
          const doc = new DOMParser().parseFromString(html, "text/html");
          const mainBaru = doc.querySelector("main.konten-utama");

          if (!mainBaru) {
            console.error("Elemen main.konten-utama tidak ditemukan di halaman tujuan.");
            return;
          }

          // =====================================
          // HAPUS PLAYER DUPLIKAT DARI HALAMAN BARU
          // PLAYER ASLI TETAP DIPERTAHANKAN
          // =====================================

          const selectorPlayerDuplikat = ["#miniPlayer", "#drawerAntreanLagu", "#panelDetailLagu", "#lapisanDetailLagu"];

          selectorPlayerDuplikat.forEach((selector) => {
            mainBaru.querySelectorAll(selector).forEach((elemen) => {
              elemen.remove();
            });
          });

          // =====================================
          // SIMPAN REFERENSI PLAYER ASLI
          // =====================================

          const audioTetap = this.audio;

          if (!audioTetap || !document.body.contains(audioTetap) || audioTetap !== document.getElementById("audioUtama")) {
            console.error("Elemen audio SONORA tidak ditemukan.");
            return;
          }

          // =====================================
          // AMANKAN ELEMEN PLAYER DARI MAIN
          // =====================================

          const indukPlayer = mainLama.parentNode;

          if (!indukPlayer) {
            console.error("Induk elemen main tidak ditemukan.");
            return;
          }

          const daftarSelectorPlayer = ["#miniPlayer", "#drawerAntreanLagu", "#panelDetailLagu", "#lapisanDetailLagu"];

          const daftarPlayer = daftarSelectorPlayer.map((selector) => document.querySelector(selector)).filter((elemen) => elemen !== null);

          // Hindari memindahkan elemen anak secara terpisah
          // jika elemen tersebut sudah berada di dalam player lain.
          const playerUtama = daftarPlayer.filter((elemen) => {
            return !daftarPlayer.some((elemenLain) => {
              return elemenLain !== elemen && elemenLain.contains(elemen);
            });
          });

          // Pindahkan node yang sama, bukan membuat player baru.
          // Semua elemen player ditempatkan di luar main.
          playerUtama.forEach((elemen) => {
            if (mainLama.contains(elemen)) {
              indukPlayer.insertBefore(elemen, mainLama);
            }
          });

          // Pastikan audio masih menggunakan node yang sama.
          if (audioTetap !== document.getElementById("audioUtama") || !document.body.contains(audioTetap)) {
            console.error("Elemen audio berubah saat mengamankan player.");
            return;
          }

          // =====================================
          // MUAT CSS HALAMAN BARU
          // =====================================

          const daftarCSS = Array.from(doc.querySelectorAll('link[rel="stylesheet"]'));

          for (const styleBaru of daftarCSS) {
            const hrefBaru = styleBaru.getAttribute("href");

            if (!hrefBaru) continue;

            const urlCSS = new URL(hrefBaru, url).href;

            const sudahAda = Array.from(document.querySelectorAll('link[rel="stylesheet"]')).some((link) => link.href === urlCSS);

            if (!sudahAda) {
              await new Promise((resolve) => {
                const linkBaru = document.createElement("link");

                linkBaru.rel = "stylesheet";
                linkBaru.href = urlCSS;

                linkBaru.onload = resolve;
                linkBaru.onerror = () => {
                  console.error("CSS gagal dimuat:", urlCSS);
                  resolve();
                };

                document.head.appendChild(linkBaru);
              });
            }
          }

          // =====================================
          // MUAT INLINE STYLE HALAMAN BARU
          // =====================================

          doc.querySelectorAll("style").forEach((styleBaru) => {
            const isiStyle = styleBaru.textContent.trim();

            if (!isiStyle) return;

            const sudahAda = Array.from(document.querySelectorAll("style")).some((styleLama) => {
              return styleLama.textContent.trim() === isiStyle;
            });

            if (!sudahAda) {
              document.head.appendChild(styleBaru.cloneNode(true));
            }
          });

          // =====================================
          // GANTI ISI MAIN SAJA
          // PLAYER SUDAH BERADA DI LUAR MAIN
          // =====================================

          mainLama.innerHTML = mainBaru.innerHTML;

          mainLama.className = mainBaru.className;

          if (!mainLama.classList.contains("konten-dengan-player")) {
            mainLama.classList.add("konten-dengan-player");
          }

          document.title = doc.title;

          // =====================================
          // PERBARUI MENU AKTIF SIDEBAR
          // =====================================

          const targetPath = new URL(url, window.location.href).pathname.split("/").pop();

          document.querySelectorAll(".sidebar .tautan-menu").forEach((menu) => {
            const menuPath = new URL(menu.href, window.location.href).pathname.split("/").pop();

            menu.classList.toggle("aktif", menuPath === targetPath);
          });

          // =====================================
          // PERBARUI HISTORY
          // =====================================

          if (pushHistory) {
            history.pushState({}, "", url);
          }

          // =====================================
          // PASANG EVENT HALAMAN BARU
          // =====================================

          this.bindPageInteractions();
          // Inisialisasi ulang fitur halaman detail artis
          if (typeof window.initDetailArtis === "function") {
            window.initDetailArtis();
          }

          // =====================================
          // JALANKAN SCRIPT KHUSUS HALAMAN
          // =====================================

          doc.querySelectorAll("script[data-page-script]").forEach((scriptLama) => {
            const scriptBaru = document.createElement("script");

            Array.from(scriptLama.attributes).forEach((atribut) => {
              scriptBaru.setAttribute(atribut.name, atribut.value);
            });

            scriptBaru.textContent = scriptLama.textContent;

            document.body.appendChild(scriptBaru);
            scriptBaru.remove();
          });

          // =====================================
          // INISIALISASI HALAMAN
          // =====================================

          const pathHalaman = new URL(url, window.location.href).pathname;

          if (pathHalaman.endsWith("/playlist.php")) {
            window.initPlaylistPage?.();
          }

          if (pathHalaman.endsWith("/favorites.php")) {
            window.initFavoritesPage?.();
          }

          if (pathHalaman.endsWith("/riwayat-putar.php")) {
            if (typeof window.initRiwayatPutar === "function") {
              window.initRiwayatPutar();
            } else {
              let scriptRiwayat = document.querySelector("script[data-riwayat-putar]");

              if (!scriptRiwayat) {
                scriptRiwayat = document.createElement("script");

                scriptRiwayat.src = new URL("../assets/js/riwayat-putar.js", url).href;

                scriptRiwayat.dataset.riwayatPutar = "true";

                scriptRiwayat.onload = () => {
                  window.initRiwayatPutar?.();
                };

                scriptRiwayat.onerror = () => {
                  console.error("Gagal memuat riwayat-putar.js");
                };

                document.body.appendChild(scriptRiwayat);
              } else {
                window.initRiwayatPutar?.();
              }
            }
          }

          // =====================================
          // SINKRONISASI TAMPILAN PLAYER
          // =====================================

          this.syncCardUI();
          this.renderQueue();
          this.updateRepeatUI();
          this.updateVolumeUI();
          this.updateTombolDetail();

          // =====================================
          // TUTUP SIDEBAR MOBILE
          // =====================================

          document.getElementById("sidebar")?.classList.remove("tampil");
          document.getElementById("lapisanSidebar")?.classList.remove("tampil");

          // =====================================
          // VERIFIKASI AUDIO
          // =====================================

          if (audioTetap !== document.getElementById("audioUtama") || audioTetap !== this.audio) {
            console.error("Elemen audio SONORA berubah setelah navigasi.");
          } else {
            console.log("SONORA: Navigasi berhasil. Node audio tetap sama.");
          }
        } catch (err) {
          console.error("Gagal berpindah halaman:", err);

          // Jangan langsung reload halaman di sini,
          // karena reload akan menghentikan audio.
        }
      }
    }

    // =====================================
    // INISIALISASI PLAYER
    // =====================================
    function inisialisasiSonoraPlayer() {
      const audioUtama = document.getElementById("audioUtama");

      if (!audioUtama) {
        console.error("Elemen audioUtama tidak ditemukan!");
        return;
      }

      // Jangan membuat player baru jika instance
      // sebelumnya masih menggunakan elemen audio yang sama.
      if (window.sonoraPlayer && window.sonoraPlayer.audio === audioUtama) {
        return;
      }

      window.sonoraPlayer = new SonoraPersistentPlayer();
    }

    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", inisialisasiSonoraPlayer, { once: true });
    } else {
      inisialisasiSonoraPlayer();
    }
  })();
}
