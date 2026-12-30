<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .periode { margin: 0 0 16px; color: #4b5563; }
        h2 { font-size: 12px; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 5px 6px; text-align: left; }
        th { background: #f3f4f6; }
        .nominal { text-align: right; }
        .total { font-weight: bold; background: #f9fafb; }
        .kosong { color: #6b7280; font-style: italic; }
    </style>
</head>
<body>
    <h1>Laporan Keuangan Toko Nichibag</h1>
    <p class="periode">
        Periode {{ \Illuminate\Support\Carbon::parse($rekap['periode']['dari'])->format('d/m/Y') }}
        s.d. {{ \Illuminate\Support\Carbon::parse($rekap['periode']['sampai'])->format('d/m/Y') }}
    </p>

    <h2>Pemasukan</h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nomor Pesanan</th>
                <th class="nominal">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap['pemasukan'] as $masuk)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($masuk['tanggal'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                    <td>{{ $masuk['nomor_pesanan'] }}</td>
                    <td class="nominal">Rp {{ number_format($masuk['nominal'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="kosong">Belum ada pemasukan pada periode ini.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="2">Total Pemasukan</td>
                <td class="nominal">Rp {{ number_format($rekap['total_pemasukan'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Pengeluaran</h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nomor PO</th>
                <th>Distributor</th>
                <th class="nominal">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap['pengeluaran'] as $keluar)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($keluar['tanggal'])->format('d/m/Y') }}</td>
                    <td>{{ $keluar['nomor_po'] }}</td>
                    <td>{{ $keluar['distributor'] }}</td>
                    <td class="nominal">Rp {{ number_format($keluar['nominal'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="kosong">Belum ada pengeluaran pada periode ini.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="3">Total Pengeluaran</td>
                <td class="nominal">Rp {{ number_format($rekap['total_pengeluaran'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Koreksi Refund</h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nomor Pesanan</th>
                <th class="nominal">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap['koreksi'] as $koreksi)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($koreksi['tanggal'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                    <td>{{ $koreksi['nomor_pesanan'] }}</td>
                    <td class="nominal">Rp {{ number_format($koreksi['nominal'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="kosong">Tidak ada refund pada periode ini.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="2">Total Koreksi</td>
                <td class="nominal">Rp {{ number_format($rekap['total_koreksi'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Laba Kotor</h2>
    <table>
        <tr class="total">
            <td>Pemasukan + Koreksi - Pengeluaran</td>
            <td class="nominal">Rp {{ number_format($rekap['laba_kotor'], 0, ',', '.') }}</td>
        </tr>
    </table>

    <h2>Nilai Persediaan</h2>
    <table>
        <tr class="total">
            <td>Estimasi nilai stok fisik gudang</td>
            <td class="nominal">Rp {{ number_format($nilaiPersediaan ?? 0, 0, ',', '.') }}</td>
        </tr>
    </table>

    <p class="periode">Dicetak {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.</p>
</body>
</html>
