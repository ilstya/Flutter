@extends('admin.layouts.app')

@section('title', 'Laporan Dashboard')
@section('page-title', 'Laporan & Analisis')

@section('content')
<div class="row mb-4">
    <div class="col-md-6">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-chart-line me-2"></i>
            Laporan & Analisis
        </h1>
        <p class="text-muted">Dashboard analisis bisnis dan laporan komprehensif</p>
    </div>
    <div class="col-md-6 text-end">
        <div class="btn-group" role="group">
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#dateRangeModal">
                <i class="fas fa-calendar-alt me-1"></i>
                Periode: {{ ucfirst($dateRange['period']) }}
            </button>
            <button type="button" class="btn btn-outline-success" onclick="window.print()">
                <i class="fas fa-print me-1"></i>
                Print
            </button>
        </div>
    </div>
</div>

<!-- Overall Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Pesanan</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($stats['totalOrders']) }}</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-shopping-cart fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Pendapatan</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">Rp {{ number_format($stats['totalRevenue'], 0, ',', '.') }}</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pembayaran Pending</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($stats['pendingPayments']) }}</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-credit-card fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Pelanggan Baru</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($stats['newCustomers']) }}</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-users fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Report Navigation Cards -->
<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-list-alt me-2"></i>
                    Laporan Pesanan
                </h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Analisis lengkap data pesanan, status, dan tren orderan pelanggan</p>
                <div class="row mb-3">
                    <div class="col-6">
                        <small class="text-muted">Total Pesanan</small>
                        <div class="h6 mb-0">{{ number_format($stats['totalOrders']) }}</div>
                    </div>
                    <div class="col-6">
                        <small class="text-muted">Periode</small>
                        <div class="h6 mb-0">{{ ucfirst($dateRange['period']) }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.reports.orders') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-eye me-1"></i>
                        Lihat Laporan
                    </a>
                    <a href="{{ route('admin.reports.export-pdf', ['type' => 'orders']) }}" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-file-pdf me-1"></i>
                        Export PDF
                    </a>
                </div>
            </div>
        </div>
    </div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">
                    <i class="fas fa-bolt me-2"></i>
                    Aksi Cepat
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="d-grid">
                            <a href="{{ route('admin.reports.orders', ['status' => 'waiting_payment']) }}" class="btn btn-outline-warning">
                                <i class="fas fa-clock me-2"></i>
                                Pesanan Pending
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Date Range Modal -->
<div class="modal fade" id="dateRangeModal" tabindex="-1" aria-labelledby="dateRangeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="dateRangeModalLabel">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Pilih Periode Laporan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="GET" action="{{ route('admin.reports.index') }}">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="period" class="form-label">Periode</label>
                        <select class="form-select" id="period" name="period" onchange="toggleCustomDate()">
                            <option value="today" {{ $dateRange['period'] == 'today' ? 'selected' : '' }}>Hari Ini</option>
                            <option value="week" {{ $dateRange['period'] == 'week' ? 'selected' : '' }}>Minggu Ini</option>
                            <option value="month" {{ $dateRange['period'] == 'month' ? 'selected' : '' }}>Bulan Ini</option>
                            <option value="year" {{ $dateRange['period'] == 'year' ? 'selected' : '' }}>Tahun Ini</option>
                            <option value="custom" {{ $dateRange['period'] == 'custom' ? 'selected' : '' }}>Custom</option>
                        </select>
                    </div>

                    <div id="customDateRange" style="display: {{ $dateRange['period'] == 'custom' ? 'block' : 'none' }};">
                        <div class="row">
                            <div class="col-md-6">
                                <label for="start_date" class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" id="start_date" name="start_date"
                                       value="{{ $dateRange['start']->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="end_date" class="form-label">Tanggal Selesai</label>
                                <input type="date" class="form-control" id="end_date" name="end_date"
                                       value="{{ $dateRange['end']->format('Y-m-d') }}">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Terapkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleCustomDate() {
    const period = document.getElementById('period').value;
    const customDateRange = document.getElementById('customDateRange');

    if (period === 'custom') {
        customDateRange.style.display = 'block';
    } else {
        customDateRange.style.display = 'none';
    }
}
</script>

<style>
.border-left-primary {
    border-left: 0.25rem solid #4e73df !important;
}

.border-left-success {
    border-left: 0.25rem solid #1cc88a !important;
}

.border-left-warning {
    border-left: 0.25rem solid #f6c23e !important;
}

.border-left-info {
    border-left: 0.25rem solid #36b9cc !important;
}

.text-xs {
    font-size: 0.7rem;
}

.card:hover {
    transform: translateY(-2px);
    transition: all 0.3s ease;
}

.btn-group .btn {
    border-radius: 0.375rem;
    margin-left: 0.5rem;
}

.btn-group .btn:first-child {
    margin-left: 0;
}

@media print {
    .btn-group, .card .d-flex {
        display: none !important;
    }

    .card {
        break-inside: avoid;
    }
}
</style>
@endsection
