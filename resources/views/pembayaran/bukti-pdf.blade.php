<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pembayaran</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .toko { margin: 0 0 16px; color: #4b5563; }
        h2 { font-size: 12px; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 5px 6px; text-align: left; }
        th { background: #f3f4f6; }
        .nominal { text-align: right; }
        .total { font-weight: bold; background: #f9fafb; }
        .keterangan { color: #6b7280; font-style: italic; margin-top: 16px; }
    </style>
</head>
<body>
    <h1>Bukti Pembayaran</h1>
    <p class="toko">Toko Nichibag</p>

    <table>
        <tr><th style="width: 35%">Nomor Pesanan</th><td>{{ $pesanan->nomor_pesanan }}</td></tr>
        <tr>
            <th>Tanggal Pembayaran</th>
            <td>{{ $pembayaran->dibayar_pada?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td>
        </tr>
        <tr><th>Metode Pembayaran</th><td>{{ $pembayaran->metode ?? '-' }}</td></tr>
        <tr><th>Status</th><td>Lunas</td></tr>
        <tr class="total">
            <th>Nominal Dibayar</th>
            <td class="nominal">Rp {{ number_format($pembayaran->jumlah, 0, ',', '.') }}</td>
        </tr>
    </table>

    <h2>Dikirim Kepada</h2>
    <table>
        <tr><th style="width: 35%">Nama Penerima</th><td>{{ $pesanan->nama_penerima }}</td></tr>
        <tr><th>Nomor Telepon</th><td>{{ $pesanan->no_hp }}</td></tr>
        <tr><th>Alamat</th><td>{{ $pesanan->alamat_pengiriman }}</td></tr>
    </table>

    <h2>Rincian Pesanan</h2>
    <table>
        <thead>
            <tr>
                <th>Produk</th>
                <th>Varian</th>
                <th>SKU</th>
                <th class="nominal">Qty</th>
                <th class="nominal">Harga</th>
                <th class="nominal">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($pesanan->orderItems as $item)
                <tr>
                    <td>{{ $item->nama_produk }}</td>
                    <td>{{ $item->nama_varian }}</td>
                    <td>{{ $item->sku }}</td>
                    <td class="nominal">{{ $item->quantity }}</td>
                    <td class="nominal">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                    <td class="nominal">Rp {{ number_format($item->harga_satuan * $item->quantity, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="keterangan">
        Bukti ini dibuat otomatis oleh sistem setelah pembayaran dinyatakan Lunas oleh payment gateway.
        Dicetak {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.
    </p>
</body>
</html>
