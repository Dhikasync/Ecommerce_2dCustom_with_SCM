import { animate } from 'motion';
import { tampilkanToast } from './toast';
import { kurangiGerakan } from './motion';

/*
 * CMP-01 / INTERACTION-GUIDELINES bagian 5:
 * tombol yang sedang memproses nonaktif, label `Memproses...`, ikon loader-circle.
 * Bila tombol belum punya penanda data-button-idle/loading, label teksnya diganti.
 */
function tampilkanMemproses(form) {
    const tombol = form.querySelector('button[type="submit"]');

    if (!tombol) {
        return;
    }

    tombol.disabled = true;
    tombol.setAttribute('aria-busy', 'true');

    const idle = tombol.querySelector('[data-button-idle]');
    const loading = tombol.querySelector('[data-button-loading]');

    if (idle && loading) {
        idle.hidden = true;
        loading.hidden = false;
        return;
    }

    const label = tombol.querySelector('[data-button-label]');

    if (label) {
        label.textContent = 'Memproses...';
    }
}

/*
 * CMP-11: skeleton tabel CMP-14 ditampilkan saat halaman tabel sedang dimuat
 * ulang setelah aksi simpan/hapus. Konten lama disembunyikan agar tidak ada
 * layout shift dan screen reader tidak membacakan konten basi.
 */
function tampilkanSkeletonTabel() {
    const pasangan = [
        ['[data-produk-skeleton]', '[data-tabel-produk-wrapper]'],
        ['[data-template-skeleton]', '[data-tabel-template-wrapper]'],
    ];

    pasangan.forEach(([pemilihSkeleton, pemilihKonten]) => {
        const skeleton = document.querySelector(pemilihSkeleton);
        const konten = document.querySelector(pemilihKonten);

        if (skeleton && konten) {
            konten.hidden = true;
            skeleton.hidden = false;
        }
    });
}

/*
 * ACCESSIBILITY.md bagian 2: saat validasi gagal, fokus pindah ke field
 * tidak valid pertama yang terlihat (bukan field di dalam form tersembunyi).
 */
function fokusGalatPertama() {
    const galat = Array.from(document.querySelectorAll('[aria-invalid="true"]'))
        .find((elemen) => elemen.getClientRects().length > 0);

    galat?.focus();
}

/*
 * Drawer navigasi mobile admin CMP-21 (RESPONSIVE-GUIDELINES.md bagian 2):
 * fade + geser 8 px, 200 ms, tutup lewat tombol x, backdrop, atau Escape.
 * Saat tertutup drawer diberi `inert` supaya tautannya tidak ikut fokus Tab.
 */
function pasangDrawerAdmin() {
    const toggle = document.querySelector('[data-admin-drawer-toggle]');
    const drawer = document.querySelector('[data-admin-drawer]');
    const overlay = document.querySelector('[data-admin-drawer-overlay]');
    const tombolTutup = drawer?.querySelector('[data-admin-drawer-close]');

    if (!toggle || !drawer) {
        return;
    }

    const kelasBukaDrawer = ['translate-x-0', 'opacity-100', 'pointer-events-auto'];
    const kelasTutupDrawer = ['-translate-x-full', 'opacity-0', 'pointer-events-none'];
    const kelasBukaOverlay = ['opacity-100', 'pointer-events-auto'];
    const kelasTutupOverlay = ['opacity-0', 'pointer-events-none'];

    const buka = () => {
        drawer.removeAttribute('inert');
        drawer.setAttribute('aria-hidden', 'false');
        drawer.classList.remove(...kelasTutupDrawer);
        drawer.classList.add(...kelasBukaDrawer);
        overlay?.classList.remove(...kelasTutupOverlay);
        overlay?.classList.add(...kelasBukaOverlay);
        toggle.setAttribute('aria-expanded', 'true');
    };

    const tutup = () => {
        drawer.setAttribute('inert', '');
        drawer.setAttribute('aria-hidden', 'true');
        drawer.classList.remove(...kelasBukaDrawer);
        drawer.classList.add(...kelasTutupDrawer);
        overlay?.classList.remove(...kelasBukaOverlay);
        overlay?.classList.add(...kelasTutupOverlay);
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    };

    toggle.addEventListener('click', () => {
        if (toggle.getAttribute('aria-expanded') === 'true') {
            tutup();
        } else {
            buka();
        }
    });

    tombolTutup?.addEventListener('click', tutup);
    overlay?.addEventListener('click', tutup);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            tutup();
        }
    });
}

