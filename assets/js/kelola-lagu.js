
// ========================================
// NOTIFIKASI HASIL PROSES LAGU
// ========================================

const parameter = new URLSearchParams(window.location.search);
const status = parameter.get('status');

const pengaturanNotifikasi = {
    background: '#111c30',
    color: '#ffffff',
    confirmButtonColor: '#3998ff',
    confirmButtonText: 'Oke'
};

const daftarNotifikasi = {
    berhasil_tambah: {
        icon: 'success',
        title: 'Berhasil!',
        text: 'Lagu baru berhasil ditambahkan.'
    },
    berhasil_edit: {
        icon: 'success',
        title: 'Berhasil!',
        text: 'Data lagu berhasil diperbarui.'
    },
    berhasil_hapus: {
        icon: 'success',
        title: 'Berhasil!',
        text: 'Lagu berhasil dihapus dari koleksi.'
    },
    gagal_hapus: {
        icon: 'error',
        title: 'Gagal!',
        text: 'Lagu gagal dihapus. Silakan coba kembali.',
        confirmButtonColor: '#e74c3c'
    }
};

if (status && daftarNotifikasi[status]) {
    Swal.fire({
        ...pengaturanNotifikasi,
        ...daftarNotifikasi[status]
    });

    window.history.replaceState(
        {},
        document.title,
        window.location.pathname
    );
}


// ========================================
// KONFIRMASI HAPUS LAGU
// ========================================

document.querySelectorAll('.form-hapus-lagu').forEach(function(form) {

    form.addEventListener('submit', function(event) {
        event.preventDefault();

        Swal.fire({
            title: 'Hapus Lagu?',
            text: 'Lagu ini akan dihapus dari koleksi SONORA.',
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


// ========================================
// NOTIFIKASI KESALAHAN FORM
// ========================================

const pesanError = document.getElementById('pesanErrorLagu');

if (pesanError) {
    Swal.fire({
        icon: 'error',
        title: 'Oops, Terjadi Kesalahan!',
        text: pesanError.dataset.pesan,
        confirmButtonText: 'Mengerti',
        confirmButtonColor: '#e74c3c',
        background: '#111c30',
        color: '#ffffff'
    });
}
