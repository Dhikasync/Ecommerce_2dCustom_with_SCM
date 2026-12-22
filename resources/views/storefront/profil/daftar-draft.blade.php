@extends('layouts.storefront')

@section('title', 'Daftar Draft Desain — Nichibag.id')

@section('content')
    @php
        $formatWaktu = fn (?string $iso): string => $iso === null
            ? '-'
            : \Illuminate\Support\Carbon::parse($iso)
                ->timezone('Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('j F Y, H:i').' WIB';
    @endphp

    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:inline-flex focus:min-h-[44px] focus:items-center focus:rounded-pill focus:bg-maroon focus:px-4 focus:text-sm focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <x-storefront-header />

    <main id="konten-utama" class="min-h-screen bg-ivory">
        <div class="mx-auto w-full max-w-[1280px] px-4 pt-8 pb-16 md:px-6 lg:px-8 lg:pt-10">
            <div
                data-halaman-draft
                data-url-login="{{ route('login') }}"
                data-url-daftar="{{ route('desain.index') }}"
            >
                {{-- CMP-11: skeleton tersembunyi, ditampilkan saat halaman daftar draft dimuat ulang. --}}
                <div data-draft-skeleton hidden>
                    <x-skeleton type="draft" />
                </div>

                <div data-draft-konten>
                    <nav aria-label="Breadcrumb" class="text-sm text-text-muted">
                        <ol class="flex flex-wrap items-center gap-1.5">
                            <li>
                                <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">
                                    Beranda
                                </a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li>
                                <a href="{{ route('profil.tampil') }}" class="inline-flex min-h-[44px] items-center hover:text-maroon">
                                    Profil Saya
                                </a>
                            </li>
                            <li aria-hidden="true">/</li>
                            <li aria-current="page" class="inline-flex min-h-[44px] items-center text-text">
                                Daftar Draft Desain
                            </li>
                        </ol>
                    </nav>

                    <header>
                        <h1 class="font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[44px]">
                            Daftar Draft Desain
                        </h1>
                        <p class="mt-2 max-w-xl text-base text-text-muted">
                            Lanjutkan desain kustom yang sudah Anda simpan sebagai draft.
                        </p>
                    </header>

                    <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-[200px_minmax(0,1fr)] lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">
                        <aside aria-label="Menu profil" class="min-w-0">
                            @include('storefront.profil._navigasi', ['aktif' => 'draft'])
                        </aside>

                        <div class="min-w-0 space-y-4">
                            @if (count($draft) === 0)
                                <div data-draft-kosong>
                                    <x-empty-state
                                        judul="Belum ada draft desain"
                                        pesan="Desain kustom yang Anda simpan sebagai draft akan muncul di sini untuk dilanjutkan kapan saja."
                                    >
                                        <div class="mt-6 flex justify-center">
                                            <a
                                                href="{{ route('home', ['jenis' => 'custom']) }}"
                                                data-buat-desain-kustom
                                                class="inline-flex h-12 min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                            >
                                                <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                Buat Desain Kustom
                                            </a>
                                        </div>
                                    </x-empty-state>
                                </div>
                            @else
                                <section aria-label="Daftar draft desain" class="space-y-4">
                                    @foreach ($draft as $item)
                                        <article
                                            data-draft-item
                                            data-id="{{ $item['id'] }}"
                                            data-status="{{ $item['status'] }}"
                                            class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                                        >
                                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                                                <div class="relative aspect-[4/3] w-full shrink-0 overflow-hidden rounded-input bg-border sm:w-44">
                                                    @if ($item['preview_gambar'])
                                                        <img
                                                            data-draft-thumbnail
                                                            src="{{ $item['preview_gambar'] }}"
                                                            alt="Preview draft {{ $item['produk_nama'] }}"
                                                            class="h-full w-full object-cover"
                                                            loading="lazy"
                                                        >
                                                    @else
                                                        {{-- CMP-18: blok Border polos tanpa elemen img. --}}
                                                        <div
                                                            data-draft-placeholder
                                                            role="img"
                                                            aria-label="Gambar draft tidak tersedia"
                                                            class="h-full w-full bg-border"
                                                        ></div>
                                                    @endif
                                                </div>

                                                <div class="min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                                        <div class="min-w-0">
                                                            <h2 class="font-heading text-xl leading-snug font-medium text-text">
                                                                {{ $item['produk_nama'] }}
                                                            </h2>
                                                            <p class="mt-1 text-sm text-text-muted">
                                                                {{ $item['varian'] }}
                                                            </p>
                                                        </div>

                                                        <x-status-chip domain="desain" :status="$item['status']" />
                                                    </div>

                                                    <p class="mt-3 text-sm text-text-muted">
                                                        Terakhir diubah {{ $formatWaktu($item['diperbarui_pada']) }}
                                                    </p>

                                                    <div class="mt-4 flex flex-wrap items-center gap-2">
                                                        @if ($item['produk_id'] !== null)
                                                            <a
                                                                href="{{ route('desain.editor', array_filter([
                                                                    'product' => $item['produk_id'],
                                                                    'template_id' => $item['template_id'],
                                                                    'variant_id' => $item['variant_id'],
                                                                    'draft_id' => $item['id'],
                                                                ], fn ($nilai) => $nilai !== null)) }}"
                                                                data-lanjutkan-desain
                                                                class="inline-flex h-12 min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                                            >
                                                                <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                                Lanjutkan Desain
                                                            </a>
                                                        @endif

                                                        <button
                                                            type="button"
                                                            data-hapus-draft
                                                            data-url="{{ route('desain.destroy', $item['id']) }}"
                                                            data-nama="{{ $item['produk_nama'] }}"
                                                            data-varian="ghost"
                                                            class="inline-flex h-12 min-h-[44px] items-center justify-center gap-2 rounded-pill bg-transparent px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                                        >
                                                            <i data-lucide="trash-2" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                                            Hapus Draft
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </article>
                                    @endforeach
                                </section>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- CMP-09: modal konfirmasi hapus draft desain. --}}
                <dialog
                    data-dialog-hapus-draft
                    aria-labelledby="judul-hapus-draft"
                    class="m-auto w-[calc(100%-2rem)] max-w-[480px] rounded-card bg-white p-0 text-text shadow-card backdrop:bg-maroon/40"
                >
                    <form data-form-hapus-draft novalidate class="p-6">
                        <div class="flex items-start justify-between gap-4">
                            <h2 id="judul-hapus-draft" class="font-heading text-[28px] leading-tight font-medium text-maroon">
                                Hapus Draft?
                            </h2>
                            <button
                                type="button"
                                data-tutup-hapus-draft
                                aria-label="Tutup"
                                class="inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-full text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                            >
                                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                            </button>
                        </div>

                        <p class="mt-2 text-sm text-text-muted">
                            Draft
                            <span data-nama-hapus-draft class="font-semibold text-text"></span>
                            akan dihapus permanen dan tidak dapat dikembalikan.
                        </p>

                        <p
                            data-error-hapus-draft
                            role="alert"
                            hidden
                            class="mt-4 flex items-start gap-2 rounded-input border border-danger/30 bg-danger/5 p-3 text-sm text-danger"
                        >
                            <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
                            <span data-teks-error-hapus-draft></span>
                        </p>

                        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                data-batal-hapus-draft
                                class="inline-flex min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                data-konfirmasi-hapus-draft
                                data-varian="destructive"
                                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-danger px-6 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-danger/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <i data-lucide="trash-2" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                <span data-label-hapus-draft>Ya, Hapus</span>
                            </button>
                        </div>
                    </form>
                </dialog>
            </div>
        </div>
    </main>

    <x-ui.toast />

    <x-storefront-footer />
@endsection
