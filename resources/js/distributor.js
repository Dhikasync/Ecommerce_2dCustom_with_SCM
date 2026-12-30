import { animate } from 'motion';
import { kurangiGerakan } from './motion';

/*
 * S-ADM-S-03 (2/6): halaman Data Distributor.
 * - Tombol "Tambah Distributor" membuka dialog CMP-09; fokus kembali ke
 *   tombol pembuka setelah dialog ditutup.
 * - Saat form dikirim, tombol dikunci dan skeleton CMP-11 tabel CMP-14
 *   ditampilkan sampai halaman selesai dimuat ulang.
 */
function pasangDistributor() {
    const akar = document.querySelector('[data-halaman-distributor]');

    if (!akar) {
        return;
    }

    const skeleton = akar.querySelector('[data-distributor-skeleton]');
    const konten = akar.querySelector('[data-tabel-distributor-wrapper]');

    const tampilkanSkeleton = () => {
        if (!skeleton || !konten) {
            return;
        }

        akar.setAttribute('aria-busy', 'true');
        konten.setAttribute('hidden', '');
        skeleton.removeAttribute('hidden');
    };

    const sembunyikanSkeleton = () => {
        if (!skeleton || !konten) {
            return;
        }

        akar.removeAttribute('aria-busy');
        skeleton.setAttribute('hidden', '');
        konten.removeAttribute('hidden');
    };

    const kunciTombol = (form) => {
        const tombol = form.querySelector('button[type="submit"]');

        if (!tombol) {
            return;
        }

        tombol.disabled = true;
        tombol.setAttribute('aria-busy', 'true');

        const idle = tombol.querySelector('[data-button-idle]');
        const loading = tombol.querySelector('[data-button-loading]');

        if (idle && loading) {
            idle.hidden = true;
            loading.hidden = false;
        }
    };

    const dialog = akar.querySelector('[data-dialog-distributor]');

    if (dialog) {
        const tombolBuka = akar.querySelector(
            `[data-distributor-buka][aria-controls="${dialog.id}"]`
        );
        let pembuka = null;

        const buka = (tombol) => {
            pembuka = tombol instanceof HTMLElement ? tombol : null;

            if (typeof dialog.showModal === 'function') {
                if (!dialog.open) {
                    dialog.showModal();
                }
            } else {
                dialog.setAttribute('open', '');
            }

            dialog.dataset.terbuka = 'true';
            tombol?.setAttribute('aria-expanded', 'true');

            if (!kurangiGerakan()) {
                animate(dialog, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
            }

            dialog
                .querySelector('input:not([type="hidden"]), textarea, select')
                ?.focus();
        };

        const tutup = () => {
            if (typeof dialog.close === 'function' && dialog.open) {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }

            dialog.dataset.terbuka = 'false';
            pembuka?.setAttribute('aria-expanded', 'false');
            pembuka?.focus();
            pembuka = null;
        };

        tombolBuka?.addEventListener('click', () => buka(tombolBuka));

        dialog.querySelectorAll('[data-tutup-dialog-distributor]').forEach((tombol) => {
            tombol.addEventListener('click', tutup);
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                tutup();
            }
        });

        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            tutup();
        });

        dialog.addEventListener('close', () => {
            dialog.dataset.terbuka = 'false';

            if (pembuka) {
                pembuka.setAttribute('aria-expanded', 'false');
                pembuka.focus();
                pembuka = null;
            }
        });

        // Dialog yang dibuka server karena galat validasi langsung tampil
        // sebagai modal dan fokus ke field pertama yang tidak valid.
        if (dialog.hasAttribute('open')) {
            dialog.dataset.terbuka = 'true';

            if (typeof dialog.showModal === 'function') {
                try {
                    dialog.showModal();
                } catch {
                    // Tetap terbuka non-modal bila browser menolak.
                }
            }

            const tidakValid = dialog.querySelector('[aria-invalid="true"]');
            (tidakValid ?? dialog.querySelector('input:not([type="hidden"]), textarea, select'))?.focus();
        }
    }

    akar.querySelectorAll('[data-form-distributor]').forEach((form) => {
        form.addEventListener('submit', () => {
            const dialogInduk = form.closest('dialog');

            if (dialogInduk?.open && typeof dialogInduk.close === 'function') {
                dialogInduk.close();
            }

            tampilkanSkeleton();
            kunciTombol(form);
        });
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        sembunyikanSkeleton();

        akar.querySelectorAll('[data-form-distributor] button[type="submit"]').forEach((tombol) => {
            tombol.disabled = false;
            tombol.removeAttribute('aria-busy');

            const idle = tombol.querySelector('[data-button-idle]');
            const loading = tombol.querySelector('[data-button-loading]');

            if (idle && loading) {
                idle.hidden = false;
                loading.hidden = true;
            }
        });
    });

    // Halaman Ubah Distributor: kunci tombol saat form dikirim.
    const akarUbah = document.querySelector('[data-halaman-distributor-ubah]');

    if (akarUbah) {
        akarUbah.querySelectorAll('[data-form-distributor]').forEach((form) => {
            form.addEventListener('submit', () => kunciTombol(form));
        });

        window.addEventListener('pageshow', (event) => {
            if (!event.persisted) {
                return;
            }

            akarUbah.querySelectorAll('[data-form-distributor] button[type="submit"]').forEach((tombol) => {
                tombol.disabled = false;
                tombol.removeAttribute('aria-busy');

                const idle = tombol.querySelector('[data-button-idle]');
                const loading = tombol.querySelector('[data-button-loading]');

                if (idle && loading) {
                    idle.hidden = false;
                    loading.hidden = true;
                }
            });
        });
    }
}

pasangDistributor();
