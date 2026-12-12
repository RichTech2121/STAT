// Ask for confirmation before any form marked with data-confirm is submitted.
document.addEventListener('submit', function (event) {
    var message = event.target.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});


// Sidebar collapse and quick navigation filtering.
document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.querySelector('[data-sidebar-toggle]');
    if (toggle) {
        toggle.addEventListener('click', function () {
            var collapsed = document.body.classList.toggle('sidebar-collapsed');
            toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            toggle.setAttribute('aria-label', collapsed ? 'Expand navigation' : 'Collapse navigation');
        });
    }

});


// Mobile off-canvas navigation.
document.addEventListener('DOMContentLoaded', function () {
    var openButton = document.querySelector('[data-mobile-menu-toggle]');
    var backdrop = document.querySelector('[data-sidebar-backdrop]');

    function closeMobileMenu() {
        document.body.classList.remove('mobile-sidebar-open');
        if (openButton) openButton.setAttribute('aria-expanded', 'false');
    }

    if (openButton) {
        openButton.addEventListener('click', function () {
            var isOpen = document.body.classList.toggle('mobile-sidebar-open');
            openButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }
    if (backdrop) backdrop.addEventListener('click', closeMobileMenu);

    document.querySelectorAll('.app-sidebar a').forEach(function (link) {
        link.addEventListener('click', closeMobileMenu);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeMobileMenu();
    });
});
