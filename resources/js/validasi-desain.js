import Konva from 'konva';

/*
 * S-ADM-E-03 (2/6): viewer render final desain di halaman detail validasi.
 * - Menggambar template + elemen dengan Konva, sama seperti preview User.
 * - Tombol zoom-in / zoom-out mengubah skala layer tanpa keluar dari kanvas.
 * - Bila render gagal, pakai preview_gambar tersimpan atau tampilkan pesan gagal.
 * - Skeleton viewer CMP-11 disembunyikan setelah render selesai.
 */
function pasangValidasiDesain() {
    const akar = document.querySelector('[data-halaman-detail-validasi]');
    const viewer = akar?.querySelector('[data-validasi-viewer]');

    if (!viewer) {
        return;
    }

    const skeleton = viewer.querySelector('[data-validasi-viewer-skeleton]');
    const konten = viewer.querySelector('[data-validasi-viewer-konten]');
    const skripData = viewer.querySelector('[data-validasi-data]');
    const wadah = viewer.querySelector('[data-validasi-kanvas]');
    const viewport = viewer.querySelector('[data-validasi-viewer-viewport]');
    const pembungkusStage = viewer.querySelector('[data-validasi-stage]');
    const tombolPerkecil = viewer.querySelector('[data-zoom-out]');
    const tombolPerbesar = viewer.querySelector('[data-zoom-in]');
    const labelZoom = viewer.querySelector('[data-zoom-level]');
    const panelGagal = viewer.querySelector('[data-validasi-viewer-gagal]');

    const ZOOM_MIN = 0.5;
    const ZOOM_STEP = 0.25;
    const ZOOM_MAX = 2.5;
    let zoom = 1;
    let sudahDirender = false;
    let aturTampilan = () => {};

    const tampilkanGagal = () => {
        if (skeleton) {
            skeleton.hidden = true;
        }

        if (konten) {
            konten.hidden = false;
        }

        if (wadah) {
            wadah.hidden = true;
        }

        if (pembungkusStage) {
            pembungkusStage.hidden = true;
        }

        const fallback = viewer.querySelector('[data-validasi-preview]');

        if (fallback && fallback.getAttribute('src')) {
            fallback.hidden = false;

            if (panelGagal) {
                panelGagal.hidden = true;
            }

            return;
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

    const kanvas = data.kanvas ?? {};
    const lebarKanvas = Math.max(1, Number(kanvas.lebar ?? 800));
    const tinggiKanvas = Math.max(1, Number(kanvas.tinggi ?? 600));
    const template = data.template ?? {};
    const elemen = Array.isArray(data.elemen)
        ? [...data.elemen].sort((a, b) => Number(a.z ?? 0) - Number(b.z ?? 0))
        : [];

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

    const petaPerataan = {
        kiri: 'left',
        tengah: 'center',
        kanan: 'right',
        justify: 'justify',
    };

    const stage = new Konva.Stage({
        container: wadah,
        width: 1,
        height: 1,
    });
    const layer = new Konva.Layer({ listening: false });
    stage.add(layer);

    let skalaDasar = 1;

    aturTampilan = () => {
        if (!sudahDirender) {
            return;
        }

        const lebarTersedia = Math.max(160, (viewport?.clientWidth ?? 800) - 32);
        skalaDasar = Math.min(lebarTersedia / lebarKanvas, 1);

        const skalaTotal = skalaDasar * zoom;
        const lebar = Math.max(1, Math.round(lebarKanvas * skalaTotal));
        const tinggi = Math.max(1, Math.round(tinggiKanvas * skalaTotal));

        wadah.hidden = false;
        wadah.style.aspectRatio = 'auto';
        wadah.style.width = `${lebar}px`;
        wadah.style.height = `${tinggi}px`;

        if (pembungkusStage) {
            pembungkusStage.hidden = false;
            pembungkusStage.style.width = `${lebar}px`;
            pembungkusStage.style.maxWidth = 'none';
        }

        stage.size({ width: lebar, height: tinggi });
        layer.scale({ x: skalaTotal, y: skalaTotal });
        layer.batchDraw();

        if (labelZoom) {
            labelZoom.textContent = `${Math.round(zoom * 100)}%`;
        }

        if (tombolPerkecil) {
            tombolPerkecil.disabled = zoom <= ZOOM_MIN + 0.001;
        }

        if (tombolPerbesar) {
            tombolPerbesar.disabled = zoom >= ZOOM_MAX - 0.001;
        }
    };

    const renderViewer = async () => {
        if (!template.file_url) {
            throw new Error('Template tidak tersedia');
        }

        const gambarTemplate = await muatGambar(template.file_url);
        layer.add(new Konva.Image({
            image: gambarTemplate,
            x: 0,
            y: 0,
            width: lebarKanvas,
            height: tinggiKanvas,
            listening: false,
        }));

        const gambarElemen = await Promise.all(
            elemen.map((item) => (item.tipe === 'gambar' ? muatGambar(item.url) : Promise.resolve(null))),
        );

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

        sudahDirender = true;

        if (skeleton) {
            skeleton.hidden = true;
        }

        if (panelGagal) {
            panelGagal.hidden = true;
        }

        if (konten) {
            konten.hidden = false;
        }

        aturTampilan();
    };

    tombolPerkecil?.addEventListener('click', () => {
        zoom = Math.max(ZOOM_MIN, zoom - ZOOM_STEP);
        aturTampilan();
    });

    tombolPerbesar?.addEventListener('click', () => {
        zoom = Math.min(ZOOM_MAX, zoom + ZOOM_STEP);
        aturTampilan();
    });

    if (typeof ResizeObserver !== 'undefined' && viewport) {
        new ResizeObserver(() => aturTampilan()).observe(viewport);
    } else {
        window.addEventListener('resize', () => aturTampilan());
    }

    renderViewer().catch(() => {
        tampilkanGagal();
    });
}

/*
 * S-ADM-E-03 (2/6): dialog Minta Revisi dan status memproses tombol keputusan.
 * - Dialog dibuka lewat tombol Minta Revisi, ditutup lewat Batal, x, Escape, atau backdrop.
 * - Bila validasi server gagal (`data-buka-otomatis`), dialog langsung terbuka
 *   dan fokus ke catatan revisi agar pesan galat terbaca.
 * - Form Setujui / Minta Revisi menonaktifkan tombol + label `Memproses...`.
 */
function tandaiMemproses(form) {
    const tombol = form.querySelector('button[type="submit"]');

    if (!tombol) {
        return;
    }

    tombol.disabled = true;
    tombol.setAttribute('aria-busy', 'true');

    const idle = tombol.querySelector('[data-button-idle]');
    const loading = tombol.querySelector('[data-button-loading]');

    if (idle && loading) {
        idle.hidden = true;
        loading.hidden = false;

        return;
    }

    const label = tombol.querySelector('[data-button-label]');

    if (label) {
        label.textContent = 'Memproses...';
    }
}

function pasangAksiValidasi() {
    const akar = document.querySelector('[data-halaman-detail-validasi]');

    if (!akar) {
        return;
    }

    const dialog = akar.querySelector('[data-dialog-revisi]');
    const catatan = dialog?.querySelector('[name="catatan_revisi"]');

    const bukaDialog = () => {
        if (!dialog) {
            return;
        }

        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) {
                dialog.showModal();
            }
        } else {
            dialog.setAttribute('open', '');
        }

        catatan?.focus();
    };

    const tutupDialog = () => {
        if (!dialog) {
            return;
        }

        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }

        akar.querySelector('[data-buka-dialog-revisi]')?.focus();
    };

    akar.querySelector('[data-buka-dialog-revisi]')?.addEventListener('click', bukaDialog);

    dialog?.querySelectorAll('[data-tutup-dialog-revisi]').forEach((tombol) => {
        tombol.addEventListener('click', tutupDialog);
    });

    dialog?.addEventListener('click', (event) => {
        if (event.target === dialog) {
            tutupDialog();
        }
    });

    dialog?.addEventListener('cancel', (event) => {
        event.preventDefault();
        tutupDialog();
    });

    if (dialog?.hasAttribute('data-buka-otomatis')) {
        bukaDialog();
    }

    akar.querySelectorAll('[data-form-setujui], [data-form-revisi]').forEach((form) => {
        form.addEventListener('submit', () => tandaiMemproses(form));
    });
}

pasangValidasiDesain();
pasangAksiValidasi();
