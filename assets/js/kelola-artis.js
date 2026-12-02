
const parameterArtis = new URLSearchParams(window.location.search);
const statusArtis = parameterArtis.get('status');

const pengaturanArtis = {
    background: '#111c30',
    color: '#ffffff',
    confirmButtonColor: '#3998ff',
    confirmButtonText: 'Oke'
};

const notifikasiArtis = {
    berhasil_tambah: {
        icon: 'success',
        title: 'Berhasil!',
        text: 'Artis baru berhasil ditambahkan.'
    },
    berhasil_edit: {
        icon: 'success',
        title: 'Berhasil!',
        text: 'Data artis berhasil diperbarui.'
    },
    berhasil_hapus: {
        icon: 'success',
        title: 'Berhasil!',
        text: 'Artis berhasil dihapus.'
    },
    gagal_hapus: {
        icon: 'error',
        title: 'Gagal!',
        text: 'Artis gagal dihapus. Silakan coba kembali.',
        confirmButtonColor: '#e74c3c'
    }
};

if (statusArtis && notifikasiArtis[statusArtis]) {
    Swal.fire({
        ...pengaturanArtis,
        ...notifikasiArtis[statusArtis]
    });

    window.history.replaceState(
        {},
        document.title,
        window.location.pathname
    );
}

// KONFIRMASI HAPUS ARTIS
document.querySelectorAll('.form-hapus-artis').forEach(function(form) {
    form.addEventListener('submit', function(event) {
        event.preventDefault();

        Swal.fire({
            title: 'Hapus Artis?',
            text: 'Artis ini akan dihapus dari koleksi SONORA.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#e74c3c',
            cancelButtonColor: '#34425f',
            reverseButtons: true,
            background: '#111c30',
            color: '#ffffff'
        }).then(function(hasil) {
            if (hasil.isConfirmed) {
                form.submit();
            }
        });
    });
});

// NOTIFIKASI ERROR FORM
const pesanErrorArtis = document.getElementById('pesanErrorArtis');

if (pesanErrorArtis) {
    Swal.fire({
        icon: 'error',
        title: 'Oops, Terjadi Kesalahan!',
        text: pesanErrorArtis.dataset.pesan,
        confirmButtonText: 'Mengerti',
        confirmButtonColor: '#e74c3c',
        background: '#111c30',
        color: '#ffffff'
    });
}

// KONFIRMASI PERSETUJUAN DAN PENOLAKAN ARTIS
document.querySelectorAll(".form-konfirmasi-status").forEach((form) => {

    form.addEventListener("submit", function (event) {

        event.preventDefault();

        const judul = this.dataset.judul;
        const pesan = this.dataset.pesan;
        const tombolSetuju = this.action.includes("approve.php");

        Swal.fire({
            title: judul,
            text: pesan,
            icon: "question",
            showCancelButton: true,
            confirmButtonText: tombolSetuju ? "Ya, Setujui" : "Ya, Tolak",
            cancelButtonText: "Batal",
            reverseButtons: true,
            background: "#111c30",
            color: "#f4f7ff",
            confirmButtonColor: tombolSetuju ? "#1b9b68" : "#d94b4b",
            cancelButtonColor: "#34445f"
        }).then((hasil) => {

            if (hasil.isConfirmed) {

                Swal.fire({
                    title: "Sedang Memproses...",
                    text: "Mohon tunggu sebentar.",
                    background: "#111c30",
                    color: "#f4f7ff",
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                setTimeout(() => {
                    form.submit();
                }, 300);

            }

        });

    });

});