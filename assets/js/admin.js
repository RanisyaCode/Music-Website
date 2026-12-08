
// =========================================
// SIDEBAR MOBILE
// =========================================

const menuToggle = document.getElementById("menuToggle");
const sidebar = document.getElementById("sidebar");

if (menuToggle && sidebar) {
    menuToggle.addEventListener("click", function () {
        sidebar.classList.toggle("show");
    });

    document.addEventListener("click", function (event) {
        const clickedInsideSidebar = sidebar.contains(event.target);
        const clickedToggle = menuToggle.contains(event.target);

        if (!clickedInsideSidebar && !clickedToggle) {
            sidebar.classList.remove("show");
        }
    });
}


// =========================================
// PENGATURAN SWEETALERT SONORA
// =========================================

const warnaAlert = {
    background: "#111c33",
    color: "#ffffff",
    confirmButtonColor: "#3998ff",
    cancelButtonColor: "#344968"
};


// =========================================
// NOTIFIKASI BERHASIL
// =========================================

window.notifikasiBerhasil = function (judul, pesan = "") {
    return Swal.fire({
        title: judul,
        text: pesan,
        icon: "success",

        confirmButtonText: "Oke",
        confirmButtonColor: warnaAlert.confirmButtonColor,

        background: warnaAlert.background,
        color: warnaAlert.color,
        iconColor: "#4ade80",

        customClass: {
            popup: "sonora-alert",
            confirmButton: "sonora-confirm"
        }
    });
};


// =========================================
// NOTIFIKASI GAGAL
// =========================================

window.notifikasiGagal = function (judul, pesan = "") {
    return Swal.fire({
        title: judul,
        text: pesan,
        icon: "error",

        confirmButtonText: "Mengerti",
        confirmButtonColor: "#e74c5b",

        background: warnaAlert.background,
        color: warnaAlert.color,
        iconColor: "#ff6b81",

        customClass: {
            popup: "sonora-alert",
            confirmButton: "sonora-confirm"
        }
    });
};


// =========================================
// NOTIFIKASI PERINGATAN
// =========================================

window.notifikasiPeringatan = function (judul, pesan = "") {
    return Swal.fire({
        title: judul,
        text: pesan,
        icon: "warning",

        confirmButtonText: "Oke",
        confirmButtonColor: warnaAlert.confirmButtonColor,

        background: warnaAlert.background,
        color: warnaAlert.color,
        iconColor: "#ffbd77",

        customClass: {
            popup: "sonora-alert",
            confirmButton: "sonora-confirm"
        }
    });
};


// =========================================
// KONFIRMASI HAPUS DATA
// =========================================

window.konfirmasiHapus = function (callback, namaData = "data ini") {
    return Swal.fire({
        title: "Yakin ingin menghapus?",
        text: `Apakah kamu yakin ingin menghapus ${namaData}?`,
        icon: "warning",

        showCancelButton: true,

        confirmButtonText: "Ya, Hapus",
        cancelButtonText: "Batal",

        confirmButtonColor: "#e74c5b",
        cancelButtonColor: warnaAlert.cancelButtonColor,

        background: warnaAlert.background,
        color: warnaAlert.color,
        iconColor: "#ffbd77",

        reverseButtons: true,
        focusCancel: true,

        customClass: {
            popup: "sonora-alert",
            confirmButton: "sonora-confirm",
            cancelButton: "sonora-cancel"
        }

    }).then((result) => {

        if (result.isConfirmed && typeof callback === "function") {
            callback();
        }

    });
};


// =========================================
// KONFIRMASI LOGOUT SWEETALERT
// =========================================

const logoutButton = document.getElementById("logoutButton");

if (logoutButton) {
    logoutButton.addEventListener("click", function (event) {
        event.preventDefault();

        Swal.fire({
            title: "Yakin ingin keluar?",
            text: "Kamu akan keluar dari akun Admin SONORA.",
            icon: "warning",

            showCancelButton: true,

            confirmButtonText: "Ya, Keluar",
            cancelButtonText: "Batal",

            confirmButtonColor: "#e74c5b",
            cancelButtonColor: warnaAlert.cancelButtonColor,

            background: warnaAlert.background,
            color: warnaAlert.color,

            iconColor: "#ffbd77",

            reverseButtons: true,
            focusCancel: true,

            customClass: {
                popup: "sonora-alert",
                confirmButton: "sonora-confirm",
                cancelButton: "sonora-cancel"
            }

        }).then((result) => {

            if (result.isConfirmed) {
                window.location.href = logoutButton.href;
            }

        });
    });
}
