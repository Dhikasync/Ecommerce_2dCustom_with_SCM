import { animate } from 'motion';

/** ACCESSIBILITY.md: pengguna yang meminta gerakan dikurangi tidak diberi animasi. */
export function kurangiGerakan() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * Satu gerakan masuk 240 ms ease-out (DESIGN-SYSTEM.md bagian 8: 200-400 ms).
 * Dipakai lewat atribut `data-muncul` di elemen yang ingin muncul saat halaman siap.
 */
export function munculkan(elemen) {
    if (!elemen || kurangiGerakan()) {
        return;
    }

    animate(elemen, { opacity: [0, 1], y: [8, 0] }, { duration: 0.24, easing: 'ease-out' });
}
