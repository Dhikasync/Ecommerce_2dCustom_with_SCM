import { pasangIkon } from './icons';

/*
 * Interaksi halaman autentikasi S-AUTH-01:
 * - toggle tombol mata (Lihat password / Sembunyikan password)
 * - submit form login & register lewat axios: state `Memproses...`,
 *   error generik, error per field, akun belum diverifikasi + kirim ulang
 * - redirect mengikuti `redirect` dari server setelah login berhasil, atau
 *   ke halaman verifikasi setelah register berhasil
 */

const KELAS_ALERT = {
    error: 'border-danger bg-danger/5',
    warning: 'border-warning bg-warning/10',
    success: 'border-success bg-success/10',
    info: 'border-info bg-info/10',
};

const WARNA_IKON = {
    error: 'text-danger',
    warning: 'text-warning',
    success: 'text-success',
    info: 'text-info',
};

const IKON_ALERT = {
    error: 'circle-alert',
    warning: 'triangle-alert',
    success: 'circle-check',
    info: 'info',
};

const SEMUA_VARIAN = Object.keys(KELAS_ALERT);

/* Tombol lihat password: ganti type input dan ikon eye <-> eye-off. */
document.querySelectorAll('[data-toggle-password]').forEach((tombol) => {
    const input = document.getElementById(tombol.dataset.togglePassword);
    const wadahIkon = tombol.querySelector('[data-password-icon]');

    if (!input) {
        return;
    }

    tombol.addEventListener('click', () => {
        const tampilkan = input.type === 'password';

        input.type = tampilkan ? 'text' : 'password';
        tombol.setAttribute('aria-label', tampilkan ? 'Sembunyikan password' : 'Lihat password');
        tombol.setAttribute('aria-pressed', String(tampilkan));

        if (wadahIkon) {
            wadahIkon.innerHTML = `<i data-lucide="${tampilkan ? 'eye-off' : 'eye'}" class="h-5 w-5" aria-hidden="true"></i>`;
            pasangIkon(wadahIkon);
        }
    });
});

/* Atur tampilan tombol submit: idle (ikon + label) atau loading (Memproses...). */
function aturLoading(tombolKirim, memproses) {
    if (!tombolKirim) {
        return;
    }

    tombolKirim.disabled = memproses;
    tombolKirim.setAttribute('aria-busy', String(memproses));

    const bagianIdle = tombolKirim.querySelector('[data-button-idle]');
    const bagianLoading = tombolKirim.querySelector('[data-button-loading]');

    if (bagianIdle) {
        bagianIdle.hidden = memproses;
    }

    if (bagianLoading) {
        bagianLoading.hidden = !memproses;
    }
}

