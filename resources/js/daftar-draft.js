import { animate } from 'motion';
import { pasangIkon } from './icons';
import { kurangiGerakan } from './motion';
import { arahkanKeLogin } from './sesi';
import { tampilkanToast } from './toast';

/*
 * Interaksi S-CDSN-03 langkah 4-5 (FR-CDSN-02 #9/#10, CMP-09, CMP-11, CMP-18):
 * - Hapus Draft membuka modal konfirmasi CMP-09;
 * - konfirmasi memanggil DELETE /desain/{id};
 * - sukses menampilkan toast lalu menyegarkan daftar dari HTML server:
 *   skeleton CMP-11 tampil selama memuat, ikon Lucide dipasang ulang, dan
 *   konten baru di-fade 200 ms (dimatikan bila prefers-reduced-motion);
 * - thumbnail yang gagal dimuat diganti placeholder CMP-18;
 * - sesi berakhir (401) mengarahkan ke login; error server tampil di modal.
 */
function pasangDaftarDraft() {
    const akar = document.querySelector('[data-halaman-draft]');

    if (!akar) {
        return;
    }

    const urlLogin = akar.getAttribute('data-url-login') ?? '/login';
    const urlDaftar = akar.getAttribute('data-url-daftar') ?? '';
    const arahkanLogin = () => {
        arahkanKeLogin(urlLogin);
    };

    const dialogHapus = akar.querySelector('[data-dialog-hapus-draft]');
    const formHapus = akar.querySelector('[data-form-hapus-draft]');
    const namaHapus = akar.querySelector('[data-nama-hapus-draft]');
    const errorHapus = akar.querySelector('[data-error-hapus-draft]');
    const teksErrorHapus = akar.querySelector('[data-teks-error-hapus-draft]');
    const tombolKonfirmasi = akar.querySelector('[data-konfirmasi-hapus-draft]');
    const labelKonfirmasi = akar.querySelector('[data-label-hapus-draft]');
    const tombolBatal = akar.querySelector('[data-batal-hapus-draft]');

    const skeleton = () => akar.querySelector('[data-draft-skeleton]');
    const konten = () => akar.querySelector('[data-draft-konten]');

    let urlHapus = null;
    let pembukaHapus = null;
    let sedangHapus = false;

    const tampilkanSkeleton = () => {
        akar.setAttribute('aria-busy', 'true');
        skeleton()?.removeAttribute('hidden');
        konten()?.setAttribute('hidden', '');
    };

    const sembunyikanSkeleton = () => {
        akar.removeAttribute('aria-busy');
        skeleton()?.setAttribute('hidden', '');
        konten()?.removeAttribute('hidden');
    };

    const fade = (elemen) => {
        if (!elemen || kurangiGerakan()) {
            return;
        }

        animate(elemen, { opacity: [0.4, 1] }, { duration: 0.2, easing: 'ease-out' });
    };

    const gantiPlaceholderGambar = (gambar) => {
        if (!(gambar instanceof Element) || !gambar.matches('[data-draft-thumbnail]')) {
            return;
        }

        const placeholder = document.createElement('div');
        placeholder.setAttribute('data-draft-placeholder', '');
        placeholder.setAttribute('role', 'img');
        placeholder.setAttribute('aria-label', 'Gambar draft tidak tersedia');
        placeholder.className = 'h-full w-full bg-border';
        gambar.replaceWith(placeholder);
    };

    const gantiGambarRusak = () => {
        akar.querySelectorAll('[data-draft-thumbnail]').forEach((gambar) => {
            if (gambar.complete && gambar.naturalWidth === 0) {
                gantiPlaceholderGambar(gambar);
            }
        });
    };

    const segarkanDaftar = async () => {
        if (!urlDaftar) {
            window.location.reload();

            return;
        }

        tampilkanSkeleton();

        try {
            const respons = await fetch(urlDaftar, {
                credentials: 'same-origin',
                headers: { Accept: 'text/html' },
            });

            if (!respons.ok) {
                throw new Error('Gagal memuat ulang daftar draft');
            }

            const html = await respons.text();
            const dokumen = new DOMParser().parseFromString(html, 'text/html');
            const kontenBaru = dokumen.querySelector('[data-draft-konten]');
            const wadah = konten();

            if (!kontenBaru || !wadah) {
                throw new Error('Data daftar draft baru tidak ditemukan');
            }

            wadah.replaceChildren(
                ...Array.from(kontenBaru.childNodes, (node) => document.importNode(node, true))
            );
            sembunyikanSkeleton();
            pasangIkon(wadah);
            gantiGambarRusak();
            fade(wadah);

            const tujuanFokus =
                wadah.querySelector('[data-buat-desain-kustom]') ??
                wadah.querySelector('[data-lanjutkan-desain]') ??
                wadah.querySelector('[data-hapus-draft]');

            tujuanFokus?.focus();
        } catch {
            window.location.reload();
        }
    };

    const tampilkanErrorHapus = (pesan) => {
        if (!errorHapus) {
            return;
        }

        if (!pesan) {
            if (teksErrorHapus) {
                teksErrorHapus.textContent = '';
            } else {
                errorHapus.textContent = '';
            }

            errorHapus.hidden = true;

            return;
        }

        if (teksErrorHapus) {
            teksErrorHapus.textContent = pesan;
        } else {
            errorHapus.textContent = pesan;
        }

        errorHapus.hidden = false;
    };

    const bukaDialogHapus = (tombol) => {
        if (!dialogHapus) {
            return;
        }

        pembukaHapus = tombol;
        urlHapus = tombol.getAttribute('data-url');
        tampilkanErrorHapus('');

        if (namaHapus) {
            namaHapus.textContent = tombol.getAttribute('data-nama') ?? 'ini';
        }

        if (typeof dialogHapus.showModal === 'function') {
            dialogHapus.showModal();
        } else {
            dialogHapus.setAttribute('open', '');
        }

        pasangIkon(dialogHapus);

        if (!kurangiGerakan()) {
            animate(dialogHapus, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
        }

        tombolBatal?.focus();
    };

    const tutupDialogHapus = () => {
        if (!dialogHapus) {
            return;
        }

        if (typeof dialogHapus.close === 'function' && dialogHapus.open) {
            dialogHapus.close();
        } else {
            dialogHapus.removeAttribute('open');
        }

        urlHapus = null;
        pembukaHapus?.focus();
        pembukaHapus = null;
    };

    akar.addEventListener('error', (event) => {
        if (event.target instanceof Element && event.target.matches('[data-draft-thumbnail]')) {
            gantiPlaceholderGambar(event.target);
        }
    }, true);

    akar.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const tombolHapus = event.target.closest('[data-hapus-draft]');

        if (tombolHapus) {
            event.preventDefault();
            bukaDialogHapus(tombolHapus);

            return;
        }

        if (event.target.closest('[data-tutup-hapus-draft]') || event.target.closest('[data-batal-hapus-draft]')) {
            event.preventDefault();
            tutupDialogHapus();

            return;
        }

        if (event.target === dialogHapus) {
            tutupDialogHapus();
        }
    });

    dialogHapus?.addEventListener('cancel', (event) => {
        event.preventDefault();
        tutupDialogHapus();
    });

    if (formHapus) {
        formHapus.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (sedangHapus || !urlHapus) {
                return;
            }

            sedangHapus = true;
            tampilkanErrorHapus('');

            if (tombolKonfirmasi) {
                tombolKonfirmasi.disabled = true;
                tombolKonfirmasi.setAttribute('aria-busy', 'true');
            }

            if (labelKonfirmasi) {
                labelKonfirmasi.textContent = 'Menghapus...';
            }

            try {
                const respons = await window.axios.delete(urlHapus, {
                    headers: { Accept: 'application/json' },
                });

                tampilkanToast({
                    variant: 'success',
                    message: respons.data?.message ?? 'Draft desain berhasil dihapus',
                });
                tutupDialogHapus();
                await segarkanDaftar();
            } catch (error) {
                if (error?.response?.status === 401) {
                    arahkanLogin();

                    return;
                }

                const pesan = error?.response?.data?.message
                    ?? 'Draft desain belum dapat dihapus, silakan coba lagi';
                tampilkanErrorHapus(pesan);
                tampilkanToast({ variant: 'error', message: pesan });
            } finally {
                sedangHapus = false;

                if (tombolKonfirmasi) {
                    tombolKonfirmasi.disabled = false;
                    tombolKonfirmasi.setAttribute('aria-busy', 'false');
                }

                if (labelKonfirmasi) {
                    labelKonfirmasi.textContent = 'Ya, Hapus';
                }
            }
        });
    }

    // Skeleton tidak boleh tampil saat halaman pertama kali dirender.
    sembunyikanSkeleton();
    gantiGambarRusak();
}

pasangDaftarDraft();
