import { animate } from 'motion';
import { pasangIkon } from './icons';
import { kurangiGerakan } from './motion';

/*
 * Interaksi S-KTLG-01:
 * - filter, urutan, pencarian (debounce), reset, dan paginasi memuat partial
 *   HTML dari server tanpa reload penuh; URL ikut diperbarui lewat history.
 * - skeleton CMP-11 tampil selama fetch, lalu hasil baru fade 200 ms.
 * - pencarian punya tombol hapus dan saran produk (CMP-02).
 * - di mobile sidebar filter menjadi bottom sheet (CMP-19 / RESPONSIVE §3.2).
 */
function pasangKatalog() {
    const form = document.querySelector('[data-filter-form]');

    if (!form) {
        return;
    }

    const hasil = form.querySelector('[data-katalog-hasil]');
    const skeleton = form.querySelector('[data-katalog-skeleton]');
    const jumlah = form.querySelector('[data-jumlah-produk]');
    const cari = form.querySelector('[data-cari-produk]');
    const urut = form.querySelector('[data-urut-produk]');
    const hapusCari = form.querySelector('[data-hapus-cari]');
    const wadahSaran = form.querySelector('[data-saran-produk]');
    const saranUrl = form.dataset.saranUrl;
    const panel = form.querySelector('[data-filter-panel]');
    const overlay = form.querySelector('[data-filter-sheet-overlay]');
    const tombolFilter = form.querySelector('[data-filter-sheet-toggle]');
    const tombolTutupFilter = form.querySelector('[data-filter-sheet-close]');

    if (!hasil) {
        return;
    }

    let timerCari = null;
    let timerSaran = null;
    let timerHarga = null;
    let nomorPermintaan = 0;
    let nomorSaran = 0;

    const tampilkanSkeleton = () => {
        skeleton?.removeAttribute('hidden');
        hasil.setAttribute('hidden', '');
    };

    const sembunyikanSkeleton = () => {
        skeleton?.setAttribute('hidden', '');
        hasil.removeAttribute('hidden');
    };

    const parameterForm = () => {
        const params = new URLSearchParams();

        new FormData(form).forEach((nilai, kunci) => {
            if (typeof nilai !== 'string') {
                return;
            }

            const bersih = nilai.trim();

            if (bersih !== '') {
                params.append(kunci, bersih);
            }
        });

        return params;
    };

    const perbaruiJumlah = (meta) => {
        if (!jumlah || !meta) {
            return;
        }

        const total = Number(meta.dataset.total ?? 0);
        const dari = Number(meta.dataset.dari ?? 0);
        const sampai = Number(meta.dataset.sampai ?? 0);

        if (total === 0 || (dari === 1 && sampai === total)) {
            jumlah.textContent = `Menampilkan ${total} produk`;
        } else {
            jumlah.textContent = `Menampilkan ${dari}–${sampai} dari ${total} produk`;
        }
    };

    const muat = async (params, { push = true } = {}) => {
        const url = new URL(form.action, window.location.origin);
        params.forEach((nilai, kunci) => url.searchParams.append(kunci, nilai));

        const nomor = ++nomorPermintaan;
        tampilkanSkeleton();

        try {
            const respons = await fetch(url.toString(), {
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/html',
                    'X-Katalog-Partial': '1',
                },
            });

            if (!respons.ok) {
                throw new Error('Gagal memuat katalog');
            }

            const html = await respons.text();

            if (nomor !== nomorPermintaan) {
                return;
            }

            hasil.innerHTML = html;
            perbaruiJumlah(hasil.querySelector('[data-katalog-meta]'));

            if (push) {
                window.history.pushState({}, '', url.pathname + url.search);
            }

            sembunyikanSkeleton();
            pasangIkon(hasil);

            if (!kurangiGerakan()) {
                animate(hasil, { opacity: [0, 1] }, { duration: 0.2, easing: 'ease-out' });
            }
        } catch {
            if (nomor !== nomorPermintaan) {
                return;
            }

            sembunyikanSkeleton();
        }
    };

    const aturTombolHapus = () => {
        if (!hapusCari || !cari) {
            return;
        }

        hapusCari.hidden = cari.value.trim() === '';
    };

    const sembunyikanSaran = () => {
        nomorSaran++;

        if (!wadahSaran) {
            return;
        }

        wadahSaran.setAttribute('hidden', '');
        wadahSaran.innerHTML = '';
        cari?.setAttribute('aria-expanded', 'false');
    };

    const tampilkanSaran = (daftar) => {
        if (!wadahSaran) {
            return;
        }

        wadahSaran.innerHTML = '';

        if (daftar.length === 0) {
            sembunyikanSaran();

            return;
        }

        daftar.slice(0, 5).forEach((nama) => {
            const tombol = document.createElement('button');
            tombol.type = 'button';
            tombol.setAttribute('role', 'option');
            tombol.className = 'flex min-h-[44px] w-full items-center gap-2 px-4 text-left text-sm text-text transition-colors duration-200 ease-out hover:bg-blush-light focus:bg-blush-light focus:outline-none';

            const ikon = document.createElement('i');
            ikon.setAttribute('data-lucide', 'search');
            ikon.setAttribute('aria-hidden', 'true');
            ikon.className = 'h-4 w-4 shrink-0 text-text-muted';

            const teks = document.createElement('span');
            teks.textContent = nama;

            tombol.append(ikon, teks);
            tombol.addEventListener('click', () => {
                if (!cari) {
                    return;
                }

                cari.value = nama;
                aturTombolHapus();
                sembunyikanSaran();
                clearTimeout(timerCari);
                muat(parameterForm());
                cari.focus();
            });
            tombol.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    sembunyikanSaran();
                    cari?.focus();
                } else if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    tombol.nextElementSibling?.focus();
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    (tombol.previousElementSibling ?? cari)?.focus();
                }
            });

            wadahSaran.appendChild(tombol);
        });

        wadahSaran.removeAttribute('hidden');
        cari?.setAttribute('aria-expanded', 'true');
        pasangIkon(wadahSaran);

        if (!kurangiGerakan()) {
            animate(wadahSaran, { opacity: [0, 1] }, { duration: 0.2, easing: 'ease-out' });
        }
    };

    const muatSaran = async (nilai) => {
        if (!saranUrl || !wadahSaran) {
            return;
        }

        const kata = nilai.trim();

        if (kata === '') {
            sembunyikanSaran();

            return;
        }

        const url = new URL(saranUrl, window.location.origin);
        url.searchParams.set('q', kata);
        url.searchParams.set('per_page', '5');

        const nomor = ++nomorSaran;

        try {
            const respons = await fetch(url.toString(), {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });

            if (!respons.ok) {
                throw new Error('Gagal memuat saran');
            }

            const data = await respons.json();

            if (nomor !== nomorSaran || (cari?.value ?? '').trim() !== kata) {
                return;
            }

            const daftar = Array.isArray(data.data)
                ? data.data
                      .map((item) => item?.nama)
                      .filter((nama) => typeof nama === 'string' && nama !== '')
                : [];

            tampilkanSaran(daftar);
        } catch {
            if (nomor === nomorSaran) {
                sembunyikanSaran();
            }
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(timerCari);
        clearTimeout(timerSaran);
        sembunyikanSaran();
        muat(parameterForm());
    });

    form.addEventListener('change', (event) => {
        const target = event.target;

        if (!(target instanceof HTMLElement) || target === cari) {
            return;
        }

        if (target.matches('input[type="checkbox"], input[type="radio"], select')) {
            clearTimeout(timerCari);
            muat(parameterForm());
        }
    });

    form.addEventListener('input', (event) => {
        const target = event.target;

        if (target instanceof HTMLElement && target.matches('input[type="number"]')) {
            clearTimeout(timerHarga);
            timerHarga = setTimeout(() => muat(parameterForm()), 400);
        }
    });

    cari?.addEventListener('input', () => {
        aturTombolHapus();
        clearTimeout(timerCari);
        clearTimeout(timerSaran);

        const nilai = cari.value;

        if (nilai.trim() === '') {
            sembunyikanSaran();
        } else {
            timerSaran = setTimeout(() => muatSaran(nilai), 200);
        }

        timerCari = setTimeout(() => muat(parameterForm()), 300);
    });

    cari?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            sembunyikanSaran();
        } else if (event.key === 'Enter') {
            event.preventDefault();
            clearTimeout(timerCari);
            clearTimeout(timerSaran);
            sembunyikanSaran();
            muat(parameterForm());
        } else if (event.key === 'ArrowDown' && wadahSaran && !wadahSaran.hidden) {
            const pertama = wadahSaran.querySelector('button');

            if (pertama) {
                event.preventDefault();
                pertama.focus();
            }
        }
    });

    hapusCari?.addEventListener('click', () => {
        if (!cari) {
            return;
        }

        cari.value = '';
        aturTombolHapus();
        clearTimeout(timerCari);
        clearTimeout(timerSaran);
        sembunyikanSaran();
        muat(parameterForm());
        cari.focus();
    });

    document.addEventListener('click', (event) => {
        const target = event.target;

        if (!(target instanceof Element)) {
            return;
        }

        if (!target.closest('[data-cari-produk], [data-saran-produk]')) {
            sembunyikanSaran();
        }
    });

    const resetFilter = () => {
        form.querySelectorAll('input[type="checkbox"]').forEach((kotak) => {
            kotak.checked = false;
        });
        form.querySelectorAll('input[type="radio"][name="jenis"]').forEach((radio) => {
            radio.checked = radio.value === '';
        });
        form.querySelectorAll('input[type="number"]').forEach((input) => {
            input.value = '';
        });

        if (cari) {
            cari.value = '';
        }

        if (urut) {
            urut.value = '';
        }

        aturTombolHapus();
        clearTimeout(timerCari);
        clearTimeout(timerSaran);
        clearTimeout(timerHarga);
        sembunyikanSaran();
        muat(new URLSearchParams());
    };

    document.addEventListener('click', (event) => {
        const target = event.target;

        if (!(target instanceof Element)) {
            return;
        }

        const reset = target.closest('[data-reset-filter]');

        if (!reset) {
            return;
        }

        event.preventDefault();
        resetFilter();
    });

    hasil.addEventListener('click', (event) => {
        const target = event.target;

        if (!(target instanceof Element) || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const tautan = target.closest('[data-pagination] a[href]');

        if (!tautan) {
            return;
        }

        event.preventDefault();
        const url = new URL(tautan.href, window.location.origin);
        muat(new URLSearchParams(url.search));
    });

    const sinkronFormDariUrl = () => {
        const params = new URLSearchParams(window.location.search);
        const kategoriDipilih = [...params.getAll('kategori_id'), ...params.getAll('kategori_id[]')];

        form.querySelectorAll('input[type="checkbox"][name="kategori_id[]"]').forEach((kotak) => {
            kotak.checked = kategoriDipilih.includes(kotak.value);
        });
        form.querySelectorAll('input[type="radio"][name="jenis"]').forEach((radio) => {
            radio.checked = (params.get('jenis') ?? '') === radio.value;
        });

        ['harga_min', 'harga_max'].forEach((nama) => {
            const input = form.querySelector(`input[name="${nama}"]`);

            if (input) {
                input.value = params.get(nama) ?? '';
            }
        });

        if (cari) {
            cari.value = params.get('q') ?? '';
        }

        if (urut) {
            urut.value = params.get('urut') ?? '';
        }

        aturTombolHapus();
        sembunyikanSaran();
    };

    window.addEventListener('popstate', () => {
        sinkronFormDariUrl();
        muat(new URLSearchParams(window.location.search), { push: false });
    });

    aturTombolHapus();

    // Bottom sheet filter mobile.
    if (panel && tombolFilter) {
        const mediaMobile = window.matchMedia('(max-width: 767px)');
        const kelasTutupPanel = ['invisible', 'translate-y-full', 'opacity-0'];
        const kelasBukaPanel = ['visible', 'translate-y-0', 'opacity-100'];
        const kelasTutupOverlay = ['opacity-0', 'pointer-events-none'];
        const kelasBukaOverlay = ['opacity-100', 'pointer-events-auto'];

        const bukaFilter = () => {
            panel.removeAttribute('inert');
            panel.classList.remove(...kelasTutupPanel);
            panel.classList.add(...kelasBukaPanel);
            overlay?.classList.remove(...kelasTutupOverlay);
            overlay?.classList.add(...kelasBukaOverlay);
            tombolFilter.setAttribute('aria-expanded', 'true');
            tombolTutupFilter?.focus();
        };

        const tutupFilter = () => {
            if (mediaMobile.matches) {
                panel.setAttribute('inert', '');
            }

            panel.classList.remove(...kelasBukaPanel);
            panel.classList.add(...kelasTutupPanel);
            overlay?.classList.remove(...kelasBukaOverlay);
            overlay?.classList.add(...kelasTutupOverlay);
            tombolFilter.setAttribute('aria-expanded', 'false');
            tombolFilter.focus();
        };

        const aturPanelUntukLayar = () => {
            if (mediaMobile.matches) {
                if (tombolFilter.getAttribute('aria-expanded') !== 'true') {
                    panel.setAttribute('inert', '');
                }
            } else {
                panel.removeAttribute('inert');
                panel.classList.remove(...kelasBukaPanel);
                panel.classList.add(...kelasTutupPanel);
                overlay?.classList.remove(...kelasBukaOverlay);
                overlay?.classList.add(...kelasTutupOverlay);
                tombolFilter.setAttribute('aria-expanded', 'false');
            }
        };

        aturPanelUntukLayar();
        mediaMobile.addEventListener('change', aturPanelUntukLayar);

        tombolFilter.addEventListener('click', () => {
            if (tombolFilter.getAttribute('aria-expanded') === 'true') {
                tutupFilter();
            } else {
                bukaFilter();
            }
        });

        tombolTutupFilter?.addEventListener('click', tutupFilter);
        overlay?.addEventListener('click', tutupFilter);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && tombolFilter.getAttribute('aria-expanded') === 'true') {
                tutupFilter();
            }
        });
    }
}

pasangKatalog();
