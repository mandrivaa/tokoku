<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $transaction->invoice_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; color: #172033; background: #f1f5f9; font: 14px/1.45 Arial, sans-serif; }
        .receipt { width: min(100%, 390px); margin: 0 auto; padding: 24px; background: #fff; box-shadow: 0 8px 28px #17203318; }
        .header { text-align: center; }
        .header h1 { margin: 0; font-size: 22px; letter-spacing: .08em; }
        .header p { margin: 3px 0; color: #64748b; }
        .divider { margin: 16px 0; border-top: 1px dashed #94a3b8; }
        .info, .line, .total { display: flex; justify-content: space-between; gap: 12px; }
        .info { margin: 5px 0; font-size: 12px; }
        .info span, .muted { color: #64748b; }
        .items { margin: 0; padding: 0; list-style: none; }
        .items li { padding: 9px 0; border-bottom: 1px solid #eef2f7; }
        .items li:last-child { border-bottom: 0; }
        .item-name { font-weight: 700; }
        .item-detail { display: flex; justify-content: space-between; margin-top: 3px; color: #475569; font-size: 12px; }
        .line { margin: 7px 0; }
        .total { margin-top: 12px; padding-top: 12px; border-top: 1px solid #cbd5e1; font-size: 17px; font-weight: 800; }
        .membership { margin-top: 14px; padding: 10px; border-radius: 8px; background: #f5f7ff; font-size: 12px; }
        .footer { margin-top: 20px; text-align: center; }
        .footer p { margin: 4px 0; }
        .print-button { display: block; margin: 0 auto 16px; padding: 9px 16px; border: 0; border-radius: 7px; color: #fff; background: #3156cc; font-weight: 700; cursor: pointer; }
        @media print {
            body { padding: 0; background: #fff; }
            .receipt { width: 80mm; margin: 0; padding: 6mm; box-shadow: none; }
            .print-button { display: none; }
        }
    </style>
</head>
<body>
    <button class="print-button" type="button" onclick="window.print()">Cetak nota</button>
    <main class="receipt">
        <header class="header">
            <h1>TOKOKU</h1>
            <p>TOKO MANDRIVA</p>
        </header>

        <div class="divider"></div>
        <div class="info"><span>No. Invoice</span><strong>{{ $transaction->invoice_number ?: 'INV-' . $transaction->id_transaksi }}</strong></div>
        <div class="info"><span>Tanggal</span><strong>{{ $transaction->tanggal?->format('d/m/Y') }}</strong></div>
        <div class="info"><span>Pelanggan</span><strong>{{ $transaction->customer?->nama_pelanggan ?: 'Umum' }}</strong></div>
        <div class="info"><span>Status</span><strong>LUNAS · QRIS</strong></div>

        <div class="divider"></div>
        <ul class="items">
            @foreach ($transaction->details as $detail)
                <li>
                    <div class="item-name">{{ $detail->nama_produk ?: 'Produk' }}</div>
                    <div class="item-detail">
                        <span>{{ number_format($detail->jumlah, 0, ',', '.') }} × Rp {{ number_format($detail->harga, 0, ',', '.') }}</span>
                        <strong>Rp {{ number_format($detail->jumlah * $detail->harga, 0, ',', '.') }}</strong>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="divider"></div>
        @php
            $subtotal = $transaction->details->sum(fn ($detail) => $detail->jumlah * $detail->harga);
        @endphp
        <div class="line"><span>Subtotal</span><strong>Rp {{ number_format($subtotal, 0, ',', '.') }}</strong></div>
        <div class="line"><span>Diskon</span><strong>-Rp {{ number_format($transaction->diskon ?? 0, 0, ',', '.') }}</strong></div>
        <div class="total"><span>Total dibayar</span><span>Rp {{ number_format($transaction->total_belanja, 0, ',', '.') }}</span></div>

        @if ($transaction->customer?->membership)
            <div class="membership">
                <div>Member: <strong>{{ $transaction->customer->membership->member_number }}</strong></div>
                @if ($transaction->points_earned > 0)
                    <div>Poin diperoleh: <strong>+{{ $transaction->points_earned }}</strong></div>
                @endif
                @if ($transaction->membershipPointEntries->first())
                    <div>Saldo poin: <strong>{{ $transaction->membershipPointEntries->first()->balance_after }}</strong></div>
                @endif
            </div>
        @endif

        <footer class="footer">
            <strong>Terima kasih telah berbelanja!</strong>
            <p class="muted">Diverifikasi {{ $transaction->confirmed_at?->format('d/m/Y H:i') }}</p>
            <small class="muted">Dicetak {{ $printedAt->format('d/m/Y H:i') }}</small>
        </footer>
    </main>
</body>
</html>
