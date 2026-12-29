<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Work Order {{ $workOrder['nomor_pesanan'] }} — Nichibag.id</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght,SOFT@9..144,100..900,0..100&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        @page { margin: 16mm; }
        @media print {
            body { background: var(--color-white); }
        }
    </style>
</head>
<body class="min-h-screen bg-ivory text-text print:bg-white">
    @php
        $item = $workOrder['item'];
        $labelStatus = \App\Support\LabelStatus::pesanan($workOrder['status'])['label'];
    @endphp

    <main data-halaman-work-order class="mx-auto max-w-3xl px-4 py-6 print:max-w-none print:px-0 print:py-0 sm:px-6">
        <div data-toolbar-work-order class="mb-4 flex flex-col-reverse gap-3 print:hidden sm:flex-row sm:items-center sm:justify-between">
            <a
                href="{{ route('admin.pesanan.show', $workOrder['nomor_pesanan']) }}"
                class="inline-flex min-h-[44px] items-center gap-2 self-start text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
            >
                <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                Kembali ke Detail Pesanan
            </a>

            <button
                type="button"
                data-tombol-cetak-work-order
                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
            >
                <i data-lucide="printer" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                Cetak / Simpan PDF
            </button>
        </div>

        <article class="rounded-card border border-border bg-white p-6 shadow-card print:rounded-none print:border-0 print:p-0 print:shadow-none md:p-8">
            <header class="border-b border-border pb-4">
                <p class="text-xs font-semibold tracking-wider text-maroon uppercase">Work Order Produksi</p>
                <h1 class="mt-1 font-heading text-[28px] leading-tight font-medium text-maroon md:text-[32px]">
                    {{ $workOrder['nomor_pesanan'] }}
                </h1>
                <p class="mt-1 text-sm text-text-muted">Toko Nichibag</p>
            </header>

            <dl class="mt-5 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div class="rounded-input border border-border bg-blush-light p-4">
                    <dt class="text-xs font-medium text-text-muted">Status Pesanan</dt>
                    <dd class="mt-1 font-semibold text-text">{{ $labelStatus }}</dd>
                </div>
                <div class="rounded-input border border-border bg-blush-light p-4">
                    <dt class="text-xs font-medium text-text-muted">Tenggat SLA</dt>
                    <dd class="mt-1 font-semibold text-text">
                        {{ $item['sla_hari'] === null ? 'Tanpa SLA' : $item['sla_hari'].' hari kerja' }}
                    </dd>
                    <dd class="mt-0.5 text-text-muted">
                        Estimasi selesai {{ $estimasiSelesaiLabel ?? '-' }}
                    </dd>
                </div>
            </dl>

            <section aria-labelledby="judul-spesifikasi-produk" class="mt-6">
                <h2 id="judul-spesifikasi-produk" class="font-heading text-xl font-medium text-maroon">
                    Spesifikasi Produk
                </h2>

                <dl class="mt-3 divide-y divide-border border-y border-border text-sm">
                    <div class="grid grid-cols-[120px_minmax(0,1fr)] gap-3 py-3">
                        <dt class="text-text-muted">Nama Produk</dt>
                        <dd class="font-medium text-text">{{ $item['nama_produk'] }}</dd>
                    </div>
                    <div class="grid grid-cols-[120px_minmax(0,1fr)] gap-3 py-3">
                        <dt class="text-text-muted">Varian</dt>
                        <dd class="text-text">{{ $item['nama_varian'] }}</dd>
                    </div>
                    <div class="grid grid-cols-[120px_minmax(0,1fr)] gap-3 py-3">
                        <dt class="text-text-muted">SKU</dt>
                        <dd class="text-text">{{ $item['sku'] }}</dd>
                    </div>
                    <div class="grid grid-cols-[120px_minmax(0,1fr)] gap-3 py-3">
                        <dt class="text-text-muted">Jumlah</dt>
                        <dd class="font-semibold text-text">{{ $item['quantity'] }}</dd>
                    </div>
                </dl>
            </section>

            <section aria-labelledby="judul-render-desain-final" class="mt-6">
                <h2 id="judul-render-desain-final" class="font-heading text-xl font-medium text-maroon">
                    Render Desain Final
                </h2>

                <div class="mt-3">
                    @if ($item['preview'] !== null)
                        <img
                            src="{{ $item['preview'] }}"
                            alt="Render desain final {{ $item['nama_produk'] }}"
                            class="max-h-[430px] w-auto max-w-full rounded-input border border-border bg-white print:rounded-none"
                        >
                    @else
                        <p class="rounded-input border border-dashed border-border bg-blush-light p-4 text-sm text-text-muted">
                            Render desain belum tersedia.
                        </p>
                    @endif
                </div>
            </section>

            <footer class="mt-8 border-t border-border pt-4 text-xs text-text-muted">
                Dicetak {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.
                Lembar kerja produksi untuk pesanan custom yang telah Diproses.
            </footer>
        </article>
    </main>
</body>
</html>
