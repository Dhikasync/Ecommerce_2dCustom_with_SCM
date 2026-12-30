import { animate } from 'motion';
import { kurangiGerakan } from './motion';
import { arahkanKeLogin } from './sesi';

/*
 * S-ADM-E-05 (3/4): halaman Kelola Voucher (FR-CKOT-03 #1-#8).
 * - Form tambah/ubah memakai validasi klien + galat per field (CMP-02) dan
 *   memperbarui pratinjau kartu voucher CMP-16 secara langsung.
 * - Saat valid, tombol dikunci (`Memproses...`) dan skeleton CMP-11 tabel
 *   CMP-14 ditampilkan sampai halaman selesai dimuat ulang.
 * - Hapus membuka modal CMP-09; voucher yang sudah pernah dipakai ditolak
 *   dengan tawaran menonaktifkan.
 * - Detail memuat data pemakaian lewat JSON (axios) ke dalam modal CMP-09.
 */
const PESAN_TERPAKAI = 'Voucher sudah pernah dipakai, nonaktifkan saja';
const PESAN_DETAIL_GAGAL = 'Gagal memuat detail voucher, silakan coba lagi';

const formatRupiah = (nilai) => `Rp ${new Intl.NumberFormat('id-ID').format(Number(nilai) || 0)}`;

const formatTanggal = (iso) => {
    if (!iso || typeof iso !== 'string') {
        return '';
    }

    const bagian = iso.slice(0, 10).split('-');

    if (bagian.length !== 3) {
        return iso;
    }

    const [tahun, bulan, hari] = bagian;

    return `${hari}/${bulan}/${tahun}`;
};

