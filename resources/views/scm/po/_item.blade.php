@php
    $idVarian = 'po-item-'.$index.'-varian';
    $idJumlah = 'po-item-'.$index.'-jumlah';
    $idHarga = 'po-item-'.$index.'-harga';

    $galatVarian = ! $templat && $errors->has('items.'.$index.'.variant_id');
    $galatJumlah = ! $templat && $errors->has('items.'.$index.'.quantity');
    $galatHarga = ! $templat && $errors->has('items.'.$index.'.harga_beli');

    $qty = filter_var($baris['quantity'], FILTER_VALIDATE_INT);
    $harga = filter_var($baris['harga_beli'], FILTER_VALIDATE_INT);
    $subtotal = ($qty !== false && $harga !== false && $qty > 0 && $harga >= 0)
        ? $qty * $harga
        : 0;

    $formatRupiah = fn (int $nilai): string => 'Rp'.number_format($nilai, 0, ',', '.');
    $labelHapus = $templat ? 'Hapus item' : 'Hapus item '.((int) $index + 1);
@endphp

<div
    data-po-item="{{ $index }}"
    class="rounded-input border border-border bg-ivory/40 p-4"
>
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-start">
        <div class="lg:col-span-5">
            <label for="{{ $idVarian }}" class="mb-1.5 block text-sm font-medium text-text">
                Varian <span class="text-danger" aria-hidden="true">*</span>
            </label>
            <select
                id="{{ $idVarian }}"
                name="items[{{ $index }}][variant_id]"
                required
                aria-required="true"
                aria-describedby="galat-{{ $idVarian }}"
                @if ($galatVarian) aria-invalid="true" @endif
                class="h-12 w-full rounded-input border bg-white px-4 text-base text-text focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatVarian ? 'border-danger' : 'border-border' }}"
            >
                <option
                    value=""
                    @if ($baris['variant_id'] === '') selected @endif
                    disabled
                >
                    {{ $daftarVarian === [] ? 'Belum ada varian tersedia' : 'Pilih varian' }}
                </option>
                @foreach ($daftarVarian as $varian)
                    <option
                        value="{{ $varian['id'] }}"
                        @if ($baris['variant_id'] === (string) $varian['id']) selected @endif
                    >
                        {{ $varian['nama_produk'] ?? '-' }} — {{ $varian['sku'] }}@if ($varian['nama_varian'] !== null) ({{ $varian['nama_varian'] }})@endif
                    </option>
                @endforeach
            </select>
            <p
                id="galat-{{ $idVarian }}"
                data-galat-po="items.{{ $index }}.variant_id"
                role="alert"
                @if (! $galatVarian) hidden @endif
                class="mt-1 flex items-center gap-1.5 text-sm text-danger"
            >
                <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span data-teks-galat>{{ $galatVarian ? $errors->first('items.'.$index.'.variant_id') : '' }}</span>
            </p>
        </div>

        <div class="lg:col-span-2">
            <label for="{{ $idJumlah }}" class="mb-1.5 block text-sm font-medium text-text">
                Jumlah <span class="text-danger" aria-hidden="true">*</span>
            </label>
            <input
                id="{{ $idJumlah }}"
                name="items[{{ $index }}][quantity]"
                type="number"
                min="1"
                step="1"
                inputmode="numeric"
                required
                aria-required="true"
                aria-describedby="galat-{{ $idJumlah }}"
                @if ($galatJumlah) aria-invalid="true" @endif
                value="{{ $baris['quantity'] }}"
                placeholder="0"
                class="h-12 w-full rounded-input border bg-white px-4 text-base text-text tabular-nums placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatJumlah ? 'border-danger' : 'border-border' }}"
            >
            <p
                id="galat-{{ $idJumlah }}"
                data-galat-po="items.{{ $index }}.quantity"
                role="alert"
                @if (! $galatJumlah) hidden @endif
                class="mt-1 flex items-center gap-1.5 text-sm text-danger"
            >
                <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span data-teks-galat>{{ $galatJumlah ? $errors->first('items.'.$index.'.quantity') : '' }}</span>
            </p>
        </div>

        <div class="lg:col-span-2">
            <label for="{{ $idHarga }}" class="mb-1.5 block text-sm font-medium text-text">
                Harga Beli (Rp) <span class="text-danger" aria-hidden="true">*</span>
            </label>
            <input
                id="{{ $idHarga }}"
                name="items[{{ $index }}][harga_beli]"
                type="number"
                min="0"
                step="1"
                inputmode="numeric"
                required
                aria-required="true"
                aria-describedby="galat-{{ $idHarga }}"
                @if ($galatHarga) aria-invalid="true" @endif
                value="{{ $baris['harga_beli'] }}"
                placeholder="0"
                class="h-12 w-full rounded-input border bg-white px-4 text-base text-text tabular-nums placeholder:text-text-muted focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/30 {{ $galatHarga ? 'border-danger' : 'border-border' }}"
            >
            <p
                id="galat-{{ $idHarga }}"
                data-galat-po="items.{{ $index }}.harga_beli"
                role="alert"
                @if (! $galatHarga) hidden @endif
                class="mt-1 flex items-center gap-1.5 text-sm text-danger"
            >
                <i data-lucide="circle-alert" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span data-teks-galat>{{ $galatHarga ? $errors->first('items.'.$index.'.harga_beli') : '' }}</span>
            </p>
        </div>

        <div class="lg:col-span-2">
            <p class="mb-1.5 block text-sm font-medium text-text">Subtotal</p>
            <p
                data-po-subtotal
                class="flex h-12 items-center justify-end rounded-input border border-border bg-white px-3 text-base font-semibold text-maroon tabular-nums"
            >
                {{ $formatRupiah($subtotal) }}
            </p>
        </div>

        <div class="flex items-end lg:col-span-1 lg:justify-end">
            <button
                type="button"
                data-po-hapus-baris
                aria-label="{{ $labelHapus }}"
                title="Hapus item"
                @if (! $templat && $jumlahBaris <= 1) disabled @endif
                class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-danger transition-colors duration-200 ease-out hover:bg-danger/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger disabled:cursor-not-allowed disabled:opacity-40"
            >
                <i data-lucide="trash-2" class="h-5 w-5 shrink-0" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</div>
