
document.addEventListener("DOMContentLoaded", function () {
    const inputFoto = document.getElementById("pilih-foto-artis");
    const tombolPilih = document.getElementById("tombol-pilih-foto");

    const modal = document.getElementById("modal-crop-artis");
    const gambarCrop = document.getElementById("gambar-crop-artis");

    const tombolTutup = document.getElementById("tutup-modal-crop");
    const tombolBatal = document.getElementById("batal-crop-artis");
    const tombolTerapkan = document.getElementById("terapkan-crop-artis");
    const tombolPutar = document.getElementById("putar-crop-artis");
    const tombolUlang = document.getElementById("ulang-crop-artis");
    const tombolZoomTambah = document.getElementById("zoom-tambah");
    const tombolZoomKurang = document.getElementById("zoom-kurang");

    const latarModal = document.getElementById("latar-modal-crop");

    const areaPratinjau = document.getElementById("pratinjau-foto-baru");
    const gambarHasil = document.getElementById("gambar-hasil-crop");

    const form = document.getElementById("form-profil-artis");

    if (
        !inputFoto ||
        !modal ||
        !gambarCrop ||
        !form ||
        typeof Cropper === "undefined"
    ) {
        return;
    }

    let cropper = null;
    let urlFotoSumber = null;
    let urlPratinjau = null;

    function tampilkanPeringatan(pesan) {
        if (typeof Swal !== "undefined") {
            Swal.fire({
                icon: "warning",
                title: "Perhatian",
                text: pesan,
                background: "#111c30",
                color: "#f4f7ff",
                confirmButtonColor: "#477cff",
                confirmButtonText: "Oke"
            });
        } else {
            alert(pesan);
        }
    }

    function hancurkanCropper() {
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
    }

    function tutupModal() {
        modal.hidden = true;
        document.body.style.overflow = "";

        hancurkanCropper();

        if (urlFotoSumber) {
            URL.revokeObjectURL(urlFotoSumber);
            urlFotoSumber = null;
        }

        gambarCrop.removeAttribute("src");
    }

    function batalkanCrop() {
        tutupModal();
        inputFoto.value = "";
    }

    tombolPilih.addEventListener("click", function () {
        inputFoto.click();
    });

    inputFoto.addEventListener("change", function () {
        const file = this.files[0];

        if (!file) {
            return;
        }

        const formatDiizinkan = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!formatDiizinkan.includes(file.type)) {
            tampilkanPeringatan(
                "Format foto harus JPG, PNG, atau WEBP."
            );

            inputFoto.value = "";
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            tampilkanPeringatan(
                "Ukuran foto maksimal 2 MB."
            );

            inputFoto.value = "";
            return;
        }

        hancurkanCropper();

        if (urlFotoSumber) {
            URL.revokeObjectURL(urlFotoSumber);
        }

        urlFotoSumber = URL.createObjectURL(file);

        modal.hidden = false;
        document.body.style.overflow = "hidden";

        gambarCrop.onload = function () {
            hancurkanCropper();

            cropper = new Cropper(gambarCrop, {
                aspectRatio: 1,
                viewMode: 1,
                dragMode: "move",
                autoCropArea: 0.85,
                responsive: true,
                background: false,
                guides: true,
                center: true,
                movable: true,
                zoomable: true,
                rotatable: true,
                scalable: false,
                cropBoxMovable: false,
                cropBoxResizable: false,
                toggleDragModeOnDblclick: false
            });
        };

        gambarCrop.src = urlFotoSumber;
    });

    tombolPutar.addEventListener("click", function () {
        if (cropper) {
            cropper.rotate(90);
        }
    });

    tombolUlang.addEventListener("click", function () {
        if (cropper) {
            cropper.reset();
        }
    });

    tombolZoomTambah.addEventListener("click", function () {
        if (cropper) {
            cropper.zoom(0.1);
        }
    });

    tombolZoomKurang.addEventListener("click", function () {
        if (cropper) {
            cropper.zoom(-0.1);
        }
    });

    tombolTerapkan.addEventListener("click", function () {
        if (!cropper) {
            tampilkanPeringatan(
                "Foto belum siap dipotong. Silakan pilih ulang foto."
            );
            return;
        }

        tombolTerapkan.disabled = true;
        tombolTerapkan.innerHTML =
            '<span class="spinner-border spinner-border-sm"></span> Memproses...';

        const canvas = cropper.getCroppedCanvas({
            width: 600,
            height: 600,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: "high",
            fillColor: "#ffffff"
        });

        if (!canvas) {
            tombolTerapkan.disabled = false;
            tombolTerapkan.innerHTML =
                '<i class="bi bi-check-lg"></i> Gunakan Foto';

            tampilkanPeringatan(
                "Foto gagal diproses. Silakan coba lagi."
            );
            return;
        }

        canvas.toBlob(function (blob) {
            tombolTerapkan.disabled = false;
            tombolTerapkan.innerHTML =
                '<i class="bi bi-check-lg"></i> Gunakan Foto';

            if (!blob) {
                tampilkanPeringatan(
                    "Foto gagal diproses. Silakan coba lagi."
                );
                return;
            }

            if (blob.size > 2 * 1024 * 1024) {
                tampilkanPeringatan(
                    "Hasil foto masih terlalu besar. Silakan pilih foto lain."
                );
                return;
            }

            const fileHasil = new File(
                [blob],
                "foto-profil-artis.jpg",
                {
                    type: "image/jpeg",
                    lastModified: Date.now()
                }
            );

            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(fileHasil);

            inputFoto.files = dataTransfer.files;

            if (urlPratinjau) {
                URL.revokeObjectURL(urlPratinjau);
            }

            urlPratinjau = URL.createObjectURL(blob);

            gambarHasil.src = urlPratinjau;
            areaPratinjau.hidden = false;

            tutupModal();

            if (typeof Swal !== "undefined") {
                Swal.fire({
                    icon: "success",
                    title: "Foto Siap Digunakan!",
                    text: "Foto sudah berhasil dipotong. Klik Simpan Perubahan untuk menyimpannya.",
                    background: "#111c30",
                    color: "#f4f7ff",
                    confirmButtonColor: "#477cff",
                    confirmButtonText: "Oke"
                });
            }
        }, "image/jpeg", 0.82);
    });

    tombolTutup.addEventListener("click", batalkanCrop);
    tombolBatal.addEventListener("click", batalkanCrop);
    latarModal.addEventListener("click", batalkanCrop);

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !modal.hidden) {
            batalkanCrop();
        }
    });

    form.addEventListener("submit", function (event) {
        const namaPanggung = document.getElementById("artist_name");

        if (!namaPanggung.value.trim()) {
            event.preventDefault();
            namaPanggung.focus();
            tampilkanPeringatan("Nama panggung wajib diisi.");
        }
    });
});
