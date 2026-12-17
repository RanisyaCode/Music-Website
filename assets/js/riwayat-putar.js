
(function () {

    // =====================================
    // INISIALISASI FILTER RIWAYAT
    // =====================================
    window.initRiwayatPutar = function () {

        const kolomCari = document.getElementById('cariRiwayat');
        const filterWaktu = document.getElementById('filterRiwayat');
        const tombolHapus = document.getElementById('hapusPencarian');
        const tombolReset = document.getElementById('resetFilterRiwayat');

        const daftarRiwayat = document.getElementById('daftarRiwayat');
        const hasilKosong = document.getElementById('hasilKosongFilter');
        const jumlahHasil = document.getElementById('jumlahHasilRiwayat');

        if (!kolomCari || !filterWaktu || !daftarRiwayat) {
            return;
        }

        // Mencegah event terpasang berkali-kali
        if (daftarRiwayat.dataset.filterAktif === 'true') {
            return;
        }

        daftarRiwayat.dataset.filterAktif = 'true';

        function formatTanggal(tanggal) {
            const bagian = tanggal.split('-');

            if (bagian.length !== 3) {
                return null;
            }

            return new Date(
                Number(bagian[0]),
                Number(bagian[1]) - 1,
                Number(bagian[2])
            );
        }

        function tanggalLokalSekarang() {
            const sekarang = new Date();

            return new Date(
                sekarang.getFullYear(),
                sekarang.getMonth(),
                sekarang.getDate()
            );
        }

        function terapkanFilter() {

            const semuaLagu = Array.from(
                daftarRiwayat.querySelectorAll('.item-riwayat')
            );

            const kataKunci = kolomCari.value
                .trim()
                .toLocaleLowerCase('id-ID');

            const pilihanWaktu = filterWaktu.value;
            const sekarang = tanggalLokalSekarang();

            const awalHariIni = new Date(sekarang);
            const awal7Hari = new Date(sekarang);
            const awal30Hari = new Date(sekarang);

            awal7Hari.setDate(sekarang.getDate() - 6);
            awal30Hari.setDate(sekarang.getDate() - 29);

            let jumlahTampil = 0;

            semuaLagu.forEach(function (lagu) {

                const judul = (
                    lagu.dataset.judul || ''
                ).toLocaleLowerCase('id-ID');

                const artis = (
                    lagu.dataset.artis || ''
                ).toLocaleLowerCase('id-ID');

                const album = (
                    lagu.dataset.album || ''
                ).toLocaleLowerCase('id-ID');

                const tanggal = formatTanggal(
                    lagu.dataset.tanggal || ''
                );

                const cocokPencarian =
                    judul.includes(kataKunci) ||
                    artis.includes(kataKunci) ||
                    album.includes(kataKunci);

                let cocokWaktu = true;

                if (tanggal) {

                    if (pilihanWaktu === 'hari-ini') {
                        cocokWaktu =
                            tanggal.getTime() === awalHariIni.getTime();
                    } else if (pilihanWaktu === '7-hari') {
                        cocokWaktu =
                            tanggal >= awal7Hari &&
                            tanggal <= sekarang;
                    } else if (pilihanWaktu === '30-hari') {
                        cocokWaktu =
                            tanggal >= awal30Hari &&
                            tanggal <= sekarang;
                    }
                }

                const tampil = cocokPencarian && cocokWaktu;

                lagu.style.display = tampil ? 'grid' : 'none';

                if (tampil) {
                    jumlahTampil++;

                    const nomor = lagu.querySelector('.nomor-riwayat');

                    if (nomor) {
                        nomor.textContent = jumlahTampil;
                    }
                }
            });

            if (hasilKosong) {
                hasilKosong.hidden = jumlahTampil !== 0;
            }

            if (jumlahHasil) {
                jumlahHasil.textContent =
                    'Menampilkan ' + jumlahTampil +
                    ' dari ' + semuaLagu.length + ' riwayat';
            }

            if (tombolHapus) {
                tombolHapus.hidden = kolomCari.value.length === 0;
            }
        }

        kolomCari.addEventListener('input', terapkanFilter);
        filterWaktu.addEventListener('change', terapkanFilter);

        if (tombolHapus) {
            tombolHapus.addEventListener('click', function () {
                kolomCari.value = '';
                kolomCari.focus();
                terapkanFilter();
            });
        }

        if (tombolReset) {
            tombolReset.addEventListener('click', function () {
                kolomCari.value = '';
                filterWaktu.value = 'semua';
                terapkanFilter();
            });
        }

        terapkanFilter();
    };


    // =====================================
    // PERBARUI DATA RIWAYAT DARI SERVER
    // =====================================
    window.refreshRiwayatPutar = async function () {

        const kontenLama = document.querySelector('.konten-riwayat');

        // Tidak sedang membuka halaman riwayat
        if (!kontenLama) {
            return;
        }

        try {
            const response = await fetch(window.location.href, {
                method: 'GET',
                cache: 'no-store',
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error('Gagal mengambil data riwayat.');
            }

            const html = await response.text();

            const dokumen = new DOMParser().parseFromString(
                html,
                'text/html'
            );

            const kontenBaru = dokumen.querySelector('.konten-riwayat');

            if (!kontenBaru) {
                return;
            }

            // Simpan filter yang sedang digunakan
            const pencarianLama =
                document.getElementById('cariRiwayat')?.value || '';

            const filterLama =
                document.getElementById('filterRiwayat')?.value || 'semua';

            // Ganti isi riwayat tanpa me-reload player
            kontenLama.replaceWith(kontenBaru);

            // Kembalikan pilihan filter
            const pencarianBaru =
                document.getElementById('cariRiwayat');

            const filterBaru =
                document.getElementById('filterRiwayat');

            if (pencarianBaru) {
                pencarianBaru.value = pencarianLama;
            }

            if (filterBaru) {
                filterBaru.value = filterLama;
            }

            window.initRiwayatPutar();

        } catch (error) {
            console.error('Gagal memperbarui riwayat:', error);
        }
    };


    // =====================================
    // DENGARKAN EVENT RIWAYAT DIPERBARUI
    // =====================================
    window.addEventListener(
        'sonora:riwayat-diperbarui',
        function () {
            window.refreshRiwayatPutar();
        }
    );


    // =====================================
    // JALANKAN SAAT HALAMAN PERTAMA DIBUKA
    // =====================================
    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            window.initRiwayatPutar
        );
    } else {
        window.initRiwayatPutar();
    }

})();
