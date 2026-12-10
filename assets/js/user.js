// =====================================
// SIDEBAR MOBILE & KONFIRMASI KELUAR
// =====================================
const tombolMenu = document.getElementById('tombolMenu');
const sidebar = document.getElementById('sidebar');
const lapisanSidebar = document.getElementById('lapisanSidebar');

if (tombolMenu && sidebar && lapisanSidebar) {
    tombolMenu.addEventListener('click', function () {
        sidebar.classList.toggle('tampil');
        lapisanSidebar.classList.toggle('tampil');
    });

    lapisanSidebar.addEventListener('click', function () {
        sidebar.classList.remove('tampil');
        lapisanSidebar.classList.remove('tampil');
    });

    document.querySelectorAll('.sidebar .tautan-menu').forEach(function (tautan) {
        tautan.addEventListener('click', function () {
            sidebar.classList.remove('tampil');
            lapisanSidebar.classList.remove('tampil');
        });
    });
}

const tombolKeluar = document.getElementById('tombolKeluar');
if (tombolKeluar) {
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
            customClass: { popup: 'peringatan-sonora' }
        }).then((hasil) => {
            if (hasil.isConfirmed) {
                localStorage.removeItem('sonora_player_state');
                window.location.href = tombolKeluar.href;
            }
        });
    });
}

