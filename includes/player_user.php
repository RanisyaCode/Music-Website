<style>
/* =====================================
   MINI AUDIO PLAYER PERSISTEN & QUEUE
===================================== */
.konten-dengan-player {
    padding-bottom: 105px !important;
}

.mini-player {
    position: fixed !important;
    left: 255px !important;
    right: 0 !important;
    bottom: 0 !important;
    height: 86px !important;
    padding: 0 28px !important;
    background: rgba(13, 20, 38, 0.96) !important;
    backdrop-filter: blur(14px);
    border-top: 1px solid rgba(255, 255, 255, 0.08) !important;
    display: grid !important;
    grid-template-columns: 1.1fr 1.8fr 1.2fr !important;
    align-items: center !important;
    gap: 18px !important;
    z-index: 1050 !important;
}

.mini-player-info {
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    min-width: 0;
    cursor: pointer;
}

.mini-player-cover {
    width: 48px !important;
    height: 48px !important;
    border-radius: 10px !important;
    overflow: hidden;
    flex-shrink: 0;
    display: grid !important;
    place-items: center !important;
    background: linear-gradient(135deg, #1d2f58, #163d56);
    color: #35d5e8;
    font-size: 20px;
}

.mini-player-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.mini-player-teks {
    display: flex !important;
    flex-direction: column !important;
    min-width: 0;
}

.mini-player-teks strong {
    font-size: 13px;
    font-weight: 700;
    color: #f3f6ff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.mini-player-teks span {
    font-size: 11px;
    color: #8995ad;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Tengah */
.mini-player-tengah {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px !important;
}

.baris-tombol-kontrol {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 16px !important;
}

.tombol-kontrol-sekunder {
    position: relative !important;
    border: 0 !important;
    outline: none !important;
    background: transparent !important;
    box-shadow: none !important;
    color: #8995ad !important;
    font-size: 17px !important;
    cursor: pointer;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding: 4px !important;
    border-radius: 8px !important;
    transition: 0.2s;
}

.tombol-kontrol-sekunder:hover {
    color: #ffffff !important;
}

.tombol-kontrol-sekunder.aktif {
    color: #35d5e8 !important;
}

.lencana-repeat-satu {
    display: none !important;
    position: absolute;
    top: -2px;
    right: -4px;
    width: 13px;
    height: 13px;
    border-radius: 50%;
    background: #35d5e8;
    color: #081224;
    font-size: 9px;
    font-weight: 800;
    place-items: center;
}

.tombol-repeat.repeat-one .lencana-repeat-satu {
    display: grid !important;
}

.tombol-kontrol-utama {
    width: 38px !important;
    height: 38px !important;
    border-radius: 50% !important;
    border: 0 !important;
    background: linear-gradient(135deg, #4778ff, #35d5e8) !important;
    color: #071122 !important;
    font-size: 20px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    cursor: pointer;
    transition: 0.2s;
}

.tombol-kontrol-utama:hover {
    transform: scale(1.07);
}

.mini-player-progres {
    width: 100%;
    max-width: 520px;
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
}

.mini-player-progres span {
    font-size: 11px;
    color: #8995ad;
    min-width: 36px;
    text-align: center;
}

.mini-player input[type="range"] {
    -webkit-appearance: none;
    appearance: none;
    height: 4px;
    border-radius: 999px;
    background: #243352;
    outline: none;
    cursor: pointer;
}

#seekBar {
    flex: 1;
}

#volumeBar {
    width: 82px;
}

.mini-player input[type="range"]::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #35d5e8;
    cursor: pointer;
}

/* Kanan */
.mini-player-kanan {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: flex-end !important;
    gap: 14px !important;
}

.kontrol-volume {
    display: flex !important;
    align-items: center !important;
    gap: 6px !important;
}

.badge-antrean {
    position: absolute;
    top: -4px;
    right: -6px;
    min-width: 15px;
    height: 15px;
    padding: 0 4px;
    border-radius: 999px;
    background: #4778ff;
    color: #fff;
    font-size: 9px;
    font-weight: 700;
    display: grid;
    place-items: center;
}

.tombol-detail-player {
    border: 1px solid rgba(53, 213, 232, 0.3) !important;
    background: rgba(53, 213, 232, 0.1) !important;
    color: #35d5e8 !important;
    font-size: 11px !important;
    font-weight: 600;
    padding: 7px 12px !important;
    border-radius: 9px !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    cursor: pointer;
    white-space: nowrap;
    transition: 0.2s;
}

