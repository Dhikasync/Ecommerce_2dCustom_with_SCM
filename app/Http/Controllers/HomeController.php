<?php

namespace App\Http\Controllers;

use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Support\KatalogEtalase;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Beranda storefront (route `home`, `/`): S-KTLG-01 Katalog Produk,
 * FR-KTLG-01, FR-KTLG-03. Query dan aturan filter memakai KatalogEtalase
 * yang sama dengan endpoint JSON `/katalog`.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $produk = KatalogEtalase::cari($request)->withQueryString();
        $produk->setCollection(
            $produk->getCollection()->map(fn (Product $item) => KatalogEtalase::kartu($item))
        );

        $data = [
            'produk' => $produk,
            'pesanKosong' => $produk->total() === 0 ? KatalogEtalase::pesanKosong($request) : null,
        ];

        // Fetch filter/pencarian/paginasi dari JS hanya butuh potongan hasil,
        // bukan layout penuh; kartu tetap dirender Blade yang sama.
        if ($request->header('X-Katalog-Partial') === '1') {
            return view('storefront.katalog._hasil', $data);
        }

        $kategori = Category::query()->orderBy('nama')->get(['id', 'nama']);

        $jenis = $request->query('jenis');
        $urut = $request->query('urut');
        $hargaMin = $request->query('harga_min');
        $hargaMax = $request->query('harga_max');

        return view('storefront.katalog.index', $data + [
            'kategori' => $kategori,
            'filter' => [
                'q' => KatalogEtalase::kataKunci($request),
                'kategori_id' => array_map('strval', KatalogEtalase::kategoriDipilih($request)),
                'jenis' => is_string($jenis) ? $jenis : null,
                'urut' => is_string($urut) ? $urut : null,
                'harga_min' => is_string($hargaMin) ? $hargaMin : null,
                'harga_max' => is_string($hargaMax) ? $hargaMax : null,
            ],
        ]);
    }
}
