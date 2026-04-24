
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    const menuToggle = document.getElementById('menu-toggle');
    const sidebarClose = document.getElementById('sidebar-close');

    console.log('Sidebar elements check:', {
        sidebar: !!sidebar,
        sidebarOverlay: !!sidebarOverlay,
        menuToggle: !!menuToggle,
        sidebarClose: !!sidebarClose
    });

    function openSidebar() {
        console.log('Opening sidebar...');
        if (sidebar) {
            sidebar.classList.add('active');
            console.log('Sidebar classes:', sidebar.className);
        }
        if (sidebarOverlay) {
            sidebarOverlay.classList.add('active');
            console.log('Overlay classes:', sidebarOverlay.className);
        }
        document.body.classList.add('sidebar-open');
    }

    function closeSidebar() {
        console.log('Closing sidebar...');
        if (sidebar) {
            sidebar.classList.remove('active');
        }
        if (sidebarOverlay) {
            sidebarOverlay.classList.remove('active');
        }
        document.body.classList.remove('sidebar-open');
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', function (e) {
            e.preventDefault();
            openSidebar();
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', function (e) {
            e.preventDefault();
            closeSidebar();
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function (e) {
            e.preventDefault();
            closeSidebar();
        });
    }

    const navLinks = document.querySelectorAll('.sidebar .nav-item');
    navLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 768) {
                closeSidebar();
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('active')) {
            closeSidebar();
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) {
            closeSidebar();
        }
    });
});
