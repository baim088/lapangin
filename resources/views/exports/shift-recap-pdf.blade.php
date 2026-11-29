<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $meta['title'] ?? 'Rekap Shift Kasir' }}</title>
    <style>
        @page {
            margin: 18mm 16mm 18mm 16mm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5px;
            line-height: 1.45;
            color: #111827;
            margin: 0;
            padding: 0;
        }

        .doc-header {
            border-bottom: 1.5px solid #111827;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .brand {
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #0f2444;
        }

        .doc-title {
            font-size: 15px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 3px 0 2px 0;
            color: #111827;
        }

        .doc-subtitle {
            font-size: 9px;
            color: #4b5563;
            margin: 0;
        }

        .section-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #0f2444;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 3px;
            margin: 12px 0 6px 0;
        }

        .meta-line {
            margin: 1.5px 0;
            font-size: 9px;
        }

        .meta-label {
            display: inline-block;
            width: 115px;
            font-weight: bold;
            color: #374151;
        }

        .summary-box {
            border: 1px solid #d1d5db;
            padding: 8px 10px;
            margin-top: 6px;
            background-color: #f9fafb;
        }

        .summary-line {
            margin: 2px 0;
            font-size: 9px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table th {
            background-color: #0f2444;
            color: #ffffff;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.25px;
            padding: 5px 6px;
            border: 1px solid #0b1a30;
            text-align: left;
        }

        .data-table td {
            padding: 4.5px 6px;
            border: 1px solid #d1d5db;
            font-size: 8.2px;
            vertical-align: top;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }

        .data-table .right {
            text-align: right;
        }

        .data-table .center {
            text-align: center;
        }

        .code-mono {
            font-family: 'DejaVu Sans Mono', monospace;
            font-weight: bold;
            color: #0f2444;
            font-size: 8px;
        }

        .sub-text {
            font-size: 7.4px;
            color: #6b7280;
        }

        .empty-row {
            padding: 16px 0;
            font-style: italic;
            color: #6b7280;
            text-align: center;
        }

        .doc-footer {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 1px solid #d1d5db;
            font-size: 8px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="doc-header">
        <div class="brand">LapangIn — Platform Reservasi Venue Olahraga</div>
        <div class="doc-title">{{ $meta['title'] ?? 'Rekap Shift Kasir' }}</div>
        @if(!empty($meta['subtitle']))
            <p class="doc-subtitle">{{ $meta['subtitle'] }}</p>
        @endif
    </div>

    <div class="section-title">Informasi Dokumen</div>
    <div class="meta-line"><span class="meta-label">Cakupan Venue</span>: {{ $meta['scope'] ?? '-' }}</div>
    <div class="meta-line"><span class="meta-label">Periode / Filter</span>: {{ $meta['filter'] ?? 'Semua Data' }}</div>
    <div class="meta-line"><span class="meta-label">Dicetak Oleh</span>: {{ $meta['printed_by'] ?? '-' }}</div>
    <div class="meta-line"><span class="meta-label">Waktu Cetak</span>: {{ $meta['printed_at'] ?? now()->format('d M Y H:i') }} WIB</div>
    <div class="meta-line"><span class="meta-label">Jumlah Data</span>: {{ count($entries) }} transaksi kas</div>

    @if(!empty($summary))
        <div class="section-title">Ringkasan Shift</div>
        <div class="summary-box">
            @foreach($summary as $label => $value)
                <div class="summary-line">
                    <span class="meta-label">{{ $label }}</span>: {{ $value }}
                </div>
            @endforeach
        </div>
    @endif

    <div class="section-title">Rincian Transaksi Kas Shift</div>

    <table class="data-table">
        <thead>
            <tr>
                <th class="center" style="width: 4%;">No</th>
                <th style="width: 13%;">Waktu</th>
                <th style="width: 20%;">Kode &amp; Penyewa</th>
                <th style="width: 24%;">Lapangan &amp; Jadwal</th>
                <th style="width: 16%;">Jenis Transaksi</th>
                <th style="width: 14%;">Metode</th>
                <th class="right" style="width: 9%;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $item['time'] }}</td>
                    <td>
                        <div class="code-mono">{{ $item['booking_code'] }}</div>
                        <div>{{ $item['customer_name'] }}</div>
                        <div class="sub-text">{{ $item['customer_phone'] }}</div>
                    </td>
                    <td>
                        <div>{{ $item['court'] }}</div>
                        <div class="sub-text">{{ $item['schedule'] }}</div>
                    </td>
                    <td>{{ $item['type'] }}</td>
                    <td>{{ $item['method'] }}</td>
                    <td class="right">Rp {{ number_format($item['amount'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty-row">Belum ada transaksi kas yang diproses pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="doc-footer">
        Dokumen rekap shift ini hanya memuat transaksi kas yang ditangani oleh kasir terkait. Laporan dihasilkan otomatis oleh sistem LapangIn pada {{ $meta['printed_at'] ?? now()->format('d M Y H:i') }} WIB.
    </div>
</body>
</html>
