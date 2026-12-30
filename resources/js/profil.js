import { arahkanKeLogin } from './sesi';
import { tampilkanToast } from './toast';

/*
 * Interaksi S-PROF-01 (FR-PROF-01 #2/#3/#8/#10, CMP-02, CMP-08):
 * - form nama & nomor telepon memanggil PUT /profil lewat axios;
 * - form email baru memanggil PUT /profil/email lalu menandai status menunggu verifikasi;
 * - validasi klien + error server per field ditampilkan di bawah input (422);
 * - sukses memperbarui tampilan data diri/status email dan menampilkan toast;
 * - sesi berakhir (401) diarahkan ke login.
 */
const POLA_TELEPON = /^\+62[0-9]{9,12}$/;
const POLA_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const aturErrorField = (form, nama, pesan) => {
    const input = form.querySelector(`[name="${nama}"]`);
    const wadah = form.querySelector(`[data-field-error="${nama}"]`);

    if (!input || !wadah) {
        return;
    }

    const teks = wadah.querySelector('[data-field-error-message]');

    if (pesan) {
        if (teks) {
            teks.textContent = pesan;
        }

        wadah.hidden = false;
        input.classList.remove('border-border');
        input.classList.add('border-danger');
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', `${input.id}-error`);
    } else {
        if (teks) {
            teks.textContent = '';
        }

        wadah.hidden = true;
        input.classList.remove('border-danger');
        input.classList.add('border-border');
        input.removeAttribute('aria-invalid');
        input.removeAttribute('aria-describedby');
    }
};

const bersihkanErrorForm = (form) => {
    form.querySelectorAll('[data-field-error]').forEach((wadah) => {
        aturErrorField(form, wadah.dataset.fieldError, null);
    });
};

const ikatPembersihError = (form) => {
    form.querySelectorAll('input').forEach((input) => {
        input.addEventListener('input', () => {
            if (input.name) {
                aturErrorField(form, input.name, null);
            }
        });
    });
};

const aturLoadingTombol = (tombol, label, teksAsli, aktif, teksAktif) => {
    if (tombol) {
        tombol.disabled = aktif;
        tombol.setAttribute('aria-busy', aktif ? 'true' : 'false');
    }

    if (label) {
        label.textContent = aktif ? teksAktif : teksAsli;
    }
};

function pasangProfil() {
    const akar = document.querySelector('[data-halaman-profil]');
    const form = document.querySelector('[data-form-profil]');

    if (!akar || !form) {
        return;
    }

    const urlLogin = akar.getAttribute('data-url-login') ?? '/login';
    const tombolSimpan = form.querySelector('[data-simpan-profil]');
    const labelSimpan = form.querySelector('[data-label-simpan-profil]');
    const teksAsliTombol = labelSimpan?.textContent ?? 'Simpan Perubahan';

    const aturLoading = (aktif) => {
        aturLoadingTombol(tombolSimpan, labelSimpan, teksAsliTombol, aktif, 'Memproses...');
    };

    const perbaruiTampilan = (data) => {
        const namaTampil = akar.querySelector('[data-profil-nama]');
        const teleponTampil = akar.querySelector('[data-profil-no-hp]');

        if (namaTampil && typeof data?.name === 'string') {
            namaTampil.textContent = data.name;
        }

        if (teleponTampil) {
            teleponTampil.textContent = data?.no_hp ? data.no_hp : 'Belum diisi';
        }
    };

    ikatPembersihError(form);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        bersihkanErrorForm(form);

        const inputNama = form.querySelector('[name="name"]');
        const inputTelepon = form.querySelector('[name="no_hp"]');
        const nama = inputNama?.value.trim() ?? '';
        const telepon = inputTelepon?.value.trim() ?? '';

        if (!nama) {
            aturErrorField(form, 'name', 'Nama wajib diisi');
            inputNama?.focus();

            return;
        }

        if (nama.length > 255) {
            aturErrorField(form, 'name', 'Nama maksimal 255 karakter');
            inputNama?.focus();

            return;
        }

        if (telepon && !POLA_TELEPON.test(telepon)) {
            aturErrorField(form, 'no_hp', 'Format nomor telepon tidak valid');
            inputTelepon?.focus();

            return;
        }

        aturLoading(true);

        try {
            const respons = await window.axios.put(
                form.action,
                { name: nama, no_hp: telepon === '' ? null : telepon },
                { headers: { Accept: 'application/json' } }
            );

            perbaruiTampilan(respons.data?.data);
            tampilkanToast({
                variant: 'success',
                message: respons.data?.message ?? 'Profil berhasil diperbarui',
            });
        } catch (error) {
            const respons = error.response;

            if (!respons) {
                tampilkanToast({
                    variant: 'error',
                    message: 'Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.',
                });

                return;
            }

            if (respons.status === 401) {
                arahkanKeLogin(urlLogin);

                return;
            }

            const data = respons.data ?? {};

            if (respons.status === 422 && data.errors) {
                Object.entries(data.errors).forEach(([field, daftarPesan]) => {
                    aturErrorField(form, field, daftarPesan[0]);
                });

                const fieldPertama = Object.keys(data.errors)[0];
                const inputPertama = fieldPertama ? form.querySelector(`[name="${fieldPertama}"]`) : null;

                if (inputPertama) {
                    inputPertama.focus();
                }

                return;
            }

            tampilkanToast({
                variant: 'error',
                message: data.message ?? 'Terjadi kesalahan. Silakan coba lagi.',
            });
        } finally {
            aturLoading(false);
        }
    });
}

