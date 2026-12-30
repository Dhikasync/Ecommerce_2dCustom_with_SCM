import { animate } from 'motion';
import { kurangiGerakan } from './motion';

/*
 * S-ADM-S-01 (5/5): CMP-11 skeleton kartu ringkasan Dashboard Admin SCM.
 * - Saat periode keuangan diganti (tautan preset atau form rentang tanggal),
 *   konten lama disembunyikan dan skeleton kartu tampil sampai halaman baru selesai dimuat.
 * - Saat halaman dipulihkan dari back/forward cache, skeleton disembunyikan lagi.
 * - Fade 200 ms hanya dipakai bila pengguna tidak meminta reduced motion.
 */
function pasangDashboardScm() {
    const akar = document.querySelector('[data-halaman-dashboard-scm]');
    const skeleton = akar?.querySelector('[data-dashboard-scm-skeleton]');
    const konten = akar?.querySelector('[data-dashboard-scm-konten]');

    if (!akar || !skeleton || !konten) {
        return;
    }

    const tampilkanSkeleton = () => {
        akar.setAttribute('aria-busy', 'true');
        skeleton.removeAttribute('hidden');
        konten.setAttribute('hidden', '');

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

    akar.querySelectorAll('[data-pilih-periode-keuangan]').forEach((tautan) => {
        tautan.addEventListener('click', (event) => {
            if (
                event.defaultPrevented ||
                event.button !== 0 ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                event.altKey ||
                tautan.target === '_blank'
            ) {
                return;
            }

            tampilkanSkeleton();
        });
    });

    akar.querySelectorAll('[data-form-periode-keuangan]').forEach((form) => {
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

pasangDashboardScm();
