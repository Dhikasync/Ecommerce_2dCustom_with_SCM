/*
 * Drawer navigasi mobile CMP-19 (RESPONSIVE-GUIDELINES.md bagian 2):
 * fade + geser 8 px, 200 ms, tutup lewat tombol x, backdrop, atau Escape.
 * Saat tertutup drawer diberi `inert` supaya tautannya tidak ikut fokus Tab.
 */
function pasangDrawerStorefront() {
    const toggle = document.querySelector('[data-drawer-toggle]');
    const drawer = document.getElementById('drawer-storefront');
    const overlay = document.querySelector('[data-drawer-overlay]');
    const tombolTutup = drawer?.querySelector('[data-drawer-close]');

    if (!toggle || !drawer) {
        return;
    }

    const kelasBukaDrawer = ['translate-x-0', 'opacity-100', 'pointer-events-auto'];
    const kelasTutupDrawer = ['translate-x-full', 'opacity-0', 'pointer-events-none'];
    const kelasBukaOverlay = ['opacity-100', 'pointer-events-auto'];
    const kelasTutupOverlay = ['opacity-0', 'pointer-events-none'];

    const buka = () => {
        drawer.removeAttribute('inert');
        drawer.setAttribute('aria-hidden', 'false');
        drawer.classList.remove(...kelasTutupDrawer);
        drawer.classList.add(...kelasBukaDrawer);
        overlay?.classList.remove(...kelasTutupOverlay);
        overlay?.classList.add(...kelasBukaOverlay);
        toggle.setAttribute('aria-expanded', 'true');
    };

    const tutup = () => {
        drawer.setAttribute('inert', '');
        drawer.setAttribute('aria-hidden', 'true');
        drawer.classList.remove(...kelasBukaDrawer);
        drawer.classList.add(...kelasTutupDrawer);
        overlay?.classList.remove(...kelasBukaOverlay);
        overlay?.classList.add(...kelasTutupOverlay);
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    };

    toggle.addEventListener('click', () => {
        if (toggle.getAttribute('aria-expanded') === 'true') {
            tutup();
        } else {
            buka();
        }
    });

    tombolTutup?.addEventListener('click', tutup);
    overlay?.addEventListener('click', tutup);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            tutup();
        }
    });
}

pasangDrawerStorefront();