.tombol-detail-player:hover {
    background: rgba(53, 213, 232, 0.2) !important;
}

/* Drawer Antrean (Queue) */
.drawer-antrean-lagu {
    position: fixed;
    right: 28px;
    bottom: 98px;
    width: 330px;
    max-height: 400px;
    background: #10192e;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 16px;
    padding: 16px;
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.55);
    z-index: 1060;
    display: none;
    flex-direction: column;
}

.drawer-antrean-lagu.tampil {
    display: flex !important;
}

.header-antrean {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 12px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    margin-bottom: 10px;
}

.header-antrean span {
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 1.5px;
    color: #35d5e8;
}

.header-antrean h4 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 15px;
    margin: 2px 0 0;
    color: #fff;
}

.tombol-bersihkan-antrean {
    border: 0 !important;
    background: rgba(255, 255, 255, 0.06) !important;
    color: #8995ad !important;
    font-size: 11px;
    padding: 5px 10px;
    border-radius: 7px;
    cursor: pointer;
}

.tombol-bersihkan-antrean:hover {
    color: #ff7b7b !important;
}

.daftar-antrean {
    list-style: none;
    margin: 0;
    padding: 0;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.item-antrean {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 8px 10px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.02);
    cursor: pointer;
    transition: 0.2s;
}

.item-antrean:hover {
    background: rgba(71, 120, 255, 0.14);
}

.item-antrean.aktif {
    background: rgba(53, 213, 232, 0.14);
    border: 1px solid rgba(53, 213, 232, 0.3);
}

.info-item-antrean {
    min-width: 0;
    flex: 1;
}

