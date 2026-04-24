document.addEventListener('DOMContentLoaded', function () {
    const header = document.getElementById('main-header');
    if (!header) return;

    const onScroll = () => {
        if (window.scrollY > 10) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    const menuToggle = document.getElementById('header-menu-toggle');
    const navLinks = document.getElementById('nav-links');
    const navOverlay = document.getElementById('header-nav-overlay');
    const navCloseBtn = document.getElementById('nav-close-btn');

    console.log('Header mobile menu init:', {
        menuToggle: !!menuToggle,
        navLinks: !!navLinks,
        navOverlay: !!navOverlay,
        navCloseBtn: !!navCloseBtn
    });

    function openMobileMenu() {
        console.log('Opening mobile menu');
        if (navLinks) navLinks.classList.add('active');
        if (navOverlay) navOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeMobileMenu() {
        console.log('Closing mobile menu');
        if (navLinks) navLinks.classList.remove('active');
        if (navOverlay) navOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openMobileMenu();
        });
    }

    if (navCloseBtn) {
        navCloseBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            closeMobileMenu();
        });
    }

    if (navOverlay) {
        navOverlay.addEventListener('click', function (e) {
            e.stopPropagation();
            closeMobileMenu();
        });
    }

    if (navLinks) {
        const links = navLinks.querySelectorAll('a');
        links.forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth <= 768) {
                    closeMobileMenu();
                }
            });
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && navLinks && navLinks.classList.contains('active')) {
            closeMobileMenu();
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) {
            closeMobileMenu();
        }
    });
});
