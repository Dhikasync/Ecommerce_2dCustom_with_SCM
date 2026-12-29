import { animate } from 'motion';
import { kurangiGerakan } from './motion';

/*
 * S-ADM-S-02 (2/5): halaman Stok Gudang.
 * - Tombol "Input Stok Awal" dan pensil "Atur Stok Minimum" membuka dialog
 *   CMP-09; fokus kembali ke tombol pembuka setelah dialog ditutup.
 * - Saat form dikirim, tombol dikunci dan skeleton CMP-11 tabel CMP-14
 *   ditampilkan sampai halaman selesai dimuat ulang.
 */
function pasangStok() {
    const akar = document.querySelector('[data-halaman-stok]');

    if (!akar) {
        return;
    }

    const skeleton = akar.querySelector('[data-stok-skeleton]');
    const konten = akar.querySelector('[data-tabel-stok-wrapper]');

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

    const pasangDialog = (pemilihDialog, atributTombolBuka, pemilihTombolTutup) => {
        akar.querySelectorAll(pemilihDialog).forEach((dialog) => {
            const tombolBuka = akar.querySelector(
                `[${atributTombolBuka}][aria-controls="${dialog.id}"]`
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

            dialog.querySelectorAll(pemilihTombolTutup).forEach((tombol) => {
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
        });
    };

    pasangDialog('[data-dialog-awal]', 'data-stok-awal-buka', '[data-tutup-dialog-awal]');
    pasangDialog('[data-dialog-minimum]', 'data-minimum-buka', '[data-tutup-dialog-minimum]');
    pasangDialog('[data-dialog-opname]', 'data-opname-buka', '[data-tutup-dialog-opname]');

    // FR-SCM-01 #4: hitung selisih otomatis saat Admin mengisi stok aktual.
    akar.querySelectorAll('[data-form-stok-opname]').forEach((form) => {
        const input = form.querySelector('input[name="stok_fisik"]');
        const keluaran = form.querySelector('[data-opname-selisih]');

        if (!input || !keluaran) {
            return;
        }

        const sistem = Number(keluaran.dataset.stokSistem ?? '0');

        const perbaruiSelisih = () => {
            const mentah = input.value.trim();

            if (mentah === '' || !Number.isFinite(Number(mentah))) {
                keluaran.textContent = '—';
                keluaran.dataset.arah = 'kosong';
                return;
            }

            const selisih = Number(mentah) - sistem;
            keluaran.textContent = selisih > 0 ? `+${selisih}` : String(selisih);
            keluaran.dataset.arah = selisih > 0 ? 'naik' : selisih < 0 ? 'turun' : 'tetap';
        };

        input.addEventListener('input', perbaruiSelisih);
        perbaruiSelisih();
    });

    akar.querySelectorAll('[data-form-stok-awal], [data-form-stok-minimum], [data-form-stok-opname]').forEach((form) => {
        form.addEventListener('submit', () => {
            const dialog = form.closest('dialog');

            if (dialog?.open && typeof dialog.close === 'function') {
                dialog.close();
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

        akar
            .querySelectorAll(
                '[data-form-stok-awal] button[type="submit"], [data-form-stok-minimum] button[type="submit"], [data-form-stok-opname] button[type="submit"]'
            )
            .forEach((tombol) => {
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

pasangStok();
