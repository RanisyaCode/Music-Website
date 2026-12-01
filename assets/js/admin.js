
// SIDEBAR MOBILE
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


// KONFIRMASI LOGOUT SWEETALERT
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
            cancelButtonColor: "#344968",

            background: "#111c33",
            color: "#ffffff",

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