document.querySelectorAll('[data-auth-form]').forEach((form) => {
    const jenis = form.dataset.authForm;
    const tombolKirim = form.querySelector('button[type="submit"]');
    const alert = form.querySelector('[data-auth-alert]');
    const pesanAlert = alert?.querySelector('[data-alert-message]');
    const wadahIkonAlert = alert?.querySelector('[data-alert-icon]');
    const tombolResend = form.querySelector('[data-auth-resend]');

    const sembunyikanAlert = () => {
        if (!alert) {
            return;
        }

        alert.hidden = true;

        if (pesanAlert) {
            pesanAlert.textContent = '';
        }

        if (tombolResend) {
            tombolResend.hidden = true;
        }
    };

    const tampilkanAlert = (varian, pesan, { denganResend = false } = {}) => {
        if (!alert) {
            return;
        }

        SEMUA_VARIAN.forEach((nama) => {
            KELAS_ALERT[nama].split(' ').forEach((kelas) => alert.classList.remove(kelas));
        });
        KELAS_ALERT[varian].split(' ').forEach((kelas) => alert.classList.add(kelas));

        if (wadahIkonAlert) {
            wadahIkonAlert.className = `mt-0.5 shrink-0 ${WARNA_IKON[varian]}`;
            wadahIkonAlert.innerHTML = `<i data-lucide="${IKON_ALERT[varian]}" class="h-5 w-5" aria-hidden="true"></i>`;
            pasangIkon(wadahIkonAlert);
        }

        if (pesanAlert) {
            pesanAlert.textContent = pesan;
        }

        if (tombolResend) {
            tombolResend.hidden = !denganResend;
        }

        alert.hidden = false;
    };

    const aturErrorField = (nama, pesan) => {
        const input = form.querySelector(`[name="${nama}"]`);
        const wadahError = form.querySelector(`[data-field-error="${nama}"]`);

        if (!input || !wadahError) {
            return;
        }

        const teksError = wadahError.querySelector('[data-field-error-message]');

        if (pesan) {
            if (teksError) {
                teksError.textContent = pesan;
            }

            wadahError.hidden = false;
            input.classList.remove('border-border');
            input.classList.add('border-danger');
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', `${input.id}-error`);
        } else {
            if (teksError) {
                teksError.textContent = '';
            }

            wadahError.hidden = true;
            input.classList.remove('border-danger');
            input.classList.add('border-border');
            input.removeAttribute('aria-invalid');
            input.removeAttribute('aria-describedby');
        }
    };

    const bersihkanErrorField = () => {
        form.querySelectorAll('[data-field-error]').forEach((wadah) => {
            aturErrorField(wadah.dataset.fieldError, null);
        });
    };

    const tampilkanErrorValidasi = (errors) => {
        let fieldPertama = null;
        let pesanPertama = null;

        Object.entries(errors).forEach(([field, daftarPesan]) => {
            aturErrorField(field, daftarPesan[0]);

            if (!fieldPertama) {
                fieldPertama = field;
            }

            if (!pesanPertama) {
                pesanPertama = daftarPesan[0];
            }
        });

        const inputPertama = fieldPertama ? form.querySelector(`[name="${fieldPertama}"]`) : null;

        if (inputPertama && form.querySelector(`[data-field-error="${fieldPertama}"]`)) {
            inputPertama.focus();

            return;
        }

        /* Form tanpa wadah error per field (misal Cek Email Anda): tampilkan di banner. */
        if (pesanPertama) {
            tampilkanAlert('error', pesanPertama);
        }
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        sembunyikanAlert();
        bersihkanErrorField();
        aturLoading(tombolKirim, true);

        try {
            const respons = await window.axios.post(form.action, new FormData(form), {
                headers: { Accept: 'application/json' },
            });

            if (respons.data?.redirect) {
                window.location.assign(respons.data.redirect);

                return;
            }

            if (jenis === 'register' && form.dataset.successUrl) {
                const email = respons.data?.email ?? form.querySelector('[name="email"]')?.value ?? '';
                window.location.assign(`${form.dataset.successUrl}?email=${encodeURIComponent(email)}`);

                return;
            }

            tampilkanAlert('success', respons.data?.message ?? 'Berhasil.');
        } catch (error) {
            const respons = error.response;

            if (!respons) {
                tampilkanAlert('error', 'Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.');

                return;
            }

            const data = respons.data ?? {};

            if (jenis === 'login' && respons.status === 403 && data.can_resend_verification) {
                tampilkanAlert('warning', data.message, { denganResend: true });

                return;
            }

            if (respons.status === 422 && data.errors) {
                tampilkanErrorValidasi(data.errors);

                return;
            }

            tampilkanAlert('error', data.message ?? 'Terjadi kesalahan. Silakan coba lagi.');
        } finally {
            aturLoading(tombolKirim, false);
        }
    });

    tombolResend?.addEventListener('click', async () => {
        const inputEmail = form.querySelector('[name="email"]');
        const email = inputEmail?.value?.trim() ?? '';

        if (!email) {
            tampilkanAlert('error', 'Isi email Anda terlebih dahulu untuk mengirim ulang verifikasi.');
            inputEmail?.focus();

            return;
        }

        tombolResend.disabled = true;

        try {
            const respons = await window.axios.post(form.dataset.resendUrl, { email }, {
                headers: { Accept: 'application/json' },
            });

            tampilkanAlert('success', respons.data?.message ?? 'Tautan verifikasi sudah dikirim.');
        } catch (error) {
            const data = error.response?.data ?? {};

            tampilkanAlert('error', data.message ?? 'Gagal mengirim ulang verifikasi. Silakan coba lagi.');
        } finally {
            tombolResend.disabled = false;
        }
    });
});
