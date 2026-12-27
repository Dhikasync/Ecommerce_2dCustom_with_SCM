@php
    $daftarVarian = $produk->variants;
    $varianEditAktif = old('_varian_id');
    $adaErrorTambah = blank($varianEditAktif);
@endphp

<section
    id="varian"
    data-bagian-varian
    class="mt-6 rounded-card border border-border bg-white p-5 shadow-card md:p-6"
>
    <header>
        <h2 class="font-heading text-xl font-medium text-maroon">Varian Produk</h2>
        <p class="mt-1 text-sm text-text-muted">
            Kelola SKU, ukuran, warna, ketebalan, harga, berat, dan MOQ per varian. Stok tersedia hanya-baca dari Admin SCM dan tidak dapat diubah di sini.
        </p>
    </header>

    @if ($daftarVarian->isEmpty())
        <div
            data-varian-kosong
            class="mt-4 flex flex-col items-center gap-2 rounded-input border border-dashed border-border bg-blush-light p-6 text-center"
        >
            <i data-lucide="package" class="h-6 w-6 text-text-muted" aria-hidden="true"></i>
            <p class="font-heading text-xl font-medium text-maroon">Belum ada varian</p>
            <p class="text-sm text-text-muted">
                Tambahkan varian pertama agar produk dapat dipilih dan dibeli.
            </p>
        </div>
    @else
        <div
            class="mt-4 overflow-x-auto"
            role="region"
            aria-label="Tabel varian produk"
            tabindex="0"
        >
            <table class="w-full min-w-[960px] text-left text-sm" data-tabel-varian>
                <thead class="bg-blush-light text-maroon">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">SKU</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Ukuran</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Warna</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Ketebalan</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Harga</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Berat</th>
                        <th scope="col" class="px-4 py-3 font-semibold">MOQ</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Stok Tersedia</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($daftarVarian as $varian)
                        @php
                            $bukaUbah = (string) $varianEditAktif === (string) $varian->id;
                        @endphp
                        <tr data-baris-varian="{{ $varian->id }}" class="bg-white align-middle">
                            <td class="px-4 py-3 font-medium text-text">{{ $varian->sku }}</td>
                            <td class="px-4 py-3 text-text-muted">{{ $varian->ukuran ?: '—' }}</td>
                            <td class="px-4 py-3 text-text-muted">{{ $varian->warna ?: '—' }}</td>
                            <td class="px-4 py-3 text-text-muted">{{ $varian->ketebalan ?: '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-text">
                                Rp {{ number_format($varian->harga, 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-text">{{ $varian->berat }} g</td>
                            <td class="whitespace-nowrap px-4 py-3 text-text">{{ $varian->moq }} pcs</td>
                            <td class="whitespace-nowrap px-4 py-3 text-text">
                                {{ $varian->stok_tersedia }} pcs
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        data-varian-ubah="{{ $varian->id }}"
                                        aria-controls="ubah-varian-{{ $varian->id }}"
                                        aria-expanded="{{ $bukaUbah ? 'true' : 'false' }}"
                                        aria-label="Ubah {{ $varian->sku }}"
                                        title="Ubah"
                                        class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                                    >
                                        <i data-lucide="pencil" class="h-5 w-5" aria-hidden="true"></i>
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('varian.destroy', [$produk->id, $varian->id]) }}"
                                        data-form-hapus-varian
                                        data-sku="{{ $varian->sku }}"
                                        class="inline"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            aria-label="Hapus {{ $varian->sku }}"
                                            title="Hapus"
                                            class="inline-flex h-11 w-11 min-h-[44px] min-w-[44px] items-center justify-center rounded-pill text-danger transition-colors duration-200 ease-out hover:bg-danger/10"
                                        >
                                            <i data-lucide="trash-2" class="h-5 w-5" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @foreach ($daftarVarian as $varian)
        @php
            $bukaUbah = (string) $varianEditAktif === (string) $varian->id;
            $nilai = fn (string $field) => $bukaUbah ? old($field, $varian->{$field}) : $varian->{$field};
            $galat = fn (string $field) => $bukaUbah ? $errors->first($field) : null;
            $akhiranId = 'ubah-'.$varian->id;
        @endphp

        <form
            method="POST"
            action="{{ route('varian.update', [$produk->id, $varian->id]) }}"
            id="ubah-varian-{{ $varian->id }}"
            data-form-ubah-varian="{{ $varian->id }}"
            data-terbuka="{{ $bukaUbah ? 'true' : 'false' }}"
            @if (! $bukaUbah) hidden @endif
            class="mt-6 rounded-input border border-border bg-blush-light p-4"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="_varian_id" value="{{ $varian->id }}">

            <h3 class="font-heading text-lg font-medium text-maroon">
                Ubah Varian {{ $varian->sku }}
            </h3>

            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <x-ui.input
                    label="Kode SKU"
                    name="sku"
                    id="sku-{{ $akhiranId }}"
                    :value="$nilai('sku')"
                    :error="$galat('sku')"
                    maxlength="255"
                    required
                />

                <x-ui.input
                    label="Ukuran"
                    name="ukuran"
                    id="ukuran-{{ $akhiranId }}"
                    :value="$nilai('ukuran')"
                    :error="$galat('ukuran')"
                    maxlength="255"
                    placeholder="Contoh: 30x40"
                />

                <x-ui.input
                    label="Warna"
                    name="warna"
                    id="warna-{{ $akhiranId }}"
                    :value="$nilai('warna')"
                    :error="$galat('warna')"
                    maxlength="255"
                    placeholder="Contoh: Hitam"
                />

                <x-ui.input
                    label="Ketebalan"
                    name="ketebalan"
                    id="ketebalan-{{ $akhiranId }}"
                    :value="$nilai('ketebalan')"
                    :error="$galat('ketebalan')"
                    maxlength="255"
                    placeholder="Contoh: 2 mm"
                />

                <x-ui.input
                    label="Harga (Rp)"
                    name="harga"
                    id="harga-{{ $akhiranId }}"
                    type="number"
                    min="0"
                    step="1"
                    inputmode="numeric"
                    :value="$nilai('harga')"
                    :error="$galat('harga')"
                    required
                />

                <x-ui.input
                    label="Berat (gram)"
                    name="berat"
                    id="berat-{{ $akhiranId }}"
                    type="number"
                    min="1"
                    step="1"
                    inputmode="numeric"
                    :value="$nilai('berat')"
                    :error="$galat('berat')"
                    hint="Berat satuan untuk menghitung ongkir."
                    required
                />

                <x-ui.input
                    label="MOQ (pcs)"
                    name="moq"
                    id="moq-{{ $akhiranId }}"
                    type="number"
                    min="1"
                    step="1"
                    inputmode="numeric"
                    :value="$nilai('moq')"
                    :error="$galat('moq')"
                    hint="Minimal pemesanan per varian."
                />
            </div>

            <div class="mt-4 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    data-tutup-ubah-varian="{{ $varian->id }}"
                    class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
                >
                    Batal
                </button>

                <x-ui.button type="submit" icon="save" class="sm:w-auto" loadingLabel="Memproses...">
                    Simpan Varian
                </x-ui.button>
            </div>
        </form>
    @endforeach

    <div class="mt-6 border-t border-border pt-6" data-form-tambah-varian>
        <h3 class="font-heading text-lg font-medium text-maroon">Tambah Varian</h3>
        <p class="mt-1 text-sm text-text-muted">
            Varian baru mulai dari stok 0 dan akan muncul di daftar Admin SCM untuk input stok awal.
        </p>

        <form
            method="POST"
            action="{{ route('varian.store', $produk->id) }}"
            data-form-varian="tambah"
            class="mt-4 grid gap-4 md:grid-cols-2"
        >
            @csrf

            <x-ui.input
                label="Kode SKU"
                name="sku"
                id="sku-tambah"
                :value="$adaErrorTambah ? old('sku') : null"
                :error="$adaErrorTambah ? $errors->first('sku') : null"
                maxlength="255"
                required
            />

            <x-ui.input
                label="Ukuran"
                name="ukuran"
                id="ukuran-tambah"
                :value="$adaErrorTambah ? old('ukuran') : null"
                :error="$adaErrorTambah ? $errors->first('ukuran') : null"
                maxlength="255"
                placeholder="Contoh: 30x40"
            />

            <x-ui.input
                label="Warna"
                name="warna"
                id="warna-tambah"
                :value="$adaErrorTambah ? old('warna') : null"
                :error="$adaErrorTambah ? $errors->first('warna') : null"
                maxlength="255"
                placeholder="Contoh: Hitam"
            />

            <x-ui.input
                label="Ketebalan"
                name="ketebalan"
                id="ketebalan-tambah"
                :value="$adaErrorTambah ? old('ketebalan') : null"
                :error="$adaErrorTambah ? $errors->first('ketebalan') : null"
                maxlength="255"
                placeholder="Contoh: 2 mm"
            />

            <x-ui.input
                label="Harga (Rp)"
                name="harga"
                id="harga-tambah"
                type="number"
                min="0"
                step="1"
                inputmode="numeric"
                :value="$adaErrorTambah ? old('harga') : null"
                :error="$adaErrorTambah ? $errors->first('harga') : null"
                required
            />

            <x-ui.input
                label="Berat (gram)"
                name="berat"
                id="berat-tambah"
                type="number"
                min="1"
                step="1"
                inputmode="numeric"
                :value="$adaErrorTambah ? old('berat') : null"
                :error="$adaErrorTambah ? $errors->first('berat') : null"
                hint="Berat satuan untuk menghitung ongkir."
                required
            />

            <x-ui.input
                label="MOQ (pcs)"
                name="moq"
                id="moq-tambah"
                type="number"
                min="1"
                step="1"
                inputmode="numeric"
                :value="$adaErrorTambah ? old('moq', 1) : 1"
                :error="$adaErrorTambah ? $errors->first('moq') : null"
                hint="Minimal pemesanan per varian."
            />

            <div class="flex items-end md:col-span-2">
                <x-ui.button type="submit" icon="plus" class="md:w-auto" loadingLabel="Memproses...">
                    Tambah Varian
                </x-ui.button>
            </div>
        </form>
    </div>

    <dialog
        data-dialog-hapus-varian
        aria-labelledby="judul-hapus-varian"
        aria-describedby="deskripsi-hapus-varian"
        class="m-auto w-[calc(100%-2rem)] max-w-[560px] rounded-card border border-border bg-white p-6 shadow-card backdrop:bg-maroon-deep/40"
    >
        <div class="flex items-start justify-between gap-3">
            <h3 id="judul-hapus-varian" class="font-heading text-2xl font-medium text-maroon">
                Hapus varian ini?
            </h3>
            <button
                type="button"
                data-tutup-dialog-hapus-varian
                aria-label="Tutup dialog"
                class="inline-flex h-11 min-h-[44px] w-11 min-w-[44px] items-center justify-center rounded-pill text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-text"
            >
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <p id="deskripsi-hapus-varian" class="mt-2 text-sm text-text-muted">
            Varian <span data-nama-varian-hapus class="font-semibold text-text"></span> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.
        </p>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button
                type="button"
                data-batal-hapus-varian
                class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill border border-maroon bg-white px-6 text-base font-medium text-maroon transition-colors duration-200 ease-out hover:bg-blush-light"
            >
                Batal
            </button>
            <button
                type="button"
                data-konfirmasi-hapus-varian
                class="inline-flex h-12 min-h-[44px] items-center justify-center rounded-pill bg-danger px-6 text-base font-medium text-white transition-colors duration-200 ease-out hover:bg-danger/90"
            >
                Ya, Hapus Varian
            </button>
        </div>
    </dialog>
</section>
