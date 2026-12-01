
document.addEventListener("DOMContentLoaded", function () {

    const tombolHapus = document.querySelectorAll(".tombol-hapus-album");

    tombolHapus.forEach(function (tombol) {

        tombol.addEventListener("click", function () {

            const id = this.dataset.id;
            const nama = this.dataset.nama;

            Swal.fire({
                title: "Hapus Album?",
                text: `Apakah kamu yakin ingin menghapus album "${nama}"?`,
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#dc3545",
                cancelButtonColor: "#6c757d",
                confirmButtonText: "Ya, Hapus",
                cancelButtonText: "Batal",
                reverseButtons: true
            }).then((hasil) => {

                if (hasil.isConfirmed) {
                    window.location.href =
                        "delete.php?id=" + encodeURIComponent(id);
                }

            });

        });

    });

});
