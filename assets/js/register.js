
const jenisAkun = document.getElementById("jenis-akun");
const formArtis = document.getElementById("form-data-artis");
const namaPanggung = document.getElementById("nama-panggung");

function aturFormPendaftaran() {

    if (jenisAkun.value === "artist") {

        formArtis.hidden = false;
        namaPanggung.required = true;

    } else {

        formArtis.hidden = true;
        namaPanggung.required = false;
    }
}

// Jalankan saat halaman dibuka
aturFormPendaftaran();

// Jalankan ketika pilihan akun berubah
jenisAkun.addEventListener("change", aturFormPendaftaran);
