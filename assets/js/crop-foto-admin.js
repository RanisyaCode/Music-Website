
document.addEventListener("DOMContentLoaded", function () {
    const inputFoto = document.getElementById("pilih-foto-admin");
    const tombolPilih = document.getElementById("tombol-pilih-foto-admin");
    const modal = document.getElementById("modal-crop-admin");
    const gambarCrop = document.getElementById("gambar-crop-admin");

    const tombolTutup = document.getElementById("tutup-crop-admin");
    const tombolBatal = document.getElementById("batal-crop-admin");
    const tombolLatar = document.getElementById("latar-modal-crop-admin");
    const tombolTerapkan = document.getElementById("terapkan-crop-admin");

    const tombolZoomKurang = document.getElementById("zoom-kurang-admin");
    const tombolZoomTambah = document.getElementById("zoom-tambah-admin");
    const tombolPutar = document.getElementById("putar-crop-admin");
    const tombolUlang = document.getElementById("ulang-crop-admin");

    const pratinjau = document.getElementById("pratinjau-foto-admin");
    const gambarHasil = document.getElementById("gambar-hasil-crop-admin");

    const fotoIdentitas = document.getElementById("foto-identitas-sekarang");
    const inisialIdentitas = document.getElementById("inisial-identitas-admin");

    let cropper = null;
    let urlSementara = null;
    let urlPratinjau = null;

    if (!inputFoto || !tombolPilih || !modal || !gambarCrop) {
        return;
    }

    function tampilkanPesan(icon, title, text) {
        if (typeof Swal !== "undefined") {
            Swal.fire({
                icon: icon,
                title: title,
                text: text,
                background: "#111c30",
                color: "#f4f7ff",
                confirmButtonColor: "#477cff"
            });
        } else {
            alert(text);
        }
    }

    function hapusCropper() {
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
    }

    function tutupModal() {
        modal.hidden = true;
        document.body.style.overflow = "";

        hapusCropper();

        gambarCrop.onload = null;
        gambarCrop.onerror = null;
        gambarCrop.removeAttribute("src");

        if (urlSementara) {
            URL.revokeObjectURL(urlSementara);
            urlSementara = null;
        }
    }

    tombolPilih.addEventListener("click", function () {
        inputFoto.click();
    });

    inputFoto.addEventListener("change", function () {
        const file = this.files[0];

        if (!file) return;

        const formatDiizinkan = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!formatDiizinkan.includes(file.type)) {
            tampilkanPesan(
                "error",
                "Format Tidak Sesuai",
                "Pilih foto dengan format JPG, PNG, atau WEBP."
            );

            inputFoto.value = "";
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            tampilkanPesan(
                "warning",
                "Ukuran Terlalu Besar",
                "Ukuran foto maksimal 2 MB."
            );

            inputFoto.value = "";
            return;
        }

        if (typeof Cropper === "undefined") {
            tampilkanPesan(
                "error",
                "Cropper Tidak Ditemukan",
                "Library CropperJS gagal dimuat. Periksa koneksi internet."
            );

            inputFoto.value = "";
            return;
        }

        hapusCropper();

        if (urlSementara) {
            URL.revokeObjectURL(urlSementara);
        }

        urlSementara = URL.createObjectURL(file);

        gambarCrop.onload = function () {
            cropper = new Cropper(gambarCrop, {
                aspectRatio: 1,
                viewMode: 1,
                dragMode: "move",
                autoCropArea: 1,
                responsive: true,
                restore: false,
                guides: true,
                center: true,
                highlight: false,
                cropBoxMovable: false,
                cropBoxResizable: false,
                toggleDragModeOnDblclick: false
            });
        };

        gambarCrop.onerror = function () {
            tampilkanPesan(
                "error",
                "Foto Gagal Dibuka",
                "Silakan pilih foto lain."
            );

            tutupModal();
            inputFoto.value = "";
        };

        modal.hidden = false;
        document.body.style.overflow = "hidden";

        // Pasang event onload sebelum mengatur src.
        gambarCrop.src = urlSementara;
    });

    if (tombolTutup) {
        tombolTutup.addEventListener("click", tutupModal);
    }

    if (tombolBatal) {
        tombolBatal.addEventListener("click", tutupModal);
    }

    if (tombolLatar) {
        tombolLatar.addEventListener("click", tutupModal);
    }

    if (tombolZoomKurang) {
        tombolZoomKurang.addEventListener("click", function () {
            if (cropper) cropper.zoom(-0.1);
        });
    }

    if (tombolZoomTambah) {
        tombolZoomTambah.addEventListener("click", function () {
            if (cropper) cropper.zoom(0.1);
        });
    }

    if (tombolPutar) {
        tombolPutar.addEventListener("click", function () {
            if (cropper) cropper.rotate(90);
        });
    }

    if (tombolUlang) {
        tombolUlang.addEventListener("click", function () {
            if (cropper) cropper.reset();
        });
    }

    if (tombolTerapkan) {
        tombolTerapkan.addEventListener("click", function () {
            if (!cropper) {
                tampilkanPesan(
                    "warning",
                    "Foto Belum Siap",
                    "Tunggu sampai foto selesai dimuat."
                );
                return;
            }

            tombolTerapkan.disabled = true;

            const canvas = cropper.getCroppedCanvas({
                width: 600,
                height: 600,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: "high"
            });

            if (!canvas) {
                tombolTerapkan.disabled = false;

                tampilkanPesan(
                    "error",
                    "Gagal Memotong Foto",
                    "Silakan coba pilih foto lain."
                );

                return;
            }

            canvas.toBlob(function (blob) {
                if (!blob) {
                    tombolTerapkan.disabled = false;

                    tampilkanPesan(
                        "error",
                        "Gagal Memproses Foto",
                        "Silakan coba kembali."
                    );

                    return;
                }

                const fileBaru = new File(
                    [blob],
                    "foto-admin.jpg",
                    {
                        type: "image/jpeg",
                        lastModified: Date.now()
                    }
                );

                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(fileBaru);

                inputFoto.files = dataTransfer.files;

                // Perbarui pratinjau.
                if (urlPratinjau) {
                    URL.revokeObjectURL(urlPratinjau);
                }

                urlPratinjau = URL.createObjectURL(blob);

                if (gambarHasil && pratinjau) {
                    gambarHasil.src = urlPratinjau;
                    pratinjau.hidden = false;
                }

                // Perbarui foto pada kartu identitas.
                if (fotoIdentitas) {
                    fotoIdentitas.src = urlPratinjau;
                } else if (inisialIdentitas) {
                    const fotoBaru = document.createElement("img");

                    fotoBaru.src = urlPratinjau;
                    fotoBaru.alt = "Foto profil admin";
                    fotoBaru.id = "foto-identitas-sekarang";
                    fotoBaru.className = "foto-profil-admin";

                    inisialIdentitas.replaceWith(fotoBaru);
                }

                tutupModal();
                tombolTerapkan.disabled = false;

                tampilkanPesan(
                    "success",
                    "Foto Berhasil Dipilih",
                    "Klik Simpan Perubahan agar foto tersimpan ke profil."
                );

            }, "image/jpeg", 0.92);
        });
    }

    // Notifikasi setelah profil berhasil disimpan.
    const parameter = new URLSearchParams(window.location.search);

    if (parameter.get("status") === "berhasil") {
        tampilkanPesan(
            "success",
            "Profil Diperbarui!",
            "Informasi akun admin berhasil disimpan."
        );

        window.history.replaceState(
            {},
            document.title,
            window.location.pathname
        );
    }
});
