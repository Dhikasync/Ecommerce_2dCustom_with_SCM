@extends('layouts.admin')

@section('title', 'Detail Pesanan '.$pesanan['nomor_pesanan'].' — Nichibag.id')

@section('bagian', 'Detail Pesanan')

@section('content')
    @php
        $formatRupiah = fn (int $nilai): string => 'Rp '.number_format($nilai, 0, ',', '.');
        $formatWaktu = fn (?string $iso): string => $iso === null || $iso === ''
            ? '-'
            : \Illuminate\Support\Carbon::parse($iso)
                ->timezone('Asia/Jakarta')
                ->format('d/m/Y H:i').' WIB';
        $labelMetode = fn (?string $metode): string => match ($metode) {
            'bank_transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            'credit_card' => 'Kartu Kredit',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'echannel' => 'Mandiri Bill',
            'cstore' => 'Gerai Ritel',
            null, '' => 'Belum ditentukan',
            default => ucwords(str_replace('_', ' ', $metode)),
        };
        $labelStatus = fn (?string $status): string => $status === null || $status === ''
            ? '—'
            : \App\Support\LabelStatus::pesanan($status)['label'];
    @endphp

    <div data-halaman-detail-pesanan class="mx-auto max-w-7xl">
        <a
            href="{{ route('admin.pesanan.index') }}"
            class="inline-flex min-h-[44px] items-center gap-2 text-sm font-medium text-maroon transition-colors duration-200 ease-out hover:text-maroon-hover"
        >
            <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
            Kembali ke Antrian Pesanan
        </a>

        <header class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="text-sm font-medium text-text-muted">Detail Pesanan</p>
                <h1 class="mt-1 break-all font-heading text-[32px] leading-tight font-medium text-maroon lg:text-[40px]">
                    {{ $pesanan['nomor_pesanan'] }}
                </h1>
                <p class="mt-1 text-sm text-text-muted">
                    Dibuat {{ $formatWaktu($pesanan['dibuat_pada']) }} · User:
                    <span class="font-medium text-text">{{ $userNama }}</span>
                </p>
            </div>

            <div class="flex shrink-0 flex-col items-start gap-2 sm:items-end">
                <div data-badge-status="pesanan" class="flex items-center gap-1.5">
                    <span class="text-xs font-medium text-text-muted">Pesanan</span>
                    <x-status-chip domain="pesanan" :status="$pesanan['status']" />
                </div>
                <div data-badge-status="pembayaran" class="flex items-center gap-1.5">
                    <span class="text-xs font-medium text-text-muted">Pembayaran</span>
                    <x-status-chip domain="pembayaran" :status="$pesanan['status_pembayaran']" />
                </div>
                <div data-badge-status="desain" class="flex items-center gap-1.5">
                    <span class="text-xs font-medium text-text-muted">Desain</span>
                    <x-status-chip domain="desain" :status="$pesanan['status_desain']" />
                </div>
            </div>
        </header>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
            <div class="min-w-0 space-y-6">
                <section
                    aria-labelledby="judul-item-pesanan"
                    class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                >
                    <h2 id="judul-item-pesanan" class="font-heading text-xl font-medium text-maroon">
                        Item Pesanan
                    </h2>

                    <ul class="mt-4 divide-y divide-border">
                        @foreach ($pesanan['item'] as $item)
                            <li data-item-pesanan class="flex flex-col gap-4 py-4 first:pt-0 last:pb-0 sm:flex-row">
                                <div class="shrink-0">
                                    @if ($item['gambar_url'])
                                        <img
                                            src="{{ $item['gambar_url'] }}"
                                            alt="{{ $item['is_custom'] ? 'Preview desain '.$item['nama_produk'] : 'Gambar '.$item['nama_produk'] }}"
                                            loading="lazy"
                                            class="h-20 w-20 rounded-input border border-border object-cover"
                                        >
                                    @else
                                        <div
                                            role="img"
                                            aria-label="Gambar produk tidak tersedia"
                                            data-gambar-kosong
                                            class="flex h-20 w-20 items-center justify-center rounded-input border border-dashed border-border bg-blush-light text-text-muted"
                                        >
                                            <i data-lucide="shopping-bag" class="h-6 w-6" aria-hidden="true"></i>
                                        </div>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="font-medium text-text">{{ $item['nama_produk'] }}</p>
                                            <p class="text-sm text-text-muted">{{ $item['nama_varian'] }}</p>
                                            <p class="mt-0.5 text-xs text-text-muted">SKU {{ $item['sku'] }}</p>
                                            <p class="mt-1 text-sm text-text-muted">
                                                {{ $item['quantity'] }} x {{ $formatRupiah((int) $item['harga_satuan']) }}
                                            </p>
                                        </div>
                                        <p class="font-semibold text-maroon">
                                            {{ $formatRupiah((int) $item['subtotal']) }}
                                        </p>
                                    </div>

                                    @if ($item['is_custom'] && $item['desain'] !== null)
                                        <div data-desain-item class="mt-3 flex flex-wrap items-center gap-2">
                                            <span class="text-xs font-medium text-text-muted">
                                                Desain v{{ $item['desain']['versi'] }}
                                            </span>
                                            <x-status-chip domain="desain" :status="$item['desain']['status']" />
                                            @if ($item['sla_hari'] !== null)
                                                <span class="text-xs text-text-muted">
                                                    SLA {{ $item['sla_hari'] }} hari kerja
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <section
                        aria-labelledby="judul-alamat-pengiriman"
                        class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                    >
                        <h2
                            id="judul-alamat-pengiriman"
                            class="flex items-center gap-2 font-heading text-lg font-medium text-maroon"
                        >
                            <i data-lucide="map-pin" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                            Alamat Pengiriman
                        </h2>

                        <div data-alamat-pesanan class="mt-3 space-y-1 text-sm text-text">
                            <p class="font-semibold">{{ $pesanan['alamat']['nama_penerima'] }}</p>
                            <p class="text-text-muted">{{ $pesanan['alamat']['no_hp'] }}</p>
                            <p>{{ $pesanan['alamat']['alamat_pengiriman'] }}</p>
                            @if (filled($pesanan['alamat']['label_lokasi'] ?? null))
                                <p class="text-text-muted">{{ $pesanan['alamat']['label_lokasi'] }}</p>
                            @endif
                        </div>
                    </section>

                    <section
                        aria-labelledby="judul-kurir-pengiriman"
                        class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                    >
                        <h2
                            id="judul-kurir-pengiriman"
                            class="flex items-center gap-2 font-heading text-lg font-medium text-maroon"
                        >
                            <i data-lucide="truck" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                            Kurir &amp; Pengiriman
                        </h2>

                        <div data-kurir-pengiriman class="mt-3 space-y-2 text-sm text-text">
                            @if ($pesanan['kurir'] !== null)
                                <p class="font-semibold">
                                    {{ $pesanan['kurir']['nama'] }} &mdash; {{ $pesanan['kurir']['layanan'] }}
                                </p>
                            @else
                                <p class="text-text-muted">Kurir belum tersedia</p>
                            @endif

                            @if (filled($pesanan['nomor_resi'] ?? null))
                                <p>
                                    <span class="text-text-muted">Nomor Resi:</span>
                                    <span class="font-semibold">{{ $pesanan['nomor_resi'] }}</span>
                                </p>
                            @endif

                            @if (filled($pesanan['dikirim_pada'] ?? null))
                                <p class="text-text-muted">
                                    Dikirim pada {{ $formatWaktu($pesanan['dikirim_pada']) }}
                                </p>
                            @endif
                        </div>
                    </section>
                </div>

                <section
                    data-pembayaran-pesanan
                    aria-labelledby="judul-pembayaran-pesanan"
                    class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                >
                    <h2
                        id="judul-pembayaran-pesanan"
                        class="flex items-center gap-2 font-heading text-xl font-medium text-maroon"
                    >
                        <i data-lucide="credit-card" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        Pembayaran
                    </h2>

                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-text-muted">Subtotal</dt>
                            <dd class="font-medium text-text">{{ $formatRupiah((int) $pesanan['subtotal_barang']) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-text-muted">Ongkir</dt>
                            <dd class="font-medium text-text">{{ $formatRupiah((int) $pesanan['ongkir']) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-text-muted">Diskon</dt>
                            <dd class="font-medium text-text">-{{ $formatRupiah((int) $pesanan['diskon_voucher']) }}</dd>
                        </div>
                        <div class="mt-3 flex items-center justify-between gap-3 border-t border-border pt-3">
                            <dt class="text-base font-semibold text-text">Total</dt>
                            <dd class="text-lg font-semibold text-maroon">{{ $formatRupiah((int) $pesanan['total']) }}</dd>
                        </div>
                    </dl>

                    <h3 class="mt-6 font-heading text-lg font-medium text-maroon">Riwayat Pembayaran</h3>

                    @if (empty($pesanan['pembayaran']))
                        <p class="mt-2 text-sm text-text-muted">Belum ada transaksi pembayaran</p>
                    @else
                        <ul class="mt-3 divide-y divide-border">
                            @foreach ($pesanan['pembayaran'] as $bayar)
                                <li data-pembayaran-item class="py-3 first:pt-0 last:pb-0">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-xs text-text-muted">{{ $formatWaktu($bayar['tanggal']) }}</p>
                                            <p class="font-medium text-text">{{ $labelMetode($bayar['metode']) }}</p>
                                            <p class="text-sm font-semibold text-maroon">
                                                {{ $formatRupiah((int) $bayar['nominal']) }}
                                            </p>
                                        </div>
                                        <x-status-chip domain="pembayaran" :status="$bayar['status']" />
                                    </div>

                                    @if ($bayar['refund'] !== null)
                                        <p data-status-refund class="mt-2 text-sm text-info">
                                            Dana dikembalikan {{ $formatRupiah((int) $bayar['refund']['jumlah_dikembalikan']) }}
                                            pada {{ $formatWaktu($bayar['refund']['dikembalikan_pada']) }}
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section
                    data-riwayat-status-pesanan
                    aria-labelledby="judul-riwayat-status-pesanan"
                    class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                >
                    <h2
                        id="judul-riwayat-status-pesanan"
                        class="flex items-center gap-2 font-heading text-xl font-medium text-maroon"
                    >
                        <i data-lucide="history" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
                        Riwayat Status Pesanan
                    </h2>

                    @if (empty($pesanan['riwayat']))
                        <p class="mt-3 text-sm text-text-muted">Belum ada riwayat status</p>
                    @else
                        <div
                            class="relative mt-4 overflow-x-auto"
                            role="region"
                            aria-label="Tabel riwayat status pesanan"
                            tabindex="0"
                        >
                            <table class="w-full min-w-[560px] text-left text-sm">
                                <thead class="bg-blush-light text-maroon">
                                    <tr>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Tanggal</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Perubahan Status</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Oleh</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border">
                                    @foreach ($pesanan['riwayat'] as $baris)
                                        <tr data-baris-riwayat-status class="align-top">
                                            <td class="whitespace-nowrap px-3 py-3 text-text">
                                                {{ $formatWaktu($baris['waktu']) }}
                                            </td>
                                            <td class="px-3 py-3 text-text">
                                                @if (filled($baris['status_lama'] ?? null))
                                                    <span class="block">{{ $labelStatus($baris['status_lama']) }}</span>
                                                    <span aria-hidden="true" class="text-text-muted">&rarr;</span>
                                                @endif
                                                <span class="block font-medium">{{ $labelStatus($baris['status_baru']) }}</span>
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-3 text-text">{{ $baris['oleh'] }}</td>
                                            <td class="px-3 py-3 text-text">{{ $baris['catatan'] ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>

            <aside class="min-w-0">
                <div class="space-y-4 lg:sticky lg:top-24">
                    <section
                        data-panel-aksi-pesanan
                        aria-labelledby="judul-panel-aksi-pesanan"
                        class="rounded-card border border-border bg-white p-5 shadow-card md:p-6"
                    >
                        <h2 id="judul-panel-aksi-pesanan" class="font-heading text-xl font-medium text-maroon">
                            Aksi Pesanan
                        </h2>

                        <div
                            data-ringkasan-sla
                            @if ($lewatSla) data-lewat-sla="true" @endif
                            class="mt-4 space-y-1 rounded-input border border-border bg-blush-light p-4 text-sm text-text"
                        >
                            @if ($slaHari !== null)
                                <p class="font-semibold">SLA {{ $slaHari }} hari kerja</p>
                                @if ($estimasiSelesaiLabel !== null)
                                    <p class="text-text-muted">
                                        Estimasi selesai {{ $estimasiSelesaiLabel }}
                                    </p>
                                @endif
                                @if ($lewatSla)
                                    <p class="inline-flex items-center gap-1 pt-1 text-xs font-semibold text-warning">
                                        <i data-lucide="triangle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        Melewati SLA
                                    </p>
                                @endif
                            @else
                                <p class="text-text-muted">Tanpa SLA produksi</p>
                            @endif
                        </div>

                        <div class="mt-4 space-y-2">
                            @if ($workOrderTersedia)
                                <a
                                    data-tautan-work-order
                                    href="{{ route('admin.pesanan.work-order', $pesanan['nomor_pesanan']) }}"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                >
                                    <i data-lucide="download" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Unduh Work Order
                                </a>
                            @endif

                            @if ($desainEditId !== null)
                                <a
                                    data-tautan-edit-desain
                                    href="{{ route('validasi.editor', $desainEditId) }}"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill border border-maroon bg-white px-5 text-sm font-semibold text-maroon transition-colors duration-200 ease-out hover:bg-blush-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                >
                                    <i data-lucide="pencil" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Edit Desain
                                </a>
                            @endif

                            @if ($bisaMulaiCetak)
                                <form
                                    data-form-mulai-cetak
                                    method="POST"
                                    action="{{ route('admin.pesanan.mulai-cetak', $pesanan['nomor_pesanan']) }}"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        data-tombol-mulai-cetak
                                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon"
                                    >
                                        <i data-lucide="printer" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        Mulai Cetak
                                    </button>
                                </form>
                            @endif

                            @if ($bisaSiapKirim)
                                <form
                                    data-form-siap-kirim
                                    method="POST"
                                    action="{{ route('admin.pesanan.siap-kirim', $pesanan['nomor_pesanan']) }}"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        data-tombol-siap-kirim
                                        @disabled($siapKirimDitahan)
                                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        <i data-lucide="package" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                        Tandai Siap Kirim
                                    </button>
                                </form>
                            @endif

                            @if ($bisaKirim)
                                <button
                                    type="button"
                                    data-buka-dialog-resi
                                    @disabled($permohonanMenunggu)
                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-pill bg-maroon px-5 text-sm font-semibold text-white transition-colors duration-200 ease-out hover:bg-maroon-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <i data-lucide="send" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                                    Input Resi
                                </button>
                            @endif

                            @if ($permohonanMenunggu)
                                <div
                                    data-penahanan-pembatalan
                                    role="status"
                                    class="flex items-start gap-2 rounded-input border border-warning/40 bg-warning/10 p-3 text-sm text-text"
                                >
                                    <i data-lucide="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0 text-warning" aria-hidden="true"></i>
                                    <p>
                                        <span class="block font-semibold">Permohonan pembatalan menunggu persetujuan Admin.</span>
                                        Selesaikan permohonan pembatalan terlebih dahulu.
                                    </p>
                                </div>
                            @endif

                            @if (! $workOrderTersedia && $desainEditId === null && ! $bisaMulaiCetak && ! $bisaSiapKirim && ! $bisaKirim)
                                <p class="text-sm leading-relaxed text-text-muted">
                                    Aksi produksi dan pengiriman tersedia sesuai status pesanan.
                                </p>
                            @endif
                        </div>
                    </section>
                </div>
            </aside>
        </div>

        @if ($bisaKirim)
            {{-- CMP-09: modal Input Resi pengiriman. --}}
            <dialog
                data-dialog-resi
                aria-labelledby="judul-dialog-resi"
                @if ($errors->has('nomor_resi')) data-buka-otomatis @endif
                class="m-auto w-[min(100%-2rem,32rem)] rounded-card border border-border bg-white p-0 shadow-card backdrop:bg-maroon-deep/40"
            >
                <form
                    method="POST"
                    action="{{ route('admin.pesanan.kirim', $pesanan['nomor_pesanan']) }}"
                    data-form-resi
                    novalidate
                    class="p-6"
                >
                    @csrf

                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="judul-dialog-resi" class="font-heading text-2xl font-medium text-maroon">
                                Input Resi
                            </h2>
                            <p class="mt-1 text-sm text-text-muted">
                                Masukkan nomor resi pengiriman pesanan {{ $pesanan['nomor_pesanan'] }}.
                            </p>
                        </div>

                        <button
                            type="button"
                            data-tutup-dialog-resi
                            aria-label="Tutup"
                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
                        >
                            <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="mt-4">
                        <x-ui.input
                            label="Nomor Resi"
                            name="nomor_resi"
                            :value="old('nomor_resi')"
                            :error="$errors->first('nomor_resi')"
                            autocomplete="off"
                            required
                            data-input-resi
                        />
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            data-tutup-dialog-resi
                            class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                        >
                            Batal
                        </button>

                        <x-ui.button
                            type="submit"
                            icon="send"
                            class="sm:w-auto"
                            loadingLabel="Mengirim..."
                        >
                            Kirim
                        </x-ui.button>
                    </div>
                </form>
            </dialog>
        @endif
    </div>
@endsection
