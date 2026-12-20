@props(['judul' => null])

{{--
    Kerangka S-AUTH-01 (Login User, Register): split hero di kiri, kartu form di kanan.
    Breakpoint mengikuti RESPONSIVE-GUIDELINES.md bagian 1:
      mobile  < 768  : satu kolom, foto hero 200 px di atas, form di bawah
      tablet  768-1023: dua kolom 50/50
      desktop >= 1024: 12 kolom, konten maks 1280 px di tengah, hero 6 kolom, form 5 kolom

    Wordmark diletakkan di atas grid supaya tepi atas kolom form (link "Kembali ke
    Katalog" + kartu) sejajar dengan tepi atas foto hero, bukan melayang di tengah.
--}}
<div class="min-h-screen bg-ivory">
    <div class="mx-auto w-full max-w-[1280px] px-4 md:px-6 lg:px-8">

        <div class="pt-6 pb-4 md:pt-8 lg:pt-10">
            <span class="font-heading text-[30px] leading-none font-medium text-maroon">Nichibag.id</span>
        </div>

        <div class="grid grid-cols-1 gap-6 pb-10 md:grid-cols-2 lg:grid-cols-12">

            {{-- Panel hero --}}
            <section class="flex flex-col lg:col-span-6">
                <div class="relative mt-4 w-full max-w-[440px] md:mt-0 md:max-w-[300px] lg:max-w-[440px]">
                    <div class="absolute inset-0 translate-x-2 translate-y-2 rounded-t-[200px] rounded-b-[20px] border border-gold/40" aria-hidden="true"></div>
                    <img
                        src="{{ asset('images/auth/hero-hadiah.jpg') }}"
                        alt="Paper bag dan kotak hadiah Nichibag dengan pita satin dan bunga kering"
                        width="440"
                        height="550"
                        class="relative h-[200px] w-full rounded-t-[200px] rounded-b-[20px] object-cover md:h-[375px] lg:h-[550px]"
                    >
                </div>

                <div class="mt-8 hidden md:block lg:mt-10">
                    <p class="font-heading text-[40px] leading-[1.2] font-medium text-maroon lg:text-[56px] lg:leading-[64px]">
                        Kemasan yang bikin hadiahmu terasa istimewa
                    </p>

                    <ul class="mt-6 space-y-4 text-base leading-[26px] text-text">
                        <li class="flex items-start gap-3">
                            <i data-lucide="pencil" class="mt-0.5 h-5 w-5 shrink-0 text-maroon" aria-hidden="true"></i>
                            <span>Kustomisasi desain 2D langsung di browser</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <i data-lucide="truck" class="mt-0.5 h-5 w-5 shrink-0 text-maroon" aria-hidden="true"></i>
                            <span>Dikirim dari Surabaya ke seluruh Indonesia</span>
                        </li>
                    </ul>

                    <p class="mt-6 font-accent text-[26px] leading-tight text-maroon">Kemasan spesial untuk setiap hadiah</p>
                </div>
            </section>

            {{-- Kolom form: sejajar dengan tepi atas foto hero --}}
            <section class="lg:col-span-5 lg:col-start-8">
                <div class="w-full lg:max-w-[520px]">
                    {{ $slot }}
                </div>
            </section>
        </div>
    </div>
</div>
