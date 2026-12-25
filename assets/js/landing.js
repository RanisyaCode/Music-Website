
// =====================================
// ANIMASI SAAT HALAMAN DIGULIR
// =====================================

const revealElements = document.querySelectorAll('.reveal');

const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.classList.add('show');
            observer.unobserve(entry.target);
        }
    });
}, {
    threshold: 0.15
});

revealElements.forEach((element) => {
    observer.observe(element);
});


// =====================================
// MENUTUP MENU NAVBAR DI HP
// =====================================

const navLinks = document.querySelectorAll('.navbar-nav .nav-link');
const navbarMenu = document.querySelector('#navbarMenu');

navLinks.forEach((link) => {
    link.addEventListener('click', () => {
        if (
            navbarMenu &&
            navbarMenu.classList.contains('show')
        ) {
            const menuBootstrap =
                bootstrap.Collapse.getOrCreateInstance(navbarMenu);

            menuBootstrap.hide();
        }
    });
});


// =====================================
// EFEK NAVBAR SAAT DIGULIR
// =====================================

const navbar = document.querySelector('.navbar-sonora');

function perbaruiNavbar() {
    if (!navbar) return;

    navbar.classList.toggle(
        'navbar-gulir',
        window.scrollY > 40
    );
}

window.addEventListener('scroll', perbaruiNavbar, {
    passive: true
});

window.addEventListener('load', perbaruiNavbar);


// =====================================
// NAVBAR AKTIF SESUAI BAGIAN
// =====================================

const bagianHalaman = document.querySelectorAll(
    '#beranda, #musik, #fitur, #tentang'
);

function perbaruiNavlink() {
    let bagianAktif = 'beranda';

    bagianHalaman.forEach((bagian) => {
        const posisi = bagian.getBoundingClientRect();

        if (
            posisi.top <= 180 &&
            posisi.bottom > 180
        ) {
            bagianAktif = bagian.id;
        }
    });

    navLinks.forEach((link) => {
        const tujuan = link.getAttribute('href');

        link.classList.toggle(
            'aktif',
            tujuan === `#${bagianAktif}`
        );
    });
}

window.addEventListener('scroll', perbaruiNavlink, {
    passive: true
});

window.addEventListener('load', perbaruiNavlink);
window.addEventListener('hashchange', perbaruiNavlink);


// =====================================
// ANIMASI PIRINGAN HITAM
// =====================================

const vinyl = document.querySelector('.vinyl');

if (vinyl) {
    vinyl.classList.add('vinyl-aktif');
}


// =====================================
// ANIMASI RING MUSIK
// =====================================

const ringMusik = document.querySelectorAll('.orb-ring');

ringMusik.forEach((ring, index) => {
    ring.style.animationDelay = `${index * 0.8}s`;
});


// =====================================
// ANIMASI KARTU MUSIK MELAYANG
// =====================================

const kartuAtas = document.querySelector('.card-top');
const kartuBawah = document.querySelector('.card-bottom');

if (kartuAtas) {
    kartuAtas.style.animationDelay = '0s';
}

if (kartuBawah) {
    kartuBawah.style.animationDelay = '1s';
}


// =====================================
// ANIMASI EQUALIZER
// =====================================

const equalizerBars = document.querySelectorAll(
    '.equalizer span'
);

equalizerBars.forEach((bar, index) => {
    bar.style.animationDelay = `${index * 0.12}s`;
});


// =====================================
// EFEK GERAK VISUAL MENGIKUTI MOUSE
// =====================================

const heroVisual = document.querySelector('.hero-visual');
const musicOrb = document.querySelector('.music-orb');

if (heroVisual && musicOrb) {

    heroVisual.addEventListener('mousemove', (event) => {
        if (window.innerWidth < 992) return;

        const posisi = heroVisual.getBoundingClientRect();

        const x =
            (event.clientX - posisi.left) / posisi.width - 0.5;

        const y =
            (event.clientY - posisi.top) / posisi.height - 0.5;

        musicOrb.style.setProperty(
            '--gerak-x',
            `${x * 12}px`
        );

        musicOrb.style.setProperty(
            '--gerak-y',
            `${y * 12}px`
        );
    });

    heroVisual.addEventListener('mouseleave', () => {
        musicOrb.style.setProperty('--gerak-x', '0px');
        musicOrb.style.setProperty('--gerak-y', '0px');
    });
}


// =====================================
// ANIMASI ANGKA STATISTIK
// =====================================

const angkaStatistik = document.querySelectorAll(
    '.hero-stats h3'
);

function hitungAngka(elemen, target, akhiran) {
    const durasi = 1500;
    const waktuMulai = performance.now();

    function animasi(waktuSekarang) {
        const progres = Math.min(
            (waktuSekarang - waktuMulai) / durasi,
            1
        );

        const gerakanHalus = 1 - Math.pow(1 - progres, 3);
        const angka = Math.floor(target * gerakanHalus);

        elemen.textContent = angka + akhiran;

        if (progres < 1) {
            requestAnimationFrame(animasi);
        } else {
            elemen.textContent = target + akhiran;
        }
    }

    requestAnimationFrame(animasi);
}

if (angkaStatistik.length > 0) {

    const statistikObserver = new IntersectionObserver(
        (entries, observer) => {

            entries.forEach((entry) => {
                if (entry.isIntersecting) {

                    angkaStatistik.forEach((elemen) => {
                        const target = Number(
                            elemen.dataset.target
                        );

                        const akhiran =
                            elemen.dataset.suffix || '';

                        hitungAngka(
                            elemen,
                            target,
                            akhiran
                        );
                    });

                    observer.disconnect();
                }
            });

        },
        {
            threshold: 0.5
        }
    );

    statistikObserver.observe(
        angkaStatistik[0].closest('.hero-stats')
    );
}


// =====================================
// EFEK HOVER KARTU
// =====================================

const kartuInteraktif = document.querySelectorAll(
    '.kartu-lagu, .genre-card, .feature-card'
);

kartuInteraktif.forEach((kartu) => {

    kartu.addEventListener('mouseenter', () => {
        kartu.classList.add('kartu-aktif');
    });

    kartu.addEventListener('mouseleave', () => {
        kartu.classList.remove('kartu-aktif');
    });

});

// =====================================
// SPLASH SCREEN SONORA
// =====================================

const splashScreen = document.getElementById('sonoraSplash');

if (splashScreen) {

    // Durasi tampilan splash screen
    const durasiSplash = 2200;

    setTimeout(() => {

        // Menghilangkan splash screen
        splashScreen.classList.add('splash-hidden');

        // Mengaktifkan kembali scroll halaman
        document.body.classList.remove('splash-active');

        // Menghapus elemen setelah transisi selesai
        setTimeout(() => {
            splashScreen.remove();
        }, 850);

    }, durasiSplash);
}
