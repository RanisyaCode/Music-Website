
document.addEventListener('DOMContentLoaded', function () {

    const kolomCari = document.getElementById('cariRiwayat');
    const filterWaktu = document.getElementById('filterRiwayat');
    const tombolHapus = document.getElementById('hapusPencarian');
    const tombolReset = document.getElementById('resetFilterRiwayat');

    const daftarRiwayat = document.getElementById('daftarRiwayat');
    const hasilKosong = document.getElementById('hasilKosongFilter');
    const jumlahHasil = document.getElementById('jumlahHasilRiwayat');

    if (
        !kolomCari ||
        !filterWaktu ||
        !daftarRiwayat
    ) {
        return;
    }

    const semuaLagu = Array.from(
        daftarRiwayat.querySelectorAll('.item-riwayat')
    );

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
                }

                else if (pilihanWaktu === '7-hari') {
                    cocokWaktu =
                        tanggal >= awal7Hari &&
                        tanggal <= sekarang;
                }

                else if (pilihanWaktu === '30-hari') {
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
                'Menampilkan ' + jumlahTampil + ' dari ' +
                semuaLagu.length + ' riwayat';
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

});
