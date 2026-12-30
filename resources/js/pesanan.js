import { animate } from 'motion';
import { pasangIkon } from './icons';
import { kurangiGerakan } from './motion';
import { arahkanKeLogin } from './sesi';
import { tampilkanToast } from './toast';

/*
 * Interaksi S-ORDR-01 (FR-ORDR-01, FR-ORDR-02, FR-ORDR-04, FR-PAYM-01,
 * FR-PAYM-02, CMP-09, CMP-17):
 * - hitung mundur batas bayar diperbarui tiap detik; tenggat dari server (WIB);
 * - Bayar Sekarang memanggil POST pembayaran.buat lalu membuka pop-up Snap;
 * - Cek Status Pembayaran memanggil POST pembayaran.cek dan memuat ulang
 *   halaman bila status sudah berubah;
 * - pop-up ditutup bukan kegagalan: pesanan tetap Menunggu Pembayaran;
 * - Konfirmasi Diterima memanggil POST pesanan.terima;
 * - Batalkan Pesanan / Ajukan Pembatalan membuka modal alasan wajib (CMP-09).
 */
function pasangPesanan() {
    const akar = document.querySelector('[data-pesanan-detail]');

    if (!akar) {
        return;
    }

    const urlPembayaran = akar.getAttribute('data-url-pembayaran') ?? '';
    const urlCek = akar.getAttribute('data-url-cek-pembayaran') ?? '';
    const urlLogin = akar.getAttribute('data-url-login') ?? '/login';
    const snapUrl = akar.getAttribute('data-snap-url') ?? '';
    const clientKey = akar.getAttribute('data-client-key') ?? '';
    const urlTerima = akar.getAttribute('data-url-terima') ?? '';
    const urlBatalkan = akar.getAttribute('data-url-batalkan') ?? '';
    const urlAjukan = akar.getAttribute('data-url-ajukan-pembatalan') ?? '';

    const timer = () => akar.querySelector('[data-countdown-pembayaran]');
    const tombolBayar = () => akar.querySelector('[data-bayar-sekarang]');
    const tombolCek = () => akar.querySelector('[data-cek-status-pembayaran]');
    const kotakPesan = () => akar.querySelector('[data-pesan-pembayaran]');
    const labelBayar = () => akar.querySelector('[data-label-bayar]');
    const labelCek = () => akar.querySelector('[data-label-cek]');
    const tombolTerima = () => akar.querySelector('[data-konfirmasi-diterima]');
    const labelTerima = () => akar.querySelector('[data-label-terima]');
    const dialogPembatalan = () => akar.querySelector('[data-dialog-pembatalan]');
    const formPembatalan = () => akar.querySelector('[data-form-pembatalan]');
    const alasanPembatalan = () => akar.querySelector('[data-alasan-pembatalan]');
    const kotakErrorPembatalan = () => akar.querySelector('[data-error-pembatalan]');
    const teksErrorPembatalan = () => akar.querySelector('[data-teks-error-pembatalan]');
    const tombolKirimPembatalan = () => akar.querySelector('[data-kirim-pembatalan]');
    const labelKirimPembatalan = () => akar.querySelector('[data-label-kirim-pembatalan]');

    const arahkanLogin = () => {
        arahkanKeLogin(urlLogin);
    };

    const kelasWarna = {
        normal: 'text-maroon',
        mendesak: 'text-warning',
        kedaluwarsa: 'text-danger',
    };

    const ikonStatus = {
        normal: 'clock',
        mendesak: 'triangle-alert',
        kedaluwarsa: 'circle-x',
    };

    const tampilkanPesan = (pesan) => {
        const kotak = kotakPesan();

        if (!kotak) {
            return;
        }

        if (!pesan) {
            kotak.textContent = '';
            kotak.setAttribute('hidden', '');

            return;
        }

        kotak.textContent = pesan;
        kotak.removeAttribute('hidden');
    };

    const duaDigit = (angka) => String(angka).padStart(2, '0');

    const formatSisa = (detik) => {
        const hari = Math.floor(detik / 86400);
        const sisaHari = detik % 86400;
        const jam = Math.floor(sisaHari / 3600);
        const menit = Math.floor((sisaHari % 3600) / 60);
        const sisaDetik = sisaHari % 60;
        const hms = `${duaDigit(jam)}:${duaDigit(menit)}:${duaDigit(sisaDetik)}`;

        return hari > 0 ? `${hari} hari ${hms}` : hms;
    };

    const perbaruiTimer = () => {
        const kotak = timer();

        if (!kotak) {
            return;
        }

        const tenggat = new Date(kotak.getAttribute('data-kadaluwarsa') ?? '');

        if (Number.isNaN(tenggat.getTime())) {
            return;
        }

        const sisaDetik = Math.max(0, Math.floor((tenggat.getTime() - Date.now()) / 1000));
        let status = 'normal';

        if (sisaDetik <= 0) {
            status = 'kedaluwarsa';
        } else if (sisaDetik < 3600) {
            status = 'mendesak';
        }

        const statusLama = kotak.getAttribute('data-status-countdown');
        kotak.setAttribute('data-status-countdown', status);

        const label = kotak.querySelector('[data-label-countdown]');
        const angka = kotak.querySelector('[data-angka-countdown]');
        const labelStatus = kotak.querySelector('[data-label-status-countdown]');
        const teks = kotak.querySelector('[data-teks-countdown]');
        const ikon = kotak.querySelector('[data-ikon-countdown]');

        if (status === 'kedaluwarsa') {
            if (label) {
                label.textContent = 'Waktu habis';
            }
            if (angka) {
                angka.textContent = '';
                angka.setAttribute('hidden', '');
            }
            if (labelStatus) {
                labelStatus.setAttribute('hidden', '');
            }
        } else {
            if (label) {
                label.textContent = 'Sisa waktu pembayaran:';
            }
            if (angka) {
                angka.textContent = formatSisa(sisaDetik);
                angka.removeAttribute('hidden');
            }
            if (labelStatus) {
                labelStatus.textContent = 'Segera berakhir';

                if (status === 'mendesak') {
                    labelStatus.removeAttribute('hidden');
                } else {
                    labelStatus.setAttribute('hidden', '');
                }
            }
        }

        Object.values(kelasWarna).forEach((kelas) => {
            teks?.classList.remove(kelas);
            ikon?.classList.remove(kelas);
        });
        teks?.classList.add(kelasWarna[status]);
        ikon?.classList.add(kelasWarna[status]);

        if (statusLama !== status && ikon) {
            ikon.innerHTML = `<i data-lucide="${ikonStatus[status]}" class="h-5 w-5" aria-hidden="true"></i>`;
            pasangIkon(ikon);
        }
    };

    const muatSnap = () => new Promise((resolve, reject) => {
        if (window.snap?.pay) {
            resolve(window.snap);

            return;
        }

        if (!snapUrl || !clientKey) {
            reject(new Error('Konfigurasi Midtrans belum tersedia'));

            return;
        }

        const skrip = document.createElement('script');
        skrip.src = snapUrl;
        skrip.setAttribute('data-client-key', clientKey);
        skrip.async = true;
        skrip.onload = () => {
            if (window.snap?.pay) {
                resolve(window.snap);
            } else {
                reject(new Error('Snap gagal dimuat'));
            }
        };
        skrip.onerror = () => reject(new Error('Snap gagal dimuat'));
        document.head.appendChild(skrip);
    });

    let sedangCek = false;

    const cekStatus = async () => {
        if (sedangCek || !urlCek) {
            return;
        }

        sedangCek = true;
        tampilkanPesan('');

        const tombol = tombolCek();
        const label = labelCek();

        if (tombol) {
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
        }
        if (label) {
            label.textContent = 'Memeriksa Status...';
        }

        try {
            const respons = await window.axios.post(urlCek, {}, {
                headers: { Accept: 'application/json' },
            });
            const data = respons?.data?.data ?? {};
            const sudahBerubah = data.status_pembayaran === 'lunas'
                || data.status_pesanan === 'diproses'
                || data.status_pesanan === 'selesai';

            if (sudahBerubah) {
                tampilkanToast({ variant: 'success', message: 'Pembayaran berhasil dikonfirmasi' });
                window.location.reload();

                return;
            }

            const pesan = 'Pembayaran belum diterima. Selesaikan pembayaran Anda lalu periksa lagi.';
            tampilkanPesan(pesan);
            tampilkanToast({ variant: 'info', message: pesan });
        } catch (error) {
            if (error?.response?.status === 401) {
                arahkanLogin();

                return;
            }

            const pesan = error?.response?.data?.message
                ?? 'Status pembayaran belum dapat diperiksa, silakan coba lagi';
            tampilkanPesan(pesan);
            tampilkanToast({ variant: 'error', message: pesan });
        } finally {
            sedangCek = false;

            if (tombol) {
                tombol.disabled = false;
                tombol.setAttribute('aria-busy', 'false');
            }
            if (label) {
                label.textContent = 'Cek Status Pembayaran';
            }
        }
    };

    let sedangBayar = false;

    const bayarSekarang = async () => {
        if (sedangBayar || !urlPembayaran) {
            return;
        }

        sedangBayar = true;
        tampilkanPesan('');

        const tombol = tombolBayar();
        const label = labelBayar();

        if (tombol) {
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
        }
        if (label) {
            label.textContent = 'Memproses Pembayaran...';
        }

        try {
            const respons = await window.axios.post(urlPembayaran, {}, {
                headers: { Accept: 'application/json' },
            });
            const token = respons?.data?.data?.snap_token;

            if (!token) {
                throw new Error('Respons pembayaran tidak lengkap');
            }

            const snap = await muatSnap();
            let ditangani = false;

            snap.pay(token, {
                onSuccess: () => {
                    ditangani = true;
                    cekStatus();
                },
                onPending: () => {
                    ditangani = true;
                    cekStatus();
                },
                onError: () => {
                    ditangani = false;
                    const pesan = 'Pembayaran gagal diproses. Silakan coba lagi.';
                    tampilkanPesan(pesan);
                    tampilkanToast({ variant: 'error', message: pesan });
                },
                onClose: () => {
                    if (!ditangani) {
                        tampilkanToast({
                            variant: 'info',
                            message: 'Pop-up pembayaran ditutup. Pesanan tetap Menunggu Pembayaran.',
                        });
                    }
                },
            });
        } catch (error) {
            if (error?.response?.status === 401) {
                arahkanLogin();

                return;
            }

            const pesan = error?.response?.data?.message
                ?? 'Pembayaran belum dapat diproses, silakan coba lagi';
            tampilkanPesan(pesan);
            tampilkanToast({ variant: 'error', message: pesan });
        } finally {
            sedangBayar = false;

            if (tombol) {
                tombol.disabled = false;
                tombol.setAttribute('aria-busy', 'false');
            }
            if (label) {
                label.textContent = 'Bayar Sekarang';
            }
        }
    };

    let sedangTerima = false;

    const konfirmasiDiterima = async () => {
        if (sedangTerima || !urlTerima) {
            return;
        }

        sedangTerima = true;

        const tombol = tombolTerima();
        const label = labelTerima();

        if (tombol) {
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
        }
        if (label) {
            label.textContent = 'Memproses...';
        }

        try {
            const respons = await window.axios.post(urlTerima, {}, {
                headers: { Accept: 'application/json' },
            });
            const pesan = respons?.data?.message ?? 'Pesanan diterima';
            tampilkanToast({ variant: 'success', message: pesan });
            window.location.reload();
        } catch (error) {
            if (error?.response?.status === 401) {
                arahkanLogin();

                return;
            }

            const pesan = error?.response?.data?.message
                ?? 'Konfirmasi penerimaan belum dapat diproses, silakan coba lagi';
            tampilkanToast({ variant: 'error', message: pesan });
        } finally {
            sedangTerima = false;

            if (tombol) {
                tombol.disabled = false;
                tombol.setAttribute('aria-busy', 'false');
            }
            if (label) {
                label.textContent = 'Konfirmasi Diterima';
            }
        }
    };

    const tampilkanErrorPembatalan = (pesan) => {
        const kotak = kotakErrorPembatalan();
        const teks = teksErrorPembatalan();

        if (!kotak) {
            return;
        }

        if (!pesan) {
            kotak.setAttribute('hidden', '');
            if (teks) {
                teks.textContent = '';
            }

            return;
        }

        if (teks) {
            teks.textContent = pesan;
        } else {
            kotak.textContent = pesan;
        }
        kotak.removeAttribute('hidden');
    };

    let pembukaPembatalan = null;

    const bukaDialogPembatalan = (pemicu) => {
        const dialog = dialogPembatalan();

        if (!dialog) {
            return;
        }

        pembukaPembatalan = pemicu;
        tampilkanErrorPembatalan('');

        const area = alasanPembatalan();
        if (area) {
            area.value = '';
        }

        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }

        if (!kurangiGerakan()) {
            animate(dialog, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
        }

        area?.focus();
    };

    const tutupDialogPembatalan = () => {
        const dialog = dialogPembatalan();

        if (!dialog) {
            return;
        }

        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    };

    let sedangKirimPembatalan = false;

    const kirimPembatalan = async (event) => {
        event.preventDefault();

        if (sedangKirimPembatalan) {
            return;
        }

        const dialog = dialogPembatalan();
        const area = alasanPembatalan();
        const alasan = (area?.value ?? '').trim();

        if (!alasan) {
            tampilkanErrorPembatalan('Alasan pembatalan wajib diisi');
            area?.focus();

            return;
        }

        const mode = dialog?.getAttribute('data-mode') ?? 'batalkan';
        const url = mode === 'ajukan' ? urlAjukan : urlBatalkan;

        if (!url) {
            return;
        }

        sedangKirimPembatalan = true;
        tampilkanErrorPembatalan('');

        const tombol = tombolKirimPembatalan();
        const label = labelKirimPembatalan();

        if (tombol) {
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
        }
        if (label) {
            label.textContent = 'Memproses...';
        }

        try {
            const respons = await window.axios.post(url, { alasan }, {
                headers: { Accept: 'application/json' },
            });
            const pesan = respons?.data?.message
                ?? (mode === 'ajukan' ? 'Permohonan pembatalan diajukan' : 'Pesanan dibatalkan');
            tampilkanToast({ variant: 'success', message: pesan });
            tutupDialogPembatalan();
            window.location.reload();
        } catch (error) {
            if (error?.response?.status === 401) {
                arahkanLogin();

                return;
            }

            const pesan = error?.response?.data?.errors?.alasan?.[0]
                ?? error?.response?.data?.message
                ?? 'Pembatalan belum dapat diproses, silakan coba lagi';
            tampilkanErrorPembatalan(pesan);
            tampilkanToast({ variant: 'error', message: pesan });
        } finally {
            sedangKirimPembatalan = false;

            if (tombol) {
                tombol.disabled = false;
                tombol.setAttribute('aria-busy', 'false');
            }
            if (label) {
                label.textContent = mode === 'ajukan' ? 'Ya, Ajukan' : 'Ya, Batalkan';
            }
        }
    };

    const perbaruiBintang = (form) => {
        const terpilih = Number(form.querySelector('input[name="rating"]:checked')?.value ?? 0);

        form.querySelectorAll('[data-pilihan-rating] label[data-bintang]').forEach((label) => {
            const bintang = Number(label.getAttribute('data-bintang') ?? 0);
            const ikon = label.querySelector('svg, i');

            if (!ikon) {
                return;
            }

            const aktif = bintang > 0 && bintang <= terpilih;
            ikon.classList.toggle('fill-gold', aktif);
            ikon.classList.toggle('text-gold', aktif);
            ikon.classList.toggle('text-border', !aktif);
        });
    };

    const tampilkanErrorUlasan = (form, pesan) => {
        const kotak = form.querySelector('[data-error-ulasan]');
        const teks = form.querySelector('[data-teks-error-ulasan]');

        if (!kotak) {
            return;
        }

        if (!pesan) {
            kotak.setAttribute('hidden', '');

            if (teks) {
                teks.textContent = '';
            }

            return;
        }

        if (teks) {
            teks.textContent = pesan;
        } else {
            kotak.textContent = pesan;
        }
        kotak.removeAttribute('hidden');
    };

    const kirimUlasan = async (form, event) => {
        event.preventDefault();

        if (form.dataset.sibuk === '1') {
            return;
        }

        const rating = Number(form.querySelector('input[name="rating"]:checked')?.value ?? 0);
        const area = form.querySelector('[data-komentar-ulasan]');
        const komentar = (area?.value ?? '').trim();

        if (!rating) {
            tampilkanErrorUlasan(form, 'Rating wajib dipilih');
            form.querySelector('input[name="rating"]')?.focus();

            return;
        }

        if (!komentar) {
            tampilkanErrorUlasan(form, 'Ulasan wajib diisi');
            area?.focus();

            return;
        }

        if (komentar.length > 1000) {
            tampilkanErrorUlasan(form, 'Ulasan maksimal 1000 karakter');
            area?.focus();

            return;
        }

        const url = form.getAttribute('data-url') ?? '';
        const metode = (form.getAttribute('data-metode') ?? 'post').toLowerCase();

        if (!url) {
            return;
        }

        form.dataset.sibuk = '1';
        tampilkanErrorUlasan(form, '');

        const tombol = form.querySelector('[data-kirim-ulasan]');
        const label = form.querySelector('[data-label-kirim-ulasan]');
        const labelAsli = label?.textContent?.trim()
            ?? (metode === 'put' ? 'Simpan Perubahan' : 'Kirim Ulasan');

        if (tombol) {
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
        }
        if (label) {
            label.textContent = 'Memproses...';
        }

        try {
            const payload = { rating, komentar };
            const itemId = form.querySelector('input[name="order_item_id"]')?.value;

            if (itemId) {
                payload.order_item_id = Number(itemId);
            }

            const konfigurasi = { headers: { Accept: 'application/json' } };
            const respons = metode === 'put'
                ? await window.axios.put(url, payload, konfigurasi)
                : await window.axios.post(url, payload, konfigurasi);
            const pesan = respons?.data?.message
                ?? (metode === 'put' ? 'Ulasan diperbarui' : 'Ulasan berhasil dikirim');
            tampilkanToast({ variant: 'success', message: pesan });
            window.location.reload();
        } catch (error) {
            if (error?.response?.status === 401) {
                arahkanLogin();

                return;
            }

            const galat = error?.response?.data?.errors ?? {};
            const pesan = galat.rating?.[0]
                ?? galat.komentar?.[0]
                ?? galat.order_item_id?.[0]
                ?? error?.response?.data?.message
                ?? 'Ulasan belum dapat dikirim, silakan coba lagi';
            tampilkanErrorUlasan(form, pesan);
            tampilkanToast({ variant: 'error', message: pesan });
        } finally {
            delete form.dataset.sibuk;

            if (tombol) {
                tombol.disabled = false;
                tombol.setAttribute('aria-busy', 'false');
            }
            if (label) {
                label.textContent = labelAsli;
            }
        }
    };

    akar.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const bayar = event.target.closest('[data-bayar-sekarang]');

        if (bayar && akar.contains(bayar) && !bayar.disabled) {
            bayarSekarang();

            return;
        }

        const cek = event.target.closest('[data-cek-status-pembayaran]');

        if (cek && akar.contains(cek) && !cek.disabled) {
            cekStatus();

            return;
        }

        const terima = event.target.closest('[data-konfirmasi-diterima]');

        if (terima && akar.contains(terima) && !terima.disabled) {
            konfirmasiDiterima();

            return;
        }

        const buka = event.target.closest('[data-buka-pembatalan]');

        if (buka && akar.contains(buka) && !buka.disabled) {
            bukaDialogPembatalan(buka);

            return;
        }

        const tutup = event.target.closest('[data-tutup-pembatalan]');

        if (tutup && akar.contains(tutup)) {
            tutupDialogPembatalan();
        }
    });

    const form = formPembatalan();
    if (form) {
        form.addEventListener('submit', kirimPembatalan);
    }

    akar.addEventListener('submit', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const formUlasan = event.target.closest('[data-form-ulasan]');

        if (formUlasan && akar.contains(formUlasan)) {
            kirimUlasan(formUlasan, event);
        }
    });

    akar.addEventListener('change', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        if (event.target.matches('[data-rating-ulasan]')) {
            const formUlasan = event.target.closest('[data-form-ulasan]');

            if (formUlasan) {
                perbaruiBintang(formUlasan);
            }
        }
    });

    akar.querySelectorAll('[data-form-ulasan]').forEach((formUlasan) => perbaruiBintang(formUlasan));

    const dialog = dialogPembatalan();
    if (dialog) {
        dialog.addEventListener('close', () => {
            if (pembukaPembatalan instanceof HTMLElement) {
                pembukaPembatalan.focus();
            }
            pembukaPembatalan = null;
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                tutupDialogPembatalan();
            }
        });
    }

    if (timer()) {
        perbaruiTimer();
        window.setInterval(perbaruiTimer, 1000);
    }
}

pasangPesanan();
