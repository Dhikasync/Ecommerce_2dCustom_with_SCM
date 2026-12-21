import { animate } from 'motion';
import { kurangiGerakan } from './motion';

/*
 * CMP-13 Tabs: gaya underline Maroon untuk tab aktif, pindah tanpa reload,
 * konten fade 200 ms (dimatikan bila reduced motion), dan navigasi keyboard
 * ArrowLeft / ArrowRight / Home / End sesuai pola tablist WAI-ARIA.
 */
function pasangTabs() {
    document.querySelectorAll('[data-tabs]').forEach((wadah) => {
        const tab = [...wadah.querySelectorAll('[data-tab]')];
        const panel = [...wadah.querySelectorAll('[data-tab-panel]')];

        if (tab.length === 0) {
            return;
        }

        const kelasAktif = ['border-maroon', 'text-maroon', 'font-semibold'];
        const kelasNonaktif = ['border-transparent', 'text-text-muted', 'font-medium'];

        const aktifkan = (tombol, { fokus = false } = {}) => {
            const nama = tombol.dataset.tab;

            tab.forEach((lain) => {
                const aktif = lain === tombol;

                lain.setAttribute('aria-selected', aktif ? 'true' : 'false');
                lain.tabIndex = aktif ? 0 : -1;
                lain.classList.remove(...kelasAktif, ...kelasNonaktif);
                lain.classList.add(...(aktif ? kelasAktif : kelasNonaktif));
            });

            panel.forEach((isi) => {
                const tampil = isi.dataset.tabPanel === nama;

                isi.hidden = !tampil;

                if (tampil && !kurangiGerakan()) {
                    animate(isi, { opacity: [0.4, 1] }, { duration: 0.2, easing: 'ease-out' });
                }
            });

            if (fokus) {
                tombol.focus();
            }
        };

        tab.forEach((tombol, indeks) => {
            tombol.addEventListener('click', () => aktifkan(tombol));

            tombol.addEventListener('keydown', (event) => {
                let tujuan = null;

                if (event.key === 'ArrowRight') {
                    tujuan = tab[(indeks + 1) % tab.length];
                } else if (event.key === 'ArrowLeft') {
                    tujuan = tab[(indeks - 1 + tab.length) % tab.length];
                } else if (event.key === 'Home') {
                    tujuan = tab[0];
                } else if (event.key === 'End') {
                    tujuan = tab[tab.length - 1];
                }

                if (!tujuan) {
                    return;
                }

                event.preventDefault();
                aktifkan(tujuan, { fokus: true });
            });
        });

        const terpilih = tab.find((tombol) => tombol.getAttribute('aria-selected') === 'true') ?? tab[0];
        aktifkan(terpilih);
    });
}

pasangTabs();
