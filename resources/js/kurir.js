import { animate } from 'motion';
import { kurangiGerakan } from './motion';

/*
 * S-ADM-E-05 (1/4): halaman Kurir & Ongkir.
 * - Toggle Aktif/Nonaktif memakai form PUT biasa; sebelum reload, tombol
 *   dikunci dan skeleton CMP-11 tabel CMP-14 ditampilkan.
 * - Menonaktifkan layanan membuka modal CMP-09. Bila layanan itu satu-satunya
 *   yang aktif, modal berubah menjadi peringatan dan tidak mengirim form
 *   (server tetap menjaga aturan minimal satu layanan aktif).
 * - Fokus kembali ke tombol pembuka setelah modal ditutup.
 */
function pasangKurir() {
    const akar = document.querySelector('[data-halaman-kurir]');

    if (!akar) {
        return;
    }

    const skeleton = akar.querySelector('[data-kurir-skeleton]');
    const konten = akar.querySelector('[data-tabel-kurir-wrapper]');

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

    akar.querySelectorAll('[data-form-kurir-aktif]').forEach((form) => {
        form.addEventListener('submit', () => {
            tampilkanSkeleton();
            kunciTombol(form);
        });
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            sembunyikanSkeleton();
        }
    });

    const dialog = akar.querySelector('[data-dialog-kurir]');

    if (!dialog) {
        return;
    }

    const judul = dialog.querySelector('[data-judul-dialog-kurir]');
    const pesan = dialog.querySelector('[data-pesan-dialog-kurir]');
    const kontenKonfirmasi = dialog.querySelector('[data-konten-konfirmasi-kurir]');
    const kontenTerakhir = dialog.querySelector('[data-konten-terakhir-kurir]');
    const tombolKonfirmasi = dialog.querySelector('[data-konfirmasi-nonaktif-kurir]');
    const tombolBatal = dialog.querySelector('[data-batal-dialog-kurir]');

    let formAktif = null;
    let pembuka = null;
    let modeTerakhir = false;

    const bukaDialog = (form, tombol) => {
        formAktif = form;
        pembuka = tombol instanceof HTMLElement ? tombol : null;
        modeTerakhir = form.dataset.kurirTerakhir === 'true';

        const nama = form.dataset.kurirNama ?? '';
        const layanan = form.dataset.kurirLayanan ?? '';
        const label = [nama, layanan].filter(Boolean).join(' — ');

        if (judul) {
            judul.textContent = modeTerakhir
                ? 'Tidak dapat menonaktifkan layanan'
                : 'Nonaktifkan layanan kurir?';
        }

        if (pesan) {
            pesan.textContent = label;
        }

        if (kontenKonfirmasi) {
            kontenKonfirmasi.hidden = modeTerakhir;
        }

        if (kontenTerakhir) {
            kontenTerakhir.hidden = !modeTerakhir;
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

        if (modeTerakhir) {
            kontenTerakhir?.querySelector('[data-tutup-dialog-kurir]')?.focus();
        } else {
            tombolBatal?.focus();
        }
    };

    const tutupDialog = () => {
        const fokus = pembuka;

        formAktif = null;
        pembuka = null;

        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }

        fokus?.focus();
    };

    akar.querySelectorAll('[data-form-kurir-nonaktif]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            bukaDialog(form, form.querySelector('button[type="submit"]'));
        });
    });

    let mengirim = false;

    tombolKonfirmasi?.addEventListener('click', () => {
        if (modeTerakhir || mengirim) {
            return;
        }

        const form = formAktif;

        if (!form) {
            return;
        }

        mengirim = true;
        formAktif = null;

        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }

        tampilkanSkeleton();
        kunciTombol(form);
        form.submit();
    });

    tombolBatal?.addEventListener('click', tutupDialog);

    dialog.querySelectorAll('[data-tutup-dialog-kurir]').forEach((tombol) => {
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
}

pasangKurir();
