/* =========================================
   KONFIRMASI HAPUS ALBUM
========================================= */

document.querySelectorAll(".tombol-hapus-album").forEach(function (tombol) {
    tombol.addEventListener("click", function () {
        const idAlbum = this.dataset.id;
        const namaAlbum = this.dataset.nama;

        Swal.fire({
            title: "Yakin ingin menghapus album?",
            html: `Album <strong>${escapeHtml(namaAlbum)}</strong> akan dihapus dari SONORA.`,
            icon: "warning",

            showCancelButton: true,
            confirmButtonText: "Ya, Hapus",
            cancelButtonText: "Batal",

            confirmButtonColor: "#e74c5b",
            cancelButtonColor: "#344968",

            background: "#111c30",
            color: "#f4f7ff",
            iconColor: "#ffbd77",

            reverseButtons: true,
            focusCancel: true,

            customClass: {
                popup: "sonora-alert",
                confirmButton: "sonora-confirm",
                cancelButton: "sonora-cancel"
            }
        }).then(function (hasil) {
            if (hasil.isConfirmed) {
                const form = document.createElement("form");

                form.method = "POST";
                form.action = "delete.php";

                const input = document.createElement("input");
                input.type = "hidden";
                input.name = "id";
                input.value = idAlbum;

                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        });
    });
});


/* =========================================
   AMANKAN TEKS NAMA ALBUM
========================================= */

function escapeHtml(teks) {
    return String(teks).replace(/[&<>"']/g, function (karakter) {
        const karakterAman = {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        };

        return karakterAman[karakter];
    });
}


/* =========================================
   NOTIFIKASI HASIL AKSI ALBUM
========================================= */

document.addEventListener("DOMContentLoaded", function () {
    const pesanAlbum = document.getElementById("pesan-album");

    if (!pesanAlbum) return;

    const status = pesanAlbum.dataset.status;

    const daftarPesan = {
        deleted: {
            icon: "success",
            title: "Album Berhasil Dihapus!",
            text: "Album berhasil dihapus dari koleksi SONORA.",
            confirmButtonColor: "#1b9b68",
            confirmButtonText: "Oke"
        },

        error: {
            icon: "error",
            title: "Gagal Menghapus Album!",
            text: "Terjadi kesalahan saat menghapus album.",
            confirmButtonColor: "#d94b4b",
            confirmButtonText: "Tutup"
        },

        notfound: {
            icon: "warning",
            title: "Album Tidak Ditemukan!",
            text: "Album mungkin sudah dihapus atau tidak tersedia.",
            confirmButtonColor: "#477cff",
            confirmButtonText: "Oke"
        },

        invalid: {
            icon: "error",
            title: "Permintaan Tidak Valid!",
            text: "ID album tidak valid.",
            confirmButtonColor: "#d94b4b",
            confirmButtonText: "Tutup"
        },

        berhasil_tambah: {
            icon: "success",
            title: "Album Berhasil Ditambahkan!",
            text: "Album baru berhasil ditambahkan ke SONORA.",
            confirmButtonColor: "#1b9b68",
            confirmButtonText: "Oke"
        },

        berhasil_edit: {
            icon: "success",
            title: "Album Berhasil Diperbarui!",
            text: "Informasi album berhasil diperbarui.",
            confirmButtonColor: "#1b9b68",
            confirmButtonText: "Oke"
        }
    };

    if (daftarPesan[status]) {
        Swal.fire({
            ...daftarPesan[status],
            background: "#111c30",
            color: "#f4f7ff",
            customClass: {
                popup: "sonora-alert",
                confirmButton: "sonora-confirm"
            }
        }).then(function () {
            // Bersihkan parameter status dari URL
            const url = new URL(window.location.href);
            url.searchParams.delete("status");

            window.history.replaceState({}, document.title, url.pathname + url.search);
        });
    }
});
