{{-- resources/views/admin/reports/exports/orders.blade.php --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pesanan - {{ $dateRange['start']->format('d/m/Y') }} s/d {{ $dateRange['end']->format('d/m/Y') }}</title>
    <style>
        @page {
            margin: 10mm 8mm;
            size: A4 landscape;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9px;
            margin: 0;
            padding: 0;
            color: #333;
            line-height: 1.2;
        }

        .header {
            text-align: center;
            margin-bottom: 15px;
            border-bottom: 2px solid #333;
            padding-bottom: 8px;
        }

        .header h1 {
            margin: 0 0 4px 0;
            font-size: 16px;
            color: #2c3e50;
            font-weight: bold;
        }

        .header p {
            margin: 2px 0;
            color: #666;
            font-size: 8px;
        }

        .summary {
            margin: 12px 0;
            background: #f8f9fa;
            padding: 8px;
            border-radius: 3px;
        }

        .summary h3 {
            margin: 0 0 6px 0;
            font-size: 10px;
            color: #2c3e50;
        }

        .summary-grid {
            display: table;
            width: 100%;
            table-layout: fixed;
        }

        .summary-item {
            display: table-cell;
            text-align: center;
            padding: 6px;
            background: white;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }

        .summary-item h4 {
            margin: 0 0 2px 0;
            font-size: 12px;
            color: #2c3e50;
            font-weight: bold;
        }

        .summary-item p {
            margin: 0;
            color: #666;
            font-size: 7px;
        }

        .table-container {
            margin-top: 15px;
        }

        .table-container h3 {
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 4px 2px;
            text-align: left;
            font-size: 7px;
            vertical-align: top;
        }

        th {
            background-color: #2c3e50;
            color: white;
            font-weight: bold;
            text-align: center;
            font-size: 7px;
        }

        tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .status-badge {
            padding: 1px 4px;
            border-radius: 6px;
            font-size: 6px;
            font-weight: bold;
            color: white;
            text-align: center;
            display: inline-block;
            min-width: 35px;
        }

        .status-pending { background-color: #f39c12; }
        .status-schedule_requested { background-color: #e67e22; }
        .status-waiting_payment { background-color: #f39c12; }
        .status-on_progress { background-color: #3498db; }
        .status-processing { background-color: #3498db; }
        .status-finished { background-color: #27ae60; }
        .status-cancelled { background-color: #e74c3c; }

        .payment-badge {
            padding: 1px 3px;
            border-radius: 4px;
            font-size: 6px;
            font-weight: bold;
            color: white;
            text-align: center;
            display: inline-block;
            min-width: 30px;
        }

        .payment-verified { background-color: #27ae60; }
        .payment-pending { background-color: #f39c12; }
        .payment-invoice { background-color: #3498db; }
        .payment-none { background-color: #95a5a6; }

        .text-right { text-align: right; }
        .text-center { text-align: center; }

        .footer {
            margin-top: 15px;
            padding-top: 8px;
            border-top: 1px solid #ddd;
            text-align: center;
            color: #666;
            font-size: 6px;
        }

        .no-data {
            text-align: center;
            padding: 20px;
            color: #666;
            font-style: italic;
        }

        .customer-info {
            font-size: 7px;
            line-height: 1.1;
        }

        .customer-info strong {
            display: block;
            font-size: 7px;
        }

        .customer-info small {
            color: #666;
            font-size: 6px;
        }

        /* Untuk tabel ringkasan status */
        .status-summary-table {
            width: 40%;
            margin-top: 15px;
        }

        .status-summary-table th,
        .status-summary-table td {
            font-size: 7px;
            padding: 3px;
        }

        /* Column widths yang dioptimalkan untuk landscape A4 */
        .col-no { width: 4%; }
        .col-id { width: 6%; }
        .col-date { width: 8%; }
        .col-customer { width: 18%; }
        .col-clothing { width: 10%; }
        .col-model { width: 8%; }
        .col-status { width: 12%; }
        .col-payment { width: 10%; }
        .col-total { width: 10%; }
        .col-schedule { width: 10%; }
        .col-action { width: 4%; }

        /* Responsive text sizing */
        .small-text { font-size: 6px; }
        .mini-text { font-size: 5px; }

        /* Better spacing */
        .compact-cell {
            padding: 2px 1px;
            line-height: 1.1;
        }

        /* ID styling */
        .order-id {
            font-weight: bold;
            color: #2c3e50;
        }

        /* Price styling */
        .price {
            font-weight: bold;
            color: #27ae60;
        }

        /* Date styling */
        .date-cell {
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1>LAPORAN PESANAN</h1>
        <p><strong>Periode:</strong> {{ $dateRange['start']->format('d F Y') }} s/d {{ $dateRange['end']->format('d F Y') }}</p>
        <p><strong>Tanggal Cetak:</strong> {{ now()->format('d F Y, H:i') }} WIB | <strong>Dicetak oleh:</strong> {{ auth()->user()->name }}</p>
    </div>

    <!-- Summary Statistics -->
    <div class="summary">
        <h3>Ringkasan Data</h3>
        <div class="summary-grid">
            <div class="summary-item">
                <h4>{{ number_format($data->count()) }}</h4>
                <p>Total Pesanan</p>
            </div>
            <div class="summary-item">
                <h4>{{ number_format($data->where('status', 'finished')->count()) }}</h4>
                <p>Pesanan Selesai</p>
            </div>
            <div class="summary-item">
                <h4>{{ number_format($data->whereIn('status', ['on_progress', 'processing'])->count()) }}</h4>
                <p>Sedang Diproses</p>
            </div>
            <div class="summary-item">
                <h4>Rp {{ number_format($data->sum(function($order) { return $order->payment && $order->payment->is_verified ? $order->payment->price : 0; }), 0, ',', '.') }}</h4>
                <p>Total Pendapatan</p>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="table-container">
        <h3>Data Detail Pesanan ({{ $data->count() }} item)</h3>

        @if($data->count() > 0)
        <table>
            <thead>
                <tr>
                    <th class="col-no">No</th>
                    <th class="col-id">ID</th>
                    <th class="col-date">Tanggal</th>
                    <th class="col-customer">Pelanggan</th>
                    <th class="col-clothing">Pakaian</th>
                    <th class="col-model">Model</th>
                    <th class="col-status">Status</th>
                    <th class="col-payment">Bayar</th>
                    <th class="col-total">Total</th>
                    <th class="col-schedule">Jadwal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data as $index => $order)
                <tr>
                    <td class="text-center compact-cell">{{ $index + 1 }}</td>
                    <td class="text-center compact-cell">
                        <span class="order-id">#{{ $order->id }}</span>
                    </td>
                    <td class="text-center compact-cell date-cell">
                        {{ $order->created_at->format('d/m/Y') }}<br>
                        <span class="mini-text">{{ $order->created_at->format('H:i') }}</span>
                    </td>
                    <td class="customer-info compact-cell">
                        <strong>{{ Str::limit($order->user->name, 20) }}</strong>
                        <small>{{ Str::limit($order->user->email, 25) }}</small>
                    </td>
                    <td class="text-center compact-cell">
                        <span class="small-text">{{ $order->clothing_type ?? '-' }}</span>
                    </td>
                    <td class="text-center compact-cell">
                        <span class="small-text">{{ Str::limit($order->model_type, 10) ?? '-' }}</span>
                    </td>
                    <td class="text-center compact-cell">
                        <span class="status-badge status-{{ $order->status }}">
                            @switch($order->status)
                                @case('pending') Pending @break
                                @case('schedule_requested') Jadwal @break
                                @case('waiting_payment') Bayar @break
                                @case('on_progress') Proses @break
                                @case('processing') Proses @break
                                @case('finished') Selesai @break
                                @case('cancelled') Batal @break
                                @default {{ Str::limit(ucfirst(str_replace('_', ' ', $order->status)), 8) }}
                            @endswitch
                        </span>
                    </td>
                    <td class="text-center compact-cell">
                        @if($order->payment)
                            @if($order->payment->is_verified)
                                <span class="payment-badge payment-verified">OK</span>
                            @elseif($order->payment->proof_file)
                                <span class="payment-badge payment-pending">Wait</span>
                            @elseif($order->payment->price)
                                <span class="payment-badge payment-invoice">Invoice</span>
                            @else
                                <span class="payment-badge payment-none">-</span>
                            @endif
                        @else
                            <span class="payment-badge payment-none">-</span>
                        @endif
                    </td>
                    <td class="text-right compact-cell">
                        @if($order->payment && $order->payment->price)
                            <span class="price">{{ number_format($order->payment->price/1000, 0) }}k</span>
                        @else
                            <span style="color: #999;">-</span>
                        @endif
                    </td>
                    <td class="text-center compact-cell">
                        @if($order->schedule_date)
                            <span class="small-text">{{ \Carbon\Carbon::parse($order->schedule_date)->format('d/m/Y') }}</span>
                        @else
                            <span style="color: #999;" class="mini-text">Belum</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <div class="no-data">
            <h4>Tidak ada data pesanan</h4>
            <p>Tidak ditemukan pesanan untuk periode yang dipilih</p>
        </div>
        @endif
    </div>

    <!-- Summary by Status -->
    @if($data->count() > 0)
    <table class="status-summary-table">
        <thead>
            <tr>
                <th colspan="3" style="background-color: #34495e; color: white; text-align: center;">RINGKASAN PER STATUS</th>
            </tr>
            <tr>
                <th>Status</th>
                <th>Jumlah</th>
                <th>%</th>
            </tr>
        </thead>
        <tbody>
            @php
                $statusCounts = $data->groupBy('status')->map->count();
                $total = $data->count();
                $statusLabels = [
                    'pending' => 'Pending',
                    'schedule_requested' => 'Menunggu Jadwal',
                    'waiting_payment' => 'Menunggu Pembayaran',
                    'on_progress' => 'Sedang Dikerjakan',
                    'processing' => 'Diproses',
                    'finished' => 'Selesai',
                    'cancelled' => 'Dibatalkan'
                ];
            @endphp
            @foreach($statusCounts as $status => $count)
            <tr>
                <td>
                    <span class="status-badge status-{{ $status }}">
                        {{ $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}
                    </span>
                </td>
                <td class="text-center">{{ $count }}</td>
                <td class="text-center">{{ number_format(($count / $total) * 100, 1) }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <!-- Footer -->
    <div class="footer">
        <p>Laporan ini digenerate secara otomatis oleh sistem pada {{ now()->format('d F Y, H:i') }} WIB</p>
        <p>© {{ date('Y') }} Griya Jahit - Sistem Manajemen Pesanan</p>
    </div>
</body>
</html>
