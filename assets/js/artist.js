
document.addEventListener("DOMContentLoaded", function () {
   
    /* =====================================
    SIDEBAR MOBILE ARTIST
    ===================================== */

    document.addEventListener("click", function (event) {
        const tombolMenu = event.target.closest("#tombolMenu");
        if (!tombolMenu) return;
        const sidebar = document.getElementById("sidebar");
        if (!sidebar) return;
        event.preventDefault();
        const terbuka = sidebar.classList.toggle("show");
        tombolMenu.setAttribute(
            "aria-expanded",
            terbuka ? "true" : "false"
        );
        
        tombolMenu.setAttribute(
            "aria-label",
            terbuka ? "Tutup menu" : "Buka menu"
        );

    });



    // =====================================
    // KONFIRMASI HAPUS LAGU
    // =====================================

    document.querySelectorAll(".form-hapus-lagu-artis").forEach((form) => {

        form.addEventListener("submit", function (event) {

            event.preventDefault();

            Swal.fire({
                title: "Hapus lagu ini?",
                text: "Lagu yang dihapus tidak dapat dikembalikan.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Ya, Hapus",
                cancelButtonText: "Batal",
                reverseButtons: true,
                background: "#111c30",
                color: "#f4f7ff",
                confirmButtonColor: "#d94b4b",
                cancelButtonColor: "#34445f"

            }).then((hasil) => {

                if (hasil.isConfirmed) {

                    Swal.fire({
                        title: "Menghapus Lagu...",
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

                    form.submit();
                }

            });

        });

    });


    // =====================================
    // KONFIRMASI KELUAR
    // =====================================

    const tombolKeluar = document.getElementById("logoutButton");

    if (tombolKeluar) {

        tombolKeluar.addEventListener("click", function (event) {

            event.preventDefault();

            const tujuan = this.href;

            Swal.fire({
                title: "Yakin ingin keluar?",
                text: "Kamu akan keluar dari akun Artis SONORA.",
                icon: "question",
                showCancelButton: true,
                confirmButtonText: "Ya, Keluar",
                cancelButtonText: "Batal",
                reverseButtons: true,
                background: "#111c30",
                color: "#f4f7ff",
                confirmButtonColor: "#d94b4b",
                cancelButtonColor: "#34445f"

            }).then((hasil) => {

                if (hasil.isConfirmed) {
                    window.location.href = tujuan;
                }

            });

        });

    }

});
