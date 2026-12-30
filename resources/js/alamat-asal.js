import { arahkanKeLogin } from './sesi';

/*
 * S-ADM-E-05 (2/4): alamat asal pengiriman di halaman Kurir & Ongkir.
 * - Lokasi asal hanya bisa dipilih dari hasil GET /lokasi (CMP-02); mengetik
 *   ulang kolom pencarian membatalkan lokasi terpilih.
 * - FR-PROF-01 #11/#12: pesan tidak ditemukan / layanan bermasalah tampil di
 *   bawah kolom pencarian dan alamat tidak bisa disimpan tanpa lokasi.
 * - Form tetap dikirim sebagai PUT biasa agar kontrak JSON dan redirect server
 *   tetap menjadi satu-satunya penentu penyimpanan.
 */
function pasangAlamatAsal() {
    const form = document.querySelector('[data-form-alamat-asal]');

    if (!form) {
        return;
    }

    const akar = form.closest('[data-halaman-kurir]') ?? document;
    const urlLokasi = akar.getAttribute('data-url-lokasi') ?? '';
    const urlLogin = akar.getAttribute('data-url-login') ?? '/login';

    const inputJalan = form.querySelector('[name="alamat_jalan"]');
    const cari = form.querySelector('[data-cari-lokasi]');
    const hasil = form.querySelector('[data-hasil-lokasi]');
    const pesanLokasi = form.querySelector('[data-pesan-lokasi]');
    const kodeInput = form.querySelector('[data-kode-lokasi-terpilih]');
    const labelInput = form.querySelector('[data-label-lokasi-input]');
    const kotakTerpilih = form.querySelector('[data-lokasi-terpilih]');
    const teksTerpilih = form.querySelector('[data-label-lokasi-terpilih]');
    const tombolSimpan = form.querySelector('[data-simpan-alamat-asal]');
    const idleSimpan = tombolSimpan?.querySelector('[data-button-idle]');
    const loadingSimpan = tombolSimpan?.querySelector('[data-button-loading]');
    const labelSimpan = tombolSimpan?.querySelector('[data-label-simpan-alamat-asal]');

    let timerLokasi = null;
    let nomorLokasi = 0;
    let sedangSimpan = false;

    const galat = (field) => form.querySelector(`[data-galat-alamat="${field}"]`);

    const tampilkanGalat = (field, pesan) => {
        const kotak = galat(field);
        const teks = kotak?.querySelector('[data-teks-galat]');

        if (!kotak || !teks) {
            return;
        }

        if (!pesan) {
            teks.textContent = '';
            kotak.setAttribute('hidden', '');

            return;
        }

        teks.textContent = pesan;
        kotak.removeAttribute('hidden');
    };

    const bersihkanGalat = () => {
        tampilkanGalat('alamat_jalan', '');
        tampilkanGalat('kode_lokasi', '');
    };

    const tampilkanPesanLokasi = (pesan) => {
        if (!pesanLokasi) {
            return;
        }

        if (!pesan) {
            pesanLokasi.textContent = '';
            pesanLokasi.setAttribute('hidden', '');

            return;
        }

        pesanLokasi.textContent = pesan;
        pesanLokasi.removeAttribute('hidden');
    };

    const bersihkanHasilLokasi = () => {
        if (!hasil) {
            return;
        }

        hasil.textContent = '';
        hasil.setAttribute('hidden', '');
    };

    const aturLokasiTerpilih = (kode, label) => {
        if (kodeInput) {
            kodeInput.value = kode;
        }

        if (labelInput) {
            labelInput.value = label;
        }

        if (teksTerpilih) {
            teksTerpilih.textContent = label;
        }

        if (kotakTerpilih) {
            if (kode !== '' && label !== '') {
                kotakTerpilih.removeAttribute('hidden');
            } else {
                kotakTerpilih.setAttribute('hidden', '');
            }
        }

        if (cari) {
            cari.value = label;
        }
    };

    // Mengetik ulang kolom pencarian membatalkan pilihan, tetapi tidak boleh
    // menimpa ketikan pengguna di kolom itu sendiri.
    const bersihkanLokasiTerpilih = () => {
        if (kodeInput) {
            kodeInput.value = '';
        }

        if (labelInput) {
            labelInput.value = '';
        }

        if (teksTerpilih) {
            teksTerpilih.textContent = '';
        }

        if (kotakTerpilih) {
            kotakTerpilih.setAttribute('hidden', '');
        }
    };

    const cariLokasiSekarang = async (kata) => {
        if (!urlLokasi) {
            return;
        }

        const nomor = ++nomorLokasi;

        bersihkanHasilLokasi();
        tampilkanPesanLokasi('Mencari lokasi...');

        try {
            const respons = await window.axios.get(urlLokasi, {
                params: { search: kata },
                headers: { Accept: 'application/json' },
            });

            if (nomor !== nomorLokasi) {
                return;
            }

            const daftar = Array.isArray(respons?.data?.data) ? respons.data.data : [];

            if (daftar.length === 0) {
                tampilkanPesanLokasi('Lokasi tidak ditemukan, coba kata kunci lain');

                return;
            }

            tampilkanPesanLokasi('');

            if (!hasil) {
                return;
            }

            hasil.textContent = '';

            daftar.forEach((lokasi) => {
                const tombol = document.createElement('button');

                tombol.type = 'button';
                tombol.setAttribute('role', 'option');
                tombol.setAttribute('data-pilih-lokasi', '');
                tombol.setAttribute('data-kode-lokasi', String(lokasi.kode_lokasi ?? ''));
                tombol.setAttribute('data-label-lokasi', String(lokasi.label_lokasi ?? ''));
                tombol.className = 'flex min-h-[44px] w-full items-center rounded-input px-3 py-2 text-left text-sm text-text transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon';
                tombol.textContent = String(lokasi.label_lokasi ?? '');
                hasil.appendChild(tombol);
            });

            hasil.removeAttribute('hidden');
        } catch (error) {
            if (nomor !== nomorLokasi) {
                return;
            }

            if (error?.response?.status === 401) {
                arahkanKeLogin(urlLogin);

                return;
            }

            const pesan = error?.response?.data?.message
                ?? 'Layanan lokasi sedang bermasalah, silakan coba lagi';

            tampilkanPesanLokasi(pesan);
        }
    };

    const jadwalkanCariLokasi = () => {
        if (!cari) {
            return;
        }

        const kata = cari.value.trim();

        if (timerLokasi) {
            clearTimeout(timerLokasi);
            timerLokasi = null;
        }

        nomorLokasi += 1;

        if (kata === '') {
            bersihkanHasilLokasi();
            tampilkanPesanLokasi('');

            return;
        }

        timerLokasi = setTimeout(() => {
            cariLokasiSekarang(kata);
        }, 300);
    };

    const pilihLokasi = (tombol) => {
        const kode = tombol.getAttribute('data-kode-lokasi') ?? '';
        const label = tombol.getAttribute('data-label-lokasi') ?? '';

        aturLokasiTerpilih(kode, label);
        bersihkanHasilLokasi();
        tampilkanPesanLokasi('');
        tampilkanGalat('kode_lokasi', '');
    };

    const kunciSimpan = () => {
        if (tombolSimpan) {
            tombolSimpan.disabled = true;
            tombolSimpan.setAttribute('aria-busy', 'true');
        }

        if (idleSimpan && loadingSimpan) {
            idleSimpan.hidden = true;
            loadingSimpan.hidden = false;
        }

        if (labelSimpan) {
            labelSimpan.textContent = 'Menyimpan...';
        }
    };

    const bukaKunciSimpan = () => {
        if (tombolSimpan) {
            tombolSimpan.disabled = false;
            tombolSimpan.setAttribute('aria-busy', 'false');
        }

        if (idleSimpan && loadingSimpan) {
            idleSimpan.hidden = false;
            loadingSimpan.hidden = true;
        }

        if (labelSimpan) {
            labelSimpan.textContent = 'Simpan Alamat Asal';
        }
    };

    cari?.addEventListener('input', () => {
        bersihkanLokasiTerpilih();
        tampilkanGalat('kode_lokasi', '');
        jadwalkanCariLokasi();
    });

    form.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const tombolPilih = event.target.closest('[data-pilih-lokasi]');

        if (tombolPilih) {
            event.preventDefault();
            pilihLokasi(tombolPilih);
        }
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();

        if (sedangSimpan) {
            return;
        }

        bersihkanGalat();

        const jalan = inputJalan?.value.trim() ?? '';
        const kode = kodeInput?.value.trim() ?? '';
        let sah = true;

        if (jalan === '') {
            tampilkanGalat('alamat_jalan', 'Alamat jalan wajib diisi');
            sah = false;
        }

        if (kode === '') {
            tampilkanGalat('kode_lokasi', 'Lokasi wajib dipilih');
            sah = false;
        }

        if (!sah) {
            if (jalan === '') {
                inputJalan?.focus();
            } else {
                cari?.focus();
            }

            return;
        }

        sedangSimpan = true;
        kunciSimpan();
        form.submit();
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            sedangSimpan = false;
            bukaKunciSimpan();
        }
    });
}

pasangAlamatAsal();