// =====================================
// GRAFIK AKTIVITAS KOLEKSI USER
// =====================================
function initGrafikDashboard() {
    const elemenGrafik = document.getElementById('grafikKoleksiUser');
    if (!elemenGrafik || typeof Chart === 'undefined') return;

    const existingChart = Chart.getChart(elemenGrafik);
    if (existingChart) existingChart.destroy();

    const jumlahPlaylist = Number(elemenGrafik.dataset.playlist) || 0;
    const jumlahFavorit = Number(elemenGrafik.dataset.favorit) || 0;

    new Chart(elemenGrafik, {
        type: 'doughnut',
        data: {
            labels: ['Playlist', 'Lagu Favorit'],
            datasets: [{
                data: [jumlahPlaylist, jumlahFavorit],
                backgroundColor: ['#3998ff', '#f16b91'],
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
                        font: { family: 'DM Sans', size: 12 }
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
}

// =====================================
// MINI AUDIO PLAYER PERSISTEN & QUEUE
// =====================================
class SonoraPersistentPlayer {
    constructor() {
        this.audio = document.getElementById('audioUtama');
        if (!this.audio) return;

        this.queue = [];
        this.currentIndex = -1;
        this.isShuffle = false;
        this.repeatMode = 'off'; // 'off' | 'all' | 'one'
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

    cacheDOM() {
        this.miniPlayer = document.getElementById('miniPlayer');
        this.btnPlayPause = document.getElementById('btnPlayPause');
        this.iconPlayPause = document.getElementById('iconPlayPause');
        this.btnPrev = document.getElementById('btnPrev');
        this.btnNext = document.getElementById('btnNext');
        this.btnShuffle = document.getElementById('btnShuffle');
        this.btnRepeat = document.getElementById('btnRepeat');
        this.badgeRepeatOne = document.getElementById('badgeRepeatOne');

        this.playerTitle = document.getElementById('playerTitle');
        this.playerArtist = document.getElementById('playerArtist');
        this.playerCover = document.getElementById('playerCover');
        this.seekBar = document.getElementById('seekBar');
        this.waktuSekarang = document.getElementById('waktuSekarang');
        this.waktuTotal = document.getElementById('waktuTotal');

        this.btnMute = document.getElementById('btnMute');
        this.iconVolume = document.getElementById('iconVolume');
        this.volumeBar = document.getElementById('volumeBar');

        this.btnToggleAntrean = document.getElementById('btnToggleAntrean');
        this.drawerAntrean = document.getElementById('drawerAntreanLagu');
        this.daftarAntreanEl = document.getElementById('daftarAntrean');
        this.jumlahAntreanEl = document.getElementById('jumlahAntrean');
        this.badgeAntreanEl = document.getElementById('badgeAntrean');
        this.btnBersihkanAntrean = document.getElementById('btnBersihkanAntrean');

        // Drawer Detail & Lirik
        this.panelDetail = document.getElementById('panelDetailLagu');
        this.lapisanDetail = document.getElementById('lapisanDetailLagu');
        this.tutupDetail = document.getElementById('tutupDetailLagu');
        this.detailCover = document.getElementById('detailCover');
        this.detailJudul = document.getElementById('detailJudul');
        this.detailArtis = document.getElementById('detailArtis');
        this.detailAlbum = document.getElementById('detailAlbum');
        this.detailRilis = document.getElementById('detailRilis');
        this.detailDurasi = document.getElementById('detailDurasi');
        this.detailBio = document.getElementById('detailBio');
        this.wadahBarisLirik = document.getElementById('wadahBarisLirik');
        this.statusLirikBadge = document.getElementById('statusLirikBadge');
        this.btnPutarDariDetail = document.getElementById('btnPutarDariDetail');
        this.iconPutarDetail = document.getElementById('iconPutarDetail');
        this.teksPutarDetail = document.getElementById('teksPutarDetail');
    }

    extractSongFromCard(kartu) {
        return {
            id: String(kartu.dataset.id || ''),
            title: kartu.dataset.title || 'Tanpa Judul',
            artist: kartu.dataset.artist || 'Artis Tidak Diketahui',
            album: kartu.dataset.album || 'Single',
            release: kartu.dataset.release || 'Rilisan SONORA',
            duration: kartu.dataset.duration || '00:00',
            bio: kartu.dataset.bio || '',
            lyrics: kartu.dataset.lyrics || '',
            cover: kartu.dataset.cover || '',
            audio: kartu.dataset.audio || ''
        };
    }

    bindPlayerEvents() {
        this.btnPlayPause.addEventListener('click', () => this.togglePlay());
        this.btnNext.addEventListener('click', () => this.next(false));
        this.btnPrev.addEventListener('click', () => this.prev());

        // Shuffle
        this.btnShuffle.addEventListener('click', () => {
            this.isShuffle = !this.isShuffle;
            this.btnShuffle.classList.toggle('aktif', this.isShuffle);
            this.saveState();
        });

        // Repeat: off -> all -> one -> off
        this.btnRepeat.addEventListener('click', () => {
            const modes = ['off', 'all', 'one'];
            this.repeatMode = modes[(modes.indexOf(this.repeatMode) + 1) % modes.length];
            this.updateRepeatUI();
            this.saveState();
        });

        // Seek Bar (geser)
        this.seekBar.addEventListener('input', () => {
            this.isSeeking = true;
            if (!isNaN(this.audio.duration)) {
                const targetTime = (parseFloat(this.seekBar.value) / 100) * this.audio.duration;
                this.waktuSekarang.textContent = this.formatWaktu(targetTime);
                this.updateSliderGradient(this.seekBar);
            }
        });

        this.seekBar.addEventListener('change', () => {
            if (!isNaN(this.audio.duration)) {
                this.audio.currentTime = (parseFloat(this.seekBar.value) / 100) * this.audio.duration;
                this.sinkronkanLirik(this.audio.currentTime);
            }
            this.isSeeking = false;
            this.saveState();
        });

        // Volume & Mute
        this.volumeBar.addEventListener('input', () => {
            const vol = parseFloat(this.volumeBar.value);
            this.audio.volume = vol;
            this.audio.muted = vol === 0;
            if (vol > 0) this.lastVolume = vol;
            this.updateVolumeUI();
            this.saveState();
        });

        this.btnMute.addEventListener('click', () => {
            if (this.audio.muted || this.audio.volume === 0) {
                this.audio.muted = false;
                this.audio.volume = this.lastVolume || 0.85;
                this.volumeBar.value = this.audio.volume;
            } else {
                this.audio.muted = true;
                this.volumeBar.value = 0;
            }
            this.updateVolumeUI();
            this.saveState();
        });

        // Audio Events
        this.audio.addEventListener('play', () => {
            this.iconPlayPause.className = 'bi bi-pause-fill';
            this.syncCardUI();
            this.updateTombolDetail();
        });

        this.audio.addEventListener('pause', () => {
            this.iconPlayPause.className = 'bi bi-play-fill';
            this.syncCardUI();
            this.updateTombolDetail();
            this.saveState();
        });

        this.audio.addEventListener('loadedmetadata', () => {
            this.waktuTotal.textContent = this.formatWaktu(this.audio.duration);
        });

        this.audio.addEventListener('timeupdate', () => {
            if (!this.isSeeking && !isNaN(this.audio.duration) && this.audio.duration > 0) {
                const persen = (this.audio.currentTime / this.audio.duration) * 100;
                this.seekBar.value = persen;
                this.waktuSekarang.textContent = this.formatWaktu(this.audio.currentTime);
                this.updateSliderGradient(this.seekBar);
            }
            this.sinkronkanLirik(this.audio.currentTime);
        });

        this.audio.addEventListener('ended', () => {
            if (this.repeatMode === 'one') {
                this.audio.currentTime = 0;
                this.audio.play();
            } else {
                this.next(true);
            }
        });

        // Queue Drawer
        this.btnToggleAntrean.addEventListener('click', () => {
            this.drawerAntrean.classList.toggle('tampil');
        });

        this.btnBersihkanAntrean.addEventListener('click', () => {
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

        // Detail & Lirik Drawer
        document.getElementById('klikBukaDetailPlayer').addEventListener('click', () => {
            const laguAktif = this.queue[this.currentIndex];
            if (laguAktif) this.bukaPanelDetail(laguAktif);
        });

        document.getElementById('btnBukaDetailMini').addEventListener('click', () => {
            const laguAktif = this.queue[this.currentIndex];
            if (laguAktif) this.bukaPanelDetail(laguAktif);
        });

        this.btnPutarDariDetail.addEventListener('click', () => {
            if (!this.laguSedangDilihat) return;
            const laguAktif = this.queue[this.currentIndex];
            if (laguAktif && laguAktif.id === this.laguSedangDilihat.id) {
                this.togglePlay();
            } else {
                this.playSingleOrList([this.laguSedangDilihat], 0);
            }
        });

        this.tutupDetail.addEventListener('click', () => this.tutupPanelDetail());
        this.lapisanDetail.addEventListener('click', () => this.tutupPanelDetail());

        // Shortcut Keyboard: Spasi untuk Play / Pause global
        document.addEventListener('keydown', (e) => {
            if (e.code !== 'Space' && e.key !== ' ') return;

            // Jangan ganggu kalau user sedang ngetik di input pencarian / textarea
            const tag = document.activeElement?.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || document.activeElement?.isContentEditable) {
                return;
            }

            if (this.audio && this.audio.src) {
                e.preventDefault(); // Mencegah halaman scroll ke bawah atau klik ulang tombol yang fokus
                this.togglePlay();
            }
        });
    }

    // Bind event kartu lagu & tombol favorit di konten halaman (dipanggil ulang setelah pindah halaman)
    bindPageInteractions() {
        const semuaKartu = Array.from(document.querySelectorAll('.kartu-lagu-explore'));
        const daftarLaguHalaman = semuaKartu.map(k => this.extractSongFromCard(k));

        semuaKartu.forEach((kartu, idx) => {
            const song = daftarLaguHalaman[idx];

            const btnPutar = kartu.querySelector('.tombol-putar-kartu');

            if (btnPutar) {
                btnPutar.addEventListener('click', (e) => {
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

            const btnAntrean = kartu.querySelector('.tombol-antrean-kartu');
            if (btnAntrean) {
                btnAntrean.addEventListener('click', (e) => {
                    e.stopPropagation();
                    this.addToQueue(song);
                });
            }

            const btnDetail = kartu.querySelector('.tombol-detail-kartu');
            if (btnDetail) {
                btnDetail.addEventListener('click', (e) => {
                    e.stopPropagation();
                    this.bukaPanelDetail(song);
                });
            }

            const judulEl = kartu.querySelector('.judul-bisa-diklik');
            if (judulEl) {
                judulEl.addEventListener('click', () => this.bukaPanelDetail(song));
            }
        });

        // Tombol Love (Favorit)
        document.querySelectorAll('.tombol-love-kartu').forEach((btn) => {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                const songId = this.dataset.id;
                const ikon = this.querySelector('i');
                const formData = new FormData();
                formData.append('song_id', songId);

                fetch('toggle_favorite.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.favorited) {
                            btn.classList.add('aktif');
                            btn.title = 'Hapus dari Favorit';
                            ikon.className = 'bi bi-heart-fill';
                        } else {
                            btn.classList.remove('aktif');
                            btn.title = 'Tambah ke Favorit';
                            ikon.className = 'bi bi-heart';
                        }
                    });
            });
        });

        this.syncCardUI();
    }

    playSingleOrList(songs, startIndex = 0) {
        const target = songs[startIndex];
        if (!target || !target.audio) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: 'Audio tidak tersedia',
                    text: 'File audio untuk lagu ini belum diunggah.',
                    background: '#111c32',
                    color: '#ffffff',
                    confirmButtonColor: '#4778ff'
                });
            }
            return;
        }
        this.queue = songs.filter(s => s.audio);
        const validIndex = this.queue.findIndex(s => s.id === target.id);
        this.loadTrack(validIndex >= 0 ? validIndex : 0, true);
    }

    addToQueue(song) {
        if (!song || !song.audio) return;
        this.queue.push(song);
        if (this.currentIndex === -1) {
            this.loadTrack(0, true);
        } else {
            this.renderQueue();
            this.saveState();
        }
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `"${song.title}" masuk antrean`,
                showConfirmButton: false,
                timer: 1800,
                background: '#111c32',
                color: '#ffffff'
            });
        }
    }

    loadTrack(index, autoPlay = true) {
        if (index < 0 || index >= this.queue.length) return;
        this.currentIndex = index;
        const song = this.queue[index];

        this.playerTitle.textContent = song.title;
        this.playerArtist.textContent = song.artist;
        this.playerCover.innerHTML = song.cover
            ? `<img src="${song.cover}" alt="Cover">`
            : '<i class="bi bi-music-note-beamed"></i>';

        this.seekBar.value = 0;
        this.updateSliderGradient(this.seekBar);
        this.miniPlayer.classList.add('tampil');
        this.audio.src = song.audio;

        if (this.laguSedangDilihat && this.laguSedangDilihat.id === song.id) {
            this.renderLirik(song.lyrics);
        }

        this.renderQueue();
        this.syncCardUI();

        if (autoPlay) {
            this.audio.play();
        }
        this.saveState();
    }

    togglePlay() {
        if (!this.audio.src) return;
        if (this.audio.paused) {
            this.audio.play();
        } else {
            this.audio.pause();
        }
    }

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
        } else if (this.repeatMode === 'all' || !fromEnded) {
            this.loadTrack(0, true);
        } else {
            this.iconPlayPause.className = 'bi bi-play-fill';
            this.syncCardUI();
        }
    }

    prev() {
        if (this.queue.length === 0) return;
        if (this.audio.currentTime > 3) {
            this.audio.currentTime = 0;
            return;
        }
        const prevIdx = (this.currentIndex - 1 + this.queue.length) % this.queue.length;
        this.loadTrack(prevIdx, true);
    }

    renderQueue() {
        this.jumlahAntreanEl.textContent = this.queue.length;
        this.badgeAntreanEl.textContent = this.queue.length;

        if (this.queue.length === 0) {
            this.daftarAntreanEl.innerHTML = '<li class="antrean-kosong">Belum ada lagu dalam antrean.</li>';
            return;
        }

        this.daftarAntreanEl.innerHTML = '';
        this.queue.forEach((song, idx) => {
            const li = document.createElement('li');
            li.className = `item-antrean ${idx === this.currentIndex ? 'aktif' : ''}`;
            li.innerHTML = `
                <div class="info-item-antrean">
                    <strong>${song.title}</strong>
                    <small>${song.artist}</small>
                </div>
                <button type="button" class="hapus-item-antrean" title="Hapus dari antrean">
                    <i class="bi bi-x-lg"></i>
                </button>
            `;
            li.addEventListener('click', (e) => {
                if (e.target.closest('.hapus-item-antrean')) {
                    e.stopPropagation();
                    this.removeFromQueue(idx);
                } else {
                    this.loadTrack(idx, true);
                }
            });
            this.daftarAntreanEl.appendChild(li);
        });
    }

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
                this.audio.removeAttribute('src');
                this.playerTitle.textContent = 'Pilih lagu untuk diputar';
                this.playerArtist.textContent = 'SONORA Music Player';
            }
        }
        this.renderQueue();
        this.saveState();
    }

    syncCardUI() {
        const laguAktif = this.queue[this.currentIndex];
        document.querySelectorAll('.kartu-lagu-explore').forEach((kartu) => {
            const isAktif = laguAktif && String(kartu.dataset.id) === String(laguAktif.id);
            kartu.classList.toggle('sedang-diputar', Boolean(isAktif));
            const ikon = kartu.querySelector('.tombol-putar-kartu i');
            if (ikon) {
                ikon.className = (isAktif && !this.audio.paused) ? 'bi bi-pause-fill' : 'bi bi-play-fill';
            }
        });
    }

    updateRepeatUI() {
        this.btnRepeat.classList.toggle('aktif', this.repeatMode !== 'off');
        this.btnRepeat.classList.toggle('repeat-one', this.repeatMode === 'one');
        const label = { off: 'Mati', all: 'Semua Antrean', one: 'Satu Lagu' };
        this.btnRepeat.title = `Ulangi: ${label[this.repeatMode]}`;
    }

    updateVolumeUI() {
        this.updateSliderGradient(this.volumeBar);
        if (this.audio.muted || this.audio.volume === 0) {
            this.iconVolume.className = 'bi bi-volume-mute-fill';
        } else if (this.audio.volume < 0.5) {
            this.iconVolume.className = 'bi bi-volume-down-fill';
        } else {
            this.iconVolume.className = 'bi bi-volume-up-fill';
        }
    }

    updateSliderGradient(slider) {
        const min = parseFloat(slider.min) || 0;
        const max = parseFloat(slider.max) || 100;
        const val = ((parseFloat(slider.value) - min) / (max - min)) * 100;
        slider.style.background = `linear-gradient(to right, #35d5e8 ${val}%, #243352 ${val}%)`;
    }

    // Lirik Real-Time LRC
    parseLirikLRC(teksLirik) {
        if (!teksLirik || teksLirik.trim() === '') return [];
        const baris = teksLirik.split(/\r?\n/);
        const hasil = [];
        const regexWaktu = /\[(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?\]/;

        baris.forEach((line) => {
            const match = line.match(regexWaktu);
            if (match) {
                const menit = parseInt(match[1], 10);
                const detik = parseInt(match[2], 10);
                const ms = match[3] ? parseInt(match[3].padEnd(3, '0'), 10) / 1000 : 0;
                const waktu = menit * 60 + detik + ms;
                const teks = line.replace(regexWaktu, '').trim();
                if (teks !== '') hasil.push({ waktu, teks });
            }
        });
        return hasil.sort((a, b) => a.waktu - b.waktu);
    }

    renderLirik(teksLirik) {
        this.wadahBarisLirik.innerHTML = '';
        this.daftarLirikAktif = this.parseLirikLRC(teksLirik);

        if (this.daftarLirikAktif.length > 0) {
            this.statusLirikBadge.textContent = 'Real-Time Sync';
            this.daftarLirikAktif.forEach((item, idx) => {
                const p = document.createElement('p');
                p.className = 'baris-lirik';
                p.dataset.index = idx;
                p.textContent = item.teks;
                p.addEventListener('click', () => {
                    const laguAktif = this.queue[this.currentIndex];
                    if (!laguAktif || laguAktif.id !== this.laguSedangDilihat.id) {
                        this.playSingleOrList([this.laguSedangDilihat], 0);
                    }
                    this.audio.currentTime = item.waktu;
                });
                this.wadahBarisLirik.appendChild(p);
            });
        } else if (teksLirik && teksLirik.trim() !== '') {
            this.statusLirikBadge.textContent = 'Teks Lirik';
            const p = document.createElement('p');
            p.className = 'lirik-statis';
            p.textContent = teksLirik;
            this.wadahBarisLirik.appendChild(p);
        } else {
            this.statusLirikBadge.textContent = 'Belum Tersedia';
            this.wadahBarisLirik.innerHTML = '<p class="lirik-kosong">Lirik untuk lagu ini belum ditambahkan di database.</p>';
        }
    }

    sinkronkanLirik(waktuSaatIni) {
        const laguAktif = this.queue[this.currentIndex];
        if (this.daftarLirikAktif.length === 0 || !laguAktif || !this.laguSedangDilihat || laguAktif.id !== this.laguSedangDilihat.id) return;

        let indeksAktif = -1;
        for (let i = 0; i < this.daftarLirikAktif.length; i++) {
            if (waktuSaatIni >= this.daftarLirikAktif[i].waktu) indeksAktif = i;
            else break;
        }

        this.wadahBarisLirik.querySelectorAll('.baris-lirik').forEach((el, idx) => {
            if (idx === indeksAktif) {
                if (!el.classList.contains('aktif')) {
                    el.classList.add('aktif');
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } else {
                el.classList.remove('aktif');
            }
        });
    }

    updateTombolDetail() {
        const laguAktif = this.queue[this.currentIndex];
        const sedangDiputar = laguAktif && this.laguSedangDilihat && laguAktif.id === this.laguSedangDilihat.id && !this.audio.paused;
        this.iconPutarDetail.className = sedangDiputar ? 'bi bi-pause-fill' : 'bi bi-play-fill';
        this.teksPutarDetail.textContent = sedangDiputar ? 'Jeda Lagu' : 'Putar Lagu Ini';
    }

    bukaPanelDetail(song) {
        if (!song) return;
        this.laguSedangDilihat = song;
        this.detailJudul.textContent = song.title;
        this.detailArtis.textContent = song.artist;
        this.detailAlbum.textContent = song.album;
        this.detailRilis.textContent = song.release;
        this.detailDurasi.textContent = song.duration;
        this.detailBio.textContent = song.bio;
        this.detailCover.innerHTML = song.cover
            ? `<img src="${song.cover}" alt="Cover">`
            : '<i class="bi bi-music-note-beamed"></i>';

        this.renderLirik(song.lyrics);
        this.updateTombolDetail();
        this.panelDetail.classList.add('tampil');
        this.lapisanDetail.classList.add('tampil');
    }

    tutupPanelDetail() {
        this.panelDetail.classList.remove('tampil');
        this.lapisanDetail.classList.remove('tampil');
    }

    formatWaktu(detik) {
        if (isNaN(detik) || detik < 0) return '00:00';
        const m = Math.floor(detik / 60);
        const s = Math.floor(detik % 60);
        return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    }

    saveState() {
        localStorage.setItem('sonora_player_state', JSON.stringify({
            queue: this.queue,
            currentIndex: this.currentIndex,
            isShuffle: this.isShuffle,
            repeatMode: this.repeatMode,
            volume: this.audio.volume,
            currentTime: this.audio.currentTime || 0
        }));
    }

    restoreState() {
        this.updateVolumeUI();
        const raw = localStorage.getItem('sonora_player_state');
        if (!raw) return;

        try {
            const state = JSON.parse(raw);
            this.queue = state.queue || [];
            this.isShuffle = Boolean(state.isShuffle);
            this.repeatMode = state.repeatMode || 'off';
            this.audio.volume = state.volume ?? 0.85;
            this.volumeBar.value = this.audio.volume;

            this.btnShuffle.classList.toggle('aktif', this.isShuffle);
            this.updateRepeatUI();
            this.updateVolumeUI();

            if (state.currentIndex >= 0 && this.queue[state.currentIndex]) {
                this.loadTrack(state.currentIndex, false);
                this.audio.addEventListener('loadedmetadata', () => {
                    if (state.currentTime && state.currentTime < this.audio.duration) {
                        this.audio.currentTime = state.currentTime;
                    }
                }, { once: true });
            }
        } catch (err) {
            console.error('Gagal memulihkan player:', err);
        }
    }

    // Navigasi SPA-lite agar audio TIDAK berhenti saat pindah menu sidebar / link internal user
    initSpaNavigation() {
        document.addEventListener('click', async (e) => {
            const link = e.target.closest('a');
            if (!link || !link.href || link.target === '_blank') return;
            if (link.id === 'tombolKeluar' || link.href.includes('logout.php')) return;

            const url = new URL(link.href);
            if (url.origin !== window.location.origin || !url.pathname.includes('/user/')) return;

            e.preventDefault();
            await this.navigateTo(url.href, true);
        });

        window.addEventListener('popstate', () => {
            this.navigateTo(window.location.href, false);
        });
    }

    async navigateTo(url, pushHistory = true) {
        const mainLama = document.querySelector('main.konten-utama');
        if (!mainLama) {
            window.location.href = url;
            return;
        }

        try {
            const res = await fetch(url);
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const mainBaru = doc.querySelector('main.konten-utama');

            if (!mainBaru) {
                window.location.href = url;
                return;
            }

            mainLama.innerHTML = mainBaru.innerHTML;
            mainLama.className = mainBaru.className + ' konten-dengan-player';
            document.title = doc.title;

            // Update status menu aktif di sidebar
            const targetPath = new URL(url).pathname.split('/').pop();
            document.querySelectorAll('.sidebar .tautan-menu').forEach((menu) => {
                const menuPath = new URL(menu.href).pathname.split('/').pop();
                menu.classList.toggle('aktif', menuPath === targetPath);
            });

            if (pushHistory) history.pushState({}, '', url);

            this.bindPageInteractions();
            initGrafikDashboard();
        } catch (err) {
            window.location.href = url;
        }
    }
}

document.addEventListener('DOMContentLoaded', function () {
    initGrafikDashboard();
    window.sonoraPlayer = new SonoraPersistentPlayer();
});