function pasangEmail() {
    const akar = document.querySelector('[data-halaman-profil]');
    const form = document.querySelector('[data-form-email]');

    if (!akar || !form) {
        return;
    }

    const urlLogin = akar.getAttribute('data-url-login') ?? '/login';
    const emailSaatIni = (form.getAttribute('data-email-saat-ini') ?? '').trim().toLowerCase();
    const tombolKirim = form.querySelector('[data-kirim-email]');
    const labelKirim = form.querySelector('[data-label-kirim-email]');
    const teksAsliTombol = labelKirim?.textContent ?? 'Kirim Tautan Verifikasi';

    const aturLoading = (aktif) => {
        aturLoadingTombol(tombolKirim, labelKirim, teksAsliTombol, aktif, 'Mengirim...');
    };

    ikatPembersihError(form);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        bersihkanErrorForm(form);

        const inputEmail = form.querySelector('[name="email"]');
        const email = inputEmail?.value.trim().toLowerCase() ?? '';

        if (!email) {
            aturErrorField(form, 'email', 'Email wajib diisi');
            inputEmail?.focus();

            return;
        }

        if (!POLA_EMAIL.test(email)) {
            aturErrorField(form, 'email', 'Format email tidak valid');
            inputEmail?.focus();

            return;
        }

        if (email === emailSaatIni) {
            aturErrorField(form, 'email', 'Email baru sama dengan email saat ini');
            inputEmail?.focus();

            return;
        }

        aturLoading(true);

        try {
            const respons = await window.axios.put(
                form.action,
                { email },
                { headers: { Accept: 'application/json' } }
            );

            const pending = respons.data?.pending_email ?? email;

            akar.querySelectorAll('[data-pending-email-tujuan]').forEach((elemen) => {
                elemen.textContent = pending;
            });

            const status = akar.querySelector('[data-status-email]');

            if (status) {
                status.hidden = false;
            }

            if (inputEmail) {
                inputEmail.value = '';
            }

            tampilkanToast({
                variant: 'success',
                message: respons.data?.message ?? 'Tautan konfirmasi sudah dikirim ke email baru',
            });
        } catch (error) {
            const respons = error.response;

            if (!respons) {
                tampilkanToast({
                    variant: 'error',
                    message: 'Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.',
                });

                return;
            }

            if (respons.status === 401) {
                arahkanKeLogin(urlLogin);

                return;
            }

            const data = respons.data ?? {};

            if (respons.status === 422 && data.errors) {
                Object.entries(data.errors).forEach(([field, daftarPesan]) => {
                    aturErrorField(form, field, daftarPesan[0]);
                });

                const fieldPertama = Object.keys(data.errors)[0];
                const inputPertama = fieldPertama ? form.querySelector(`[name="${fieldPertama}"]`) : null;

                if (inputPertama) {
                    inputPertama.focus();
                }

                return;
            }

            tampilkanToast({
                variant: 'error',
                message: data.message ?? 'Terjadi kesalahan. Silakan coba lagi.',
            });
        } finally {
            aturLoading(false);
        }
    });
}

