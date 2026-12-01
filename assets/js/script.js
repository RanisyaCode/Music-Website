
// ==============================
// ANIMASI SAAT HALAMAN DIGULIR
// ==============================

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


// ==============================
// MENUTUP MENU NAVBAR DI HP
// ==============================

const navLinks = document.querySelectorAll('.navbar-nav .nav-link');

const navbarMenu = document.querySelector('#navbarMenu');

navLinks.forEach((link) => {

    link.addEventListener('click', () => {

        if (navbarMenu.classList.contains('show')) {

            const bootstrapCollapse =
                bootstrap.Collapse.getOrCreateInstance(navbarMenu);

            bootstrapCollapse.hide();

        }

    });

});
