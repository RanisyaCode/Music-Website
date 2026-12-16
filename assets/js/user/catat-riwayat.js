
document.addEventListener('DOMContentLoaded', function () {

    const audio = document.getElementById('audioUtama');

    if (!audio) {
        return;
    }

    let laguTerakhirTercatat = null;
    let laguSedangDiproses = null;

    // ==========================================
    // CATAT RIWAYAT KETIKA AUDIO MULAI BERMAIN
    // ==========================================
    audio.addEventListener('playing', async function () {

        const songId = audio.dataset.songId;

        if (!songId) {
            return;
        }

        // Jangan catat lagu yang sama berulang kali
        // ketika pengguna hanya melakukan pause dan play.
        if (
            laguTerakhirTercatat === songId ||
            laguSedangDiproses === songId
        ) {
            return;
        }

        laguSedangDiproses = songId;

        const formData = new FormData();
        formData.append('song_id', songId);

        try {

            const response = await fetch('catat-riwayat.php', {
                method: 'POST',
                body: formData
            });

            const hasil = await response.json();

            if (!response.ok || hasil.status !== 'berhasil') {
                throw new Error(
                    hasil.pesan || 'Gagal menyimpan riwayat.'
                );
            }

            laguTerakhirTercatat = songId;

            console.log(
                'Riwayat berhasil dicatat:',
                songId
            );

            // Beri tahu halaman lain jika diperlukan.
            document.dispatchEvent(
                new CustomEvent('riwayatBerubah', {
                    detail: {
                        songId: songId
                    }
                })
            );

        } catch (error) {

            console.error(
                'Gagal mencatat riwayat:',
                error
            );

        } finally {

            if (laguSedangDiproses === songId) {
                laguSedangDiproses = null;
            }
        }
    });

    // ==========================================
    // RESET SAAT LAGU SELESAI
    // ==========================================
    audio.addEventListener('ended', function () {

        laguTerakhirTercatat = null;
        laguSedangDiproses = null;

    });

});
