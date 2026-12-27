@php
    $galatFile = $galatAktif ? $errors->first('file') : null;
    $galatAktifCheck = $galatAktif ? $errors->first('is_aktif') : null;
@endphp

<div class="grid gap-4 md:grid-cols-2">
    <x-ui.input
        label="Nama Template"
        name="nama"
        :id="$idPrefix.'-nama'"
        :value="$nilai['nama']"
        :error="$galatAktif ? $errors->first('nama') : null"
        maxlength="255"
        required
    />

    <x-ui.select
        label="Produk Custom"
        name="product_id"
        :id="$idPrefix.'-product_id'"
        :options="$produkCustom->pluck('nama', 'id')->all()"
        :selected="$nilai['product_id']"
        :error="$galatAktif ? $errors->first('product_id') : null"
        placeholder="Pilih produk custom"
        hint="Template hanya dapat dikaitkan ke produk custom."
        required
    />
</div>

<div class="w-full">
    <label for="{{ $idPrefix }}-file" class="mb-1.5 block text-sm font-medium text-text">
        Gambar Template @if ($mode === 'tambah')<span class="text-danger" aria-hidden="true">*</span>@endif
    </label>

    <label
        for="{{ $idPrefix }}-file"
        class="flex min-h-[48px] cursor-pointer items-center gap-3 rounded-input border border-dashed border-border bg-blush-light px-4 py-3 text-base text-text transition-colors duration-200 ease-out hover:border-maroon"
    >
        <i data-lucide="upload" class="h-5 w-5 shrink-0 text-maroon" aria-hidden="true"></i>
        <span data-nama-template-file="{{ $idPrefix }}" class="min-w-0 flex-1 truncate text-sm text-text-muted">
            @if ($mode === 'ubah' && $template)
                Biarkan kosong bila tidak mengganti berkas ({{ basename($template->file) }})
            @else
                Pilih berkas PNG, JPG, atau SVG
            @endif
        </span>
    </label>

    <input
        id="{{ $idPrefix }}-file"
        name="file"
        type="file"
        accept=".png,.jpg,.jpeg,.svg,image/png,image/jpeg,image/svg+xml"
        @if ($mode === 'tambah') required aria-required="true" @endif
        @if ($galatFile) aria-invalid="true" aria-describedby="{{ $idPrefix }}-file-error" @endif
        class="sr-only"
    >

    <p class="mt-1.5 text-sm text-text-muted">
        Format PNG, JPG, atau SVG, maksimal 10 MB.
    </p>

    <p
        id="{{ $idPrefix }}-file-error"
        data-field-error="file"
        @if (! $galatFile) hidden @endif
        class="mt-1.5 flex items-start gap-1.5 text-sm text-danger"
    >
        <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
        <span data-field-error-message>{{ $galatFile }}</span>
    </p>
</div>

<div>
    <h3 class="font-heading text-lg font-medium text-maroon">Ukuran Kanvas</h3>
    <div class="mt-3 grid gap-4 sm:grid-cols-2">
        <x-ui.input
            label="Lebar Kanvas (px)"
            name="lebar_kanvas"
            type="number"
            min="1"
            step="1"
            inputmode="numeric"
            :id="$idPrefix.'-lebar_kanvas'"
            :value="$nilai['lebar_kanvas']"
            :error="$galatAktif ? $errors->first('lebar_kanvas') : null"
            required
        />

        <x-ui.input
            label="Tinggi Kanvas (px)"
            name="tinggi_kanvas"
            type="number"
            min="1"
            step="1"
            inputmode="numeric"
            :id="$idPrefix.'-tinggi_kanvas'"
            :value="$nilai['tinggi_kanvas']"
            :error="$galatAktif ? $errors->first('tinggi_kanvas') : null"
            required
        />
    </div>
</div>

<div>
    <h3 class="font-heading text-lg font-medium text-maroon">Batas Area Kustomisasi (opsional)</h3>
    <p class="mt-1 text-sm text-text-muted">
        Isi keempat angka agar elemen desain dibatasi di dalam area cetak. Kosongkan semuanya bila seluruh kanvas boleh dikustomisasi.
    </p>

    <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.input
            label="X"
            name="area_x"
            type="number"
            min="0"
            step="1"
            inputmode="numeric"
            :id="$idPrefix.'-area_x'"
            :value="$nilai['area_x']"
            :error="$galatAktif ? $errors->first('area_x') : null"
        />

        <x-ui.input
            label="Y"
            name="area_y"
            type="number"
            min="0"
            step="1"
            inputmode="numeric"
            :id="$idPrefix.'-area_y'"
            :value="$nilai['area_y']"
            :error="$galatAktif ? $errors->first('area_y') : null"
        />

        <x-ui.input
            label="Lebar Area"
            name="area_lebar"
            type="number"
            min="1"
            step="1"
            inputmode="numeric"
            :id="$idPrefix.'-area_lebar'"
            :value="$nilai['area_lebar']"
            :error="$galatAktif ? $errors->first('area_lebar') : null"
        />

        <x-ui.input
            label="Tinggi Area"
            name="area_tinggi"
            type="number"
            min="1"
            step="1"
            inputmode="numeric"
            :id="$idPrefix.'-area_tinggi'"
            :value="$nilai['area_tinggi']"
            :error="$galatAktif ? $errors->first('area_tinggi') : null"
        />
    </div>
</div>

<div>
    <label
        for="{{ $idPrefix }}-is_aktif"
        class="flex items-start gap-3 rounded-input border border-border p-4"
    >
        <input type="hidden" name="is_aktif" value="0">
        <input
            id="{{ $idPrefix }}-is_aktif"
            name="is_aktif"
            type="checkbox"
            value="1"
            @checked($nilai['is_aktif'])
            @if ($galatAktifCheck) aria-invalid="true" aria-describedby="{{ $idPrefix }}-is_aktif-error" @endif
            class="mt-0.5 h-5 w-5 rounded border-border text-maroon focus:ring-maroon"
        >
        <span>
            <span class="block text-sm font-semibold text-text">
                Template aktif
            </span>
            <span class="mt-1 block text-sm text-text-muted">
                Template nonaktif tidak muncul sebagai pilihan baru di editor desain.
            </span>
        </span>
    </label>

    <p
        id="{{ $idPrefix }}-is_aktif-error"
        data-field-error="is_aktif"
        @if (! $galatAktifCheck) hidden @endif
        class="mt-1.5 flex items-start gap-1.5 text-sm text-danger"
    >
        <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"></i>
        <span data-field-error-message>{{ $galatAktifCheck }}</span>
    </p>
</div>