/*
 * Form produk S-ADM-E-02:
 * - field custom (SLA) tampil hanya saat jenis = custom;
 * - input SLA tidak dikirim untuk produk jadi;
 * - nama berkas gambar yang dipilih ditampilkan di area unggah.
 */
function pasangFormProduk() {
    document.querySelectorAll('[data-form-produk]').forEach((form) => {
        form.addEventListener('submit', () => tampilkanMemproses(form));

        const pilihTipe = form.querySelector('[name="tipe"]');
        const bagianCustom = form.querySelector('[data-custom-fields]');
        const inputSla = form.querySelector('[name="sla_hari"]');

        if (!pilihTipe || !bagianCustom) {
            return;
        }

        const aturTipe = () => {
            const custom = pilihTipe.value === 'custom';

            bagianCustom.hidden = !custom;
            bagianCustom.setAttribute('aria-hidden', String(!custom));

            if (inputSla) {
                inputSla.disabled = !custom;
                inputSla.required = custom;
                inputSla.setAttribute('aria-required', String(custom));
            }
        };

        pilihTipe.addEventListener('change', aturTipe);
        aturTipe();

        const inputGambar = form.querySelector('[data-input-gambar]');
        const namaGambar = form.querySelector('[data-nama-gambar]');

        inputGambar?.addEventListener('change', () => {
            if (!namaGambar) {
                return;
            }

            const berkas = Array.from(inputGambar.files ?? []);

            namaGambar.textContent = berkas.length > 0
                ? berkas.map((item) => item.name).join(', ')
                : 'Pilih berkas JPG/PNG';
        });
    });
}

/*
 * Bagian varian S-ADM-E-02:
 * - tombol Ubah membuka / menutup form ubah varian di bawah tabel;
 * - tombol Hapus membuka dialog konfirmasi CMP-09 sebelum form dikirim;
 * - form tambah / ubah varian menonaktifkan tombol simpan saat dikirim.
 */
function pasangVarianProduk() {
    const dialogHapus = document.querySelector('[data-dialog-hapus-varian]');
    const namaVarianHapus = dialogHapus?.querySelector('[data-nama-varian-hapus]');
    let formHapusAktif = null;

    const tutupDialogHapus = () => {
        if (!dialogHapus) {
            return;
        }

        if (typeof dialogHapus.close === 'function' && dialogHapus.open) {
            dialogHapus.close();
        } else {
            dialogHapus.removeAttribute('open');
        }
    };

    document.querySelectorAll('[data-varian-ubah]').forEach((tombol) => {
        const id = tombol.dataset.varianUbah;
        const form = document.getElementById(`ubah-varian-${id}`);
        const baris = tombol.closest('[data-baris-varian]');

        if (!form) {
            return;
        }

        tombol.addEventListener('click', () => {
            const akanBuka = form.hidden;

            form.hidden = !akanBuka;
            form.dataset.terbuka = String(akanBuka);
            tombol.setAttribute('aria-expanded', String(akanBuka));

            if (akanBuka) {
                form.scrollIntoView({
                    block: 'nearest',
                    behavior: kurangiGerakan() ? 'auto' : 'smooth',
                });
                form.querySelector('input:not([type="hidden"])')?.focus();
            } else {
                baris?.querySelector('[data-varian-ubah]')?.focus();
            }
        });
    });

    document.querySelectorAll('[data-tutup-ubah-varian]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const id = tombol.dataset.tutupUbahVarian;
            const form = document.getElementById(`ubah-varian-${id}`);

            if (!form) {
                return;
            }

            form.hidden = true;
            form.dataset.terbuka = 'false';
            document
                .querySelector(`[data-varian-ubah="${id}"]`)
                ?.setAttribute('aria-expanded', 'false');
            document.querySelector(`[data-varian-ubah="${id}"]`)?.focus();
        });
    });

    document.querySelectorAll('[data-form-hapus-varian]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!dialogHapus) {
                return;
            }

            event.preventDefault();
            formHapusAktif = form;

            if (namaVarianHapus) {
                namaVarianHapus.textContent = form.dataset.sku || '';
            }

            if (typeof dialogHapus.showModal === 'function') {
                dialogHapus.showModal();
            } else {
                dialogHapus.setAttribute('open', '');
            }

            dialogHapus.querySelector('[data-konfirmasi-hapus-varian]')?.focus();
        });
    });

    dialogHapus?.querySelector('[data-tutup-dialog-hapus-varian]')?.addEventListener('click', tutupDialogHapus);
    dialogHapus?.querySelector('[data-batal-hapus-varian]')?.addEventListener('click', tutupDialogHapus);
    dialogHapus?.addEventListener('click', (event) => {
        if (event.target === dialogHapus) {
            tutupDialogHapus();
        }
    });

    dialogHapus?.querySelector('[data-konfirmasi-hapus-varian]')?.addEventListener('click', () => {
        const form = formHapusAktif;

        formHapusAktif = null;
        tutupDialogHapus();

        if (form) {
            form.submit();
        }
    });

    document.querySelectorAll('[data-form-varian], [data-form-ubah-varian]').forEach((form) => {
        form.addEventListener('submit', () => tampilkanMemproses(form));
    });
}

