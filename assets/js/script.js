
// ==============================
// ANIMASI SAAT HALAMAN DIGULIR
// ==============================

const revealElements = document.querySelectorAll('.reveal');

if ('IntersectionObserver' in window) {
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
} else {
    revealElements.forEach((element) => {
        element.classList.add('show');
    });
}


// ==============================
// MENUTUP MENU NAVBAR DI HP
// ==============================

const navLinks = document.querySelectorAll('.navbar-nav .nav-link');
const navbarMenu = document.querySelector('#navbarMenu');

navLinks.forEach((link) => {
    link.addEventListener('click', () => {
        if (
            navbarMenu &&
            navbarMenu.classList.contains('show') &&
            typeof bootstrap !== 'undefined'
        ) {
            const bootstrapCollapse =
                bootstrap.Collapse.getOrCreateInstance(navbarMenu);

            bootstrapCollapse.hide();
        }
    });
});


// ==============================
// EFEK NAVBAR SAAT DIGULIR
// ==============================

const navbar = document.querySelector('.navbar');

function efekNavbar() {
    if (!navbar) return;

    navbar.classList.toggle(
        'navbar-gulir',
        window.scrollY > 40
    );
}

window.addEventListener('scroll', efekNavbar, { passive: true });
window.addEventListener('load', efekNavbar);


// ==============================
// NAVBAR AKTIF SESUAI BAGIAN
// ==============================

const bagianHalaman = document.querySelectorAll(
    '#home, #explore, #features, #about'
);

function perbaruiNavlink() {
    let bagianAktif = 'home';
    const batasAktif = 150;

    bagianHalaman.forEach((bagian) => {
        const posisi = bagian.getBoundingClientRect();

        if (
            posisi.top <= batasAktif &&
            posisi.bottom > batasAktif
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

window.addEventListener('scroll', perbaruiNavlink, { passive: true });
window.addEventListener('load', perbaruiNavlink);
window.addEventListener('hashchange', perbaruiNavlink);


// ==============================
// ANIMASI MASUK HERO
// ==============================

const heroContent = document.querySelector('.hero-content');

if (heroContent) {
    heroContent.classList.add('hero-animasi-masuk');
}


// ==============================
// ANIMASI KARTU MUSIK
// ==============================

const kartuMusik = document.querySelectorAll(
    '.genre-card, .feature-card'
);

kartuMusik.forEach((kartu) => {
    kartu.addEventListener('mouseenter', () => {
        kartu.classList.add('kartu-terangkat');
    });

    kartu.addEventListener('mouseleave', () => {
        kartu.classList.remove('kartu-terangkat');
    });
});


// ==============================
// ANIMASI EQUALIZER
// ==============================

const equalizerBars = document.querySelectorAll('.equalizer span');

equalizerBars.forEach((bar, index) => {
    bar.style.animationDelay = `${index * 0.13}s`;
});


// ==============================
// ANIMASI PIRINGAN HITAM
// ==============================

const vinyl = document.querySelector('.vinyl');

if (vinyl) {
    vinyl.classList.add('vinyl-aktif');
}


// ==============================
// ANIMASI RING MUSIK
// ==============================

const ringMusik = document.querySelectorAll('.orb-ring');

ringMusik.forEach((ring, index) => {
    ring.style.animationDelay = `${index * 0.8}s`;
});


// ==============================
// EFEK GERAK VISUAL HERO
// ==============================

const heroVisual = document.querySelector('.hero-visual');
const musicOrb = document.querySelector('.music-orb');

if (heroVisual && musicOrb) {
    heroVisual.addEventListener('mousemove', (event) => {
        if (window.innerWidth < 992) return;

        const ukuran = heroVisual.getBoundingClientRect();

        const posisiX =
            (event.clientX - ukuran.left) / ukuran.width - 0.5;

        const posisiY =
            (event.clientY - ukuran.top) / ukuran.height - 0.5;

        musicOrb.style.setProperty(
            '--gerak-x',
            `${posisiX * 8}px`
        );

        musicOrb.style.setProperty(
            '--gerak-y',
            `${posisiY * 8}px`
        );
    });

    heroVisual.addEventListener('mouseleave', () => {
        musicOrb.style.setProperty('--gerak-x', '0px');
        musicOrb.style.setProperty('--gerak-y', '0px');
    });
}


// ==============================
// ANIMASI ANGKA STATISTIK
// ==============================

const angkaStatistik = document.querySelectorAll('.hero-stats h3');

const animasikanAngka = (elemen, target, akhiran) => {
    const durasi = 1400;
    const mulai = performance.now();

    function perbaruiAngka(waktu) {
        const progres = Math.min((waktu - mulai) / durasi, 1);
        const halus = 1 - Math.pow(1 - progres, 3);

        const angka = Math.floor(target * halus);

        elemen.textContent = angka + akhiran;

        if (progres < 1) {
            requestAnimationFrame(perbaruiAngka);
        }
    }

    requestAnimationFrame(perbaruiAngka);
};

if (angkaStatistik.length >= 3) {
    const dataAngka = [
        { target: 100, akhiran: '+' },
        { target: 10, akhiran: '+' },
        { target: 24, akhiran: '/7' }
    ];

    const statistikObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                angkaStatistik.forEach((elemen, index) => {
                    animasikanAngka(
                        elemen,
                        dataAngka[index].target,
                        dataAngka[index].akhiran
                    );
                });

                observer.disconnect();
            }
        });
    }, {
        threshold: 0.5
    });

    statistikObserver.observe(angkaStatistik[0].parentElement.parentElement);
}