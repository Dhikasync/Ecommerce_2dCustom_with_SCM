{{-- CMP-20 Footer Storefront: Deep Maroon, 4 kolom desktop, 1 kolom mobile. --}}
<footer data-storefront-footer class="bg-maroon-deep text-white">
    <div class="mx-auto w-full max-w-[1280px] px-4 py-12 md:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-8 md:grid-cols-[280px_150px_170px_200px] md:justify-center md:gap-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)] lg:gap-8">
            <div>
                <span class="font-heading text-[28px] leading-none font-medium text-white">Nichibag.id</span>
                <p class="mt-4 max-w-xs text-sm leading-relaxed text-blush">
                    Kemasan hadiah yang bikin momenmu terasa istimewa. Pilih produk siap pakai atau buat desainmu sendiri.
                </p>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white">Belanja</h2>
                <ul class="mt-3 space-y-2 text-sm text-blush">
                    <li>
                        <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center transition-colors duration-200 ease-out hover:text-white">
                            Katalog
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('home', ['jenis' => 'custom']) }}" class="inline-flex min-h-[44px] items-center transition-colors duration-200 ease-out hover:text-white">
                            Kustom
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('keranjang.index') }}" class="inline-flex min-h-[44px] items-center transition-colors duration-200 ease-out hover:text-white">
                            Keranjang
                        </a>
                    </li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white">Bantuan</h2>
                <ul class="mt-3 space-y-2 text-sm text-blush">
                    <li>
                        <span aria-disabled="true" class="inline-flex min-h-[44px] cursor-not-allowed items-center text-blush/70">
                            Cara Belanja
                        </span>
                    </li>
                    <li>
                        <a href="{{ route('pesanan.index') }}" class="inline-flex min-h-[44px] items-center transition-colors duration-200 ease-out hover:text-white">
                            Lacak Pesanan
                        </a>
                    </li>
                    <li>
                        <span aria-disabled="true" class="inline-flex min-h-[44px] cursor-not-allowed items-center text-blush/70">
                            Hubungi Kami
                        </span>
                    </li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white">Kontak</h2>
                <ul class="mt-3 space-y-2 text-sm text-blush">
                    <li class="flex items-start gap-2">
                        <i data-lucide="map-pin" class="mt-1 h-4 w-4 shrink-0 text-gold" aria-hidden="true"></i>
                        <span>Jl. Gadel Sari Madya II No. 45, Gadel, Kec. Tandes, Surabaya, Jawa Timur 60216</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-10 flex flex-col gap-3 border-t border-white/15 pt-6 text-xs text-blush md:flex-row md:items-center md:justify-between">
            <p>&copy; {{ date('Y') }} Toko Nichibag. Semua hak dilindungi.</p>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <span>Pembayaran aman via Midtrans</span>
                <span aria-hidden="true">&middot;</span>
                <span>Pengiriman via kurir pilihan</span>
            </div>
        </div>
    </div>
</footer>
