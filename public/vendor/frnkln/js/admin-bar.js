/*
 * Frnkln public-site admin bar: the dropdowns ("New", user menu) are native <details> elements; this only closes
 * them on outside click, on Escape, and keeps a single one open at a time. The bar works without it.
 */
(() => {
    const bar = document.getElementById('frnkln-admin-bar');
    if (!bar) {
        return;
    }

    const dropdowns = Array.from(bar.querySelectorAll('details[data-admin-bar-dropdown]'));
    const closeAll = (except = null) => dropdowns.forEach((dropdown) => {
        if (dropdown !== except) {
            dropdown.open = false;
        }
    });

    dropdowns.forEach((dropdown) => {
        dropdown.addEventListener('toggle', () => {
            if (dropdown.open) {
                closeAll(dropdown);
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (!dropdowns.some((dropdown) => dropdown.contains(event.target))) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dropdowns.some((dropdown) => dropdown.open)) {
            closeAll();
            bar.querySelector('details[data-admin-bar-dropdown] > summary')?.focus();
        }
    });
})();