/*
 * Modal kategori S-ADM-E-02 di halaman produk (FR-PROD-02, CMP-09):
 * - tombol Kelola Kategori membuka dialog daftar + form kategori;
 * - tombol Ubah membuka / menutup form ubah per kategori;
 * - tombol Hapus membuka dialog konfirmasi sebelum form dikirim;
 * - modal terbuka lagi setelah validasi gagal (data-buka-awal).
 */
function pasangKategoriProduk() {
    const dialog = document.querySelector('[data-dialog-kategori]');

    if (!dialog) {
        return;
    }

    const dialogHapus = document.querySelector('[data-dialog-hapus-kategori]');
    const namaHapus = dialogHapus?.querySelector('[data-nama-kategori-hapus]');
    let pembukaDialog = null;
    let formHapusAktif = null;

    const jalankanAnimasi = (elemen) => {
        if (!kurangiGerakan()) {
            animate(elemen, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
        }
    };

    const bukaDialog = (pemicu) => {
        if (pemicu instanceof HTMLElement) {
            pembukaDialog = pemicu;
        }

        if (dialog.open) {
            return;
        }

        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }

        jalankanAnimasi(dialog);
    };

    const tutupDialog = () => {
        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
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
    };

    document.querySelectorAll('[data-kategori-buka]').forEach((tombol) => {
        tombol.addEventListener('click', () => bukaDialog(tombol));
    });

    dialog.querySelectorAll('[data-tutup-dialog-kategori]').forEach((tombol) => {
        tombol.addEventListener('click', tutupDialog);
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            tutupDialog();
        }
    });

    dialog.addEventListener('close', () => {
        if (pembukaDialog instanceof HTMLElement) {
            pembukaDialog.focus();
        }

        pembukaDialog = null;
    });

    if (dialog.dataset.bukaAwal === 'true') {
        bukaDialog(document.querySelector('[data-kategori-buka]'));
        const kolomGalat = dialog.querySelector('[aria-invalid="true"]');
        const kolomPertama = dialog.querySelector('input:not([type="hidden"]), textarea');

        (kolomGalat ?? kolomPertama)?.focus();
    }

    document.querySelectorAll('[data-kategori-ubah]').forEach((tombol) => {
        const id = tombol.dataset.kategoriUbah;
        const form = dialog.querySelector(`[data-form-ubah-kategori="${id}"]`);

        if (!form) {
            return;
        }

        tombol.addEventListener('click', () => {
            const akanBuka = form.hidden;

            form.hidden = !akanBuka;
            form.dataset.terbuka = String(akanBuka);
            tombol.setAttribute('aria-expanded', String(akanBuka));

            if (akanBuka) {
                form.querySelector('input:not([type="hidden"])')?.focus();
            } else {
                tombol.focus();
            }
        });
    });

    document.querySelectorAll('[data-tutup-ubah-kategori]').forEach((tombol) => {
        const id = tombol.dataset.tutupUbahKategori;
        const form = dialog.querySelector(`[data-form-ubah-kategori="${id}"]`);

        if (!form) {
            return;
        }

        tombol.addEventListener('click', () => {
            form.hidden = true;
            form.dataset.terbuka = 'false';
            document
                .querySelector(`[data-kategori-ubah="${id}"]`)
                ?.setAttribute('aria-expanded', 'false');
            document.querySelector(`[data-kategori-ubah="${id}"]`)?.focus();
        });
    });

    document.querySelectorAll('[data-form-hapus-kategori]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!dialogHapus) {
                return;
            }

            event.preventDefault();
            formHapusAktif = form;

            if (namaHapus) {
                namaHapus.textContent = form.dataset.namaKategori || '';
            }

            if (typeof dialogHapus.showModal === 'function') {
                dialogHapus.showModal();
            } else {
                dialogHapus.setAttribute('open', '');
            }

            jalankanAnimasi(dialogHapus);
            dialogHapus.querySelector('[data-konfirmasi-hapus-kategori]')?.focus();
        });
    });

    dialogHapus?.querySelector('[data-tutup-dialog-hapus-kategori]')?.addEventListener('click', tutupDialogHapus);
    dialogHapus?.querySelector('[data-batal-hapus-kategori]')?.addEventListener('click', tutupDialogHapus);
    dialogHapus?.addEventListener('click', (event) => {
        if (event.target === dialogHapus) {
            tutupDialogHapus();
        }
    });

    dialogHapus?.querySelector('[data-konfirmasi-hapus-kategori]')?.addEventListener('click', () => {
        const form = formHapusAktif;

        formHapusAktif = null;
        tutupDialogHapus();

        if (form) {
            tampilkanSkeletonTabel();
            form.submit();
        }
    });

    dialog.querySelectorAll('[data-form-kategori], [data-form-ubah-kategori]').forEach((form) => {
        form.addEventListener('submit', () => {
            tampilkanMemproses(form);
            tampilkanSkeletonTabel();
        });
    });
}

