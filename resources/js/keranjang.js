import { animate } from 'motion';
import { pasangIkon } from './icons';
import { kurangiGerakan } from './motion';
import { arahkanKeLogin } from './sesi';
import { tampilkanToast } from './toast';

/*
 * Interaksi S-CART-01 langkah 2 (FR-CART-01 #3/#4, FR-CART-02, CMP-03, CMP-08):
 * - tombol minus/plus dan input jumlah memanggil PATCH /keranjang/item/{id};
 * - jumlah di bawah MOQ dikembalikan ke MOQ dan di atas Stok Tersedia
 *   dikembalikan ke stok, masing-masing dengan toast penjelasan;
 * - tombol hapus memanggil DELETE /keranjang/item/{id} lalu toast sukses;
 * - setelah berhasil, tampilan disegarkan dari HTML server: skeleton CMP-11
 *   tampil selama memuat, ikon Lucide dipasang ulang, dan subtotal/ringkasan
 *   di-fade 200 ms (dimatikan bila prefers-reduced-motion);
 * - bila gagal, kontrol item dikembalikan dan pesan error tampil lewat toast;
 * - tombol checkout per bagian mengirim item_ids[] bagian itu ke /checkout;
 * - gambar yang gagal dimuat diganti placeholder CMP-18 sesuai jenis item;
 * - sesi berakhir (401) mengarahkan ke login, fokus dipulihkan setelah hapus.
 */
