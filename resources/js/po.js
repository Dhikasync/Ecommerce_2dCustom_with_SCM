import { animate } from 'motion';
import { kurangiGerakan } from './motion';

/*
 * S-ADM-S-03 (3/6): halaman Buat Purchase Order.
 * - Tambah/hapus baris item tanpa reload; nama input diindeks ulang agar
 *   tetap rapat (items[0], items[1], ...).
 * - Subtotal per baris dan total biaya dihitung otomatis dari jumlah x harga beli.
 * - Tombol simpan dikunci saat form dikirim, lalu dipulihkan saat kembali
 *   lewat bfcache (pageshow persisted).
 */
function pasangPo() {
    const akar = document.querySelector('[data-halaman-po-buat]');

    if (!akar) {
        return;
    }

    const form = akar.querySelector('[data-form-po]');
    const wadah = akar.querySelector('[data-po-items]');
    const templat = akar.querySelector('template[data-po-template-item]');
    const tombolTambah = akar.querySelector('[data-po-tambah-baris]');
    const keluaranTotal = akar.querySelector('[data-po-total]');
    const tombolSimpan = form?.querySelector('button[type="submit"]');

    const rupiah = (nilai) => 'Rp'.concat(
        new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(Number(nilai) || 0)))
    );

    const angka = (input) => {
        if (!input) {
            return 0;
        }

        const mentah = String(input.value).trim();

        if (mentah === '') {
            return 0;
        }

        const nilai = Number(mentah);

        return Number.isFinite(nilai) ? nilai : 0;
    };

    const hitungBaris = (baris) => {
        const qtyInput = baris.querySelector('input[name$="[quantity]"]');
        const hargaInput = baris.querySelector('input[name$="[harga_beli]"]');
        const keluaran = baris.querySelector('[data-po-subtotal]');
        const qty = angka(qtyInput);
        const harga = angka(hargaInput);
        const subtotal = qty > 0 && harga >= 0 ? qty * harga : 0;

        if (keluaran) {
            keluaran.textContent = rupiah(subtotal);
        }

        return subtotal;
    };

    const perbaruiTotal = () => {
        if (!wadah) {
            return;
        }

        let total = 0;

        wadah.querySelectorAll('[data-po-item]').forEach((baris) => {
            total += hitungBaris(baris);
        });

        if (keluaranTotal) {
            keluaranTotal.textContent = rupiah(total);
        }
    };

    const indeksUlang = () => {
        if (!wadah) {
            return;
        }

        [...wadah.querySelectorAll('[data-po-item]')].forEach((baris, i) => {
            baris.dataset.poItem = String(i);

            baris.querySelectorAll('[name]').forEach((el) => {
                el.setAttribute('name', el.getAttribute('name').replace(/items\[\d+\]/, `items[${i}]`));
            });

            baris.querySelectorAll('[id]').forEach((el) => {
                el.setAttribute('id', el.getAttribute('id').replace(/po-item-\d+-/, `po-item-${i}-`));
            });

            baris.querySelectorAll('label[for]').forEach((el) => {
                el.setAttribute('for', el.getAttribute('for').replace(/po-item-\d+-/, `po-item-${i}-`));
            });

            baris.querySelectorAll('[aria-describedby]').forEach((el) => {
                el.setAttribute(
                    'aria-describedby',
                    el.getAttribute('aria-describedby').replace(/galat-po-item-\d+-/, `galat-po-item-${i}-`)
                );
            });

            baris.querySelectorAll('[data-galat-po]').forEach((el) => {
                el.setAttribute(
                    'data-galat-po',
                    el.getAttribute('data-galat-po').replace(/items\.\d+\./, `items.${i}.`)
                );
            });

            const tombolHapus = baris.querySelector('[data-po-hapus-baris]');

            if (tombolHapus) {
                tombolHapus.setAttribute('aria-label', `Hapus item ${i + 1}`);
            }
        });
    };

    const aturTombolHapus = () => {
        if (!wadah) {
            return;
        }

        const daftar = wadah.querySelectorAll('[data-po-item]');

        daftar.forEach((baris) => {
            const tombolHapus = baris.querySelector('[data-po-hapus-baris]');

            if (tombolHapus) {
                tombolHapus.disabled = daftar.length <= 1;
            }
        });
    };

    const tambahBaris = () => {
        if (!wadah || !templat) {
            return;
        }

        const indeksBaru = wadah.querySelectorAll('[data-po-item]').length;
        const html = templat.innerHTML.replaceAll('__INDEX__', String(indeksBaru));
        wadah.insertAdjacentHTML('beforeend', html);

        const barisBaru = wadah.lastElementChild;
        indeksUlang();
        aturTombolHapus();
        perbaruiTotal();

        if (barisBaru instanceof HTMLElement) {
            if (!kurangiGerakan()) {
                animate(barisBaru, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
            }

            barisBaru.querySelector('select')?.focus();
        }
    };

    const hapusBaris = (tombol) => {
        if (!wadah) {
            return;
        }

        if (wadah.querySelectorAll('[data-po-item]').length <= 1) {
            return;
        }

        const baris = tombol.closest('[data-po-item]');

        if (!baris) {
            return;
        }

        baris.remove();
        indeksUlang();
        aturTombolHapus();
        perbaruiTotal();

        const sisa = wadah.querySelectorAll('[data-po-item]');
        const tujuan = sisa.length > 0 ? sisa[sisa.length - 1].querySelector('select') : tombolTambah;
        tujuan?.focus();
    };

    if (wadah) {
        wadah.addEventListener('input', (event) => {
            const target = event.target;

            if (
                target instanceof HTMLElement
                && target.matches('input[name$="[quantity]"], input[name$="[harga_beli]"]')
            ) {
                perbaruiTotal();
            }
        });

        wadah.addEventListener('click', (event) => {
            const tombol = event.target instanceof Element
                ? event.target.closest('[data-po-hapus-baris]')
                : null;

            if (tombol instanceof HTMLButtonElement) {
                hapusBaris(tombol);
            }
        });
    }

    tombolTambah?.addEventListener('click', tambahBaris);

    aturTombolHapus();
    perbaruiTotal();

    let dikirim = false;

    const kunciTombol = () => {
        if (!(tombolSimpan instanceof HTMLButtonElement)) {
            return;
        }

        tombolSimpan.disabled = true;
        tombolSimpan.setAttribute('aria-busy', 'true');

        const idle = tombolSimpan.querySelector('[data-button-idle]');
        const loading = tombolSimpan.querySelector('[data-button-loading]');

        if (idle && loading) {
            idle.hidden = true;
            loading.hidden = false;
        }
    };

    const bukaKunciTombol = () => {
        if (!(tombolSimpan instanceof HTMLButtonElement)) {
            return;
        }

        tombolSimpan.disabled = form?.dataset.tidakBisaSimpan === 'true';
        tombolSimpan.removeAttribute('aria-busy');

        const idle = tombolSimpan.querySelector('[data-button-idle]');
        const loading = tombolSimpan.querySelector('[data-button-loading]');

        if (idle && loading) {
            idle.hidden = false;
            loading.hidden = true;
        }
    };

    form?.addEventListener('submit', (event) => {
        if (form.dataset.tidakBisaSimpan === 'true') {
            event.preventDefault();
            return;
        }

        if (dikirim) {
            event.preventDefault();
            return;
        }

        dikirim = true;
        kunciTombol();
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        dikirim = false;
        bukaKunciTombol();
    });
}