/*
 * Halaman template desain S-ADM-E-02 (FR-CDSN-01):
 * - tombol Ubah membuka / menutup form ubah per template;
 * - tombol Hapus membuka dialog konfirmasi CMP-09 sebelum form dikirim;
 * - nama berkas yang dipilih ditampilkan di area unggah;
 * - form tambah / ubah menonaktifkan tombol simpan saat dikirim.
 */
function pasangTemplateDesain() {
    const dialogHapus = document.querySelector('[data-dialog-hapus-template]');
    const namaHapus = dialogHapus?.querySelector('[data-nama-template-hapus]');
    let formHapusAktif = null;

    const tutupDialogHapus = () => {
        if (!dialogHapus) {
            return;
        }

        if (typeof dialogHapus.close === 'function' && dialogHapus.open) {
            dialogHapus.close();
        } else {
            dialogHapus.removeAttribute('open');
        }
    };

    document.querySelectorAll('[data-template-ubah]').forEach((tombol) => {
        const id = tombol.dataset.templateUbah;
        const form = document.getElementById(`ubah-template-${id}`);

        if (!form) {
            return;
        }

        tombol.addEventListener('click', () => {
            const akanBuka = form.hidden;

            form.hidden = !akanBuka;
            form.dataset.terbuka = String(akanBuka);
            tombol.setAttribute('aria-expanded', String(akanBuka));

            if (akanBuka) {
                form.scrollIntoView({
                    block: 'nearest',
                    behavior: kurangiGerakan() ? 'auto' : 'smooth',
                });
                form.querySelector('input:not([type="hidden"]):not([type="file"]), select')?.focus();
            } else {
                tombol.focus();
            }
        });
    });

    document.querySelectorAll('[data-tutup-ubah-template]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const id = tombol.dataset.tutupUbahTemplate;
            const form = document.getElementById(`ubah-template-${id}`);

            if (!form) {
                return;
            }

            form.hidden = true;
            form.dataset.terbuka = 'false';
            const pemicu = document.querySelector(`[data-template-ubah="${id}"]`);
            pemicu?.setAttribute('aria-expanded', 'false');
            pemicu?.focus();
        });
    });

    document.querySelectorAll('[data-form-hapus-template]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!dialogHapus) {
                return;
            }

            event.preventDefault();
            formHapusAktif = form;

            if (namaHapus) {
                namaHapus.textContent = form.dataset.namaTemplate || '';
            }

            if (typeof dialogHapus.showModal === 'function') {
                dialogHapus.showModal();
            } else {
                dialogHapus.setAttribute('open', '');
            }

            if (!kurangiGerakan()) {
                animate(dialogHapus, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
            }

            dialogHapus.querySelector('[data-konfirmasi-hapus-template]')?.focus();
        });
    });

    dialogHapus?.querySelector('[data-tutup-dialog-hapus-template]')?.addEventListener('click', tutupDialogHapus);
    dialogHapus?.querySelector('[data-batal-hapus-template]')?.addEventListener('click', tutupDialogHapus);
    dialogHapus?.addEventListener('click', (event) => {
        if (event.target === dialogHapus) {
            tutupDialogHapus();
        }
    });

    dialogHapus?.querySelector('[data-konfirmasi-hapus-template]')?.addEventListener('click', () => {
        const form = formHapusAktif;

        formHapusAktif = null;
        tutupDialogHapus();

        if (form) {
            tampilkanSkeletonTabel();
            form.submit();
        }
    });

    document
        .querySelectorAll('[data-form-template] input[type="file"], [data-form-ubah-template] input[type="file"]')
        .forEach((input) => {
            input.addEventListener('change', () => {
                const label = input.closest('form')?.querySelector('[data-nama-template-file]');

                if (!label) {
                    return;
                }

                const berkas = input.files?.[0];

                if (berkas) {
                    label.textContent = berkas.name;
                } else {
                    label.textContent = input.required
                        ? 'Pilih berkas PNG, JPG, atau SVG'
                        : 'Biarkan kosong bila tidak mengganti berkas';
                }
            });
        });

    document.querySelectorAll('[data-form-template], [data-form-ubah-template]').forEach((form) => {
        form.addEventListener('submit', () => {
            tampilkanMemproses(form);
            tampilkanSkeletonTabel();
        });
    });
}

