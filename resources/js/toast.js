import { animate } from 'motion';
import { pasangIkon } from './icons';
import { kurangiGerakan } from './motion';

/*
 * CMP-08 Toast: kartu putih dengan ikon varian, tombol tutup, dan tautan aksi
 * opsional. Masuk fade + naik 8 px 200 ms, hilang otomatis setelah 4 detik.
 */
const VARIAN = {
    success: { kelas: 'text-success', ikon: 'circle-check', role: 'status' },
    warning: { kelas: 'text-warning', ikon: 'triangle-alert', role: 'status' },
    error: { kelas: 'text-danger', ikon: 'circle-alert', role: 'alert' },
    info: { kelas: 'text-info', ikon: 'info', role: 'status' },
};

let timerToast = null;
let toastTerpasang = false;

function siapkanToast() {
    const toast = document.querySelector('[data-toast]');

    if (!toast || toastTerpasang) {
        return toast;
    }

    toastTerpasang = true;
    toast.querySelector('[data-toast-close]')?.addEventListener('click', () => {
        sembunyikanToast();
    });

    return toast;
}

export function sembunyikanToast() {
    const toast = document.querySelector('[data-toast]');

    if (!toast) {
        return;
    }

    toast.hidden = true;

    if (timerToast) {
        clearTimeout(timerToast);
        timerToast = null;
    }
}

export function tampilkanToast({
    variant = 'success',
    message = '',
    actionLabel = '',
    actionHref = '',
} = {}) {
    const toast = siapkanToast();

    if (!toast) {
        return;
    }

    const gaya = VARIAN[variant] ?? VARIAN.success;

    toast.setAttribute('role', gaya.role);

    const wadahIkon = toast.querySelector('[data-toast-icon]');

    if (wadahIkon) {
        wadahIkon.className = `mt-0.5 shrink-0 ${gaya.kelas}`;
        wadahIkon.innerHTML = `<i data-lucide="${gaya.ikon}" class="h-5 w-5" aria-hidden="true"></i>`;
        pasangIkon(wadahIkon);
    }

    const pesan = toast.querySelector('[data-toast-message]');

    if (pesan) {
        pesan.textContent = message;
    }

    const tautan = toast.querySelector('[data-toast-action]');

    if (tautan) {
        const adaAksi = Boolean(actionLabel && actionHref);

        tautan.hidden = !adaAksi;

        if (adaAksi) {
            tautan.textContent = actionLabel;
            tautan.href = actionHref;
        }
    }

    toast.hidden = false;

    if (!kurangiGerakan()) {
        animate(toast, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
    }

    if (timerToast) {
        clearTimeout(timerToast);
    }

    timerToast = setTimeout(sembunyikanToast, 4000);
}
