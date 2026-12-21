import { animate } from 'motion';
import { pasangIkon } from './icons';
import { kurangiGerakan } from './motion';
import { tampilkanToast } from './toast';

/*
 * Interaksi S-CKOT-01 langkah 2 (FR-CKOT-01 #3/#8, CMP-08):
 * - memilih alamat dan kurir memanggil POST /checkout/ongkir dengan item_ids;
 * - ongkir dan total diperbarui, Buat Pesanan aktif hanya setelah tarif tersedia;
 * - saat ongkir gagal, pesan + tombol Coba Lagi tampil dan tombol pesanan tetap mati;
 * - respons lama diabaikan bila pilihan berubah saat permintaan masih berjalan;
 * - sesi berakhir (401) mengarahkan ke login.
 */
function pasangCheckout() {
    const akar = document.querySelector('[data-checkout]');

    if (!akar) {
        return;
    }

    const urlOngkir = akar.getAttribute('data-url-ongkir') ?? '';
    const urlVoucher = akar.getAttribute('data-url-voucher') ?? '';
    const urlBuat = akar.getAttribute('data-url-buat') ?? '';
    const urlPesanan = akar.getAttribute('data-url-pesanan') ?? '';
    const urlAlamat = akar.getAttribute('data-url-alamat') ?? '';
    const urlAlamatUtama = akar.getAttribute('data-url-alamat-utama') ?? '';
    const urlLokasi = akar.getAttribute('data-url-lokasi') ?? '';
    const urlLogin = akar.getAttribute('data-url-login') ?? '';
    const subtotalBarang = Number(akar.getAttribute('data-subtotal-barang')) || 0;
    const itemIds = (() => {
        try {
            const hasil = JSON.parse(akar.getAttribute('data-item-ids') ?? '[]');

            return Array.isArray(hasil) ? hasil : [];
        } catch {
            return [];
        }
    })();

    const ongkirNilai = () => akar.querySelector('[data-ongkir-nilai]');
    const totalNilai = () => akar.querySelector('[data-total-nilai]');
    const buatPesanan = () => akar.querySelector('[data-buat-pesanan]');
    const petunjuk = () => akar.querySelector('[data-petunjuk-checkout]');
    const galatOngkir = () => akar.querySelector('[data-ongkir-error]');
    const pesanOngkir = () => akar.querySelector('[data-pesan-ongkir]');
    const ringkasan = () => akar.querySelector('[data-ringkasan-checkout]');
    const inputVoucher = () => akar.querySelector('[data-input-voucher]');
    const pakaiVoucher = () => akar.querySelector('[data-pakai-voucher]');
    const voucherTerpakai = () => akar.querySelector('[data-voucher-terpakai]');
    const voucherKode = () => akar.querySelector('[data-voucher-kode]');
    const pesanVoucher = () => akar.querySelector('[data-pesan-voucher]');
    const barisDiskon = () => akar.querySelector('[data-baris-diskon]');
    const diskonNilai = () => akar.querySelector('[data-diskon-nilai]');
    const bagianVoucher = () => akar.querySelector('[data-bagian-voucher]');
    const labelBuat = () => akar.querySelector('[data-label-buat]');
    const pesanPesanan = () => akar.querySelector('[data-pesan-pesanan]');
    const teksPesanPesanan = () => akar.querySelector('[data-teks-pesan-pesanan]');
    const masalahPesanan = () => akar.querySelector('[data-masalah-pesanan]');
    const tautanKeranjang = () => akar.querySelector('[data-tautan-keranjang]');
    const tambahAlamat = () => akar.querySelector('[data-tambah-alamat]');
    const modalAlamat = () => akar.querySelector('[data-form-alamat]');
    const formAlamat = () => akar.querySelector('[data-form-alamat-elemen]');
    const daftarAlamat = () => akar.querySelector('[data-daftar-alamat]');
    const alamatKosong = () => akar.querySelector('[data-alamat-kosong]');
    const cariLokasi = () => akar.querySelector('[data-cari-lokasi]');
    const hasilLokasi = () => akar.querySelector('[data-hasil-lokasi]');
    const pesanLokasi = () => akar.querySelector('[data-pesan-lokasi]');
    const kodeLokasi = () => akar.querySelector('[data-kode-lokasi-terpilih]');
    const lokasiTerpilih = () => akar.querySelector('[data-lokasi-terpilih]');
    const labelLokasiTerpilih = () => akar.querySelector('[data-label-lokasi-terpilih]');
    const simpanAlamat = () => akar.querySelector('[data-simpan-alamat]');
    const labelSimpanAlamat = () => akar.querySelector('[data-label-simpan-alamat]');
    const pesanFormAlamat = () => akar.querySelector('[data-pesan-form-alamat]');
    const jadikanUtama = () => akar.querySelector('[data-jadikan-utama]');

    let ongkirTerpakai = null;
    let diskonTerpakai = 0;
    let totalSetelahDiskon = null;
    let kodeVoucherTerpakai = null;

    const rupiah = (nilai) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(nilai) || 0);

    const perbaruiTotal = () => {
        const total = totalNilai();

        if (!total) {
            return;
        }

        const tanpaOngkir = totalSetelahDiskon ?? subtotalBarang - diskonTerpakai;
        const dasar = ongkirTerpakai === null
            ? tanpaOngkir
            : subtotalBarang + ongkirTerpakai - diskonTerpakai;

        total.textContent = rupiah(Math.max(0, dasar));
    };

    const fade = (elemen) => {
        if (!elemen || kurangiGerakan()) {
            return;
        }

        animate(elemen, { opacity: [0.4, 1] }, { duration: 0.2, easing: 'ease-out' });
    };

    const pilihan = () => ({
        address_id: akar.querySelector('[data-pilih-alamat]:checked')?.value ?? null,
        courier_id: akar.querySelector('[data-pilih-kurir]:checked')?.value ?? null,
    });

    const sembunyikanGalat = () => {
        galatOngkir()?.setAttribute('hidden', '');
    };

    const tampilkanGalat = (pesan) => {
        const kotak = galatOngkir();
        const teks = pesanOngkir();

        if (teks) {
            teks.textContent = pesan;
        }

        kotak?.removeAttribute('hidden');
        pasangIkon(kotak ?? akar);

        const nilai = ongkirNilai();

        if (nilai) {
            nilai.textContent = 'Belum tersedia';
            nilai.classList.remove('text-text', 'text-text-muted');
            nilai.classList.add('text-danger');
        }

        const tombol = buatPesanan();

        if (tombol) {
            tombol.disabled = true;
        }

        const info = petunjuk();

        if (info) {
            info.textContent = 'Ongkir belum tersedia. Perbaiki pilihan atau coba lagi.';
        }
    };

    const tanganiGagal = (error) => {
        if (error?.response?.status === 401) {
            window.location.assign(urlLogin || '/login');

            return;
        }

        const pesan = error?.response?.data?.message
            ?? (error?.response
                ? 'Ongkir belum dapat dihitung, silakan coba lagi'
                : 'Gagal menghitung ulang total. Silakan coba lagi.');

        ongkirTerpakai = null;
        perbaruiTotal();
        tampilkanGalat(pesan);
        tampilkanToast({ variant: 'error', message: pesan });
    };

    let nomorPermintaan = 0;

    const hitungOngkir = async () => {
        const { address_id, courier_id } = pilihan();
        const tombol = buatPesanan();

        if (!address_id || !courier_id) {
            sembunyikanGalat();
            nomorPermintaan += 1;
            ongkirTerpakai = null;
            perbaruiTotal();

            if (tombol) {
                tombol.disabled = true;
            }

            const info = petunjuk();

            if (info) {
                info.textContent = 'Alamat dan kurir wajib dipilih';
            }

            return;
        }

        if (!urlOngkir || itemIds.length === 0) {
            return;
        }

        const nomor = ++nomorPermintaan;

        sembunyikanGalat();

        if (tombol) {
            tombol.disabled = true;
        }

        ringkasan()?.setAttribute('aria-busy', 'true');

        const nilai = ongkirNilai();

        if (nilai) {
            nilai.textContent = 'Menghitung ongkir...';
            nilai.classList.remove('text-text', 'text-danger');
            nilai.classList.add('text-text-muted');
        }

        const info = petunjuk();

        if (info) {
            info.textContent = 'Menghitung ongkir...';
        }

        try {
            const respons = await window.axios.post(
                urlOngkir,
                {
                    item_ids: itemIds,
                    address_id: Number(address_id),
                    courier_id: Number(courier_id),
                },
                { headers: { Accept: 'application/json' } }
            );

            if (nomor !== nomorPermintaan) {
                return;
            }

            const data = respons?.data?.data ?? {};

            if (nilai) {
                nilai.textContent = rupiah(data.ongkir);
                nilai.classList.remove('text-text-muted', 'text-danger');
                nilai.classList.add('text-text');
                fade(nilai);
            }

            ongkirTerpakai = Number(data.ongkir) || 0;
            perbaruiTotal();

            const total = totalNilai();

            if (total) {
                fade(total);
            }

            const tombolPesan = buatPesanan();

            if (tombolPesan) {
                tombolPesan.disabled = false;
            }

            const petunjukEl = petunjuk();

            if (petunjukEl) {
                petunjukEl.textContent = 'Total sudah termasuk ongkir.';
            }
        } catch (error) {
            if (nomor !== nomorPermintaan) {
                return;
            }

            tanganiGagal(error);
        } finally {
            if (nomor === nomorPermintaan) {
                ringkasan()?.setAttribute('aria-busy', 'false');
            }
        }
    };

    const tampilkanPesanVoucher = (pesan) => {
        const teks = pesanVoucher();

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

    let nomorVoucher = 0;

    const terapkanVoucher = async () => {
        const input = inputVoucher();
        const kode = (input?.value ?? '').trim();

        tampilkanPesanVoucher('');

        if (kode === '') {
            tampilkanPesanVoucher('Kode voucher tidak valid atau sudah kedaluwarsa');

            return;
        }

        if (!urlVoucher || itemIds.length === 0) {
            return;
        }

        const nomor = ++nomorVoucher;
        const tombol = pakaiVoucher();
        const bagian = bagianVoucher();

        if (tombol) {
            tombol.disabled = true;
        }

        bagian?.setAttribute('aria-busy', 'true');

        try {
            const respons = await window.axios.post(
                urlVoucher,
                {
                    item_ids: itemIds,
                    kode_voucher: kode,
                },
                { headers: { Accept: 'application/json' } }
            );

            if (nomor !== nomorVoucher) {
                return;
            }

            const data = respons?.data?.data;

            if (!data?.kode) {
                throw new Error('Respons voucher tidak lengkap');
            }

            diskonTerpakai = Number(data.diskon_voucher) || 0;
            totalSetelahDiskon = Number(data.total_belanja);
            kodeVoucherTerpakai = data.kode;

            const kodeEl = voucherKode();

            if (kodeEl) {
                kodeEl.textContent = data.kode;
            }

            voucherTerpakai()?.removeAttribute('hidden');
            barisDiskon()?.removeAttribute('hidden');

            const diskonEl = diskonNilai();

            if (diskonEl) {
                diskonEl.textContent = '- ' + rupiah(diskonTerpakai);
            }

            if (input) {
                input.value = '';
            }

            perbaruiTotal();
            fade(totalNilai());
            pasangIkon(bagian ?? akar);
        } catch (error) {
            if (nomor !== nomorVoucher) {
                return;
            }

            if (error?.response?.status === 401) {
                window.location.assign(urlLogin || '/login');

                return;
            }

            const pesan = error?.response?.data?.message ?? 'Gagal memeriksa voucher. Silakan coba lagi.';

            tampilkanPesanVoucher(pesan);
            tampilkanToast({ variant: 'error', message: pesan });
        } finally {
            if (nomor === nomorVoucher) {
                if (tombol) {
                    tombol.disabled = false;
                }

                bagian?.setAttribute('aria-busy', 'false');
            }
        }
    };

    const lepasVoucher = () => {
        nomorVoucher += 1;
        diskonTerpakai = 0;
        totalSetelahDiskon = null;
        kodeVoucherTerpakai = null;
        voucherTerpakai()?.setAttribute('hidden', '');
        barisDiskon()?.setAttribute('hidden', '');

        const diskonEl = diskonNilai();

        if (diskonEl) {
            diskonEl.textContent = rupiah(0);
        }

        tampilkanPesanVoucher('');

        const input = inputVoucher();

        if (input) {
            input.value = '';
            input.focus();
        }

        perbaruiTotal();
        fade(totalNilai());
    };

    const sembunyikanPesanPesanan = () => {
        pesanPesanan()?.setAttribute('hidden', '');

        const teks = teksPesanPesanan();

        if (teks) {
            teks.textContent = '';
        }

        const daftar = masalahPesanan();

        if (daftar) {
            daftar.textContent = '';
            daftar.setAttribute('hidden', '');
        }

        tautanKeranjang()?.setAttribute('hidden', '');
    };

    const tampilkanPesanPesanan = (pesan, items = [], tautan = false) => {
        const kotak = pesanPesanan();
        const teks = teksPesanPesanan();

        if (teks) {
            teks.textContent = pesan;
        }

        const daftar = masalahPesanan();

        if (daftar) {
            daftar.textContent = '';
            items.forEach((item) => {
                const li = document.createElement('li');
                li.textContent = typeof item === 'string' ? item : item?.label ?? '';

                if (li.textContent) {
                    daftar.appendChild(li);
                }
            });

            if (daftar.children.length > 0) {
                daftar.removeAttribute('hidden');
            } else {
                daftar.setAttribute('hidden', '');
            }
        }

        const link = tautanKeranjang();

        if (link) {
            if (tautan) {
                link.removeAttribute('hidden');
            } else {
                link.setAttribute('hidden', '');
            }
        }

        kotak?.removeAttribute('hidden');
        pasangIkon(kotak ?? akar);
    };

    let sedangMengirim = false;

    const kirimPesanan = async () => {
        const { address_id, courier_id } = pilihan();

        if (sedangMengirim) {
            return;
        }

        sembunyikanPesanPesanan();

        if (!address_id || !courier_id) {
            const pesan = 'Alamat dan kurir wajib dipilih';

            tampilkanPesanPesanan(pesan);
            tampilkanToast({ variant: 'error', message: pesan });

            return;
        }

        if (!urlBuat || itemIds.length === 0) {
            return;
        }

        const tombol = buatPesanan();
        const label = labelBuat();
        sedangMengirim = true;

        if (tombol) {
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
        }

        if (label) {
            label.textContent = 'Memproses Pesanan...';
        }

        let hentikanTombol = false;

        try {
            const muatan = {
                item_ids: itemIds,
                address_id: Number(address_id),
                courier_id: Number(courier_id),
            };

            if (kodeVoucherTerpakai) {
                muatan.kode_voucher = kodeVoucherTerpakai;
            }

            const respons = await window.axios.post(urlBuat, muatan, {
                headers: { Accept: 'application/json' },
            });

            const nomor = respons?.data?.data?.nomor_pesanan;

            if (!nomor || !urlPesanan) {
                throw new Error('Respons pesanan tidak lengkap');
            }

            hentikanTombol = true;
            window.location.assign(urlPesanan.replace('__NOMOR__', encodeURIComponent(nomor)));

            return;
        } catch (error) {
            if (error?.response?.status === 401) {
                window.location.assign(urlLogin || '/login');
                hentikanTombol = true;

                return;
            }

            const items = error?.response?.data?.data?.items ?? [];
            const keranjangBerubah = items.length > 0;
            const pesan = error?.response?.data?.message ?? 'Gagal membuat pesanan. Silakan coba lagi.';

            tampilkanPesanPesanan(pesan, items, keranjangBerubah);
            tampilkanToast({ variant: 'error', message: pesan });

            if (keranjangBerubah) {
                hentikanTombol = true;

                const info = petunjuk();

                if (info) {
                    info.textContent = 'Periksa kembali keranjang sebelum membuat pesanan.';
                }
            }
        } finally {
            sedangMengirim = false;

            if (tombol) {
                tombol.setAttribute('aria-busy', 'false');
                tombol.disabled = hentikanTombol;
            }

            if (label) {
                label.textContent = 'Buat Pesanan';
            }
        }
    };

    let labelLokasiAktif = '';
    let nomorLokasi = 0;
    let timerLokasi = null;
    let fokusSebelumModal = null;

    const galatAlamat = (field) => akar.querySelector(`[data-galat-alamat="${field}"]`);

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

        const umum = pesanFormAlamat();

        if (umum) {
            umum.textContent = '';
            umum.setAttribute('hidden', '');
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

    const resetFormAlamat = () => {
        formAlamat()?.reset();
        bersihkanGalatAlamat();
        bersihkanHasilLokasi();
        tampilkanPesanLokasi('');

        const kode = kodeLokasi();

        if (kode) {
            kode.value = '';
        }

        labelLokasiAktif = '';
        lokasiTerpilih()?.setAttribute('hidden', '');

        const label = labelLokasiTerpilih();

        if (label) {
            label.textContent = '';
        }
    };

    const bukaFormAlamat = () => {
        const modal = modalAlamat();

        if (!modal) {
            return;
        }

        resetFormAlamat();
        fokusSebelumModal = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        modal.removeAttribute('hidden');
        pasangIkon(modal);
        akar.querySelector('#alamat-nama-penerima')?.focus();
    };

    const tutupFormAlamat = () => {
        const modal = modalAlamat();

        if (!modal || modal.hasAttribute('hidden')) {
            return;
        }

        modal.setAttribute('hidden', '');
        resetFormAlamat();

        const kembali = fokusSebelumModal ?? tambahAlamat();

        if (kembali instanceof HTMLElement) {
            kembali.focus();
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
                window.location.assign(urlLogin || '/login');

                return;
            }

            const pesan = error?.response?.data?.message ?? 'Layanan lokasi sedang bermasalah, silakan coba lagi';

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
        const inputKode = kodeLokasi();

        if (inputKode) {
            inputKode.value = kode;
        }

        labelLokasiAktif = label;

        const teks = labelLokasiTerpilih();

        if (teks) {
            teks.textContent = label;
        }

        lokasiTerpilih()?.removeAttribute('hidden');

        const cari = cariLokasi();

        if (cari) {
            cari.value = label;
        }

        bersihkanHasilLokasi();
        tampilkanPesanLokasi('');
        tampilkanGalatAlamat('kode_lokasi', '');
        pasangIkon(lokasiTerpilih() ?? akar);
    };

    const bersihkanBadgeUtama = () => {
        akar.querySelectorAll('[data-daftar-alamat] li span').forEach((el) => {
            if (el.textContent === 'Utama' && el.children.length === 0) {
                el.remove();
            }
        });
    };

    const tambahRadioAlamat = (alamat) => {
        const daftar = daftarAlamat();

        if (!daftar) {
            return;
        }

        const li = document.createElement('li');
        const label = document.createElement('label');
        label.className = 'flex cursor-pointer items-start gap-3 rounded-input border border-border p-4 transition-colors duration-200 ease-out hover:border-maroon/50 has-[:checked]:border-maroon has-[:checked]:bg-blush-light/40';

        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'address_id';
        radio.value = String(alamat.id);
        radio.setAttribute('data-pilih-alamat', '');
        radio.checked = true;
        radio.className = 'mt-1 h-4 w-4 shrink-0 accent-maroon';

        const isi = document.createElement('span');
        isi.className = 'min-w-0 flex-1 text-sm';

        const baris = document.createElement('span');
        baris.className = 'flex flex-wrap items-center gap-2';

        const nama = document.createElement('span');
        nama.className = 'font-semibold text-text';
        nama.textContent = alamat.nama_penerima ?? '';

        const hp = document.createElement('span');
        hp.className = 'text-text-muted';
        hp.textContent = alamat.no_hp ?? '';

        baris.appendChild(nama);
        baris.appendChild(hp);

        if (alamat.is_utama) {
            const utama = document.createElement('span');
            utama.className = 'inline-flex items-center rounded-pill bg-maroon px-2 py-0.5 text-xs font-semibold text-white';
            utama.textContent = 'Utama';
            baris.appendChild(utama);
        }

        const jalan = document.createElement('span');
        jalan.className = 'mt-1 block text-text';
        jalan.textContent = alamat.alamat_lengkap ?? '';

        isi.appendChild(baris);
        isi.appendChild(jalan);

        if (alamat.label_lokasi) {
            const lokasi = document.createElement('span');
            lokasi.className = 'mt-0.5 block text-xs text-text-muted';
            lokasi.textContent = alamat.label_lokasi;
            isi.appendChild(lokasi);
        }

        label.appendChild(radio);
        label.appendChild(isi);
        li.appendChild(label);
        daftar.appendChild(li);
        daftar.querySelectorAll('[data-pilih-alamat]').forEach((r) => {
            if (r !== radio) {
                r.checked = false;
            }
        });
        alamatKosong()?.setAttribute('hidden', '');
    };

    const fokusGalatPertama = () => {
        const pertama = ['nama_penerima', 'no_hp', 'alamat_lengkap', 'kode_lokasi']
            .find((field) => galatAlamat(field) && !galatAlamat(field).hasAttribute('hidden'));

        if (pertama === 'kode_lokasi') {
            cariLokasi()?.focus();
        } else if (pertama) {
            formAlamat()?.querySelector(`[name="${pertama}"]`)?.focus();
        }
    };

    const kirimFormAlamat = async () => {
        const form = formAlamat();

        if (!form || !urlAlamat) {
            return;
        }

        bersihkanGalatAlamat();

        const data = new FormData(form);
        const nama = String(data.get('nama_penerima') ?? '').trim();
        const hp = String(data.get('no_hp') ?? '').trim();
        const jalan = String(data.get('alamat_lengkap') ?? '').trim();
        const kode = String(kodeLokasi()?.value ?? '').trim();
        const mintaUtama = Boolean(jadikanUtama()?.checked) && String(data.get('jadikan_utama') ?? '') !== '';
        let sah = true;

        if (nama === '') {
            tampilkanGalatAlamat('nama_penerima', 'Nama penerima wajib diisi');
            sah = false;
        }

        if (hp === '') {
            tampilkanGalatAlamat('no_hp', 'Nomor telepon wajib diisi');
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

        const tombol = simpanAlamat();
        const label = labelSimpanAlamat();

        if (tombol) {
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
        }

        if (label) {
            label.textContent = 'Menyimpan Alamat...';
        }

        try {
            const respons = await window.axios.post(urlAlamat, {
                nama_penerima: nama,
                no_hp: hp,
                alamat_lengkap: jalan,
                kode_lokasi: kode,
                label_lokasi: labelLokasiAktif,
            }, { headers: { Accept: 'application/json' } });

            let alamat = respons?.data?.data;

            if (!alamat?.id) {
                throw new Error('Respons alamat tidak lengkap');
            }

            if (mintaUtama && urlAlamatUtama) {
                try {
                    const utama = await window.axios.put(
                        urlAlamatUtama.replace('__ID__', encodeURIComponent(alamat.id)),
                        {},
                        { headers: { Accept: 'application/json' } }
                    );

                    alamat = { ...alamat, ...(utama?.data?.data ?? {}), is_utama: true };
                } catch (errorUtama) {
                    if (errorUtama?.response?.status === 401) {
                        window.location.assign(urlLogin || '/login');

                        return;
                    }

                    tampilkanToast({
                        variant: 'warning',
                        message: 'Alamat tersimpan, tetapi gagal dijadikan alamat utama.',
                    });
                }
            }

            if (alamat.is_utama) {
                bersihkanBadgeUtama();
            }

            tambahRadioAlamat(alamat);
            tutupFormAlamat();
            tampilkanToast({
                variant: 'success',
                message: respons?.data?.message ?? 'Alamat berhasil ditambahkan',
            });
            hitungOngkir();
        } catch (error) {
            if (error?.response?.status === 401) {
                window.location.assign(urlLogin || '/login');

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

            const pesanUmum = error?.response?.data?.message ?? 'Gagal menyimpan alamat. Silakan coba lagi.';
            const kotakUmum = pesanFormAlamat();

            if (!adaGalatField && kotakUmum) {
                kotakUmum.textContent = pesanUmum;
                kotakUmum.removeAttribute('hidden');
            }

            tampilkanToast({ variant: 'error', message: pesanUmum });

            if (adaGalatField) {
                fokusGalatPertama();
            }
        } finally {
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
            jadwalkanCariLokasi();
        }
    });

    akar.addEventListener('submit', (event) => {
        if (event.target instanceof Element && event.target.matches('[data-form-alamat-elemen]')) {
            event.preventDefault();
            kirimFormAlamat();
        }
    });

    akar.addEventListener('change', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        if (event.target.matches('[data-pilih-alamat], [data-pilih-kurir]')) {
            hitungOngkir();
        }
    });

    akar.addEventListener('keydown', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        if (event.key === 'Escape') {
            const modal = modalAlamat();

            if (modal && !modal.hasAttribute('hidden')) {
                event.preventDefault();
                tutupFormAlamat();

                return;
            }
        }

        if (event.key === 'Enter' && event.target.matches('[data-input-voucher]')) {
            event.preventDefault();
            terapkanVoucher();
        }
    });

    akar.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        if (event.target.matches('[data-form-alamat]')) {
            tutupFormAlamat();

            return;
        }

        const buka = event.target.closest('[data-tambah-alamat]');

        if (buka && akar.contains(buka)) {
            bukaFormAlamat();

            return;
        }

        const tutup = event.target.closest('[data-tutup-form-alamat]');

        if (tutup && akar.contains(tutup)) {
            tutupFormAlamat();

            return;
        }

        const pilih = event.target.closest('[data-pilih-lokasi]');

        if (pilih && akar.contains(pilih)) {
            pilihLokasi(pilih);

            return;
        }

        const cobaLagi = event.target.closest('[data-coba-ongkir]');

        if (cobaLagi && akar.contains(cobaLagi)) {
            hitungOngkir();

            return;
        }

        const pakai = event.target.closest('[data-pakai-voucher]');

        if (pakai && akar.contains(pakai)) {
            terapkanVoucher();

            return;
        }

        const hapus = event.target.closest('[data-hapus-voucher]');

        if (hapus && akar.contains(hapus)) {
            lepasVoucher();

            return;
        }

        const kirim = event.target.closest('[data-buat-pesanan]');

        if (kirim && akar.contains(kirim) && !kirim.disabled) {
            kirimPesanan();
        }
    });
}

pasangCheckout();
