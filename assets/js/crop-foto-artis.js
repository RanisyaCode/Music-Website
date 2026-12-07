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

    // Pastikan seluruh elemen tersedia.
    if (
        !inputFoto ||
        !tombolPilih ||
        !modal ||
        !gambarCrop ||
        !tombolTutup ||
        !tombolBatal ||
        !tombolTerapkan ||
        !tombolPutar ||
        !tombolUlang ||
        !tombolZoomTambah ||
        !tombolZoomKurang ||
        !latarModal ||
        !areaPratinjau ||
        !gambarHasil ||
        !form
    ) {
        console.error("Elemen crop foto artis belum lengkap.");
        return;
    }

    if (typeof Cropper === "undefined") {
        console.error("CropperJS belum berhasil dimuat.");
        return;
    }

    let cropper = null;
    let urlFotoSumber = null;
    let urlPratinjau = null;

    // Menampilkan peringatan.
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

    // Menghancurkan CropperJS.
    function hancurkanCropper() {
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
    }

    // Membersihkan URL sementara.
    function bersihkanUrlSumber() {
        if (urlFotoSumber) {
            URL.revokeObjectURL(urlFotoSumber);
            urlFotoSumber = null;
        }
    }

    function bersihkanUrlPratinjau() {
        if (urlPratinjau) {
            URL.revokeObjectURL(urlPratinjau);
            urlPratinjau = null;
        }
    }

    // Menutup modal.
    function tutupModal() {
        modal.hidden = true;
        document.body.style.overflow = "";

        hancurkanCropper();
        bersihkanUrlSumber();

        gambarCrop.removeAttribute("src");
    }

    // Membatalkan proses crop.
    function batalkanCrop() {
        tutupModal();
        inputFoto.value = "";
    }

    // Membuka pemilih foto.
    tombolPilih.addEventListener("click", function () {
        inputFoto.click();
    });

    // Ketika pengguna memilih foto.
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
        bersihkanUrlSumber();

        urlFotoSumber = URL.createObjectURL(file);

        // Tampilkan modal terlebih dahulu agar ukuran gambar terbaca.
        modal.hidden = false;
        document.body.style.overflow = "hidden";

        gambarCrop.onload = function () {
            if (
                !gambarCrop.naturalWidth ||
                !gambarCrop.naturalHeight
            ) {
                tampilkanPeringatan(
                    "Foto tidak dapat dibaca. Silakan pilih foto lain."
                );

                batalkanCrop();
                return;
            }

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
                toggleDragModeOnDblclick: false,
                minContainerWidth: 200,
                minContainerHeight: 250
            });
        };

        gambarCrop.onerror = function () {
            tampilkanPeringatan(
                "Foto gagal dimuat. Silakan pilih foto lain."
            );

            batalkanCrop();
        };

        gambarCrop.src = urlFotoSumber;
    });

    // Putar foto.
    tombolPutar.addEventListener("click", function () {
        if (cropper) {
            cropper.rotate(90);
        }
    });

    // Atur ulang foto.
    tombolUlang.addEventListener("click", function () {
        if (cropper) {
            cropper.reset();
        }
    });

    // Perbesar foto.
    tombolZoomTambah.addEventListener("click", function () {
        if (cropper) {
            cropper.zoom(0.1);
        }
    });

    // Perkecil foto.
    tombolZoomKurang.addEventListener("click", function () {
        if (cropper) {
            cropper.zoom(-0.1);
        }
    });

    // Terapkan hasil crop.
    tombolTerapkan.addEventListener("click", function () {
        if (!cropper) {
            tampilkanPeringatan(
                "Foto belum siap dipotong."
            );
            return;
        }

        const canvas = cropper.getCroppedCanvas({
            width: 600,
            height: 600,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: "high"
        });

        if (!canvas) {
            tampilkanPeringatan(
                "Gagal memproses foto. Silakan coba lagi."
            );
            return;
        }

        tombolTerapkan.disabled = true;
        tombolTerapkan.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';

        canvas.toBlob(function (blob) {
            tombolTerapkan.disabled = false;
            tombolTerapkan.innerHTML =
                '<i class="bi bi-check-circle"></i> Terapkan Foto';

            if (!blob) {
                tampilkanPeringatan(
                    "Gagal membuat hasil foto. Silakan coba lagi."
                );
                return;
            }

            // Buat file baru dari hasil crop.
            const fileHasil = new File(
                [blob],
                "foto-profil-artis.jpg",
                {
                    type: "image/jpeg",
                    lastModified: Date.now()
                }
            );

            // Masukkan hasil crop ke input file.
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(fileHasil);
            inputFoto.files = dataTransfer.files;

            // Tampilkan pratinjau.
            bersihkanUrlPratinjau();

            urlPratinjau = URL.createObjectURL(blob);
            gambarHasil.src = urlPratinjau;

            areaPratinjau.hidden = false;

            // Tutup modal tanpa menghapus file hasil crop.
            tutupModal();

        }, "image/jpeg", 0.88);
    });

    // Tombol tutup.
    tombolTutup.addEventListener("click", function () {
        batalkanCrop();
    });

    // Tombol batal.
    tombolBatal.addEventListener("click", function () {
        batalkanCrop();
    });

    // Klik area gelap untuk menutup modal.
    latarModal.addEventListener("click", function () {
        batalkanCrop();
    });

    // Tombol Escape untuk menutup modal.
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !modal.hidden) {
            batalkanCrop();
        }
    });

    // Validasi sebelum formulir dikirim.
    form.addEventListener("submit", function (event) {
        if (modal.hidden === false) {
            event.preventDefault();

            tampilkanPeringatan(
                "Terapkan atau batalkan crop foto terlebih dahulu."
            );
        }
    });

    // Bersihkan URL pratinjau ketika halaman ditinggalkan.
    window.addEventListener("beforeunload", function () {
        bersihkanUrlSumber();
        bersihkanUrlPratinjau();
    });
});