import { animate } from 'motion';
import { kurangiGerakan } from './motion';
import { tampilkanToast } from './toast';

/*
 * Interaksi S-KTLG-02 (FR-KTLG-02 #2/#3/#4, FR-PROD-03, FR-CART-01, CMP-03, CMP-04):
 * - memilih varian memperbarui harga, MOQ, stok, batas stepper, dan CTA
 *   tanpa reload;
 * - stepper menjaga jumlah di antara MOQ varian dan Stok Tersedia;
 * - input manual di bawah MOQ dikoreksi ke MOQ dan memunculkan peringatan;
 * - produk jadi milik User: CTA mengirim POST /keranjang/item lalu toast
 *   CMP-08 `Ditambahkan ke Keranjang` dengan tautan `Lihat Keranjang`;
 * - Guest: CTA membawa return URL varian + jumlah ke Login;
 * - produk custom: CTA membawa produk, varian, jumlah, dan template ke editor
 *   (Guest lewat Login dulu);
 * - perubahan angka/harga di-fade 200 ms, dimatikan bila reduced motion;
 * - thumbnail galeri mengganti foto utama tanpa reload.
 */
function pasangDetailProduk() {
    const akar = document.querySelector('[data-detail-produk]');

    if (!akar) {
        return;
    }

    const harga = akar.querySelector('[data-harga-produk]');
    const moq = akar.querySelector('[data-moq-produk]');
    const stok = akar.querySelector('[data-stok-tersedia]');
    const chipStok = akar.querySelector('[data-chip-stok]');
    const cta = akar.querySelector('[data-cta-produk]');
    const labelCta = akar.querySelector('[data-cta-label]');
    const ctaSticky = akar.querySelector('[data-cta-produk-sticky]');
    const labelCtaSticky = akar.querySelector('[data-cta-label-sticky]');
    const hargaSticky = akar.querySelector('[data-harga-sticky]');
    const daftarVarian = [...akar.querySelectorAll('[data-varian-produk]')];
    const utama = akar.querySelector('[data-galeri-utama]');
    const thumbnail = akar.querySelectorAll('[data-galeri-thumbnail]');
    const inputJumlah = akar.querySelector('[data-jumlah-produk]');
    const tombolKurang = akar.querySelector('[data-jumlah-kurang]');
    const tombolTambah = akar.querySelector('[data-jumlah-tambah]');
    const peringatanMoq = akar.querySelector('[data-peringatan-moq]');
    const teksPeringatanMoq = akar.querySelector('[data-teks-peringatan-moq]');

    const sudahLogin = akar.dataset.sudahLogin === '1';
    const isCustom = akar.dataset.isCustom === '1';
    const urlKeranjang = akar.dataset.urlKeranjang ?? '';
    const urlKeranjangIndex = akar.dataset.urlKeranjangIndex ?? '';
    const urlLogin = akar.dataset.urlLogin ?? '';
    const urlProduk = akar.dataset.urlProduk ?? '';
    const urlEditor = akar.dataset.urlEditor ?? '';
    const templateId = akar.dataset.templateId ?? '';

    const kelasCtaAktif = ['cursor-pointer', 'bg-maroon', 'text-white', 'hover:bg-maroon-hover'];
    const kelasCtaNonaktif = ['cursor-not-allowed', 'bg-border', 'text-text-muted'];
    const labelCtaAktif = cta?.dataset.labelAktif ?? 'Tambah ke Keranjang';
    const pasanganCta = [
        { tombol: cta, label: labelCta },
        { tombol: ctaSticky, label: labelCtaSticky },
    ].filter((pasangan) => pasangan.tombol);

    let varianTerpilih = daftarVarian.find((input) => input.checked) ?? null;
    let moqAktif = Math.max(1, Number(inputJumlah?.min ?? 1));
    let stokAktif = Math.max(0, Number(inputJumlah?.max ?? 0));
    let jumlah = Number(inputJumlah?.value ?? moqAktif);

    const formatRupiah = (nilai) => `Rp ${Number(nilai).toLocaleString('id-ID')}`;

    const fade = (elemen) => {
        if (!elemen || kurangiGerakan()) {
            return;
        }

        animate(elemen, { opacity: [0.4, 1] }, { duration: 0.2, easing: 'ease-out' });
    };

    const tambahQuery = (dasar, params) => {
        const query = new URLSearchParams();

        Object.entries(params).forEach(([kunci, nilai]) => {
            if (nilai !== null && nilai !== undefined && nilai !== '') {
                query.set(kunci, String(nilai));
            }
        });

        const teks = query.toString();

        if (!teks) {
            return dasar;
        }

        return `${dasar}${dasar.includes('?') ? '&' : '?'}${teks}`;
    };

    const urlLoginDenganKembali = (tujuan) => `${urlLogin}?redirect=${encodeURIComponent(tujuan)}`;

    const aturCta = (status) => {
        if (pasanganCta.length === 0) {
            return;
        }

        const aktif = status === 'aktif';

        pasanganCta.forEach(({ tombol, label }) => {
            tombol.disabled = !aktif;
            tombol.classList.remove(...kelasCtaAktif, ...kelasCtaNonaktif);
            tombol.classList.add(...(aktif ? kelasCtaAktif : kelasCtaNonaktif));

            if (label) {
                label.textContent = status === 'habis' ? 'Stok Habis' : labelCtaAktif;
            }
        });
    };

    const tampilkanPeringatan = () => {
        if (!peringatanMoq || !teksPeringatanMoq) {
            return;
        }

        teksPeringatanMoq.textContent = `Minimal pemesanan untuk varian ini adalah ${moqAktif} pcs`;
        peringatanMoq.hidden = false;
    };

    const sembunyikanPeringatan = () => {
        if (peringatanMoq) {
            peringatanMoq.hidden = true;
        }
    };

    const batasiJumlah = (nilai) => {
        if (!Number.isFinite(nilai)) {
            return moqAktif;
        }

        if (stokAktif <= 0) {
            return moqAktif;
        }

        return Math.min(Math.max(nilai, moqAktif), stokAktif);
    };

    const perbaruiTombolStepper = () => {
        if (inputJumlah) {
            inputJumlah.min = String(moqAktif);
            inputJumlah.max = String(Math.max(stokAktif, 0));
            inputJumlah.value = String(jumlah);
        }

        if (tombolKurang) {
            tombolKurang.disabled = jumlah <= moqAktif;
        }

        if (tombolTambah) {
            tombolTambah.disabled = stokAktif <= 0 || jumlah >= stokAktif;
        }
    };

    const perbaruiCta = () => {
        if (!varianTerpilih) {
            if (stokAktif <= 0) {
                aturCta('habis');
            }

            return;
        }

        if (stokAktif <= 0) {
            aturCta('habis');

            return;
        }

        if (jumlah < moqAktif) {
            aturCta('nonaktif');

            return;
        }

        aturCta('aktif');
    };

    const aturJumlah = (nilai, { peringatan = false, fadeAngka = false } = {}) => {
        const diBawahMoq = Number.isFinite(nilai) && nilai < moqAktif;

        jumlah = batasiJumlah(nilai);

        if (inputJumlah) {
            inputJumlah.value = String(jumlah);
        }

        perbaruiTombolStepper();
        perbaruiCta();

        if (fadeAngka && inputJumlah) {
            fade(inputJumlah);
        }

        if (peringatan && diBawahMoq) {
            tampilkanPeringatan();
        }
    };

    daftarVarian.forEach((input) => {
        input.addEventListener('change', () => {
            if (!input.checked) {
                return;
            }

            varianTerpilih = input;

            const hargaBaru = input.dataset.harga;
            const moqBaru = Math.max(1, Number(input.dataset.moq ?? 1));
            const stokBaru = Math.max(0, Number(input.dataset.stokTersedia ?? 0));

            moqAktif = moqBaru;
            stokAktif = stokBaru;

            if (jumlah < moqAktif) {
                jumlah = moqAktif;
            }

            if (stokAktif > 0 && jumlah > stokAktif) {
                jumlah = stokAktif;
            }

            jumlah = batasiJumlah(jumlah);
            sembunyikanPeringatan();
            perbaruiTombolStepper();
            perbaruiCta();
            fade(inputJumlah);

            if (harga && hargaBaru) {
                harga.textContent = formatRupiah(hargaBaru);
                fade(harga);
            }

            if (hargaSticky && hargaBaru) {
                hargaSticky.textContent = formatRupiah(hargaBaru);
                fade(hargaSticky);
            }

            if (moq) {
                moq.textContent = `MOQ ${moqBaru} pcs`;
                fade(moq);
            }

            if (stok) {
                stok.textContent = String(stokBaru);
                stok.dataset.stokTersedia = String(stokBaru);
                fade(stok);
            }

            if (chipStok) {
                chipStok.hidden = stokBaru > 0;
            }
        });
    });

    tombolKurang?.addEventListener('click', () => {
        sembunyikanPeringatan();
        aturJumlah(jumlah - 1, { fadeAngka: true });
    });

    tombolTambah?.addEventListener('click', () => {
        sembunyikanPeringatan();
        aturJumlah(jumlah + 1, { fadeAngka: true });
    });

    inputJumlah?.addEventListener('input', () => {
        const mentah = inputJumlah.value.trim();
        const nilai = Number(mentah);

        if (mentah === '' || !Number.isFinite(nilai) || nilai < moqAktif) {
            tampilkanPeringatan();

            if (varianTerpilih) {
                aturCta('nonaktif');
            }

            jumlah = Number.isFinite(nilai) ? nilai : moqAktif;

            if (tombolKurang) {
                tombolKurang.disabled = true;
            }

            if (tombolTambah) {
                tombolTambah.disabled = stokAktif <= 0 || jumlah >= stokAktif;
            }

            return;
        }

        if (stokAktif > 0 && nilai > stokAktif) {
            jumlah = stokAktif;
            inputJumlah.value = String(stokAktif);
            sembunyikanPeringatan();
            perbaruiTombolStepper();
            perbaruiCta();

            return;
        }

        jumlah = nilai;
        sembunyikanPeringatan();
        perbaruiTombolStepper();
        perbaruiCta();
        fade(inputJumlah);
    });

    inputJumlah?.addEventListener('change', () => {
        const mentah = inputJumlah.value.trim();
        const nilai = mentah === '' ? moqAktif : Number(mentah);
        const diBawahMoq = Number.isFinite(nilai) && nilai < moqAktif;

        aturJumlah(nilai, { peringatan: diBawahMoq, fadeAngka: true });
    });

    const jalankanAksiCta = async () => {
        const tombol = pasanganCta.find((pasangan) => !pasangan.tombol.disabled);

        if (!tombol || !varianTerpilih) {
            return;
        }

        const varianId = varianTerpilih.value;

        if (isCustom) {
            const urlTujuan = tambahQuery(urlEditor, {
                variant_id: varianId,
                quantity: jumlah,
                template_id: templateId,
            });

            window.location.assign(
                sudahLogin ? urlTujuan : urlLoginDenganKembali(urlTujuan)
            );

            return;
        }

        if (!sudahLogin) {
            const urlKembali = tambahQuery(urlProduk, {
                varian: varianId,
                jumlah,
            });

            window.location.assign(urlLoginDenganKembali(urlKembali));

            return;
        }

        pasanganCta.forEach(({ tombol: item, label }) => {
            item.disabled = true;
            item.setAttribute('aria-busy', 'true');

            if (label) {
                label.textContent = 'Menambahkan...';
            }
        });

        try {
            await window.axios.post(
                urlKeranjang,
                { variant_id: varianId, quantity: jumlah },
                { headers: { Accept: 'application/json' } }
            );

            tampilkanToast({
                variant: 'success',
                message: 'Ditambahkan ke Keranjang',
                actionLabel: 'Lihat Keranjang',
                actionHref: urlKeranjangIndex,
            });
        } catch (error) {
            const pesan = error.response?.data?.message
                ?? 'Gagal menambahkan ke keranjang. Silakan coba lagi.';

            tampilkanToast({ variant: 'error', message: pesan });
        } finally {
            pasanganCta.forEach(({ tombol: item }) => item.removeAttribute('aria-busy'));
            perbaruiCta();
        }
    };

    pasanganCta.forEach(({ tombol }) => {
        tombol.addEventListener('click', () => {
            if (tombol.disabled || !varianTerpilih) {
                return;
            }

            jalankanAksiCta();
        });
    });

    thumbnail.forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const url = tombol.dataset.gambarUrl;

            if (!utama || !url) {
                return;
            }

            utama.src = url;
            fade(utama);

            thumbnail.forEach((lain) => {
                const aktif = lain === tombol;

                lain.classList.toggle('border-maroon', aktif);
                lain.classList.toggle('border-border', !aktif);
                lain.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            });
        });
    });

    perbaruiTombolStepper();
    perbaruiCta();
}

pasangDetailProduk();
