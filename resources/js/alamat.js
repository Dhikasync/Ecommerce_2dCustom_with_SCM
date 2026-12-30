import { animate } from 'motion';
import { pasangIkon } from './icons';
import { kurangiGerakan } from './motion';
import { arahkanKeLogin } from './sesi';
import { tampilkanToast } from './toast';

/*
 * Interaksi S-PROF-01 langkah 5-6 (FR-PROF-01 #4-#7, #11-#12, CMP-02, CMP-08, CMP-09):
 * - Tambah/Ubah Alamat membuka modal form; lokasi hanya bisa dipilih dari GET /lokasi;
 * - form tambah memanggil POST /profil/alamat, form ubah memanggil PUT /profil/alamat/{id};
 * - Jadikan Alamat Utama memanggil PUT /profil/alamat/{id}/utama;
 * - Hapus membuka modal konfirmasi, lalu DELETE /profil/alamat/{id};
 * - error field/server tampil spesifik; sesi berakhir (401) mengarahkan ke login;
 * - sukses menampilkan toast lalu memuat ulang daftar alamat.
 */
const POLA_TELEPON = /^\+62[0-9]{9,12}$/;

function pasangAlamat() {
    const akar = document.querySelector('[data-halaman-alamat]');

    if (!akar) {
        return;
    }

    const urlLogin = akar.getAttribute('data-url-login') ?? '/login';
    const urlStore = akar.getAttribute('data-url-store') ?? '';
    const urlLokasi = akar.getAttribute('data-url-lokasi') ?? '';
    const arahkanLogin = () => {
        arahkanKeLogin(urlLogin);
    };

    const dialogHapus = akar.querySelector('[data-dialog-hapus-alamat]');
    const formHapus = akar.querySelector('[data-form-hapus-alamat]');
    const namaHapus = akar.querySelector('[data-nama-hapus-alamat]');
    const errorHapus = akar.querySelector('[data-error-hapus-alamat]');
    const teksErrorHapus = akar.querySelector('[data-teks-error-hapus-alamat]');
    const tombolKonfirmasi = akar.querySelector('[data-konfirmasi-hapus-alamat]');
    const labelKonfirmasi = akar.querySelector('[data-label-hapus-alamat]');

    const dialogForm = akar.querySelector('[data-dialog-alamat]');
    const formAlamat = akar.querySelector('[data-form-alamat]');
    const judulForm = akar.querySelector('[data-judul-form-alamat]');
    const pesanFormAlamat = akar.querySelector('[data-pesan-form-alamat]');
    const inputNama = formAlamat?.querySelector('[name="nama_penerima"]');
    const inputHp = formAlamat?.querySelector('[name="no_hp"]');
    const inputJalan = formAlamat?.querySelector('[name="alamat_lengkap"]');
    const cariLokasi = () => formAlamat?.querySelector('[data-cari-lokasi]');
    const hasilLokasi = () => formAlamat?.querySelector('[data-hasil-lokasi]');
    const pesanLokasi = () => formAlamat?.querySelector('[data-pesan-lokasi]');
    const kodeLokasi = () => formAlamat?.querySelector('[data-kode-lokasi-terpilih]');
    const lokasiTerpilih = () => formAlamat?.querySelector('[data-lokasi-terpilih]');
    const labelLokasiTerpilih = () => formAlamat?.querySelector('[data-label-lokasi-terpilih]');
    const tombolSimpanAlamat = () => formAlamat?.querySelector('[data-simpan-alamat]');
    const labelSimpanAlamat = () => formAlamat?.querySelector('[data-label-simpan-alamat]');

    let urlHapus = null;
    let pembukaHapus = null;
    let sedangHapus = false;
    let sedangProsesUtama = false;

    let modeForm = 'tambah';
    let urlSimpan = urlStore;
    let fokusSebelumForm = null;
    let labelLokasiAktif = '';
    let nomorLokasi = 0;
    let timerLokasi = null;
    let sedangSimpanAlamat = false;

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
            namaHapus.textContent = tombol.getAttribute('data-nama') ?? 'penerima';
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

        const tombolBatal = akar.querySelector('[data-batal-hapus-alamat]');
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

    const galatAlamat = (field) => formAlamat?.querySelector(`[data-galat-alamat="${field}"]`);

    const tampilkanGalatAlamat = (field, pesan) => {
        const kotak = galatAlamat(field);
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
        pasangIkon(kotak);
    };

    const bersihkanGalatAlamat = () => {
        ['nama_penerima', 'no_hp', 'alamat_lengkap', 'kode_lokasi'].forEach((field) => {
            tampilkanGalatAlamat(field, '');
        });

        if (pesanFormAlamat) {
            pesanFormAlamat.textContent = '';
            pesanFormAlamat.setAttribute('hidden', '');
        }
    };

    const tampilkanPesanLokasi = (pesan) => {
        const teks = pesanLokasi();

        if (!teks) {
            return;
        }

        if (!pesan) {
            teks.textContent = '';
            teks.setAttribute('hidden', '');

            return;
        }

        teks.textContent = pesan;
        teks.removeAttribute('hidden');
    };

    const bersihkanHasilLokasi = () => {
        const daftar = hasilLokasi();

        if (daftar) {
            daftar.textContent = '';
            daftar.setAttribute('hidden', '');
        }
    };

    const bersihkanLokasiTerpilih = () => {
        const inputKode = kodeLokasi();
        const kotak = lokasiTerpilih();
        const teks = labelLokasiTerpilih();

        if (inputKode) {
            inputKode.value = '';
        }

        labelLokasiAktif = '';

        if (teks) {
            teks.textContent = '';
        }

        kotak?.setAttribute('hidden', '');
    };

    const aturLokasiTerpilih = (kode, label) => {
        const inputKode = kodeLokasi();
        const kotak = lokasiTerpilih();
        const teks = labelLokasiTerpilih();
        const cari = cariLokasi();

        if (inputKode) {
            inputKode.value = kode;
        }

        labelLokasiAktif = label;

        if (teks) {
            teks.textContent = label;
        }

        if (kode !== '' && label !== '') {
            kotak?.removeAttribute('hidden');
        } else {
            kotak?.setAttribute('hidden', '');
        }

        if (cari) {
            cari.value = label;
        }
    };

    const resetFormAlamat = () => {
        formAlamat?.reset();
        bersihkanGalatAlamat();
        bersihkanHasilLokasi();
        tampilkanPesanLokasi('');

        if (timerLokasi) {
            clearTimeout(timerLokasi);
            timerLokasi = null;
        }

        nomorLokasi += 1;
        aturLokasiTerpilih('', '');
    };

    const bukaFormAlamat = (mode, tombol) => {
        if (!dialogForm || !formAlamat) {
            return;
        }

        resetFormAlamat();
        modeForm = mode;
        fokusSebelumForm = document.activeElement instanceof HTMLElement ? document.activeElement : null;

        if (mode === 'ubah') {
            urlSimpan = tombol.getAttribute('data-url') ?? '';

            if (judulForm) {
                judulForm.textContent = 'Ubah Alamat';
            }

            if (inputNama) {
                inputNama.value = tombol.getAttribute('data-nama-penerima') ?? '';
            }

            if (inputHp) {
                inputHp.value = tombol.getAttribute('data-no-hp') ?? '';
            }

            if (inputJalan) {
                inputJalan.value = tombol.getAttribute('data-alamat-lengkap') ?? '';
            }

            const kode = tombol.getAttribute('data-kode-lokasi') ?? '';
            const label = tombol.getAttribute('data-label-lokasi') ?? '';
            aturLokasiTerpilih(kode, kode !== '' ? label : '');
        } else {
            urlSimpan = urlStore;

            if (judulForm) {
                judulForm.textContent = 'Tambah Alamat Baru';
            }
        }

        if (typeof dialogForm.showModal === 'function') {
            dialogForm.showModal();
        } else {
            dialogForm.setAttribute('open', '');
        }

        pasangIkon(dialogForm);

        if (!kurangiGerakan()) {
            animate(dialogForm, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
        }

        inputNama?.focus();
    };

    const tutupFormAlamat = () => {
        if (!dialogForm) {
            return;
        }

        if (typeof dialogForm.close === 'function' && dialogForm.open) {
            dialogForm.close();
        } else {
            dialogForm.removeAttribute('open');
        }

        resetFormAlamat();

        if (fokusSebelumForm instanceof HTMLElement) {
            fokusSebelumForm.focus();
        }

        fokusSebelumForm = null;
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

            const wadah = hasilLokasi();

            if (!wadah) {
                return;
            }

            wadah.textContent = '';

            daftar.forEach((lokasi) => {
                const tombol = document.createElement('button');

                tombol.type = 'button';
                tombol.setAttribute('role', 'option');
                tombol.setAttribute('data-pilih-lokasi', '');
                tombol.setAttribute('data-kode-lokasi', String(lokasi.kode_lokasi ?? ''));
                tombol.setAttribute('data-label-lokasi', String(lokasi.label_lokasi ?? ''));
                tombol.className = 'flex min-h-[44px] w-full items-center rounded-input px-3 py-2 text-left text-sm text-text transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon';
                tombol.textContent = String(lokasi.label_lokasi ?? '');
                wadah.appendChild(tombol);
            });

            wadah.removeAttribute('hidden');
        } catch (error) {
            if (nomor !== nomorLokasi) {
                return;
            }

            if (error?.response?.status === 401) {
                arahkanLogin();

                return;
            }

            const pesan = error?.response?.data?.message
                ?? 'Layanan lokasi sedang bermasalah, silakan coba lagi';

            tampilkanPesanLokasi(pesan);
        }
    };

    const jadwalkanCariLokasi = () => {
        const input = cariLokasi();

        if (!input) {
            return;
        }

        const kata = input.value.trim();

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
        tampilkanGalatAlamat('kode_lokasi', '');
        pasangIkon(lokasiTerpilih() ?? akar);
    };

    const fokusGalatPertama = () => {
        const pertama = ['nama_penerima', 'no_hp', 'alamat_lengkap', 'kode_lokasi']
            .find((field) => galatAlamat(field) && !galatAlamat(field).hasAttribute('hidden'));

        if (pertama === 'kode_lokasi') {
            cariLokasi()?.focus();
        } else if (pertama) {
            formAlamat?.querySelector(`[name="${pertama}"]`)?.focus();
        }
    };

    const kirimFormAlamat = async () => {
        if (!formAlamat || sedangSimpanAlamat) {
            return;
        }

        bersihkanGalatAlamat();

        const nama = inputNama?.value.trim() ?? '';
        const hp = inputHp?.value.trim() ?? '';
        const jalan = inputJalan?.value.trim() ?? '';
        const kode = kodeLokasi()?.value.trim() ?? '';
        let sah = true;

        if (nama === '') {
            tampilkanGalatAlamat('nama_penerima', 'Nama penerima wajib diisi');
            sah = false;
        }

        if (hp === '') {
            tampilkanGalatAlamat('no_hp', 'Nomor telepon wajib diisi');
            sah = false;
        } else if (!POLA_TELEPON.test(hp)) {
            tampilkanGalatAlamat('no_hp', 'Format nomor telepon tidak valid');
            sah = false;
        }

        if (jalan === '') {
            tampilkanGalatAlamat('alamat_lengkap', 'Alamat lengkap wajib diisi');
            sah = false;
        }

        if (kode === '') {
            tampilkanGalatAlamat('kode_lokasi', 'Lokasi wajib dipilih');
            sah = false;
        }

        if (!sah) {
            fokusGalatPertama();

            return;
        }

        if (!urlSimpan) {
            return;
        }

        sedangSimpanAlamat = true;

        const tombol = tombolSimpanAlamat();
        const label = labelSimpanAlamat();

        if (tombol) {
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
        }

        if (label) {
            label.textContent = 'Menyimpan Alamat...';
        }

        const muatan = {
            nama_penerima: nama,
            no_hp: hp,
            alamat_lengkap: jalan,
            kode_lokasi: kode,
            label_lokasi: labelLokasiAktif,
        };

        try {
            const respons = modeForm === 'ubah'
                ? await window.axios.put(urlSimpan, muatan, {
                    headers: { Accept: 'application/json' },
                })
                : await window.axios.post(urlSimpan, muatan, {
                    headers: { Accept: 'application/json' },
                });

            tampilkanToast({
                variant: 'success',
                message: respons?.data?.message
                    ?? (modeForm === 'ubah' ? 'Alamat berhasil diperbarui' : 'Alamat berhasil ditambahkan'),
            });
            tutupFormAlamat();
            window.location.reload();
        } catch (error) {
            if (error?.response?.status === 401) {
                arahkanLogin();

                return;
            }

            const errors = error?.response?.data?.errors ?? {};
            let adaGalatField = false;

            ['nama_penerima', 'no_hp', 'alamat_lengkap', 'kode_lokasi'].forEach((field) => {
                const pesan = errors?.[field]?.[0];

                if (typeof pesan === 'string' && pesan !== '') {
                    tampilkanGalatAlamat(field, pesan);
                    adaGalatField = true;
                }
            });

            const pesanUmum = error?.response?.data?.message
                ?? 'Gagal menyimpan alamat. Silakan coba lagi.';

            if (!adaGalatField && pesanFormAlamat) {
                pesanFormAlamat.textContent = pesanUmum;
                pesanFormAlamat.removeAttribute('hidden');
            }

            tampilkanToast({ variant: 'error', message: pesanUmum });

            if (adaGalatField) {
                fokusGalatPertama();
            }
        } finally {
            sedangSimpanAlamat = false;

            if (tombol) {
                tombol.disabled = false;
                tombol.setAttribute('aria-busy', 'false');
            }

            if (label) {
                label.textContent = 'Simpan Alamat';
            }
        }
    };

    akar.addEventListener('input', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        if (event.target.matches('[data-cari-lokasi]')) {
            bersihkanLokasiTerpilih();
            jadwalkanCariLokasi();
        }
    });

    akar.addEventListener('click', async (event) => {
        const tombolUtama = event.target.closest('[data-jadikan-utama]');

        if (tombolUtama) {
            event.preventDefault();

            if (sedangProsesUtama) {
                return;
            }

            const url = tombolUtama.getAttribute('data-url');

            if (!url) {
                return;
            }

            sedangProsesUtama = true;
            tombolUtama.disabled = true;
            tombolUtama.setAttribute('aria-busy', 'true');

            try {
                const respons = await window.axios.put(url, {}, {
                    headers: { Accept: 'application/json' },
                });

                tampilkanToast({
                    variant: 'success',
                    message: respons.data?.message ?? 'Alamat utama berhasil ditetapkan',
                });
                window.location.reload();
            } catch (error) {
                if (error?.response?.status === 401) {
                    arahkanLogin();

                    return;
                }

                tampilkanToast({
                    variant: 'error',
                    message: error?.response?.data?.message ?? 'Alamat utama belum dapat ditetapkan, silakan coba lagi',
                });
            } finally {
                sedangProsesUtama = false;
                tombolUtama.disabled = false;
                tombolUtama.setAttribute('aria-busy', 'false');
            }

            return;
        }

        const tombolTambah = event.target.closest('[data-tambah-alamat]');

        if (tombolTambah) {
            event.preventDefault();
            bukaFormAlamat('tambah', tombolTambah);

            return;
        }

        const tombolUbah = event.target.closest('[data-ubah-alamat]');

        if (tombolUbah) {
            event.preventDefault();
            bukaFormAlamat('ubah', tombolUbah);

            return;
        }

        const tombolTutupForm = event.target.closest('[data-tutup-form-alamat]');

        if (tombolTutupForm) {
            event.preventDefault();
            tutupFormAlamat();

            return;
        }

        const tombolPilihLokasi = event.target.closest('[data-pilih-lokasi]');

        if (tombolPilihLokasi) {
            event.preventDefault();
            pilihLokasi(tombolPilihLokasi);

            return;
        }

        const tombolHapus = event.target.closest('[data-hapus-alamat]');

        if (tombolHapus) {
            event.preventDefault();
            bukaDialogHapus(tombolHapus);

            return;
        }

        if (event.target.closest('[data-tutup-hapus-alamat]') || event.target.closest('[data-batal-hapus-alamat]')) {
            event.preventDefault();
            tutupDialogHapus();

            return;
        }

        if (event.target === dialogForm) {
            tutupFormAlamat();

            return;
        }

        if (event.target === dialogHapus) {
            tutupDialogHapus();
        }
    });

    if (formAlamat) {
        formAlamat.addEventListener('submit', (event) => {
            event.preventDefault();
            kirimFormAlamat();
        });
    }

    dialogForm?.addEventListener('cancel', (event) => {
        event.preventDefault();
        tutupFormAlamat();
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
                    message: respons.data?.message ?? 'Alamat berhasil dihapus',
                });
                tutupDialogHapus();
                window.location.reload();
            } catch (error) {
                if (error?.response?.status === 401) {
                    arahkanLogin();

                    return;
                }

                const pesan = error?.response?.data?.message
                    ?? 'Alamat belum dapat dihapus, silakan coba lagi';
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
}

pasangAlamat();