/*
 * Hapus produk S-ADM-E-02 (CMP-09):
 * tombol Hapus membuka dialog konfirmasi sebelum form dikirim ke server.
 */
function pasangHapusProduk() {
    const dialogHapus = document.querySelector('[data-dialog-hapus-produk]');
    const namaHapus = dialogHapus?.querySelector('[data-nama-produk-hapus]');
    let formHapusAktif = null;

    const tutupDialogHapus = () => {
        if (!dialogHapus) {
            return;
        }

        if (typeof dialogHapus.close === 'function' && dialogHapus.open) {
            dialogHapus.close();
        } else {
            dialogHapus.removeAttribute('open');
        }
    };

    document.querySelectorAll('[data-form-hapus-produk]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!dialogHapus) {
                return;
            }

            event.preventDefault();
            formHapusAktif = form;

            if (namaHapus) {
                namaHapus.textContent = form.dataset.namaProduk || '';
            }

            if (typeof dialogHapus.showModal === 'function') {
                dialogHapus.showModal();
            } else {
                dialogHapus.setAttribute('open', '');
            }

            if (!kurangiGerakan()) {
                animate(dialogHapus, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
            }

            dialogHapus.querySelector('[data-konfirmasi-hapus-produk]')?.focus();
        });
    });

    dialogHapus?.querySelector('[data-tutup-dialog-hapus-produk]')?.addEventListener('click', tutupDialogHapus);
    dialogHapus?.querySelector('[data-batal-hapus-produk]')?.addEventListener('click', tutupDialogHapus);
    dialogHapus?.addEventListener('click', (event) => {
        if (event.target === dialogHapus) {
            tutupDialogHapus();
        }
    });

    dialogHapus?.querySelector('[data-konfirmasi-hapus-produk]')?.addEventListener('click', () => {
        const form = formHapusAktif;

        formHapusAktif = null;
        tutupDialogHapus();

        if (form) {
            tampilkanSkeletonTabel();
            form.submit();
        }
    });
}

/* Flash sukses setelah redirect form ditampilkan sebagai toast CMP-08. */
function tampilkanFlashAdmin() {
    const flash = document.querySelector('[data-admin-flash]');

    if (!flash) {
        return;
    }

    tampilkanToast({
        variant: flash.dataset.variant || 'success',
        message: flash.dataset.message || '',
    });
}

pasangDrawerAdmin();
pasangFormProduk();
pasangVarianProduk();
pasangKategoriProduk();
pasangTemplateDesain();
pasangHapusProduk();
fokusGalatPertama();
tampilkanFlashAdmin();
