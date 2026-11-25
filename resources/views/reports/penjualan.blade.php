<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan - {{ $companyName }}</title>
    <style>
        @page { size: A4 landscape; margin: 11mm 10mm 13mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: #1e293b;
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            line-height: 1.4;
        }
        .page { width: 100%; }
        .heading {
            width: 100%;
            margin: 0 0 12px;
            border-collapse: collapse;
            border-bottom: 2px solid #3156cc;
        }
        .heading td { padding: 0 0 10px; vertical-align: middle; }
        .brand {
            color: #20345d;
            font-size: 19px;
            font-weight: bold;
            letter-spacing: .3px;
        }
        .report-title {
            margin-top: 2px;
            color: #3156cc;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .meta { color: #64748b; text-align: right; }
        .meta strong { color: #334155; }
        .summary {
            width: 100%;
            margin: 0 0 12px;
            border-collapse: separate;
            border-spacing: 5px 0;
            table-layout: fixed;
        }
        .summary td {
            width: 20%;
            padding: 8px 9px;
            border: 1px solid #dfe6f1;
            border-radius: 5px;
            background: #f7f9fd;
            vertical-align: top;
        }
        .summary-label {
            display: block;
            min-height: 20px;
            color: #64748b;
            font-size: 7px;
        }
        .summary-value {
            display: block;
            color: #20345d;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
        }
        .loyalty-summary {
            width: 100%;
            margin: -5px 0 12px;
            border-collapse: separate;
            border-spacing: 5px 0;
            table-layout: fixed;
        }
        .loyalty-summary td {
            width: 33.333%;
            padding: 6px 9px;
            border: 1px solid #dfe6f1;
            border-radius: 5px;
            background: #f7f9fd;
        }
        .report-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .report-table col.number { width: 4%; }
        .report-table col.date { width: 8%; }
        .report-table col.invoice { width: 12%; }
        .report-table col.customer { width: 16%; }
        .report-table col.products { width: 26%; }
        .report-table col.discount { width: 8%; }
        .report-table col.total { width: 10%; }
        .report-table col.payment { width: 7%; }
        .report-table col.status { width: 9%; }
        .report-table thead { display: table-header-group; }
        .report-table th {
            padding: 7px 6px;
            border: 1px solid #2949ad;
            background: #3156cc;
            color: #fff;
            font-size: 7px;
            font-weight: bold;
            text-align: left;
            vertical-align: middle;
        }
        .report-table td {
            padding: 7px 6px;
            border: 1px solid #e1e7f0;
            vertical-align: top;
            word-wrap: break-word;
        }
        .report-table tbody tr:nth-child(even) { background: #f8faff; }
        .report-table tbody tr { page-break-inside: avoid; }
        .number, .date, .invoice, .payment { white-space: nowrap; }
        .invoice { color: #3156cc; font-weight: bold; }
        .customer-name { color: #1e293b; font-weight: bold; }
        .cashier { margin-top: 3px; color: #64748b; font-size: 7px; }
        .product-line {
            padding: 0 0 4px;
            margin: 0 0 4px;
            border-bottom: 1px solid #e8edf5;
        }
        .product-line:last-child { padding-bottom: 0; margin-bottom: 0; border-bottom: 0; }
        .product-name { display: block; color: #263650; font-weight: bold; }
        .product-detail { display: block; margin-top: 1px; color: #64748b; font-size: 7px; }
        .right { text-align: right !important; white-space: nowrap; }
        .money { text-align: right; white-space: nowrap; }
        .discount { color: #b42318; }
        .payment-label {
            display: inline-block;
            padding: 3px 5px;
            border: 1px solid #d6e0f5;
            border-radius: 8px;
            background: #eef3ff;
            color: #2949ad;
            font-size: 7px;
            font-weight: bold;
        }
        .report-table tfoot th {
            padding: 8px 6px;
            border: 1px solid #dfe6f1;
            background: #eef2fa;
            color: #20345d;
            font-size: 7px;
        }
        .empty { padding: 22px !important; color: #64748b; text-align: center; }
        .footer {
            margin-top: 9px;
            color: #64748b;
            font-size: 7px;
            text-align: right;
        }
        @media screen {
            body { max-width: 1500px; margin: 24px auto; padding: 0 20px; }
            .print-button {
                margin-bottom: 14px;
                padding: 8px 14px;
                border: 0;
                border-radius: 5px;
                background: #3156cc;
                color: #fff;
                cursor: pointer;
                font-weight: bold;
            }
        }
        @media print { .print-button { display: none; } }
    </style>
</head>
<body>
    @if ($autoPrint)
        <button class="print-button" onclick="window.print()">Cetak Laporan</button>
    @endif

    <main class="page">
        <table class="heading">
            <tr>
                <td>
                    <div class="brand">{{ $companyName }}</div>
                    <div class="report-title">Laporan Penjualan</div>
                </td>
                <td class="meta">
                    <div><strong>Periode</strong>: {{ $periodLabel }}</div>
                    <div><strong>Dicetak</strong>: {{ $printedAt->format('d/m/Y H:i') }}</div>
                </td>
            </tr>
        </table>

        <table class="summary">
            <tr>
                <td>
                    <span class="summary-label">Total Pendapatan</span>
                    <span class="summary-value">Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</span>
                </td>
                <td>
                    <span class="summary-label">Total Transaksi</span>
                    <span class="summary-value">{{ number_format($summary['total_transactions'], 0, ',', '.') }}</span>
                </td>
                <td>
                    <span class="summary-label">Produk Terjual</span>
                    <span class="summary-value">{{ number_format($summary['total_products'], 0, ',', '.') }}</span>
                </td>
                <td>
                    <span class="summary-label">Total Diskon</span>
                    <span class="summary-value">Rp {{ number_format($summary['total_discount'], 0, ',', '.') }}</span>
                </td>
                <td>
                    <span class="summary-label">Pelanggan Bertransaksi</span>
                    <span class="summary-value">{{ number_format($summary['total_customers'], 0, ',', '.') }}</span>
                </td>
            </tr>
        </table>

        <table class="loyalty-summary">
            <tr>
                <td>
                    <span class="summary-label">Penjualan Member</span>
                    <span class="summary-value">Rp {{ number_format($summary['membership_sales'], 0, ',', '.') }}</span>
                </td>
                <td>
                    <span class="summary-label">Diskon Member</span>
                    <span class="summary-value">Rp {{ number_format($summary['membership_discounts'], 0, ',', '.') }}</span>
                </td>
                <td>
                    <span class="summary-label">Poin Diperoleh</span>
                    <span class="summary-value">{{ number_format($summary['points_earned'], 0, ',', '.') }}</span>
                </td>
            </tr>
        </table>

        <table class="report-table">
            <colgroup>
                <col class="number">
                <col class="date">
                <col class="invoice">
                <col class="customer">
                <col class="products">
                <col class="discount">
                <col class="total">
                <col class="payment">
                <col class="status">
            </colgroup>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Tanggal</th>
                    <th>No. Invoice</th>
                    <th>Pelanggan &amp; Kasir</th>
                    <th>Rincian Produk</th>
                    <th class="right">Diskon</th>
                    <th class="right">Total</th>
                    <th>Bayar</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $index => $transaction)
                    <tr>
                        <td class="number">{{ $index + 1 }}</td>
                        <td class="date">{{ \Carbon\Carbon::parse($transaction['tanggal'])->format('d/m/Y') }}</td>
                        <td class="invoice">{{ $transaction['invoice_number'] }}</td>
                        <td>
                            <div class="customer-name">{{ $transaction['nama_pelanggan'] }}</div>
                            <div class="cashier">Kasir: {{ $transaction['kasir'] }}</div>
                        </td>
                        <td>
                            @foreach ($transaction['products'] as $product)
                                <div class="product-line">
                                    <span class="product-name">{{ $product['nama_produk'] }}</span>
                                    <span class="product-detail">
                                        {{ number_format($product['jumlah'], 0, ',', '.') }} ×
                                        Rp {{ number_format($product['harga'], 0, ',', '.') }}
                                        = Rp {{ number_format($product['harga'] * $product['jumlah'], 0, ',', '.') }}
                                    </span>
                                </div>
                            @endforeach
                        </td>
                        <td class="money discount">Rp {{ number_format($transaction['diskon'], 0, ',', '.') }}</td>
                        <td class="money"><strong>Rp {{ number_format($transaction['total_belanja'], 0, ',', '.') }}</strong></td>
                        <td><span class="payment-label">{{ $transaction['payment_method_label'] }}</span></td>
                        <td>{{ [
                            'pending' => 'Menunggu bayar',
                            'pending_verification' => 'Menunggu verifikasi',
                            'paid' => 'Lunas',
                            'rejected' => 'Ditolak',
                            'cancelled' => 'Dibatalkan',
                        ][$transaction['payment_status']] ?? $transaction['payment_status'] }}</td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="9">Tidak ada transaksi pada periode ini.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4">Total seluruh hasil filter</th>
                    <th>{{ number_format($summary['total_products'], 0, ',', '.') }} produk terjual</th>
                    <th class="right">Rp {{ number_format($summary['total_discount'], 0, ',', '.') }}</th>
                    <th class="right">Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</th>
                    <th colspan="2"></th>
                </tr>
            </tfoot>
        </table>

        <div class="footer">Dokumen dibuat otomatis oleh {{ $companyName }}.</div>
    </main>

    @if ($autoPrint)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
