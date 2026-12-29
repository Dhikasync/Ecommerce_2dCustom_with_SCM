import { animate } from 'motion';
import { kurangiGerakan } from './motion';

/*
 * S-ADM-E-04 (1/7): CMP-11 skeleton tabel antrean pesanan.
 * Saat filter diterapkan, tabel lama disembunyikan dan skeleton CMP-14 tampil
 * sampai halaman baru selesai dimuat; saat kembali dari back/forward cache,
 * skeleton disembunyikan lagi agar konten basi tidak terlihat.
 */
function pasangAntreanPesanan() {
    const akar = document.querySelector('[data-halaman-pesanan]');
    const skeleton = akar?.querySelector('[data-pesanan-skeleton]');
    const konten = akar?.querySelector('[data-tabel-pesanan-wrapper]');

    if (!akar || !skeleton || !konten) {
        return;
    }

    const tampilkanSkeleton = () => {
        akar.setAttribute('aria-busy', 'true');
        konten.setAttribute('hidden', '');
        skeleton.removeAttribute('hidden');

        if (!kurangiGerakan()) {
            animate(skeleton, { opacity: [0.4, 1] }, { duration: 0.2, easing: 'ease-out' });
        }
    };

    const sembunyikanSkeleton = () => {
        akar.removeAttribute('aria-busy');
        skeleton.setAttribute('hidden', '');
        konten.removeAttribute('hidden');

        if (!kurangiGerakan()) {
            animate(konten, { opacity: [0.4, 1] }, { duration: 0.2, easing: 'ease-out' });
        }
    };

    akar.querySelectorAll('[data-filter-pesanan]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!event.defaultPrevented) {
                tampilkanSkeleton();
            }
        });
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            sembunyikanSkeleton();
        }
    });
}

/*
 * S-ADM-E-04 (3/7): tombol cetak pada lembar Work Order membuka dialog cetak
 * browser; Admin dapat mencetak atau menyimpannya sebagai PDF.
 */
function pasangCetakWorkOrder() {
    const tombol = document.querySelector('[data-tombol-cetak-work-order]');

    if (!tombol) {
        return;
    }

    tombol.addEventListener('click', () => {
        window.print();
    });
}

/*
 * S-ADM-E-04 (5/7): modal CMP-09 Input Resi. Dibuka lewat tombol Input Resi,
 * ditutup lewat Batal, x, Escape, atau backdrop; saat validasi server gagal
 * (`data-buka-otomatis`) modal langsung terbuka dengan isian lama.
 */
function pasangDialogResi() {
    const akar = document.querySelector('[data-halaman-detail-pesanan]');
    const dialog = akar?.querySelector('[data-dialog-resi]');

    if (!akar || !dialog) {
        return;
    }

    const input = dialog.querySelector('[data-input-resi]');
    const pembuka = akar.querySelector('[data-buka-dialog-resi]');

    const bukaDialog = () => {
        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) {
                dialog.showModal();
            }
        } else {
            dialog.setAttribute('open', '');
        }

        if (!kurangiGerakan()) {
            animate(dialog, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
        }

        input?.focus();
    };

    const tutupDialog = () => {
        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }

        pembuka?.focus();
    };

    pembuka?.addEventListener('click', bukaDialog);

    dialog.querySelectorAll('[data-tutup-dialog-resi]').forEach((tombol) => {
        tombol.addEventListener('click', tutupDialog);
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            tutupDialog();
        }
    });

    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        tutupDialog();
    });

    if (dialog.hasAttribute('data-buka-otomatis')) {
        bukaDialog();
    }
}

/*
 * S-ADM-E-04 (6/7): halaman Permohonan Pembatalan. Modal CMP-09 dibuka dari
 * tombol Setujui/Tolak, ditutup lewat Batal, x, Escape, atau backdrop; fokus
 * kembali ke pembuka. Saat validasi server gagal (`data-buka-otomatis`),
 * modal langsung terbuka dan fokus diarahkan ke isian yang salah.
 */
function pasangPermohonanPembatalan() {
    const akar = document.querySelector('[data-halaman-permohonan-pembatalan]');

    if (!akar) {
        return;
    }

    const skeleton = akar.querySelector('[data-permohonan-skeleton]');
    const konten = akar.querySelector('[data-daftar-permohonan]');

    const tampilkanSkeleton = () => {
        if (!skeleton || !konten) {
            return;
        }

        akar.setAttribute('aria-busy', 'true');
        konten.setAttribute('hidden', '');
        skeleton.removeAttribute('hidden');

        if (!kurangiGerakan()) {
            animate(skeleton, { opacity: [0.4, 1] }, { duration: 0.2, easing: 'ease-out' });
        }
    };

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted || !skeleton || !konten) {
            return;
        }

        akar.removeAttribute('aria-busy');
        skeleton.setAttribute('hidden', '');
        konten.removeAttribute('hidden');
    });

    const tampilkanMemproses = (form) => {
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

    akar.querySelectorAll('[data-form-setujui-pembatalan], [data-form-tolak-pembatalan]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!event.defaultPrevented) {
                tampilkanSkeleton();
                tampilkanMemproses(form);
            }
        });
    });

    akar.querySelectorAll('[data-dialog-pembatalan]').forEach((dialog) => {
        const id = dialog.dataset.dialogPembatalan;
        const pemicu = Array.from(akar.querySelectorAll(`[data-buka-dialog-pembatalan="${id}"]`));
        let pembukaAktif = null;

        const bukaDialog = (tombolPemicu = null) => {
            if (tombolPemicu) {
                pembukaAktif = tombolPemicu;
            }

            if (typeof dialog.showModal === 'function') {
                if (!dialog.open) {
                    dialog.showModal();
                }
            } else {
                dialog.setAttribute('open', '');
            }

            if (!kurangiGerakan()) {
                animate(dialog, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
            }

            const gagal = dialog.querySelector('[aria-invalid="true"]');

            if (gagal) {
                gagal.focus();
                return;
            }

            const fokus = tombolPemicu?.dataset.fokus;

            if (fokus === 'tolak') {
                dialog.querySelector('[data-form-tolak-pembatalan] textarea')?.focus();
                return;
            }

            if (fokus === 'setujui') {
                dialog.querySelector('[data-form-setujui-pembatalan] input[type="radio"]')?.focus();
                return;
            }

            if (!dialog.querySelector('[data-field-error="stok_dikembalikan"]')?.hasAttribute('hidden')) {
                dialog.querySelector('[data-form-setujui-pembatalan] input[type="radio"]')?.focus();
                return;
            }

            dialog.querySelector('input[type="radio"], textarea, button')?.focus();
        };

        const tutupDialog = () => {
            if (typeof dialog.close === 'function' && dialog.open) {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }

            (pembukaAktif ?? pemicu[0])?.focus();
        };

        pemicu.forEach((tombol) => {
            tombol.addEventListener('click', () => bukaDialog(tombol));
        });

        dialog.querySelectorAll('[data-tutup-dialog-pembatalan]').forEach((tombol) => {
            tombol.addEventListener('click', tutupDialog);
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                tutupDialog();
            }
        });

        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            tutupDialog();
        });

        if (dialog.hasAttribute('data-buka-otomatis')) {
            bukaDialog();
        }
    });
}

pasangAntreanPesanan();
pasangCetakWorkOrder();
pasangDialogResi();
pasangPermohonanPembatalan();