function pasangKeranjang() {
    const akar = document.querySelector('[data-keranjang]');

    if (!akar) {
        return;
    }

    const urlItemBase = (akar.getAttribute('data-url-item-base') ?? '').replace(/\/$/, '');
    const urlKeranjang = akar.getAttribute('data-url-keranjang') ?? '';
    const urlCheckout = akar.getAttribute('data-url-checkout') ?? '';
    const urlLogin = akar.getAttribute('data-url-login') ?? '';

    // Query ulang tiap kali: konten [data-keranjang] diganti setelah refresh.
    const skeleton = () => akar.querySelector('[data-keranjang-skeleton]');
    const konten = () => akar.querySelector('[data-keranjang-konten]');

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

    const kunciItem = (item, sibuk) => {
        if (!item) {
            return;
        }

        item.querySelectorAll('button, input').forEach((kontrol) => {
            if (sibuk) {
                if (kontrol.dataset.nonaktifAsli === undefined) {
                    kontrol.dataset.nonaktifAsli = kontrol.disabled ? '1' : '0';
                }

                kontrol.disabled = true;
            } else {
                kontrol.disabled = kontrol.dataset.nonaktifAsli === '1';
                delete kontrol.dataset.nonaktifAsli;
            }
        });

        if (sibuk) {
            item.setAttribute('aria-busy', 'true');
        } else {
            item.removeAttribute('aria-busy');
        }
    };

    // Sesi berakhir (401): arahkan ke login; error lain tampil lewat toast.
    const tanganiGagal = (error, pesanBawaan) => {
        if (error?.response?.status === 401) {
            arahkanKeLogin(urlLogin);

            return;
        }

        tampilkanToast({
            variant: 'error',
            message: error?.response?.data?.message ?? pesanBawaan,
        });
    };

    const segarkan = async ({ fokus } = {}) => {
        if (!urlKeranjang) {
            window.location.reload();

            return;
        }

        tampilkanSkeleton();

        try {
            const respons = await fetch(urlKeranjang, {
                credentials: 'same-origin',
                headers: { Accept: 'text/html' },
            });

            if (!respons.ok) {
                throw new Error('Gagal memuat ulang keranjang');
            }

            const html = await respons.text();
            const dokumen = new DOMParser().parseFromString(html, 'text/html');
            const baru = dokumen.querySelector('[data-keranjang]');

            if (!baru) {
                throw new Error('Data keranjang baru tidak ditemukan');
            }

            akar.innerHTML = baru.innerHTML;
            pasangIkon(akar);
            sembunyikanSkeleton();

            if (fokus) {
                const tujuanFokus =
                    akar.querySelector(fokus) ??
                    akar.querySelector('[data-hapus-item]') ??
                    akar.querySelector('[data-jelajahi-katalog]');

                tujuanFokus?.focus();
            }

            akar
                .querySelectorAll('[data-subtotal-item], [data-ringkasan-jadi], [data-ringkasan-custom], [data-keranjang-kosong]')
                .forEach(fade);
        } catch {
            window.location.reload();
        }
    };

    const ubahJumlah = async (item, jumlahBaru, { fokus } = {}) => {
        const input = item.querySelector('[data-jumlah-item]');
        const id = item.dataset.itemId;

        if (!input || !id) {
            return;
        }

        const lama = Number(input.defaultValue);
        const baru = Number(jumlahBaru);

        if (!Number.isFinite(baru) || baru === lama) {
            input.value = String(lama);

            return;
        }

        kunciItem(item, true);

        try {
            await window.axios.patch(
                `${urlItemBase}/${id}`,
                { quantity: baru },
                { headers: { Accept: 'application/json' } }
            );

            await segarkan({ fokus });
        } catch (error) {
            kunciItem(item, false);
            input.value = String(lama);
            tanganiGagal(error, 'Gagal memperbarui keranjang. Silakan coba lagi.');
        }
    };

    const tanganiTombolJumlah = (tombol, arah) => {
        const item = tombol.closest('[data-item-keranjang]');
        const input = item?.querySelector('[data-jumlah-item]');

        if (!item || !input) {
            return;
        }

        const moq = Math.max(1, Number(input.min || 1));
        const stok = Math.max(0, Number(input.max || 0));
        const lama = Number(input.defaultValue);
        const baru = Math.min(Math.max(lama + arah, moq), Math.max(stok, moq));

        if (baru === lama) {
            return;
        }

        input.value = String(baru);
        const pemilih = arah < 0 ? '[data-kurang-jumlah]' : '[data-tambah-jumlah]';
        ubahJumlah(item, baru, {
            fokus: `[data-item-id="${item.dataset.itemId}"] ${pemilih}`,
        });
    };

    const tanganiInput = (input) => {
        const item = input.closest('[data-item-keranjang]');

        if (!item) {
            return;
        }

        const moq = Math.max(1, Number(input.min || 1));
        const stok = Math.max(0, Number(input.max || 0));
        const lama = Number(input.defaultValue);
        const diketik = Number.parseInt(input.value, 10);

        if (!Number.isFinite(diketik)) {
            input.value = String(lama);

            return;
        }

        let baru = diketik;
        let peringatan = null;

        if (baru < moq) {
            baru = moq;
            peringatan = `Minimal pemesanan untuk varian ini adalah ${moq} pcs`;
        } else if (stok <= 0) {
            baru = lama;
            peringatan = 'Stok tidak mencukupi';
        } else if (baru > stok) {
            baru = stok;
            peringatan = 'Stok tidak mencukupi';
        }

        if (peringatan) {
            tampilkanToast({ variant: 'warning', message: peringatan });
        }

        if (baru === lama) {
            input.value = String(lama);

            return;
        }

        input.value = String(baru);
        ubahJumlah(item, baru, {
            fokus: `[data-item-id="${item.dataset.itemId}"] [data-jumlah-item]`,
        });
    };

    const hapusItem = async (tombol) => {
        const item = tombol.closest('[data-item-keranjang]');
        const id = tombol.dataset.itemId ?? item?.dataset.itemId;
        const jenis = item?.getAttribute('data-jenis');

        if (!item || !id) {
            return;
        }

        kunciItem(item, true);

        try {
            const respons = await window.axios.delete(`${urlItemBase}/${id}`, {
                headers: { Accept: 'application/json' },
            });

            const pesan = respons?.data?.message ?? 'Item keranjang berhasil dihapus';
            await segarkan({
                fokus: jenis ? `[data-bagian-${jenis}] [data-hapus-item]` : '[data-hapus-item]',
            });
            tampilkanToast({ variant: 'success', message: pesan });
        } catch (error) {
            kunciItem(item, false);
            tanganiGagal(error, 'Gagal menghapus item keranjang. Silakan coba lagi.');
        }
    };

    const mulaiCheckout = (tombol) => {
        const jenis = tombol.getAttribute('data-checkout-jenis');
        const bagian = akar.querySelector(jenis === 'custom' ? '[data-bagian-custom]' : '[data-bagian-jadi]');
        const ids = Array.from(bagian?.querySelectorAll('[data-item-keranjang]') ?? [])
            .map((item) => item.dataset.itemId)
            .filter(Boolean);

        if (ids.length === 0 || !urlCheckout) {
            return;
        }

        const tujuan = new URL(urlCheckout, window.location.origin);
        ids.forEach((id) => tujuan.searchParams.append('item_ids[]', id));

        window.location.assign(tujuan.toString());
    };

    const gantiGambarKosong = (gambar) => {
        const preview = gambar.hasAttribute('data-preview-custom');
        const pengganti = document.createElement('div');

        pengganti.setAttribute('role', 'img');
        pengganti.setAttribute(
            'aria-label',
            preview ? 'Preview desain tidak tersedia' : 'Gambar produk tidak tersedia'
        );
        pengganti.setAttribute('data-gambar-kosong', '');
        pengganti.className =
            gambar.className
                .replace(/\b(bg-white|object-contain|object-cover)\b/g, '')
                .replace(/\s+/g, ' ')
                .trim() + ' bg-border';

        gambar.replaceWith(pengganti);
    };

    // Event `error` gambar tidak bubble, jadi ditangkap di fase capture.
    akar.addEventListener('error', (event) => {
        const gambar = event.target;

        if (
            gambar instanceof HTMLImageElement &&
            (gambar.matches('[data-gambar-item]') || gambar.matches('[data-preview-custom]'))
        ) {
            gantiGambarKosong(gambar);
        }
    }, true);

    akar.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const checkoutJadi = event.target.closest('[data-checkout-jadi]');

        if (checkoutJadi && akar.contains(checkoutJadi)) {
            mulaiCheckout(checkoutJadi);

            return;
        }

        const checkoutCustom = event.target.closest('[data-checkout-custom]');

        if (checkoutCustom && akar.contains(checkoutCustom)) {
            mulaiCheckout(checkoutCustom);

            return;
        }

        const kurang = event.target.closest('[data-kurang-jumlah]');

        if (kurang && akar.contains(kurang)) {
            tanganiTombolJumlah(kurang, -1);

            return;
        }

        const tambah = event.target.closest('[data-tambah-jumlah]');

        if (tambah && akar.contains(tambah)) {
            tanganiTombolJumlah(tambah, 1);

            return;
        }

        const hapus = event.target.closest('[data-hapus-item]');

        if (hapus && akar.contains(hapus)) {
            hapusItem(hapus);
        }
    });

    akar.addEventListener('change', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const input = event.target.closest('[data-jumlah-item]');

        if (input && akar.contains(input)) {
            tanganiInput(input);
        }
    });

    akar.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || !(event.target instanceof Element)) {
            return;
        }

        const input = event.target.closest('[data-jumlah-item]');

        if (input && akar.contains(input)) {
            event.preventDefault();
            input.blur();
        }
    });

    // Skeleton tidak boleh tampil saat halaman pertama kali dirender.
    sembunyikanSkeleton();
}

pasangKeranjang();