.info-item-antrean strong {
    display: block;
    font-size: 12px;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.info-item-antrean small {
    font-size: 10px;
    color: #8995ad;
}

.hapus-item-antrean {
    border: 0 !important;
    background: transparent !important;
    color: #8995ad !important;
    font-size: 14px;
    cursor: pointer;
    padding: 2px 6px;
}

.hapus-item-antrean:hover {
    color: #ff7777 !important;
}

.antrean-kosong {
    text-align: center;
    color: #8995ad;
    font-size: 12px;
    padding: 22px 10px;
}

@media (max-width: 768px) {
    .mini-player {
        left: 0 !important;
        padding: 0 14px !important;
        grid-template-columns: 1fr 1.6fr auto !important;
        gap: 10px !important;
    }

    .kontrol-volume,
    .tombol-detail-player span {
        display: none !important;
    }
}
</style>

<!-- DRAWER / PANEL DETAIL LAGU & LIRIK REAL-TIME -->
<div class="lapisan-detail-lagu" id="lapisanDetailLagu"></div>

<aside class="panel-detail-lagu" id="panelDetailLagu">
    <div class="header-panel-detail">
        <span><i class="bi bi-soundwave"></i> DETAIL LAGU</span>
        <button type="button" class="tombol-tutup-detail" id="tutupDetailLagu" title="Tutup">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="isi-panel-detail">
        <div class="hero-detail-lagu">
            <div class="cover-detail-besar" id="detailCover">
                <i class="bi bi-music-note-beamed"></i>
            </div>
            <h3 id="detailJudul">-</h3>
            <p class="detail-artis-utama" id="detailArtis">-</p>

            <button type="button" class="tombol-putar-detail" id="btnPutarDariDetail">
                <i class="bi bi-play-fill" id="iconPutarDetail"></i>
                <span id="teksPutarDetail">Putar Lagu Ini</span>
            </button>
        </div>

        <div class="kotak-info-detail">
            <div class="baris-info-detail">
                <span><i class="bi bi-disc"></i> Album</span>
                <strong id="detailAlbum">-</strong>
            </div>
            <div class="baris-info-detail">
                <span><i class="bi bi-calendar3"></i> Tanggal Rilis</span>
                <strong id="detailRilis">-</strong>
            </div>
            <div class="baris-info-detail">
                <span><i class="bi bi-clock"></i> Durasi</span>
                <strong id="detailDurasi">-</strong>
            </div>
        </div>

        <div class="kotak-lirik-realtime">
            <div class="judul-lirik-realtime">
                <span><i class="bi bi-chat-quote-fill"></i> LIRIK REAL-TIME</span>
                <small id="statusLirikBadge">Tersinkronisasi</small>
            </div>
            <div class="wadah-baris-lirik" id="wadahBarisLirik">
                <p class="lirik-kosong">Pilih dan putar lagu untuk melihat lirik.</p>
            </div>
        </div>

        <div class="kotak-bio-artis">
            <span><i class="bi bi-person-lines-fill"></i> TENTANG ARTIS</span>
            <p id="detailBio">-</p>
        </div>
    </div>
</aside>

<!-- DRAWER ANTREAN LAGU (QUEUE) -->
<div class="drawer-antrean-lagu" id="drawerAntreanLagu">
    <div class="header-antrean">
        <div>
            <span>UP NEXT</span>
            <h4>Antrean Lagu (<span id="jumlahAntrean">0</span>)</h4>
        </div>
        <button type="button" class="tombol-bersihkan-antrean" id="btnBersihkanAntrean" title="Hapus antrean lain">
            Bersihkan
        </button>
    </div>
    <ul class="daftar-antrean" id="daftarAntrean">
        <li class="antrean-kosong">Belum ada lagu dalam antrean.</li>
    </ul>
</div>

<!-- MINI AUDIO PLAYER PERSISTEN BAWAH -->
<div class="mini-player" id="miniPlayer">
    <div class="mini-player-info" id="klikBukaDetailPlayer" title="Klik untuk melihat detail & lirik lagu">
        <div class="mini-player-cover" id="playerCover">
            <i class="bi bi-music-note-beamed"></i>
        </div>
        <div class="mini-player-teks">
            <strong id="playerTitle">Pilih lagu untuk diputar</strong>
            <span id="playerArtist">SONORA Music Player</span>
        </div>
    </div>

    <div class="mini-player-tengah">
        <div class="baris-tombol-kontrol">
            <button type="button" class="tombol-kontrol-sekunder" id="btnShuffle" title="Acak (Shuffle)">
                <i class="bi bi-shuffle"></i>
            </button>

            <button type="button" class="tombol-kontrol-sekunder" id="btnPrev" title="Lagu Sebelumnya">
                <i class="bi bi-skip-start-fill"></i>
            </button>

            <button type="button" class="tombol-kontrol-utama" id="btnPlayPause" title="Putar / Jeda">
                <i class="bi bi-play-fill" id="iconPlayPause"></i>
            </button>

            <button type="button" class="tombol-kontrol-sekunder" id="btnNext" title="Lagu Berikutnya">
                <i class="bi bi-skip-end-fill"></i>
            </button>

            <button type="button" class="tombol-kontrol-sekunder tombol-repeat" id="btnRepeat" title="Ulangi: Mati">
                <i class="bi bi-repeat" id="iconRepeat"></i>
                <span class="lencana-repeat-satu" id="badgeRepeatOne">1</span>
            </button>
        </div>

        <div class="mini-player-progres">
            <span id="waktuSekarang">00:00</span>
            <input type="range" id="seekBar" value="0" min="0" max="100" step="0.1">
            <span id="waktuTotal">00:00</span>
        </div>
    </div>

    <div class="mini-player-kanan">
        <button type="button" class="tombol-kontrol-sekunder tombol-antrean" id="btnToggleAntrean" title="Antrean Lagu">
            <i class="bi bi-list-ul"></i>
            <span class="badge-antrean" id="badgeAntrean">0</span>
        </button>

        <div class="kontrol-volume">
            <button type="button" class="tombol-kontrol-sekunder" id="btnMute" title="Bisukan / Suarakan">
                <i class="bi bi-volume-up-fill" id="iconVolume"></i>
            </button>
            <input type="range" id="volumeBar" min="0" max="1" step="0.01" value="0.85" title="Volume">
        </div>

        <button type="button" class="tombol-detail-player" id="btnBukaDetailMini" title="Detail Lagu & Lirik">
            <i class="bi bi-music-note-list"></i>
            <span>Detail & Lirik</span>
        </button>
    </div>

    <audio
        id="audioUtama"
        preload="metadata"
        data-riwayat-url="<?= rtrim(SONORA_URL, '/') ?>/user/catat-riwayat.php"
    ></audio>
</div>