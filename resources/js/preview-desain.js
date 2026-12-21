import Konva from 'konva';
import { pasangIkon } from './icons';
import { tampilkanToast } from './toast';

/*
 * S-CDSN-02 (FR-CDSN-04 #1-#4, UC-19):
 * - merender template + elemen final dengan Konva sedekat mungkin dengan
 *   hasil cetak, tanpa garis area cetak dan tanpa handle editor;
 * - menyimpan PNG hasil render ke `POST /desain/{id}/preview` supaya
 *   Tambahkan ke Keranjang memakai preview resmi (FR-CART-01 #2);
 * - gagal memuat gambar menampilkan pesan error yang jelas dan mengarahkan
 *   User kembali ke editor;
 * - Tambahkan ke Keranjang mengirim POST /keranjang/item lalu toast CMP-08
 *   `Ditambahkan ke Keranjang` dengan tautan `Lihat Keranjang`.
 */
function pasangPreviewDesain() {
    const akar = document.querySelector('[data-preview-desain]');

    if (!akar) {
        return;
    }

    const skripData = akar.querySelector('[data-preview-data]');
    const wadah = akar.querySelector('[data-preview-kanvas]');
    const skeleton = akar.querySelector('[data-preview-skeleton]');
    const konten = akar.querySelector('[data-preview-konten]');
    const panelGagal = akar.querySelector('[data-preview-gagal]');
    const tombolKeranjang = akar.querySelector('[data-tambah-keranjang]');
    const labelKeranjang = akar.querySelector('[data-tambah-keranjang-label]');

    const tampilkanGagal = () => {
        if (skeleton) {
            skeleton.hidden = true;
        }

        if (konten) {
            konten.hidden = true;
        }

        if (panelGagal) {
            panelGagal.hidden = false;
        }
    };

    if (!skripData || !wadah) {
        tampilkanGagal();

        return;
    }

    let data;

    try {
        data = JSON.parse(skripData.textContent);
    } catch {
        tampilkanGagal();

        return;
    }

    const petaPerataan = {
        kiri: 'left',
        tengah: 'center',
        kanan: 'right',
        justify: 'justify',
    };

    const kanvasLebar = Math.max(1, Number(data.kanvas?.lebar ?? data.template?.lebar_kanvas ?? 800));
    const kanvasTinggi = Math.max(1, Number(data.kanvas?.tinggi ?? data.template?.tinggi_kanvas ?? 600));
    const urlSimpanPreview = akar.getAttribute('data-url-simpan-preview') ?? '';
    const urlKeranjang = akar.getAttribute('data-url-keranjang') ?? '';
    const urlKeranjangIndex = akar.getAttribute('data-url-keranjang-index') ?? '';
    const designId = akar.getAttribute('data-design-id') ?? '';
    const varianId = akar.getAttribute('data-variant-id') ?? '';
    const jumlah = akar.getAttribute('data-jumlah') ?? '';
    const sudahLogin = akar.getAttribute('data-sudah-login') === '1';

    let previewTersimpan = false;
    let sedangMenambah = false;

    if (tombolKeranjang && varianId) {
        tombolKeranjang.disabled = true;
    }

    const stage = new Konva.Stage({
        container: wadah,
        width: kanvasLebar,
        height: kanvasTinggi,
    });
    const layer = new Konva.Layer({ listening: false });
    stage.add(layer);

    const aturUkuran = () => {
        const lebarTersedia = wadah.clientWidth;

        if (lebarTersedia <= 0) {
            return;
        }

        const skala = lebarTersedia / kanvasLebar;
        stage.size({
            width: kanvasLebar * skala,
            height: kanvasTinggi * skala,
        });
        layer.scale({ x: skala, y: skala });
        layer.batchDraw();
    };

    const muatGambar = (url) => new Promise((resolve, reject) => {
        if (!url) {
            reject(new Error('Gambar tidak tersedia'));

            return;
        }

        const gambar = new window.Image();
        gambar.onload = () => resolve(gambar);
        gambar.onerror = () => reject(new Error('Gambar gagal dimuat'));
        gambar.src = url;
    });

    const eksporPng = () => {
        const skalaLama = layer.scaleX();
        layer.scale({ x: 1, y: 1 });
        stage.size({ width: kanvasLebar, height: kanvasTinggi });
        layer.batchDraw();
        const dataUrl = stage.toDataURL({ pixelRatio: 1, mimeType: 'image/png' });
        layer.scale({ x: skalaLama, y: skalaLama });
        aturUkuran();

        return dataUrl;
    };

    const simpanGambarPreview = async () => {
        if (!urlSimpanPreview || !sudahLogin) {
            return;
        }

        try {
            const dataUrl = eksporPng();
            const blob = await (await fetch(dataUrl)).blob();
            const formData = new FormData();
            formData.append('file', blob, 'preview.png');

            await window.axios.post(urlSimpanPreview, formData, {
                headers: { Accept: 'application/json' },
            });

            previewTersimpan = true;

            if (tombolKeranjang && varianId) {
                tombolKeranjang.disabled = false;
            }
        } catch (galat) {
            const pesan = galat.response?.data?.errors?.file?.[0]
                ?? galat.response?.data?.message
                ?? 'Gagal menyimpan gambar preview';
            tampilkanToast({ variant: 'error', message: pesan });
        }
    };

    const renderPreview = async () => {
        const template = data.template ?? {};
        const gambarTemplate = await muatGambar(template.file_url);
        layer.add(new Konva.Image({
            image: gambarTemplate,
            x: 0,
            y: 0,
            width: kanvasLebar,
            height: kanvasTinggi,
            listening: false,
        }));

        const elemen = Array.isArray(data.elemen) ? data.elemen : [];
        const gambarElemen = await Promise.all(elemen.map((item) => (
            item.tipe === 'gambar' ? muatGambar(item.url) : Promise.resolve(null)
        )));

        elemen.forEach((item, indeks) => {
            const umum = {
                x: Number(item.x ?? 0),
                y: Number(item.y ?? 0),
                width: Math.max(1, Number(item.lebar ?? 1)),
                height: Math.max(1, Number(item.tinggi ?? 1)),
                rotation: Number(item.rotasi ?? 0),
                listening: false,
            };

            if (item.tipe === 'gambar') {
                const gambar = gambarElemen[indeks];

                if (gambar) {
                    layer.add(new Konva.Image({ ...umum, image: gambar }));
                }

                return;
            }

            layer.add(new Konva.Text({
                ...umum,
                text: String(item.isi ?? ''),
                fontFamily: String(item.font || 'Fraunces'),
                fontSize: Math.max(1, Number(item.ukuran ?? 24)),
                fill: String(item.warna || '#7b1c2e'),
                align: petaPerataan[item.perataan] ?? 'left',
                verticalAlign: 'top',
            }));
        });

        layer.batchDraw();

        if (skeleton) {
            skeleton.hidden = true;
        }

        if (panelGagal) {
            panelGagal.hidden = true;
        }

        if (konten) {
            konten.hidden = false;
        }

        pasangIkon(akar);
        aturUkuran();
        await simpanGambarPreview();
    };

    tombolKeranjang?.addEventListener('click', async () => {
        if (sedangMenambah || !varianId || !jumlah || !sudahLogin) {
            return;
        }

        sedangMenambah = true;
        tombolKeranjang.disabled = true;
        tombolKeranjang.setAttribute('aria-busy', 'true');

        if (labelKeranjang) {
            labelKeranjang.textContent = 'Menambahkan...';
        }

        try {
            await window.axios.post(urlKeranjang, {
                variant_id: Number(varianId),
                quantity: Number(jumlah),
                design_id: Number(designId),
            }, {
                headers: { Accept: 'application/json' },
            });

            tampilkanToast({
                variant: 'success',
                message: 'Ditambahkan ke Keranjang',
                actionLabel: 'Lihat Keranjang',
                actionHref: urlKeranjangIndex,
            });
        } catch (galat) {
            const galatValidasi = galat.response?.data?.errors;
            const pesan = (galatValidasi ? Object.values(galatValidasi)[0]?.[0] : null)
                ?? galat.response?.data?.message
                ?? 'Gagal menambahkan ke keranjang. Silakan coba lagi.';
            tampilkanToast({ variant: 'error', message: pesan });
        } finally {
            sedangMenambah = false;
            tombolKeranjang.disabled = !previewTersimpan;
            tombolKeranjang.removeAttribute('aria-busy');

            if (labelKeranjang) {
                labelKeranjang.textContent = 'Tambahkan ke Keranjang';
            }
        }
    });

    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(() => aturUkuran()).observe(wadah);
    }

    renderPreview().catch(() => {
        tampilkanGagal();
        tampilkanToast({
            variant: 'error',
            message: 'Preview gagal dimuat, periksa kembali elemen desain',
        });
    });
}

pasangPreviewDesain();
