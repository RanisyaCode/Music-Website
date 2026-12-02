// KONFIRMASI HAPUS PENGGUNA
document.querySelectorAll('.form-hapus-pengguna').forEach(function(form) {

    form.addEventListener('submit', function(event) {

        event.preventDefault();

        Swal.fire({
            title: 'Hapus Pengguna?',
            text: 'Akun ini akan dihapus dari SONORA.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ff5263',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            background: '#111c33',
            color: '#f4f7ff'
        }).then(function(hasil) {

            if (hasil.isConfirmed) {
                form.submit();
            }

        });

    });

});


// NOTIFIKASI HASIL CRUD
const parameterURL = new URLSearchParams(window.location.search);
const statusPengguna = parameterURL.get('status');

if (statusPengguna) {

    let judul = '';
    let pesan = '';
    let ikon = 'success';

    if (statusPengguna === 'berhasil_tambah') {
        judul = 'Berhasil!';
        pesan = 'Pengguna baru berhasil ditambahkan.';
    }

    else if (statusPengguna === 'berhasil_edit') {
        judul = 'Berhasil!';
        pesan = 'Data pengguna berhasil diperbarui.';
    }

    else if (statusPengguna === 'berhasil_hapus') {
        judul = 'Berhasil!';
        pesan = 'Pengguna berhasil dihapus.';
    }

    else if (statusPengguna === 'hapus_diri_sendiri') {
        judul = 'Tidak Bisa Dihapus!';
        pesan = 'Kamu tidak bisa menghapus akun sendiri.';
        ikon = 'warning';
    }

    else if (statusPengguna === 'tidak_ditemukan') {
        judul = 'Data Tidak Ditemukan!';
        pesan = 'Pengguna yang dipilih tidak tersedia.';
        ikon = 'warning';
    }

    else if (statusPengguna === 'hapus_gagal') {
        judul = 'Gagal!';
        pesan = 'Pengguna gagal dihapus. Data mungkin masih digunakan.';
        ikon = 'error';
    }

    if (judul !== '') {

        Swal.fire({
            title: judul,
            text: pesan,
            icon: ikon,
            confirmButtonColor: '#43b8ff',
            background: '#111c33',
            color: '#f4f7ff'
        }).then(function() {

            // Menghilangkan status dari URL
            window.history.replaceState(
                {},
                document.title,
                window.location.pathname
            );

        });

    }

}
