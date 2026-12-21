<?php

namespace App\Support;

use App\Models\Produk\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Satu sumber query etalase katalog untuk endpoint JSON (`KatalogController`)
 * dan halaman storefront (`HomeController`), supaya filter, pencarian, urutan,
 * dan pesan kosong tidak berbeda antara keduanya.
 */
final class KatalogEtalase
{
    public const PESAN_KOSONG = 'Belum ada produk tersedia';

    public const PESAN_TIDAK_DITEMUKAN = 'Produk tidak ditemukan';

    public const PESAN_FILTER_KOSONG = 'Tidak ada produk yang sesuai dengan filter ini';

    public const PER_HALAMAN_BAWAAN = 12;

    public const PER_HALAMAN_MAKSIMAL = 50;

    /** Harga kartu: varian termurah, atau harga dasar bila produk belum punya varian. */
    private const HARGA_SQL = 'coalesce((select min(v.harga) from variants v where v.product_id = products.id), products.harga_dasar)';

    /** Terlaris = total quantity terjual dari pesanan yang pembayarannya Lunas. */
    private const TERLARIS_SQL = "coalesce((select sum(oi.quantity) from order_items oi join payments p on p.order_id = oi.order_id and p.status = 'lunas' join variants v on v.id = oi.variant_id where v.product_id = products.id), 0)";

    public static function cari(Request $request): LengthAwarePaginator
    {
        $kataKunci = self::kataKunci($request);

        $query = Product::query()
            ->where('is_aktif', true)
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            // Alias `variants_min_*` dibaca `kartu()`; jangan dihapus tanpa mengubah sana.
            ->withMin('variants', 'harga')
            ->withMax('variants', 'harga')
            ->withMin('variants', 'moq')
            // Produk tanpa varian berarti tidak bisa dibeli, jadi `habis`.
            ->withExists(['variants as punya_stok' => fn ($varian) => $varian
                ->whereRaw('stok_fisik - stok_direservasi > 0')]);

        self::terapkanFilter($query, $request);

        if ($kataKunci !== '') {
            // `%` dan `_` adalah wildcard LIKE, jadi dicari sebagai teks biasa.
            $query->where('nama', 'ilike', '%'.addcslashes($kataKunci, '\\%_').'%');
        }

        self::urutkan($query, $request);

        return $query->paginate(self::perHalaman($request));
    }

    public static function kataKunci(Request $request): string
    {
        $kataKunci = $request->query('q');

        return is_string($kataKunci) ? trim($kataKunci) : '';
    }

    public static function adaFilter(Request $request): bool
    {
        return self::kategoriDipilih($request) !== []
            || $request->filled('jenis')
            || $request->filled('harga_min')
            || $request->filled('harga_max');
    }

    /**
     * Kategori yang dipilih; checkbox mengirim `kategori_id[]`, sedangkan
     * endpoint JSON lama mengirim `kategori_id` tunggal.
     *
     * @return array<int, int|string>
     */
    public static function kategoriDipilih(Request $request): array
    {
        $nilai = $request->query('kategori_id');

        if ($nilai === null || $nilai === '' || $nilai === []) {
            return [];
        }

        return is_array($nilai) ? array_values($nilai) : [$nilai];
    }

    /** Tiga pesan kosong dokumen: pencarian, filter, lalu katalog yang memang kosong. */
    public static function pesanKosong(Request $request): string
    {
        if (self::kataKunci($request) !== '') {
            return self::PESAN_TIDAK_DITEMUKAN;
        }

        return self::adaFilter($request) ? self::PESAN_FILTER_KOSONG : self::PESAN_KOSONG;
    }

    /**
     * @return array<string, mixed>
     */
    public static function kartu(Product $produk): array
    {
        return [
            'id' => $produk->id,
            'nama' => $produk->nama,
            'gambar_url' => GambarPublik::url($produk->gambar),
            'tipe' => $produk->tipe,
            'is_custom' => $produk->isCustom(),
            'harga_mulai' => $produk->variants_min_harga ?? $produk->harga_dasar,
            'harga_bervariasi' => $produk->variants_min_harga !== null
                && $produk->variants_max_harga !== null
                && (int) $produk->variants_min_harga !== (int) $produk->variants_max_harga,
            'moq' => $produk->variants_min_moq,
            'status_stok' => $produk->punya_stok ? 'tersedia' : 'habis',
            'rating' => $produk->reviews_avg_rating === null
                ? null
                : (float) $produk->reviews_avg_rating,
            'jumlah_ulasan' => $produk->reviews_count,
        ];
    }

    private static function perHalaman(Request $request): int
    {
        $nilai = filter_var($request->query('per_page'), FILTER_VALIDATE_INT);

        if ($nilai === false || $nilai < 1) {
            return self::PER_HALAMAN_BAWAAN;
        }

        return min($nilai, self::PER_HALAMAN_MAKSIMAL);
    }

    /** FR-KTLG-03 #1/#2/#3; filter harga melengkapi sidebar S-KTLG-01. */
    private static function terapkanFilter(Builder $query, Request $request): void
    {
        $kategori = self::kategoriDipilih($request);

        if ($kategori !== []) {
            $ids = [];

            foreach ($kategori as $nilai) {
                $id = filter_var($nilai, FILTER_VALIDATE_INT);

                if ($id === false) {
                    self::tidakAdaHasil($query);

                    return;
                }

                $ids[] = $id;
            }

            $query->whereIn('category_id', array_values(array_unique($ids)));
        }

        if ($request->filled('jenis')) {
            $jenis = $request->query('jenis');

            if (in_array($jenis, ['jadi', 'custom'], true)) {
                $query->where('tipe', $jenis);
            } else {
                self::tidakAdaHasil($query);

                return;
            }
        }

        foreach (['harga_min' => '>=', 'harga_max' => '<='] as $parameter => $operator) {
            if (! $request->filled($parameter)) {
                continue;
            }

            $nilai = filter_var($request->query($parameter), FILTER_VALIDATE_INT);

            if ($nilai === false || $nilai < 0) {
                self::tidakAdaHasil($query);

                return;
            }

            $query->whereRaw(self::HARGA_SQL.' '.$operator.' ?', [$nilai]);
        }
    }

    /** Nilai filter tidak sah dianggap filter yang tidak cocok (keputusan README). */
    private static function tidakAdaHasil(Builder $query): void
    {
        $query->whereRaw('0 = 1');
    }

    /**
     * Skenario #6: terendah ke tertinggi. Pilihan SCREEN-SPEC S-KTLG-01:
     * Termahal, Terbaru, Terlaris; parameter lain kembali ke urutan nama.
     */
    private static function urutkan(Builder $query, Request $request): void
    {
        switch ($request->query('urut')) {
            case 'harga_asc':
                $query->orderByRaw(self::HARGA_SQL.' asc')->orderBy('nama');
                break;
            case 'harga_desc':
                $query->orderByRaw(self::HARGA_SQL.' desc')->orderBy('nama');
                break;
            case 'terbaru':
                $query->orderByDesc('created_at')->orderByDesc('id');
                break;
            case 'terlaris':
                $query->orderByRaw(self::TERLARIS_SQL.' desc')->orderBy('nama');
                break;
            default:
                $query->orderBy('nama');
        }
    }
}
