import Konva from 'konva';
import { animate } from 'motion';
import { pasangIkon } from './icons';
import { kurangiGerakan } from './motion';
import { tampilkanToast } from './toast';

/*
 * Interaksi S-CDSN-01 (FR-CDSN-02 #2-#8, FR-CDSN-03, FR-CDSN-05 #4, CMP-22,
 * INTERACTION-GUIDELINES #7):
 * - panel tool kiri: Template / Lapisan buka-tutup tanpa reload (aria-expanded);
 * - kanvas Konva.js: template, garis area cetak berlabel, elemen draft,
 *   Transformer dengan handle resize + rotate;
 * - drag / resize / rotate di luar area cetak kembali ke posisi valid terakhir
 *   dengan toast CMP-08 `Elemen tidak boleh keluar dari area cetak`;
 * - panel properti kanan: posisi, ukuran, isi teks, ukuran huruf, warna, font
 *   tertutup TBD-06, rotasi, Bawa ke Depan / Kirim ke Belakang, Hapus Elemen;
 * - panel lapisan: tombol mata menyembunyikan / menampilkan elemen dan klik
 *   baris memilih elemen di kanvas;
 * - Tambah Teks menambah elemen teks baru di dalam area cetak;
 * - tombol Unggah Gambar membuka pemilih berkas JPG/PNG (unggahan menyusul).
 */
function warnaToken(nama, cadangan) {
    const nilai = getComputedStyle(document.documentElement).getPropertyValue(nama).trim();

    return nilai || cadangan;
}

