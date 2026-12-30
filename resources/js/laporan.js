import { animate } from 'motion';
import { kurangiGerakan } from './motion';

/*
 * S-ADM-S-04 (2/5): CMP-11 skeleton kartu ringkasan halaman Laporan Keuangan.
 * - Saat filter tanggal dikirim, konten lama disembunyikan dan skeleton kartu
 *   tampil sampai halaman baru selesai dimuat.
 * - Saat halaman dipulihkan dari back/forward cache, skeleton disembunyikan lagi.
 * - Fade 200 ms hanya dipakai bila pengguna tidak meminta reduced motion.
 */
function pasangLaporan() {
    const akar = document.querySelector('[data-halaman-laporan-keuangan]');
    const skeleton = akar?.querySelector('[data-laporan-skeleton]');
    const konten = akar?.querySelector('[data-laporan-konten]');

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

    akar.querySelectorAll('[data-form-filter-laporan]').forEach((form) => {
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

pasangLaporan();
