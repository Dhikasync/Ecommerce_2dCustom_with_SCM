{{-- CMP-08 Toasts: kartu putih, radius 20 px, shadow, ikon 20 px, tombol tutup x 16 px.
     Teks, ikon, dan tautan aksi diisi toast.js lewat data-toast-*. --}}
<div
    data-toast
    role="status"
    aria-live="polite"
    hidden
    class="fixed left-4 right-4 top-4 z-50 rounded-card border border-border bg-white p-4 shadow-card sm:left-auto sm:w-[360px]"
>
    <div class="flex items-start gap-3">
        <span data-toast-icon class="mt-0.5 shrink-0 text-success">
            <i data-lucide="circle-check" class="h-5 w-5" aria-hidden="true"></i>
        </span>

        <div class="min-w-0 flex-1 text-sm text-text">
            <p data-toast-message></p>
            <a
                data-toast-action
                href="#"
                hidden
                class="mt-1 inline-flex min-h-[44px] items-center text-sm font-semibold text-maroon underline underline-offset-4 hover:text-maroon-hover"
            >
                Lihat Keranjang
            </a>
        </div>

        <button
            type="button"
            data-toast-close
            aria-label="Tutup notifikasi"
            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-full text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
        >
            <i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i>
        </button>
    </div>
</div>