function pasangEditorDesain() {
    const akar = document.querySelector('[data-editor-desain]');

    if (!akar) {
        return;
    }

    const tombolToggle = [...akar.querySelectorAll('[data-tool-toggle]')];
    const panelTemplate = akar.querySelector('[data-editor-panel-template]');
    const panelLapisan = akar.querySelector('[data-editor-layers]');
    const panelUmum = [...akar.querySelectorAll('[data-tool-panel]')];

    const cariPanel = (nama) => {
        if (nama === 'template') {
            return panelTemplate;
        }

        if (nama === 'lapisan') {
            return panelLapisan;
        }

        return panelUmum.find((panel) => panel.dataset.toolPanel === nama) ?? null;
    };

    const aturPanel = (nama, buka) => {
        const panel = cariPanel(nama);

        if (!panel) {
            return;
        }

        panel.hidden = !buka;

        tombolToggle
            .filter((tombol) => tombol.dataset.toolToggle === nama)
            .forEach((tombol) => {
                tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
            });
    };

    tombolToggle.forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const nama = tombol.dataset.toolToggle;
            const panel = cariPanel(nama);

            if (!panel) {
                return;
            }

            aturPanel(nama, panel.hidden);
        });
    });

    akar.querySelector('[data-tool-unggah-gambar]')?.addEventListener('click', () => {
        akar.querySelector('[data-input-unggah]')?.click();
    });

    // RESPONSIVE-GUIDELINES editor mobile: toolbar dan properti menjadi bottom
    // sheet yang dibuka dari bottom bar, ditutup lewat tombol, backdrop, atau Escape.
    const backdropSheet = akar.querySelector('[data-sheet-backdrop]');
    const tombolBukaSheet = [...akar.querySelectorAll('[data-buka-sheet]')];
    const kelasSheet = ['fixed', 'inset-x-0', 'bottom-0', 'z-40', 'max-h-[80vh]', 'overflow-y-auto', 'rounded-t-card', 'border-t', 'border-border'];
    let sheetTerbuka = null;
    let pemicuSheet = null;

    const tutupSheet = ({ kembalikanFokus = true } = {}) => {
        if (!sheetTerbuka) {
            return;
        }

        const panel = sheetTerbuka;
        panel.classList.add('hidden');
        panel.classList.remove('block', 'flex', ...kelasSheet);
        sheetTerbuka = null;

        if (backdropSheet) {
            backdropSheet.hidden = true;
        }

        tombolBukaSheet.forEach((tombol) => {
            tombol.setAttribute('aria-expanded', 'false');
        });

        if (kembalikanFokus && pemicuSheet) {
            pemicuSheet.focus();
        }

        pemicuSheet = null;
    };

    const bukaSheet = (nama, pemicu) => {
        if (window.matchMedia('(min-width: 1024px)').matches) {
            return;
        }

        if (sheetTerbuka) {
            tutupSheet({ kembalikanFokus: false });
        }

        const panel = akar.querySelector(nama === 'properti' ? '#panel-properti' : '#panel-alat');

        if (!panel) {
            return;
        }

        panel.classList.remove('hidden');
        panel.classList.add(nama === 'properti' ? 'block' : 'flex', ...kelasSheet);

        if (backdropSheet) {
            backdropSheet.hidden = false;
        }

        sheetTerbuka = panel;
        pemicuSheet = pemicu;
        pemicu?.setAttribute('aria-expanded', 'true');

        if (!kurangiGerakan()) {
            animate(panel, { opacity: [0, 1], y: [24, 0] }, { duration: 0.2, easing: 'ease-out' });
        }

        panel.querySelector('[data-tutup-sheet]')?.focus();
    };

    tombolBukaSheet.forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const nama = tombol.dataset.bukaSheet;
            const panel = akar.querySelector(nama === 'properti' ? '#panel-properti' : '#panel-alat');

            if (sheetTerbuka && sheetTerbuka === panel) {
                tutupSheet();

                return;
            }

            bukaSheet(nama, tombol);
        });
    });

    akar.querySelectorAll('[data-tutup-sheet]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            tutupSheet();
        });
    });

    backdropSheet?.addEventListener('click', () => {
        tutupSheet();
    });

    // INTERACTION-GUIDELINES #3/#6: bottom sheet ditutup dengan geser ke bawah.
    let sentuhAwalY = null;
    let sentuhAwalX = null;

    const mulaiGeserSheet = (peristiwa) => {
        if (!sheetTerbuka) {
            return;
        }

        const sentuh = peristiwa.touches?.[0];

        if (!sentuh) {
            return;
        }

        sentuhAwalY = sentuh.clientY;
        sentuhAwalX = sentuh.clientX;
    };

    const geserSheet = (peristiwa) => {
        if (!sheetTerbuka || sentuhAwalY === null) {
            return;
        }

        const sentuh = peristiwa.changedTouches?.[0];
        const deltaY = sentuh ? sentuh.clientY - sentuhAwalY : 0;
        const deltaX = sentuh ? Math.abs(sentuh.clientX - (sentuhAwalX ?? sentuh.clientX)) : 0;
        sentuhAwalY = null;
        sentuhAwalX = null;

        if (deltaY > 80 && deltaY > deltaX * 1.5) {
            tutupSheet();
        }
    };

    akar.querySelectorAll('#panel-alat, #panel-properti').forEach((panel) => {
        panel.addEventListener('touchstart', mulaiGeserSheet, { passive: true });
        panel.addEventListener('touchend', geserSheet, { passive: true });
        panel.addEventListener('touchcancel', () => {
            sentuhAwalY = null;
            sentuhAwalX = null;
        }, { passive: true });
    });

    document.addEventListener('keydown', (peristiwa) => {
        if (peristiwa.key === 'Escape' && sheetTerbuka) {
            peristiwa.preventDefault();
            tutupSheet();
        }
    });

    window.matchMedia('(min-width: 1024px)').addEventListener?.('change', (peristiwa) => {
        if (peristiwa.matches) {
            tutupSheet({ kembalikanFokus: false });
        }
    });

    const wadahStage = akar.querySelector('[data-konva-stage]');
    const skripData = akar.querySelector('[data-editor-data]');

    if (!wadahStage || !skripData) {
        return;
    }

    let dataEditor;

    try {
        dataEditor = JSON.parse(skripData.textContent);
    } catch {
        return;
    }

    const template = dataEditor.template ?? {};
    const lebarKanvas = Math.max(1, Number(template.lebar_kanvas ?? 800));
    const tinggiKanvas = Math.max(1, Number(template.tinggi_kanvas ?? 600));
    const area = {
        kiri: Number(template.area_x ?? 0),
        atas: Number(template.area_y ?? 0),
        lebar: Math.max(1, Number(template.area_lebar ?? lebarKanvas)),
        tinggi: Math.max(1, Number(template.area_tinggi ?? tinggiKanvas)),
    };
    const warnaGaris = warnaToken('--color-maroon', '#7b1c2e');
    const warnaPutih = warnaToken('--color-white', '#ffffff');

    const stage = new Konva.Stage({
        container: wadahStage,
        width: 1,
        height: 1,
    });
    const layerLatar = new Konva.Layer({ listening: false });
    const layerElemen = new Konva.Layer();
    stage.add(layerLatar);
    stage.add(layerElemen);

    // Template dan area cetak digambar di lapisan latar (tidak bisa dipilih).
    if (template.file_url) {
        const gambarTemplate = new window.Image();
        gambarTemplate.onload = () => {
            const nodeTemplate = new Konva.Image({
                image: gambarTemplate,
                x: 0,
                y: 0,
                width: lebarKanvas,
                height: tinggiKanvas,
                listening: false,
            });
            layerLatar.add(nodeTemplate);
            nodeTemplate.moveToBottom();
            layerLatar.batchDraw();
        };
        gambarTemplate.src = template.file_url;
    }

    const kotakArea = new Konva.Rect({
        x: area.kiri,
        y: area.atas,
        width: area.lebar,
        height: area.tinggi,
        fill: 'rgba(255, 255, 255, 0.18)',
        stroke: warnaGaris,
        strokeWidth: 2,
        dash: [8, 6],
        listening: false,
    });
    const labelArea = new Konva.Text({
        x: area.kiri + 6,
        y: area.atas + 6,
        text: 'Area Cetak Desain',
        fontSize: 12,
        fontFamily: 'Plus Jakarta Sans',
        fill: warnaGaris,
        listening: false,
    });
    layerLatar.add(kotakArea);
    layerLatar.add(labelArea);

    const transformer = new Konva.Transformer({
        rotateEnabled: true,
        borderStroke: warnaGaris,
        anchorStroke: warnaGaris,
        anchorFill: warnaPutih,
        anchorSize: 12,
        anchorCornerRadius: 6,
        ignoreStroke: true,
    });
    layerElemen.add(transformer);

    const daftarElemen = [];
    let entriTerpilih = null;
    let riwayatUndo = [];
    let siapRiwayat = false;
    const statusEditor = akar.querySelector('[data-editor-status]');
    const umumkanStatus = (pesan) => {
        if (statusEditor) {
            statusEditor.textContent = pesan;
        }
    };

    const petaPerataan = {
        kiri: 'left',
        tengah: 'center',
        kanan: 'right',
        justify: 'justify',
    };

    const normalisasi = (item, indeks) => ({
        tipe: item.tipe === 'gambar' ? 'gambar' : 'teks',
        isi: String(item.isi ?? 'Teks Anda'),
        font: String(item.font || 'Fraunces'),
        ukuran: Math.max(1, Number(item.ukuran ?? 24)),
        warna: String(item.warna || warnaGaris),
        perataan: petaPerataan[item.perataan] ? item.perataan : 'kiri',
        nama: String(item.nama ?? ''),
        berkas: String(item.berkas ?? ''),
        url: String(item.url ?? ''),
        x: Number(item.x ?? area.kiri),
        y: Number(item.y ?? area.atas),
        lebar: Math.max(1, Number(item.lebar ?? 120)),
        tinggi: Math.max(1, Number(item.tinggi ?? 40)),
        rotasi: Number(item.rotasi ?? 0),
        z: Number(item.z ?? indeks + 1),
    });

    const kotakElemen = (node) => {
        const lebar = node.width() * node.scaleX();
        const tinggi = node.height() * node.scaleY();

        return {
            kiri: node.x(),
            atas: node.y(),
            kanan: node.x() + lebar,
            bawah: node.y() + tinggi,
        };
    };

    const kotakDalamArea = (kotak) => kotak.kiri >= area.kiri - 0.5
        && kotak.atas >= area.atas - 0.5
        && kotak.kanan <= area.kiri + area.lebar + 0.5
        && kotak.bawah <= area.atas + area.tinggi + 0.5;

    const diDalamAreaCetak = (node) => {
        if (!kotakDalamArea(kotakElemen(node))) {
            return false;
        }

        // Rotasi bisa mendorong sudut elemen keluar area walau kotak lurusnya
        // masih di dalam; periksa kotak terputar relatif terhadap lapisan.
        const kotakPutar = node.getClientRect({
            relativeTo: layerElemen,
            skipShadow: true,
            skipStroke: true,
        });

        return kotakDalamArea({
            kiri: kotakPutar.x,
            atas: kotakPutar.y,
            kanan: kotakPutar.x + kotakPutar.width,
            bawah: kotakPutar.y + kotakPutar.height,
        });
    };

    const input = {
        x: akar.querySelector('[data-properti-x]'),
        y: akar.querySelector('[data-properti-y]'),
        lebar: akar.querySelector('[data-properti-lebar]'),
        tinggi: akar.querySelector('[data-properti-tinggi]'),
        rotasi: akar.querySelector('[data-properti-rotasi]'),
        warna: akar.querySelector('[data-properti-warna]'),
        font: akar.querySelector('[data-properti-font]'),
        isi: akar.querySelector('[data-properti-isi]'),
        ukuran: akar.querySelector('[data-properti-ukuran]'),
    };
    const tombolNaik = akar.querySelector('[data-properti-naik]');
    const tombolTurun = akar.querySelector('[data-properti-turun]');
    const tombolHapus = akar.querySelector('[data-properti-hapus]');
    const tombolPerataan = [...akar.querySelectorAll('[data-properti-perataan]')];
    const teksKosong = akar.querySelector('[data-properti-kosong]');
    const semuaKontrol = [
        ...Object.values(input),
        ...tombolPerataan,
        tombolNaik,
        tombolTurun,
        tombolHapus,
    ].filter(Boolean);

    const kunciProperti = () => {
        semuaKontrol.forEach((kontrol) => {
            kontrol.disabled = true;
        });

        if (teksKosong) {
            teksKosong.hidden = false;
        }
    };

    const sinkronProperti = (entri) => {
        if (!entri || entri !== entriTerpilih) {
            return;
        }

        const node = entri.node;
        const isiTeks = entri.data.tipe === 'teks';

        input.x.value = Math.round(node.x());
        input.y.value = Math.round(node.y());
        input.lebar.value = Math.round(node.width() * node.scaleX());
        input.tinggi.value = Math.round(node.height() * node.scaleY());
        input.rotasi.value = Math.round(node.rotation());
        input.isi.value = entri.data.isi;
        input.ukuran.value = Math.round(entri.data.ukuran);
        input.warna.value = entri.data.warna;
        input.font.value = entri.data.font;

        input.isi.disabled = !isiTeks;
        input.ukuran.disabled = !isiTeks;
        input.warna.disabled = !isiTeks;
        input.font.disabled = !isiTeks;

        tombolPerataan.forEach((tombol) => {
            tombol.disabled = !isiTeks;
            tombol.setAttribute(
                'aria-pressed',
                isiTeks && tombol.dataset.propertiPerataan === entri.data.perataan ? 'true' : 'false'
            );
        });
    };

    const aktifkanProperti = (entri) => {
        semuaKontrol.forEach((kontrol) => {
            kontrol.disabled = false;
        });

        if (teksKosong) {
            teksKosong.hidden = true;
        }

        sinkronProperti(entri);
    };

    const pilih = (entri) => {
        if (entri && !entri.terlihat) {
            return;
        }

        entriTerpilih = entri;

        if (entri) {
            transformer.nodes([entri.node]);
            aktifkanProperti(entri);
        } else {
            transformer.nodes([]);
            kunciProperti();
        }

        layerElemen.batchDraw();
    };

    const selesaikanPerubahan = (entri) => {
        const node = entri.node;

        if (!diDalamAreaCetak(node)) {
            const valid = entri.posisiValid;
            node.setAttrs({
                x: valid.x,
                y: valid.y,
                width: valid.width,
                height: valid.height,
                rotation: valid.rotation,
                scaleX: 1,
                scaleY: 1,
            });

            if (entri.data.tipe === 'teks') {
                node.fontSize(entri.data.ukuran);
            }

            transformer.forceUpdate();
            layerElemen.batchDraw();
            sinkronProperti(entri);
            tampilkanToast({
                variant: 'warning',
                message: 'Elemen tidak boleh keluar dari area cetak',
            });

            return;
        }

        const lebar = node.width() * node.scaleX();
        const tinggi = node.height() * node.scaleY();

        entri.data.x = node.x();
        entri.data.y = node.y();
        entri.data.lebar = lebar;
        entri.data.tinggi = tinggi;
        entri.data.rotasi = node.rotation();
        entri.posisiValid = {
            x: node.x(),
            y: node.y(),
            width: lebar,
            height: tinggi,
            rotation: node.rotation(),
        };

        sinkronProperti(entri);
        layerElemen.batchDraw();
    };

    const buatNode = (entri) => {
        const item = entri.data;
        const umum = {
            x: item.x,
            y: item.y,
            width: item.lebar,
            height: item.tinggi,
            rotation: item.rotasi,
            draggable: true,
            name: 'elemen-desain',
        };
        let node;

        if (item.tipe === 'gambar') {
            node = new Konva.Image({ ...umum, image: undefined });

            if (item.url) {
                const gambar = new window.Image();
                gambar.onload = () => {
                    node.image(gambar);
                    layerElemen.batchDraw();
                };
                gambar.onerror = () => {
                    tampilkanToast({
                        variant: 'error',
                        message: 'Gambar gagal dimuat',
                    });
                };
                gambar.src = item.url;
            }
        } else {
            node = new Konva.Text({
                ...umum,
                text: item.isi,
                fontFamily: item.font,
                fontSize: item.ukuran,
                fill: item.warna,
                align: petaPerataan[item.perataan] ?? 'left',
                verticalAlign: 'top',
            });
        }

        node.on('click tap', (e) => {
            e.cancelBubble = true;
            pilih(entri);
        });

        if (item.tipe === 'teks') {
            node.on('dblclick dbltap', (e) => {
                e.cancelBubble = true;
                mulaiEditTeks(entri);
            });
        }

        node.on('dragstart', () => {
            simpanRiwayat();
        });

        node.on('transformstart', () => {
            simpanRiwayat();
        });

        node.on('dragend', () => {
            selesaikanPerubahan(entri);
        });

        node.on('transformend', () => {
            const skalaX = node.scaleX();
            const skalaY = node.scaleY();

            node.width(Math.max(1, node.width() * skalaX));
            node.height(Math.max(1, node.height() * skalaY));
            node.scaleX(1);
            node.scaleY(1);

            if (entri.data.tipe === 'teks') {
                entri.data.ukuran = Math.max(1, Math.round(entri.data.ukuran * skalaY));
                node.fontSize(entri.data.ukuran);
            }

            selesaikanPerubahan(entri);
        });

        entri.node = node;
        layerElemen.add(node);
        transformer.moveToTop();

        return node;
    };

    const tambahElemen = (item) => {
        if (siapRiwayat) {
            simpanRiwayat();
        }

        const data = normalisasi(item, daftarElemen.length);
        const entri = {
            data,
            node: null,
            terlihat: true,
            posisiValid: {
                x: data.x,
                y: data.y,
                width: data.lebar,
                height: data.tinggi,
                rotation: data.rotasi,
            },
        };

        daftarElemen.push(entri);
        buatNode(entri);

        return entri;
    };

    (dataEditor.draft?.data_desain?.elemen ?? []).forEach((item) => {
        tambahElemen(item);
    });

    const susunUlangLapisan = () => {
        const urut = [...daftarElemen].sort((a, b) => a.data.z - b.data.z);
        urut.forEach((entri) => {
            entri.node.moveToTop();
        });
        transformer.moveToTop();
        layerElemen.batchDraw();
    };

    const namaLapisan = (entri) => {
        const namaKustom = String(entri.data.nama ?? '').trim();

        if (namaKustom !== '') {
            return namaKustom;
        }

        if (entri.data.tipe === 'gambar') {
            const bagian = entri.data.berkas.split('/').filter(Boolean);

            return bagian.length > 0 ? bagian[bagian.length - 1] : 'Gambar';
        }

        return entri.data.isi.trim() || 'Teks';
    };

    const ikatTombolMata = (itemLapisan) => {
        const tombol = itemLapisan.querySelector('[data-lapisan-mata]');

        if (!tombol) {
            return;
        }

        const entri = daftarElemen[Number(itemLapisan.dataset.lapisanIndeks)];

        if (!entri) {
            return;
        }

        itemLapisan.dataset.lapisanTerlihat = entri.terlihat ? '1' : '0';
        tombol.setAttribute('aria-pressed', entri.terlihat ? 'false' : 'true');
        tombol.setAttribute('aria-label', `${entri.terlihat ? 'Sembunyikan' : 'Tampilkan'} ${namaLapisan(entri)}`);

        itemLapisan.querySelector('[data-lapisan-ubah-nama]')?.addEventListener('click', (e) => {
            e.stopPropagation();
            mulaiUbahNamaLapisan(itemLapisan);
        });

        tombol.addEventListener('click', () => {
            const entriKini = daftarElemen[Number(itemLapisan.dataset.lapisanIndeks)];

            if (!entriKini) {
                return;
            }

            const terlihat = itemLapisan.dataset.lapisanTerlihat !== '0';
            const berikutnya = !terlihat;
            const nama = namaLapisan(entriKini);

            simpanRiwayat();
            entriKini.terlihat = berikutnya;
            entriKini.node.visible(berikutnya);
            itemLapisan.dataset.lapisanTerlihat = berikutnya ? '1' : '0';
            tombol.setAttribute('aria-pressed', berikutnya ? 'false' : 'true');
            tombol.setAttribute('aria-label', `${berikutnya ? 'Sembunyikan' : 'Tampilkan'} ${nama}`);
            tombol.innerHTML = `<i data-lucide="${berikutnya ? 'eye' : 'eye-off'}" class="h-4 w-4" aria-hidden="true"></i>`;
            pasangIkon(tombol);

            if (!berikutnya && entriTerpilih === entriKini) {
                pilih(null);
            }

            layerElemen.batchDraw();
            akar.dispatchEvent(new CustomEvent('editor:lapisan-berubah', {
                bubbles: true,
                detail: {
                    indeks: Number(itemLapisan.dataset.lapisanIndeks),
                    tipe: entriKini.data.tipe,
                    terlihat: berikutnya,
                },
            }));
        });

        itemLapisan.addEventListener('click', (e) => {
            if (e.target.closest('[data-lapisan-mata]')) {
                return;
            }

            const entriKini = daftarElemen[Number(itemLapisan.dataset.lapisanIndeks)];

            if (entriKini) {
                pilih(entriKini);
            }
        });
    };

    const renderLapisan = () => {
        if (!panelLapisan) {
            return;
        }

        let daftar = panelLapisan.querySelector('ul');
        const kosong = panelLapisan.querySelector('[data-lapisan-kosong]');

        if (daftarElemen.length === 0) {
            if (daftar) {
                daftar.remove();
            }

            if (kosong) {
                kosong.hidden = false;
            }

            return;
        }

        if (kosong) {
            kosong.hidden = true;
        }

        if (!daftar) {
            daftar = document.createElement('ul');
            daftar.className = 'mt-2 space-y-1';
            panelLapisan.appendChild(daftar);
        }

        daftar.innerHTML = '';

        const urut = daftarElemen
            .map((entri, indeks) => ({ entri, indeks }))
            .sort((a, b) => b.entri.data.z - a.entri.data.z);

        urut.forEach(({ entri, indeks }) => {
            const tipe = entri.data.tipe;
            const nama = namaLapisan(entri);
            const li = document.createElement('li');
            li.setAttribute('data-lapisan-item', '');
            li.setAttribute('data-lapisan-indeks', String(indeks));
            li.setAttribute('data-lapisan-tipe', tipe);
            li.setAttribute('data-lapisan-terlihat', entri.terlihat ? '1' : '0');
            li.className = 'flex items-center gap-2 rounded-input border border-border bg-white px-2 py-1';

            const pilih = document.createElement('button');
            pilih.type = 'button';
            pilih.setAttribute('data-lapisan-pilih', '');
            pilih.className = 'inline-flex min-h-[44px] min-w-0 flex-1 items-center gap-2 rounded-input px-1 text-left text-sm text-text transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon';

            const ikon = document.createElement('i');
            ikon.setAttribute('data-lucide', tipe === 'gambar' ? 'image' : 'type');
            ikon.className = 'h-4 w-4 shrink-0 text-maroon';
            ikon.setAttribute('aria-hidden', 'true');

            const span = document.createElement('span');
            span.setAttribute('data-lapisan-nama', '');
            span.className = 'min-w-0 flex-1 truncate';
            span.textContent = nama;

            pilih.append(ikon, span);

            const tombolUbahNama = document.createElement('button');
            tombolUbahNama.type = 'button';
            tombolUbahNama.setAttribute('data-lapisan-ubah-nama', '');
            tombolUbahNama.setAttribute('aria-label', `Ubah nama ${nama}`);
            tombolUbahNama.className = 'inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-input text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon';
            tombolUbahNama.innerHTML = '<i data-lucide="pencil" class="h-4 w-4" aria-hidden="true"></i>';

            const tombol = document.createElement('button');
            tombol.type = 'button';
            tombol.setAttribute('data-lapisan-mata', '');
            tombol.setAttribute('aria-label', `${entri.terlihat ? 'Sembunyikan' : 'Tampilkan'} ${nama}`);
            tombol.setAttribute('aria-pressed', entri.terlihat ? 'false' : 'true');
            tombol.className = 'inline-flex min-h-[44px] min-w-[44px] shrink-0 items-center justify-center rounded-input text-text-muted transition-colors duration-200 ease-out hover:bg-blush-light hover:text-maroon';
            tombol.innerHTML = `<i data-lucide="${entri.terlihat ? 'eye' : 'eye-off'}" class="h-4 w-4" aria-hidden="true"></i>`;

            li.append(pilih, tombolUbahNama, tombol);
            daftar.appendChild(li);
            pasangIkon(li);
            ikatTombolMata(li);
        });
    };

    // Keyboard editor (ACCESSIBILITY.md #2/#8, INTERACTION-GUIDELINES #9):
    // panah geser 1 px (Shift 10 px), Delete hapus, Ctrl+Z undo, Ctrl+S simpan.
    const ambilSnapshot = () => daftarElemen.map((entri) => ({
        data: { ...entri.data },
        terlihat: entri.terlihat,
    }));

    const simpanRiwayat = () => {
        riwayatUndo.push(ambilSnapshot());

        if (riwayatUndo.length > 50) {
            riwayatUndo.shift();
        }
    };

    const pulihkanSnapshot = (snapshot) => {
        pilih(null);
        daftarElemen.forEach((entri) => entri.node.destroy());
        daftarElemen.length = 0;

        snapshot.forEach((item) => {
            const data = normalisasi({ ...item.data }, daftarElemen.length);
            const entri = {
                data,
                node: null,
                terlihat: item.terlihat !== false,
                posisiValid: {
                    x: data.x,
                    y: data.y,
                    width: data.lebar,
                    height: data.tinggi,
                    rotation: data.rotasi,
                },
            };

            daftarElemen.push(entri);
            buatNode(entri);
            entri.node.visible(entri.terlihat);
        });

        susunUlangLapisan();
        layerElemen.batchDraw();
        renderLapisan();
    };

    const undo = () => {
        if (riwayatUndo.length === 0) {
            return;
        }

        pulihkanSnapshot(riwayatUndo.pop());
        umumkanStatus('Perubahan dibatalkan');
    };

    const hapusElemenTerpilih = () => {
        if (!entriTerpilih) {
            return;
        }

        simpanRiwayat();
        const indeks = daftarElemen.indexOf(entriTerpilih);
        entriTerpilih.node.destroy();
        daftarElemen.splice(indeks, 1);
        pilih(null);
        layerElemen.batchDraw();
        renderLapisan();
        umumkanStatus('Elemen dihapus');
    };

    const geserElemen = (dx, dy) => {
        if (!entriTerpilih) {
            return;
        }

        const node = entriTerpilih.node;
        const snapshot = ambilSnapshot();
        const xValid = entriTerpilih.posisiValid.x;
        const yValid = entriTerpilih.posisiValid.y;

        node.x(node.x() + dx);
        node.y(node.y() + dy);
        selesaikanPerubahan(entriTerpilih);

        if (entriTerpilih.posisiValid.x !== xValid || entriTerpilih.posisiValid.y !== yValid) {
            riwayatUndo.push(snapshot);

            if (riwayatUndo.length > 50) {
                riwayatUndo.shift();
            }
        }
    };

    const mulaiUbahNamaLapisan = (itemLapisan) => {
        const indeks = Number(itemLapisan.dataset.lapisanIndeks);
        const entri = daftarElemen[indeks];
        const tombolPilih = itemLapisan.querySelector('[data-lapisan-pilih]');
        const tombolUbah = itemLapisan.querySelector('[data-lapisan-ubah-nama]');

        if (!entri || !tombolPilih || itemLapisan.querySelector('[data-lapisan-input-nama]')) {
            return;
        }

        const nilaiAwal = namaLapisan(entri);
        const masukan = document.createElement('input');
        masukan.type = 'text';
        masukan.setAttribute('data-lapisan-input-nama', '');
        masukan.setAttribute('aria-label', 'Nama lapisan');
        masukan.maxLength = 100;
        masukan.value = nilaiAwal;
        masukan.className = 'min-h-[44px] min-w-0 flex-1 rounded-input border border-maroon bg-white px-2 text-sm text-text';
        tombolPilih.hidden = true;

        if (tombolUbah) {
            tombolUbah.hidden = true;
        }

        itemLapisan.insertBefore(masukan, tombolPilih);
        let selesai = false;

        const tutup = (simpan) => {
            if (selesai) {
                return;
            }

            selesai = true;
            const nilai = masukan.value.trim();
            masukan.remove();

            if (simpan && nilai !== nilaiAwal) {
                simpanRiwayat();
                entri.data.nama = nilai;
                renderLapisan();
                umumkanStatus('Nama lapisan diperbarui');
            } else {
                tombolPilih.hidden = false;

                if (tombolUbah) {
                    tombolUbah.hidden = false;
                }
            }
        };

        masukan.addEventListener('keydown', (peristiwa) => {
            peristiwa.stopPropagation();

            if (peristiwa.key === 'Enter') {
                peristiwa.preventDefault();
                tutup(true);
            } else if (peristiwa.key === 'Escape') {
                peristiwa.preventDefault();
                tutup(false);
            }
        });

        masukan.addEventListener('blur', () => {
            tutup(true);
        });

        masukan.focus();
        masukan.select();
    };

    // Edit teks langsung di kanvas: klik-ganda (atau double-tap) elemen teks
    // memunculkan textarea overlay di posisi elemen, tanpa lewat panel properti.
    let editTeks = null;
    const petaAlignCss = {
        kiri: 'left',
        tengah: 'center',
        kanan: 'right',
        justify: 'justify',
    };

    const selesaiEditTeks = ({ batal = false, kembalikanFokus = false } = {}) => {
        if (!editTeks) {
            return;
        }

        const { entri, areaTeks, snapshotAwal, nilaiAwal } = editTeks;
        editTeks = null;
        const nilaiAkhir = batal ? nilaiAwal : areaTeks.value;
        areaTeks.remove();
        entri.node.visible(true);
        transformer.visible(true);

        if (batal) {
            entri.data.isi = nilaiAwal;
            entri.node.text(nilaiAwal);
        } else if (nilaiAkhir !== nilaiAwal) {
            riwayatUndo.push(snapshotAwal);

            if (riwayatUndo.length > 50) {
                riwayatUndo.shift();
            }
        }

        input.isi.value = entri.data.isi;
        sinkronProperti(entri);
        renderLapisan();
        layerElemen.batchDraw();
        transformer.forceUpdate();
        umumkanStatus('Teks diperbarui');

        if (kembalikanFokus) {
            wadahStage.focus();
        }
    };

    const mulaiEditTeks = (entri) => {
        if (!entri || entri.data.tipe !== 'teks') {
            return;
        }

        if (editTeks) {
            selesaiEditTeks();
        }

        pilih(entri);

        const node = entri.node;
        const pembungkus = wadahStage.parentElement;

        if (!pembungkus) {
            return;
        }

        const skalaLayer = layerElemen.scaleX();
        const posisi = node.getAbsolutePosition();
        const lebar = Math.max(40, node.width() * node.scaleX() * skalaLayer);
        const tinggi = Math.max(24, node.height() * node.scaleY() * skalaLayer);
        const areaTeks = document.createElement('textarea');
        areaTeks.setAttribute('data-editor-teks-inline', '');
        areaTeks.setAttribute('aria-label', 'Edit teks elemen');
        areaTeks.value = entri.data.isi;
        areaTeks.className = 'absolute z-10 resize-none rounded-input border-2 border-maroon bg-white/95 p-0 outline-none';
        Object.assign(areaTeks.style, {
            left: `${posisi.x}px`,
            top: `${posisi.y}px`,
            width: `${lebar}px`,
            height: `${tinggi}px`,
            fontFamily: `"${node.fontFamily()}", serif`,
            fontSize: `${Math.max(12, node.fontSize() * skalaLayer)}px`,
            lineHeight: String(node.lineHeight()),
            color: node.fill(),
            textAlign: petaAlignCss[entri.data.perataan] ?? 'left',
            transform: `rotate(${node.rotation()}deg)`,
            transformOrigin: '0 0',
        });

        node.visible(false);
        transformer.visible(false);
        layerElemen.batchDraw();
        pembungkus.appendChild(areaTeks);

        const snapshotAwal = ambilSnapshot();
        const nilaiAwal = entri.data.isi;
        editTeks = { entri, areaTeks, snapshotAwal, nilaiAwal };

        areaTeks.addEventListener('input', () => {
            entri.data.isi = areaTeks.value;
            node.text(areaTeks.value);
            input.isi.value = areaTeks.value;
            renderLapisan();
            layerElemen.batchDraw();
        });

        areaTeks.addEventListener('blur', () => {
            selesaiEditTeks();
        });

        areaTeks.addEventListener('keydown', (peristiwa) => {
            peristiwa.stopPropagation();

            if (peristiwa.key === 'Escape') {
                peristiwa.preventDefault();
                selesaiEditTeks({ batal: true, kembalikanFokus: true });
            } else if ((peristiwa.ctrlKey || peristiwa.metaKey) && peristiwa.key === 'Enter') {
                peristiwa.preventDefault();
                selesaiEditTeks({ kembalikanFokus: true });
            }
        });

        areaTeks.focus();
        areaTeks.select();
    };

    [...akar.querySelectorAll('[data-lapisan-item]')]
        .filter((itemLapisan) => itemLapisan.matches('[data-lapisan-indeks]'))
        .forEach((itemLapisan) => {
            ikatTombolMata(itemLapisan);
        });

    siapRiwayat = true;

    stage.on('click tap', (e) => {
        if (e.target === stage) {
            pilih(null);
        }
    });

    akar.querySelector('[data-tool-tambah-teks]')?.addEventListener('click', () => {
        const lebar = Math.min(160, area.lebar);
        const tinggi = Math.min(40, area.tinggi);
        const x = area.kiri + Math.max(0, (area.lebar - lebar) / 2);
        const y = area.atas + Math.max(0, (area.tinggi - tinggi) / 2);
        const zMaks = daftarElemen.reduce((maks, entri) => Math.max(maks, entri.data.z), 0);
        const entri = tambahElemen({
            tipe: 'teks',
            isi: 'Teks Anda',
            font: 'Fraunces',
            ukuran: 24,
            warna: warnaGaris,
            x,
            y,
            lebar,
            tinggi,
            rotasi: 0,
            z: zMaks + 1,
        });

        pilih(entri);
        renderLapisan();
        mulaiEditTeks(entri);
    });

    const bacaAngka = (elemen, cadangan) => {
        const nilai = Number(elemen?.value);

        return Number.isFinite(nilai) ? nilai : cadangan;
    };

    const terapkanPerubahan = (entri, ubah) => {
        if (!entri) {
            return;
        }

        simpanRiwayat();
        ubah(entri.node, entri);
        selesaikanPerubahan(entri);
    };

    input.x?.addEventListener('change', () => {
        terapkanPerubahan(entriTerpilih, (node) => {
            node.x(Math.max(0, bacaAngka(input.x, node.x())));
        });
    });

    input.y?.addEventListener('change', () => {
        terapkanPerubahan(entriTerpilih, (node) => {
            node.y(Math.max(0, bacaAngka(input.y, node.y())));
        });
    });

    input.lebar?.addEventListener('change', () => {
        terapkanPerubahan(entriTerpilih, (node) => {
            node.width(Math.max(1, bacaAngka(input.lebar, node.width())));
        });
    });

    input.tinggi?.addEventListener('change', () => {
        terapkanPerubahan(entriTerpilih, (node) => {
            node.height(Math.max(1, bacaAngka(input.tinggi, node.height())));
        });
    });

    input.rotasi?.addEventListener('change', () => {
        terapkanPerubahan(entriTerpilih, (node) => {
            node.rotation(bacaAngka(input.rotasi, node.rotation()));
        });
    });

    let snapshotIsi = null;
    input.isi?.addEventListener('focus', () => {
        snapshotIsi = ambilSnapshot();
    });

    input.isi?.addEventListener('input', () => {
        if (!entriTerpilih || entriTerpilih.data.tipe !== 'teks') {
            return;
        }

        entriTerpilih.data.isi = input.isi.value;
        entriTerpilih.node.text(input.isi.value);
        layerElemen.batchDraw();
        renderLapisan();
    });

    input.isi?.addEventListener('change', () => {
        if (snapshotIsi) {
            riwayatUndo.push(snapshotIsi);

            if (riwayatUndo.length > 50) {
                riwayatUndo.shift();
            }

            snapshotIsi = null;
        }
    });

    input.ukuran?.addEventListener('change', () => {
        if (!entriTerpilih || entriTerpilih.data.tipe !== 'teks') {
            return;
        }

        simpanRiwayat();
        const ukuran = Math.max(1, bacaAngka(input.ukuran, entriTerpilih.data.ukuran));
        entriTerpilih.data.ukuran = ukuran;
        entriTerpilih.node.fontSize(ukuran);
        selesaikanPerubahan(entriTerpilih);
    });

    let snapshotWarna = null;
    input.warna?.addEventListener('focus', () => {
        snapshotWarna = ambilSnapshot();
    });

    input.warna?.addEventListener('input', () => {
        if (!entriTerpilih || entriTerpilih.data.tipe !== 'teks') {
            return;
        }

        entriTerpilih.data.warna = input.warna.value;
        entriTerpilih.node.fill(input.warna.value);
        layerElemen.batchDraw();
    });

    input.warna?.addEventListener('change', () => {
        if (snapshotWarna) {
            riwayatUndo.push(snapshotWarna);

            if (riwayatUndo.length > 50) {
                riwayatUndo.shift();
            }

            snapshotWarna = null;
        }
    });

    input.font?.addEventListener('change', () => {
        if (!entriTerpilih || entriTerpilih.data.tipe !== 'teks') {
            return;
        }

        // TBD-06 belum diputuskan: daftar font tetap tertutup (Fraunces saja).
        simpanRiwayat();
        const font = input.font.value;
        entriTerpilih.data.font = font;
        entriTerpilih.node.fontFamily(font);
        layerElemen.batchDraw();
    });

    tombolPerataan.forEach((tombol) => {
        tombol.addEventListener('click', () => {
            if (!entriTerpilih || entriTerpilih.data.tipe !== 'teks') {
                return;
            }

            const nilai = tombol.dataset.propertiPerataan;

            if (!petaPerataan[nilai]) {
                return;
            }

            simpanRiwayat();
            entriTerpilih.data.perataan = nilai;
            entriTerpilih.node.align(petaPerataan[nilai]);
            sinkronProperti(entriTerpilih);
            layerElemen.batchDraw();
        });
    });

    tombolNaik?.addEventListener('click', () => {
        if (!entriTerpilih) {
            return;
        }

        simpanRiwayat();
        const zMaks = daftarElemen.reduce((maks, entri) => Math.max(maks, entri.data.z), 0);
        entriTerpilih.data.z = zMaks + 1;
        susunUlangLapisan();
        renderLapisan();
    });

    tombolTurun?.addEventListener('click', () => {
        if (!entriTerpilih) {
            return;
        }

        simpanRiwayat();
        const zMin = daftarElemen.reduce((min, entri) => Math.min(min, entri.data.z), entriTerpilih.data.z);
        entriTerpilih.data.z = zMin - 1;
        susunUlangLapisan();
        renderLapisan();
    });

    tombolHapus?.addEventListener('click', () => {
        hapusElemenTerpilih();
    });

    // FR-CDSN-03 #1-#4: unggah gambar JPG/PNG maks 5 MB dengan progress bar,
    // peringatan resolusi rendah dari server tetap diterima sebagai elemen baru.
    const inputUnggah = akar.querySelector('[data-input-unggah]');
    const progresUnggah = akar.querySelector('[data-progres-unggah]');
    const progresBar = akar.querySelector('[data-progres-unggah-bar]');
    const urlUnggah = akar.getAttribute('data-url-unggah') ?? '';

    const aturProgresUnggah = (persen) => {
        if (!progresUnggah) {
            return;
        }

        const nilai = Math.max(0, Math.min(100, Math.round(persen)));
        progresUnggah.hidden = false;
        progresUnggah.setAttribute('aria-valuenow', String(nilai));

        if (progresBar) {
            progresBar.style.width = `${nilai}%`;
        }
    };

    const resetUnggah = () => {
        if (progresUnggah) {
            progresUnggah.hidden = true;
            progresUnggah.setAttribute('aria-valuenow', '0');
        }

        if (progresBar) {
            progresBar.style.width = '0%';
        }

        if (inputUnggah) {
            inputUnggah.value = '';
        }
    };

    inputUnggah?.addEventListener('change', async () => {
        const berkas = inputUnggah.files?.[0];

        if (!berkas) {
            return;
        }

        if (!['image/jpeg', 'image/png'].includes(berkas.type)) {
            tampilkanToast({ variant: 'error', message: 'Format file tidak didukung, gunakan JPG/PNG' });
            resetUnggah();

            return;
        }

        if (berkas.size > 5 * 1024 * 1024) {
            tampilkanToast({ variant: 'error', message: 'Ukuran file melebihi batas maksimum' });
            resetUnggah();

            return;
        }

        const formData = new FormData();
        formData.append('file', berkas);
        aturProgresUnggah(0);

        try {
            const respons = await window.axios.post(urlUnggah, formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
                onUploadProgress: (peristiwa) => {
                    if (peristiwa.total) {
                        aturProgresUnggah((peristiwa.loaded / peristiwa.total) * 100);
                    }
                },
            });
            aturProgresUnggah(100);

            const hasil = respons.data?.data ?? {};
            const lebarAsli = Math.max(1, Number(hasil.lebar ?? 200));
            const tinggiAsli = Math.max(1, Number(hasil.tinggi ?? 200));
            const skala = Math.min(1, area.lebar / lebarAsli, area.tinggi / tinggiAsli);
            const lebar = Math.max(1, Math.min(area.lebar, Math.round(lebarAsli * skala)));
            const tinggi = Math.max(1, Math.min(area.tinggi, Math.round(tinggiAsli * skala)));
            const zMaks = daftarElemen.reduce((maks, entri) => Math.max(maks, entri.data.z), 0);
            const entri = tambahElemen({
                tipe: 'gambar',
                berkas: hasil.berkas,
                url: hasil.url,
                x: area.kiri + Math.round((area.lebar - lebar) / 2),
                y: area.atas + Math.round((area.tinggi - tinggi) / 2),
                lebar,
                tinggi,
                rotasi: 0,
                z: zMaks + 1,
            });

            pilih(entri);
            renderLapisan();
            umumkanStatus(hasil.peringatan ? hasil.peringatan : 'Gambar berhasil diunggah');

            if (hasil.peringatan) {
                tampilkanToast({
                    variant: 'warning',
                    message: hasil.peringatan || 'Resolusi gambar rendah, hasil cetak mungkin kurang tajam',
                });
            } else {
                tampilkanToast({
                    variant: 'success',
                    message: respons.data?.message ?? 'Gambar berhasil diunggah',
                });
            }
        } catch (galat) {
            const pesan = galat.response?.data?.errors?.file?.[0]
                ?? galat.response?.data?.message
                ?? 'Gambar gagal diunggah';
            tampilkanToast({ variant: 'error', message: pesan });
        } finally {
            resetUnggah();
        }
    });

    // FR-CDSN-02 #9/#10: Simpan sebagai Draft (POST draft baru / PUT draft lama).
    const tombolSimpan = akar.querySelector('[data-simpan-draft]');
    const tombolPreview = akar.querySelector('[data-preview-desain]');
    const urlSimpan = akar.dataset.urlSimpan ?? '';
    const urlLogin = akar.getAttribute('data-url-login') ?? '';
    const sudahLogin = akar.dataset.sudahLogin === '1';
    const modeAdmin = akar.getAttribute('data-mode') === 'admin';
    let sedangMenyimpan = false;

    const kumpulkanElemen = () => daftarElemen.map((entri, indeks) => {
        const item = entri.data;
        const dasar = {
            tipe: item.tipe,
            x: Math.max(0, Math.floor(item.x)),
            y: Math.max(0, Math.floor(item.y)),
            lebar: Math.max(1, Math.floor(item.lebar)),
            tinggi: Math.max(1, Math.floor(item.tinggi)),
            rotasi: Math.round(item.rotasi || 0),
            z: Number(item.z ?? indeks + 1),
        };

        if (item.tipe === 'teks') {
            return {
                ...dasar,
                nama: item.nama,
                isi: item.isi,
                font: item.font,
                ukuran: Math.max(1, Math.round(item.ukuran)),
                warna: item.warna,
                perataan: item.perataan,
            };
        }

        return { ...dasar, nama: item.nama, berkas: item.berkas };
    });

    const simpanDraft = async ({ tampilkanNotifikasi = true } = {}) => {
        if (sedangMenyimpan) {
            return false;
        }

        if (!sudahLogin) {
            window.location.href = `${urlLogin}?redirect=${encodeURIComponent(window.location.pathname + window.location.search)}`;

            return false;
        }

        const draftId = akar.getAttribute('data-draft-id') ?? '';
        const urlUbah = akar.getAttribute('data-url-ubah') ?? '';
        const muatan = {
            data_desain: { elemen: kumpulkanElemen() },
        };
        const varianId = akar.dataset.varianId ?? '';

        if (varianId) {
            muatan.variant_id = Number(varianId);
        }

        if (!draftId && template?.id) {
            muatan.template_id = Number(template.id);
        }

        sedangMenyimpan = true;
        tombolSimpan.disabled = true;
        tombolSimpan.setAttribute('aria-busy', 'true');

        try {
            const respons = draftId && urlUbah
                ? await window.axios.put(urlUbah, muatan)
                : await window.axios.post(urlSimpan, muatan);
            const data = respons.data?.data ?? {};

            // Mode Admin menyimpan ke endpoint pesanan; URL tidak boleh
            // ditimpa dengan pola URL draft User.
            if (data.id && !modeAdmin) {
                akar.setAttribute('data-draft-id', String(data.id));
                akar.setAttribute('data-url-ubah', `${urlSimpan}/${data.id}`);
                akar.setAttribute('data-url-preview', `${urlSimpan}/${data.id}/preview`);
            }

            if (tampilkanNotifikasi) {
                const pesanSukses = modeAdmin
                    ? 'Perubahan desain berhasil disimpan'
                    : 'Desainmu sudah disimpan sebagai draft.';

                umumkanStatus(pesanSukses);
                tampilkanToast({
                    variant: 'success',
                    message: pesanSukses,
                });
            }

            return true;
        } catch (galat) {
            const galatValidasi = galat.response?.data?.errors;
            const pesan = (galatValidasi ? Object.values(galatValidasi)[0]?.[0] : null)
                ?? galat.response?.data?.message
                ?? 'Desain gagal disimpan';
            tampilkanToast({ variant: 'error', message: pesan });

            return false;
        } finally {
            sedangMenyimpan = false;
            tombolSimpan.disabled = false;
            tombolSimpan.removeAttribute('aria-busy');
        }
    };

    tombolSimpan?.addEventListener('click', () => {
        simpanDraft();
    });

    // FR-CDSN-04 #1/#3, S-CDSN-02: Preview Desain menyimpan draft terbaru
    // dulu supaya halaman preview merender elemen yang sedang tampil.
    tombolPreview?.addEventListener('click', async () => {
        if (sedangMenyimpan) {
            return;
        }

        if (!sudahLogin) {
            window.location.href = `${urlLogin}?redirect=${encodeURIComponent(window.location.pathname + window.location.search)}`;

            return;
        }

        tombolPreview.disabled = true;
        tombolPreview.setAttribute('aria-busy', 'true');

        const tersimpan = await simpanDraft({ tampilkanNotifikasi: false });

        if (!tersimpan) {
            tombolPreview.disabled = false;
            tombolPreview.removeAttribute('aria-busy');

            return;
        }

        const urlPreview = akar.getAttribute('data-url-preview')
            ?? `${urlSimpan}/${akar.getAttribute('data-draft-id')}/preview`;
        const query = new URLSearchParams();
        const varianId = akar.dataset.varianId ?? '';
        const jumlah = akar.dataset.jumlah ?? '';

        if (varianId) {
            query.set('variant_id', varianId);
        }

        if (jumlah) {
            query.set('quantity', jumlah);
        }

        const teksQuery = query.toString();
        window.location.assign(teksQuery ? `${urlPreview}?${teksQuery}` : urlPreview);
    });

    document.addEventListener('keydown', (peristiwa) => {
        const target = peristiwa.target;
        const sedangMengetik = target instanceof HTMLElement
            && (target.matches('input, textarea, select') || target.isContentEditable);

        if ((peristiwa.ctrlKey || peristiwa.metaKey) && peristiwa.key.toLowerCase() === 's') {
            peristiwa.preventDefault();
            tombolSimpan?.click();

            return;
        }

        if (sedangMengetik) {
            return;
        }

        if ((peristiwa.ctrlKey || peristiwa.metaKey) && !peristiwa.shiftKey && peristiwa.key.toLowerCase() === 'z') {
            peristiwa.preventDefault();
            undo();

            return;
        }

        if (peristiwa.key === 'Delete' || peristiwa.key === 'Backspace') {
            if (entriTerpilih) {
                peristiwa.preventDefault();
                hapusElemenTerpilih();
            }

            return;
        }

        if (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(peristiwa.key)) {
            if (!entriTerpilih || (target !== wadahStage && !wadahStage.contains(target))) {
                return;
            }

            peristiwa.preventDefault();
            const langkah = peristiwa.shiftKey ? 10 : 1;
            const dx = peristiwa.key === 'ArrowLeft' ? -langkah : (peristiwa.key === 'ArrowRight' ? langkah : 0);
            const dy = peristiwa.key === 'ArrowUp' ? -langkah : (peristiwa.key === 'ArrowDown' ? langkah : 0);
            geserElemen(dx, dy);
        }
    });

    const aturUkuranStage = () => {
        const lebarTersedia = wadahStage.clientWidth;
        const tinggiTersedia = wadahStage.clientHeight;

        if (lebarTersedia <= 0) {
            return;
        }

        const lebar = Math.round(lebarTersedia);
        const tinggi = Math.round(tinggiTersedia > 0 ? tinggiTersedia : (lebar * tinggiKanvas) / lebarKanvas);
        const skala = lebar / lebarKanvas;

        stage.size({ width: lebar, height: tinggi });
        layerLatar.scale({ x: skala, y: skala });
        layerElemen.scale({ x: skala, y: skala });
        stage.batchDraw();
    };

    const fallback = akar.querySelector('[data-kanvas-fallback]');

    if (fallback) {
        fallback.hidden = true;
    }

    aturUkuranStage();

    if (typeof ResizeObserver !== 'undefined') {
        const pengamat = new ResizeObserver(() => aturUkuranStage());
        pengamat.observe(wadahStage);
    } else {
        window.addEventListener('resize', aturUkuranStage);
    }

    if (document.fonts?.ready) {
        document.fonts.ready.then(() => {
            layerLatar.batchDraw();
            layerElemen.batchDraw();
        });
    }
}

pasangEditorDesain();