function pasangPassword() {
    const akar = document.querySelector('[data-halaman-profil]');
    const form = document.querySelector('[data-form-password]');

    if (!akar || !form) {
        return;
    }

    const urlLogin = akar.getAttribute('data-url-login') ?? '/login';
    const tombolSimpan = form.querySelector('[data-simpan-password]');
    const labelSimpan = form.querySelector('[data-label-simpan-password]');
    const teksAsliTombol = labelSimpan?.textContent ?? 'Ubah Password';

    const aturLoading = (aktif) => {
        aturLoadingTombol(tombolSimpan, labelSimpan, teksAsliTombol, aktif, 'Menyimpan...');
    };

    ikatPembersihError(form);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        bersihkanErrorForm(form);

        const inputLama = form.querySelector('[name="password_lama"]');
        const inputBaru = form.querySelector('[name="password"]');
        const inputKonfirmasi = form.querySelector('[name="password_confirmation"]');
        const passwordLama = inputLama?.value ?? '';
        const passwordBaru = inputBaru?.value ?? '';
        const konfirmasi = inputKonfirmasi?.value ?? '';

        if (!passwordLama) {
            aturErrorField(form, 'password_lama', 'Password lama wajib diisi');
            inputLama?.focus();

            return;
        }

        if (!passwordBaru) {
            aturErrorField(form, 'password', 'Password baru wajib diisi');
            inputBaru?.focus();

            return;
        }

        if (passwordBaru.length < 8) {
            aturErrorField(form, 'password', 'Password minimal 8 karakter');
            inputBaru?.focus();

            return;
        }

        if (passwordBaru !== konfirmasi) {
            aturErrorField(form, 'password', 'Konfirmasi password tidak sesuai');
            inputBaru?.focus();

            return;
        }

        aturLoading(true);

        try {
            const respons = await window.axios.put(
                form.action,
                {
                    password_lama: passwordLama,
                    password: passwordBaru,
                    password_confirmation: konfirmasi,
                },
                { headers: { Accept: 'application/json' } }
            );

            form.reset();
            tampilkanToast({
                variant: 'success',
                message: respons.data?.message ?? 'Password berhasil diubah',
            });
        } catch (error) {
            const respons = error.response;

            if (!respons) {
                tampilkanToast({
                    variant: 'error',
                    message: 'Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.',
                });

                return;
            }

            if (respons.status === 401) {
                arahkanKeLogin(urlLogin);

                return;
            }

            const data = respons.data ?? {};

            if (respons.status === 422 && data.errors) {
                Object.entries(data.errors).forEach(([field, daftarPesan]) => {
                    const pesan = daftarPesan?.[0]
                        ?? (field === 'password_lama'
                            ? 'Password lama tidak sesuai'
                            : 'Terjadi kesalahan. Silakan coba lagi.');

                    aturErrorField(form, field, pesan);
                });

                const fieldPertama = Object.keys(data.errors)[0];
                const inputPertama = fieldPertama ? form.querySelector(`[name="${fieldPertama}"]`) : null;

                if (inputPertama) {
                    inputPertama.focus();
                }

                return;
            }

            tampilkanToast({
                variant: 'error',
                message: data.message ?? 'Terjadi kesalahan. Silakan coba lagi.',
            });
        } finally {
            aturLoading(false);
        }
    });
}

pasangProfil();
pasangEmail();
pasangPassword();