function pasangVoucher() {
    const akar = document.querySelector('[data-halaman-voucher]');

    if (!akar) {
        return;
    }

    const urlLogin = akar.getAttribute('data-url-login') || '/login';
    const skeleton = akar.querySelector('[data-voucher-skeleton]');
    const konten = akar.querySelector('[data-tabel-voucher-wrapper]');

    const tampilkanSkeleton = () => {
        if (!skeleton || !konten) {
            return;
        }

        akar.setAttribute('aria-busy', 'true');
        konten.setAttribute('hidden', '');
        skeleton.removeAttribute('hidden');

        if (!kurangiGerakan()) {
            animate(skeleton, { opacity: [0.4, 1] }, { duration: 0.2, easing: 'ease-out' });
        }
    };

    const sembunyikanSkeleton = () => {
        if (!skeleton || !konten) {
            return;
        }

        akar.removeAttribute('aria-busy');
        skeleton.setAttribute('hidden', '');
        konten.removeAttribute('hidden');
    };

    const kunciTombol = (form) => {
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
        }

        const label = tombol.querySelector('[data-button-label]');

        if (label) {
            label.textContent = 'Memproses...';
        } else {
            tombol.setAttribute('aria-label', 'Memproses...');
        }
    };

    const kembalikanTombol = (form) => {
        form.querySelectorAll('button[type="submit"]').forEach((tombol) => {
            tombol.disabled = false;
            tombol.removeAttribute('aria-busy');

            const idle = tombol.querySelector('[data-button-idle]');
            const loading = tombol.querySelector('[data-button-loading]');

            if (idle && loading) {
                idle.hidden = false;
                loading.hidden = true;
            }
        });
    };

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        sembunyikanSkeleton();
        akar.querySelectorAll('[data-form-voucher], [data-form-status-voucher], [data-form-hapus-voucher]').forEach((form) => {
            kembalikanTombol(form);
        });
    });

    // ------------------------------------------------------------------
    // Form tambah / ubah + pratinjau CMP-16
    // ------------------------------------------------------------------

    const validasiForm = (form) => {
        const galat = {};
        const data = {};

        form.querySelectorAll('[name]').forEach((el) => {
            if (el.name.startsWith('_')) {
                return;
            }

            data[el.name] = typeof el.value === 'string' ? el.value.trim() : '';
        });

        if (!data.kode) {
            galat.kode = 'Kode voucher wajib diisi';
        } else if (data.kode.length > 50) {
            galat.kode = 'Kode voucher maksimal 50 karakter';
        }

        if (!data.jenis_potongan) {
            galat.jenis_potongan = 'Jenis potongan wajib dipilih';
        }

        const nilaiMentah = data.nilai_potongan ?? '';

        if (nilaiMentah === '') {
            galat.nilai_potongan = 'Nilai potongan wajib diisi';
        } else {
            const nilai = Number(nilaiMentah);

            if (!Number.isFinite(nilai)) {
                galat.nilai_potongan = 'Nilai potongan harus berupa angka';
            } else if (nilai <= 0) {
                galat.nilai_potongan = 'Nilai potongan harus lebih dari 0';
            } else if (data.jenis_potongan === 'persentase' && nilai > 100) {
                galat.nilai_potongan = 'Persentase potongan maksimal 100';
            }
        }

        const batasMentah = data.batas_maksimal_potongan ?? '';

        if (data.jenis_potongan === 'persentase' && batasMentah === '') {
            galat.batas_maksimal_potongan = 'Batas maksimal potongan wajib diisi';
        } else if (batasMentah !== '') {
            const batas = Number(batasMentah);

            if (!Number.isFinite(batas)) {
                galat.batas_maksimal_potongan = 'Batas maksimal potongan harus berupa angka';
            } else if (batas <= 0) {
                galat.batas_maksimal_potongan = 'Batas maksimal potongan harus lebih dari 0';
            }
        }

        const minimalMentah = data.minimal_belanja ?? '';

        if (minimalMentah === '') {
            galat.minimal_belanja = 'Minimal belanja wajib diisi';
        } else {
            const minimal = Number(minimalMentah);

            if (!Number.isFinite(minimal)) {
                galat.minimal_belanja = 'Minimal belanja harus berupa angka';
            } else if (minimal < 0) {
                galat.minimal_belanja = 'Minimal belanja tidak boleh negatif';
            }
        }

        const mulai = data.tanggal_mulai ?? '';
        const berakhir = data.tanggal_berakhir ?? '';

        if (!mulai) {
            galat.tanggal_mulai = 'Tanggal mulai wajib diisi';
        }

        if (!berakhir) {
            galat.tanggal_berakhir = 'Tanggal berakhir wajib diisi';
        } else if (mulai && berakhir < mulai) {
            galat.tanggal_berakhir = 'Tanggal berakhir tidak boleh sebelum tanggal mulai';
        }

        const kuotaMentah = data.kuota_total ?? '';

        if (kuotaMentah === '') {
            galat.kuota_total = 'Kuota total wajib diisi';
        } else {
            const kuota = Number(kuotaMentah);

            if (!Number.isFinite(kuota)) {
                galat.kuota_total = 'Kuota total harus berupa angka';
            } else if (kuota < 1) {
                galat.kuota_total = 'Kuota total minimal 1';
            }
        }

        const batasUserMentah = data.batas_pemakaian_per_user ?? '';

        if (batasUserMentah === '') {
            galat.batas_pemakaian_per_user = 'Batas pemakaian per User wajib diisi';
        } else {
            const batasUser = Number(batasUserMentah);

            if (!Number.isFinite(batasUser)) {
                galat.batas_pemakaian_per_user = 'Batas pemakaian per User harus berupa angka';
            } else if (batasUser < 1) {
                galat.batas_pemakaian_per_user = 'Batas pemakaian per User minimal 1';
            }
        }

        return galat;
    };

    const tampilkanGalatForm = (form, galat) => {
        form.querySelectorAll('[data-galat-voucher]').forEach((kotak) => {
            const nama = kotak.getAttribute('data-galat-voucher');
            const teks = kotak.querySelector('[data-teks-galat]');
            const pesan = galat[nama] ?? '';

            if (teks) {
                teks.textContent = pesan;
            }

            kotak.hidden = pesan === '';

            const input = form.querySelector(`[name="${nama}"]`);

            if (input) {
                if (pesan) {
                    input.setAttribute('aria-invalid', 'true');
                } else {
                    input.removeAttribute('aria-invalid');
                }
            }
        });

        const pertama = Array.from(form.querySelectorAll('[aria-invalid="true"]'))
            .find((elemen) => elemen.getClientRects().length > 0);

        pertama?.focus();
    };

    const perbaruiBatas = (form) => {
        const jenis = form.querySelector('[name="jenis_potongan"]')?.value ?? 'nominal';
        const wrapper = form.querySelector('[data-batas-maksimal-wrapper]');

        if (wrapper) {
            wrapper.hidden = jenis !== 'persentase';
        }
    };

    const perbaruiPratinjau = (form) => {
        const kartu = form.querySelector('[data-kartu-voucher]');

        if (!kartu) {
            return;
        }

        const kode = (form.querySelector('[name="kode"]')?.value ?? '').trim().toUpperCase();
        const jenis = form.querySelector('[name="jenis_potongan"]')?.value ?? 'nominal';
        const nilai = Number(form.querySelector('[name="nilai_potongan"]')?.value ?? 0);
        const batas = Number(form.querySelector('[name="batas_maksimal_potongan"]')?.value ?? 0);
        const minimal = Number(form.querySelector('[name="minimal_belanja"]')?.value ?? 0);
        const berakhir = form.querySelector('[name="tanggal_berakhir"]')?.value ?? '';

        const elKode = kartu.querySelector('[data-pratinjau-kode]');
        const elDiskon = kartu.querySelector('[data-pratinjau-diskon]');
        const elSyarat = kartu.querySelector('[data-pratinjau-syarat]');
        const elKedaluwarsa = kartu.querySelector('[data-pratinjau-kedaluwarsa]');

        if (elKode) {
            elKode.textContent = kode === '' ? 'KODE VOUCHER' : kode;
        }

        if (elDiskon) {
            if (!Number.isFinite(nilai) || nilai <= 0) {
                elDiskon.textContent = 'Diskon';
            } else if (jenis === 'persentase') {
                elDiskon.textContent = Number.isFinite(batas) && batas > 0
                    ? `Diskon ${nilai}% (maks. ${formatRupiah(batas)})`
                    : `Diskon ${nilai}%`;
            } else {
                elDiskon.textContent = `Diskon ${formatRupiah(nilai)}`;
            }
        }

        if (elSyarat) {
            const minimalAman = Number.isFinite(minimal) && minimal > 0 ? minimal : 0;
            elSyarat.textContent = `Min. belanja ${formatRupiah(minimalAman)}`;
        }

        if (elKedaluwarsa) {
            elKedaluwarsa.textContent = berakhir
                ? `Berlaku s.d. ${formatTanggal(berakhir)}`
                : 'Berlaku s.d. —';
        }
    };

    const normalisasiTanggal = (form) => {
        form.querySelectorAll('input[type="date"][data-tanggal-iso]').forEach((input) => {
            const iso = input.getAttribute('data-tanggal-iso');

            if (iso && /^\d{4}-\d{2}-\d{2}$/.test(iso)) {
                input.value = iso;
            }

            input.removeAttribute('data-tanggal-iso');
        });
    };

    const siapkanForm = (form) => {
        normalisasiTanggal(form);
        perbaruiBatas(form);
        perbaruiPratinjau(form);

        form.addEventListener('input', () => {
            perbaruiBatas(form);
            perbaruiPratinjau(form);
        });

        form.addEventListener('change', () => {
            perbaruiBatas(form);
            perbaruiPratinjau(form);
        });

        form.addEventListener('submit', (event) => {
            event.preventDefault();

            const galat = validasiForm(form);

            if (Object.keys(galat).length > 0) {
                tampilkanGalatForm(form, galat);

                return;
            }

            tampilkanGalatForm(form, {});
            tampilkanSkeleton();
            kunciTombol(form);
            form.submit();
        });
    };

    akar.querySelectorAll('[data-form-voucher]').forEach(siapkanForm);

    // ------------------------------------------------------------------
    // Status aktif / nonaktif
    // ------------------------------------------------------------------

    akar.querySelectorAll('[data-form-status-voucher]').forEach((form) => {
        form.addEventListener('submit', () => {
            tampilkanSkeleton();
            kunciTombol(form);
        });
    });

    // ------------------------------------------------------------------
    // Buka / tutup form ubah per voucher
    // ------------------------------------------------------------------

    akar.querySelectorAll('[data-voucher-ubah]').forEach((tombol) => {
        const id = tombol.getAttribute('data-voucher-ubah');
        const form = document.getElementById(`ubah-voucher-${id}`);

        if (!form) {
            return;
        }

        tombol.addEventListener('click', () => {
            const akanBuka = form.hasAttribute('hidden');

            akar.querySelectorAll('[data-form-voucher="ubah"]').forEach((lain) => {
                if (lain === form) {
                    return;
                }

                lain.setAttribute('hidden', '');
                lain.setAttribute('data-terbuka', 'false');
                const tombolLain = akar.querySelector(`[data-voucher-ubah="${lain.getAttribute('data-form-ubah-voucher')}"]`);
                tombolLain?.setAttribute('aria-expanded', 'false');
            });

            if (akanBuka) {
                form.removeAttribute('hidden');
                form.setAttribute('data-terbuka', 'true');
                tombol.setAttribute('aria-expanded', 'true');

                if (!kurangiGerakan()) {
                    animate(form, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
                }

                form.querySelector('input:not([type="hidden"]):not([hidden]), select')?.focus();
            } else {
                form.setAttribute('hidden', '');
                form.setAttribute('data-terbuka', 'false');
                tombol.setAttribute('aria-expanded', 'false');
                tombol.focus();
            }
        });

        form.querySelectorAll(`[data-tutup-ubah-voucher="${id}"]`).forEach((pemicu) => {
            pemicu.addEventListener('click', () => {
                form.setAttribute('hidden', '');
                form.setAttribute('data-terbuka', 'false');
                tombol.setAttribute('aria-expanded', 'false');
                tombol.focus();
            });
        });
    });

    // ------------------------------------------------------------------
    // Hapus voucher: konfirmasi CMP-09 atau tawaran nonaktifkan
    // ------------------------------------------------------------------

    const dialogHapus = akar.querySelector('[data-dialog-hapus-voucher]');

    if (dialogHapus) {
        const judulHapus = dialogHapus.querySelector('[data-judul-hapus-voucher]');
        const kodeHapus = dialogHapus.querySelector('[data-kode-hapus-voucher]');
        const kodeTerpakai = dialogHapus.querySelector('[data-kode-terpakai-voucher]');
        const kontenKonfirmasi = dialogHapus.querySelector('[data-konten-konfirmasi-voucher]');
        const kontenTerpakai = dialogHapus.querySelector('[data-konten-terpakai-voucher]');
        const isiTerpakaiNonaktif = dialogHapus.querySelector('[data-isi-terpakai-nonaktif]');
        const tombolKonfirmasi = dialogHapus.querySelector('[data-konfirmasi-hapus-voucher]');
        const formNonaktif = dialogHapus.querySelector('[data-form-nonaktifkan-dari-hapus]');
        const tombolNonaktif = dialogHapus.querySelector('[data-nonaktifkan-dari-hapus]');

        let formHapusAktif = null;
        let pembukaHapus = null;

        const bukaDialogHapus = () => {
            if (typeof dialogHapus.showModal === 'function') {
                if (!dialogHapus.open) {
                    dialogHapus.showModal();
                }
            } else {
                dialogHapus.setAttribute('open', '');
            }

            if (!kurangiGerakan()) {
                animate(dialogHapus, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
            }
        };

        const tutupDialogHapus = () => {
            const fokus = pembukaHapus;

            formHapusAktif = null;
            pembukaHapus = null;

            if (typeof dialogHapus.close === 'function' && dialogHapus.open) {
                dialogHapus.close();
            } else {
                dialogHapus.removeAttribute('open');
            }

            fokus?.focus();
        };

        akar.querySelectorAll('[data-form-hapus-voucher]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                event.preventDefault();

                formHapusAktif = form;
                pembukaHapus = form.querySelector('button[type="submit"]');

                const kode = form.getAttribute('data-kode-voucher') || '';
                const pernahDipakai = form.getAttribute('data-voucher-pernah-dipakai') === 'true';
                const aktif = form.getAttribute('data-voucher-aktif') === 'true';

                if (judulHapus) {
                    judulHapus.textContent = pernahDipakai ? PESAN_TERPAKAI : 'Hapus voucher?';
                }

                if (kodeHapus) {
                    kodeHapus.textContent = kode;
                }

                if (kodeTerpakai) {
                    kodeTerpakai.textContent = kode;
                }

                if (kontenKonfirmasi) {
                    kontenKonfirmasi.hidden = pernahDipakai;
                }

                if (kontenTerpakai) {
                    kontenTerpakai.hidden = !pernahDipakai;
                }

                if (isiTerpakaiNonaktif) {
                    isiTerpakaiNonaktif.hidden = !aktif;
                }

                if (formNonaktif) {
                    formNonaktif.hidden = !aktif;

                    if (aktif) {
                        formNonaktif.setAttribute('action', form.getAttribute('data-url-nonaktifkan') || '#');
                    }
                }

                bukaDialogHapus();

                if (pernahDipakai) {
                    if (aktif) {
                        tombolNonaktif?.focus();
                    } else {
                        dialogHapus.querySelector('[data-tutup-terpakai-voucher]')?.focus();
                    }
                } else {
                    tombolKonfirmasi?.focus();
                }
            });
        });

        tombolKonfirmasi?.addEventListener('click', () => {
            const form = formHapusAktif;

            formHapusAktif = null;
            pembukaHapus = null;

            if (typeof dialogHapus.close === 'function' && dialogHapus.open) {
                dialogHapus.close();
            }

            if (form) {
                tampilkanSkeleton();
                kunciTombol(form);
                form.submit();
            }
        });

        tombolNonaktif?.addEventListener('click', (event) => {
            event.preventDefault();

            if (!formNonaktif) {
                return;
            }

            kunciTombol(formNonaktif);

            if (typeof dialogHapus.close === 'function' && dialogHapus.open) {
                dialogHapus.close();
            }

            formNonaktif.submit();
        });

        dialogHapus.querySelectorAll('[data-tutup-dialog-hapus-voucher], [data-batal-hapus-voucher], [data-tutup-terpakai-voucher]').forEach((tombol) => {
            tombol.addEventListener('click', tutupDialogHapus);
        });

        dialogHapus.addEventListener('click', (event) => {
            if (event.target === dialogHapus) {
                tutupDialogHapus();
            }
        });

        dialogHapus.addEventListener('cancel', (event) => {
            event.preventDefault();
            tutupDialogHapus();
        });
    }

    // ------------------------------------------------------------------
    // Detail voucher: skeleton -> isi / galat
    // ------------------------------------------------------------------

    const dialogDetail = akar.querySelector('[data-dialog-detail-voucher]');

    if (dialogDetail) {
        const skeletonDetail = dialogDetail.querySelector('[data-voucher-detail-skeleton]');
        const isiDetail = dialogDetail.querySelector('[data-isi-detail-voucher]');
        const galatDetail = dialogDetail.querySelector('[data-galat-detail-voucher]');
        const teksGalatDetail = dialogDetail.querySelector('[data-teks-galat-detail]');
        const tbodyPemakaian = dialogDetail.querySelector('[data-pemakaian-voucher]');

        const elKode = dialogDetail.querySelector('[data-detail-kode]');
        const elTipe = dialogDetail.querySelector('[data-detail-tipe]');
        const elNilai = dialogDetail.querySelector('[data-detail-nilai]');
        const elBatas = dialogDetail.querySelector('[data-detail-batas]');
        const elMinimal = dialogDetail.querySelector('[data-detail-minimal]');
        const elPeriode = dialogDetail.querySelector('[data-detail-periode]');
        const elSisaKuota = dialogDetail.querySelector('[data-detail-sisa-kuota]');
        const elKuotaTotal = dialogDetail.querySelector('[data-detail-kuota-total]');
        const elTerpakai = dialogDetail.querySelector('[data-detail-terpakai]');
        const elBatasUser = dialogDetail.querySelector('[data-detail-batas-user]');
        const elStatusAktif = dialogDetail.querySelector('[data-detail-status-aktif]');
        const elStatusNonaktif = dialogDetail.querySelector('[data-detail-status-nonaktif]');

        let pembukaDetail = null;
        let permintaanDetail = 0;

        const tutupSkeletonDetail = () => {
            if (skeletonDetail) {
                skeletonDetail.hidden = true;
            }
        };

        const isiDetailVoucher = (data) => {
            const persen = data.jenis_potongan === 'persentase';

            if (elKode) {
                elKode.textContent = data.kode ?? '';
            }

            if (elTipe) {
                elTipe.textContent = persen ? 'Persentase' : 'Nominal';
            }

            if (elNilai) {
                elNilai.textContent = persen
                    ? `${data.nilai_potongan ?? 0}%`
                    : formatRupiah(data.nilai_potongan ?? 0);
            }

            if (elBatas) {
                elBatas.textContent = data.batas_maksimal_potongan
                    ? formatRupiah(data.batas_maksimal_potongan)
                    : '—';
            }

            if (elMinimal) {
                elMinimal.textContent = formatRupiah(data.minimal_belanja ?? 0);
            }

            if (elPeriode) {
                elPeriode.textContent = `${formatTanggal(data.tanggal_mulai)} – ${formatTanggal(data.tanggal_berakhir)}`;
            }

            if (elSisaKuota) {
                elSisaKuota.textContent = String(data.sisa_kuota ?? 0);
            }

            if (elKuotaTotal) {
                elKuotaTotal.textContent = String(data.kuota_total ?? 0);
            }

            if (elTerpakai) {
                elTerpakai.textContent = String(data.terpakai ?? 0);
            }

            if (elBatasUser) {
                elBatasUser.textContent = `${data.batas_pemakaian_per_user ?? 0}× per User`;
            }

            if (elStatusAktif && elStatusNonaktif) {
                elStatusAktif.hidden = !data.is_aktif;
                elStatusNonaktif.hidden = Boolean(data.is_aktif);
            }

            if (tbodyPemakaian) {
                tbodyPemakaian.replaceChildren();

                const daftar = Array.isArray(data.pemakaian) ? data.pemakaian : [];

                if (daftar.length === 0) {
                    const baris = document.createElement('tr');
                    const sel = document.createElement('td');
                    sel.colSpan = 4;
                    sel.className = 'px-4 py-4 text-center text-sm text-text-muted';
                    sel.textContent = 'Belum ada pemakaian';
                    baris.appendChild(sel);
                    tbodyPemakaian.appendChild(baris);
                } else {
                    daftar.forEach((pakai) => {
                        const baris = document.createElement('tr');
                        const buatSel = (teks, kelas) => {
                            const sel = document.createElement('td');
                            sel.className = kelas;
                            sel.textContent = teks;
                            baris.appendChild(sel);
                        };

                        buatSel(pakai.nomor_pesanan ?? '—', 'px-4 py-3 font-medium text-text');
                        buatSel(pakai.user?.name ?? '—', 'px-4 py-3 text-text');
                        buatSel(formatTanggal(pakai.tanggal) || '—', 'px-4 py-3 whitespace-nowrap text-text');
                        buatSel(formatRupiah(pakai.nominal_potongan ?? 0), 'px-4 py-3 text-right whitespace-nowrap text-text');

                        tbodyPemakaian.appendChild(baris);
                    });
                }
            }
        };

        const tampilkanGalatDetail = () => {
            if (galatDetail) {
                galatDetail.hidden = false;
            }

            if (teksGalatDetail) {
                teksGalatDetail.textContent = PESAN_DETAIL_GAGAL;
            }
        };

        const muatDetail = (url) => {
            const nomor = ++permintaanDetail;

            window.axios.get(url, {
                headers: {
                    Accept: 'application/json',
                },
            }).then((respons) => {
                if (nomor !== permintaanDetail) {
                    return;
                }

                tutupSkeletonDetail();

                if (galatDetail) {
                    galatDetail.hidden = true;
                }

                if (isiDetail) {
                    isiDetail.hidden = false;
                }

                isiDetailVoucher(respons?.data?.data ?? {});
            }).catch((galat) => {
                if (nomor !== permintaanDetail) {
                    return;
                }

                if (galat?.response?.status === 401) {
                    arahkanKeLogin(urlLogin);

                    return;
                }

                tutupSkeletonDetail();

                if (isiDetail) {
                    isiDetail.hidden = true;
                }

                tampilkanGalatDetail();
            });
        };

        const bukaDetail = (tombol) => {
            pembukaDetail = tombol;

            if (skeletonDetail) {
                skeletonDetail.hidden = false;
            }

            if (isiDetail) {
                isiDetail.hidden = true;
            }

            if (galatDetail) {
                galatDetail.hidden = true;
            }

            if (tbodyPemakaian) {
                tbodyPemakaian.replaceChildren();
            }

            if (typeof dialogDetail.showModal === 'function') {
                if (!dialogDetail.open) {
                    dialogDetail.showModal();
                }
            } else {
                dialogDetail.setAttribute('open', '');
            }

            if (!kurangiGerakan()) {
                animate(dialogDetail, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, easing: 'ease-out' });
            }

            muatDetail(tombol.getAttribute('data-url-detail') || '');
        };

        const tutupDetail = () => {
            const fokus = pembukaDetail;
            pembukaDetail = null;
            permintaanDetail += 1;

            if (typeof dialogDetail.close === 'function' && dialogDetail.open) {
                dialogDetail.close();
            } else {
                dialogDetail.removeAttribute('open');
            }

            fokus?.focus();
        };

        akar.querySelectorAll('[data-voucher-detail]').forEach((tombol) => {
            tombol.addEventListener('click', () => bukaDetail(tombol));
        });

        dialogDetail.querySelectorAll('[data-tutup-detail-voucher]').forEach((tombol) => {
            tombol.addEventListener('click', tutupDetail);
        });

        dialogDetail.addEventListener('click', (event) => {
            if (event.target === dialogDetail) {
                tutupDetail();
            }
        });

        dialogDetail.addEventListener('cancel', (event) => {
            event.preventDefault();
            tutupDetail();
        });
    }
}

pasangVoucher();