pasangPo();

/*
 * S-ADM-S-03 (4/6): halaman Detail PO.
 * - Tombol aksi status membuka dialog CMP-09; fokus kembali ke tombol pembuka
 *   setelah dialog ditutup.
 * - Dialog yang dibuka server karena galat validasi langsung tampil sebagai
 *   modal dan fokus ke field pertama yang tidak valid.
 * - Saat form dikirim, tombol dikunci dan label berubah ke `Memproses...`.
 */
function pasangPoDetail() {
    const akar = document.querySelector('[data-halaman-po-detail]');

    if (!akar) {
        return;
    }

    const kunciTombol = (form) => {
        const tombol = form.querySelector('button[type="submit"]');

        if (!(tombol instanceof HTMLButtonElement)) {
            return;
        }

        tombol.disabled = true;
        tombol.setAttribute('aria-busy', 'true');

        const idle = tombol.querySelector('[data-button-idle]');
        const loading = tombol.querySelector('[data-button-loading]');

        if (idle && loading) {
            idle.hidden = true;
            loading.hidden = false;
        }
    };

    const bukaKunciTombol = (tombol) => {
        if (!(tombol instanceof HTMLButtonElement)) {
            return;
        }

        tombol.disabled = false;
        tombol.removeAttribute('aria-busy');

        const idle = tombol.querySelector('[data-button-idle]');
        const loading = tombol.querySelector('[data-button-loading]');

        if (idle && loading) {
            idle.hidden = false;
            loading.hidden = true;
        }
    };

    akar.querySelectorAll('dialog').forEach((dialog) => {
        const tombolBuka = akar.querySelector(`[aria-controls="${dialog.id}"]`);
        let pembuka = null;

        const buka = (tombol) => {
            pembuka = tombol instanceof HTMLElement ? tombol : null;

            if (typeof dialog.showModal === 'function') {
                if (!dialog.open) {
                    dialog.showModal();
                }
            } else {
                dialog.setAttribute('open', '');
            }

            dialog.dataset.terbuka = 'true';
            tombol?.setAttribute('aria-expanded', 'true');

            if (!kurangiGerakan()) {
                animate(dialog, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
            }

            dialog
                .querySelector('input:not([type="hidden"]), textarea, select')
                ?.focus();
        };

        const tutup = () => {
            if (typeof dialog.close === 'function' && dialog.open) {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }

            dialog.dataset.terbuka = 'false';
            pembuka?.setAttribute('aria-expanded', 'false');
            pembuka?.focus();
            pembuka = null;
        };

        tombolBuka?.addEventListener('click', () => buka(tombolBuka));

        dialog.querySelectorAll('[data-tutup-dialog-po]').forEach((tombol) => {
            tombol.addEventListener('click', tutup);
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                tutup();
            }
        });

        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            tutup();
        });

        dialog.addEventListener('close', () => {
            dialog.dataset.terbuka = 'false';

            if (pembuka) {
                pembuka.setAttribute('aria-expanded', 'false');
                pembuka.focus();
                pembuka = null;
            }
        });

        if (dialog.hasAttribute('open')) {
            dialog.dataset.terbuka = 'true';

            if (typeof dialog.showModal === 'function') {
                try {
                    dialog.showModal();
                } catch {
                    // Tetap terbuka non-modal bila browser menolak.
                }
            }

            const tidakValid = dialog.querySelector('[aria-invalid="true"]');
            (tidakValid ?? dialog.querySelector('input:not([type="hidden"]), textarea, select'))?.focus();
        }
    });

    akar.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            const dialogInduk = form.closest('dialog');

            if (dialogInduk?.open && typeof dialogInduk.close === 'function') {
                dialogInduk.close();
            }

            kunciTombol(form);
        });
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        akar.querySelectorAll('form button[type="submit"]').forEach((tombol) => {
            bukaKunciTombol(tombol);
        });
    });
}

pasangPoDetail();
