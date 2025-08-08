@extends('admin.layouts.app')

@section('title', 'Laporan Pesanan')
@section('page-title', 'Laporan Pesanan')

@section('content')
<div class="row mb-4">
    <div class="col-md-6">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-list-alt me-2"></i>
            Laporan Pesanan
        </h1>
        <p class="text-muted">Analisis lengkap data pesanan dan status</p>
    </div>
    <div class="col-md-6 text-end">
        <div class="btn-group" role="group">
            <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>
                Kembali
            </a>
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#filterModal">
                <i class="fas fa-filter me-1"></i>
                Filter
            </button>
            <a href="{{ route('admin.reports.export-pdf', ['type' => 'orders']) }}" class="btn btn-outline-success">
                <i class="fas fa-file-pdf me-1"></i>
                Export PDF
            </a>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Pesanan</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($stats['total']) }}</div>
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
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Selesai</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['statusCounts']['finished'] ?? 0 }}</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-check-circle fa-2x text-gray-300"></i>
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
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Proses</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ ($stats['statusCounts']['on_progress'] ?? 0) + ($stats['statusCounts']['processing'] ?? 0) }}</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-cogs fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-danger shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Dibatalkan</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['statusCounts']['cancelled'] ?? 0 }}</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Current Filters -->
@if($statusFilter || $dateRange['period'] !== 'month')
<div class="row mb-3">
    <div class="col-12">
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            <strong>Filter Aktif:</strong>
            @if($statusFilter)
                Status: <span class="badge bg-primary">{{ ucfirst(str_replace('_', ' ', $statusFilter)) }}</span>
            @endif
            @if($dateRange['period'] !== 'month')
                Periode: <span class="badge bg-secondary">{{ ucfirst($dateRange['period']) }}</span>
            @endif
            <a href="{{ route('admin.reports.orders') }}" class="btn btn-sm btn-outline-secondary ms-2">
                <i class="fas fa-times me-1"></i>
                Reset Filter
            </a>
        </div>
    </div>
</div>
@endif

<!-- Orders Table -->
<div class="card shadow">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            <i class="fas fa-table me-2"></i>
            Data Pesanan
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Jenis Pakaian</th>
                        <th>Status</th>
                        <th>Pembayaran</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                    <tr>
                        <td>
                            <strong>#{{ $order->id }}</strong>
                        </td>
                        <td>
                            <small class="text-muted">{{ $order->created_at->format('d/m/Y') }}</small>
                            <br>
                            <small class="text-muted">{{ $order->created_at->format('H:i') }}</small>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm me-2">
                                    {{ strtoupper(substr($order->user->name, 0, 2)) }}
                                </div>
                                <div>
                                    <div class="fw-bold">{{ $order->user->name }}</div>
                                    <small class="text-muted">{{ $order->user->email }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-info">{{ $order->clothing_type }}</span>
                            <br>
                            <small class="text-muted">{{ $order->model_type }}</small>
                        </td>
                        <td>
                            <span class="badge bg-{{
                                $order->status === 'finished' ? 'success' : (
                                $order->status === 'cancelled' ? 'danger' : (
                                $order->status === 'on_progress' ? 'primary' : 'warning'
                                ))
                            }}">
                                @switch($order->status)
                                    @case('pending')
                                        Pending
                                        @break
                                    @case('schedule_requested')
                                        Menunggu Jadwal
                                        @break
                                    @case('waiting_payment')
                                        Menunggu Pembayaran
                                        @break
                                    @case('on_progress')
                                        Sedang Dikerjakan
                                        @break
                                    @case('processing')
                                        Diproses
                                        @break
                                    @case('finished')
                                        Selesai
                                        @break
                                    @case('cancelled')
                                        Dibatalkan
                                        @break
                                    @default
                                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                @endswitch
                            </span>
                        </td>
                        <td>
                            @if($order->payment)
                                @if($order->payment->is_verified)
                                    <span class="badge bg-success">
                                        <i class="fas fa-check me-1"></i>
                                        Verified
                                    </span>
                                @elseif($order->payment->proof_file)
                                    <span class="badge bg-warning">
                                        <i class="fas fa-clock me-1"></i>
                                        Pending
                                    </span>
                                @elseif($order->payment->price)
                                    <span class="badge bg-info">
                                        <i class="fas fa-file-invoice me-1"></i>
                                        Invoice
                                    </span>
                                @else
                                    <span class="badge bg-secondary">
                                        <i class="fas fa-minus me-1"></i>
                                        No Invoice
                                    </span>
                                @endif
                            @else
                                <span class="badge bg-secondary">
                                    <i class="fas fa-minus me-1"></i>
                                    No Payment
                                </span>
                            @endif
                        </td>
                        <td>
                            @if($order->payment && $order->payment->price)
                                <strong class="text-success">
                                    Rp {{ number_format($order->payment->price, 0, ',', '.') }}
                                </strong>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('admin.orders.manage', $order->id) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-inbox fa-3x mb-3"></i>
                                <h5>Tidak ada data pesanan</h5>
                                <p>Tidak ada pesanan yang ditemukan untuk periode ini.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($orders->hasPages())
    <div class="card-footer">
        <div class="d-flex justify-content-between align-items-center">
            <div class="text-muted">
                Menampilkan {{ $orders->firstItem() }} sampai {{ $orders->lastItem() }} dari {{ $orders->total() }} pesanan
            </div>
            <div>
                {{ $orders->links() }}
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Filter Modal -->
<div class="modal fade" id="filterModal" tabindex="-1" aria-labelledby="filterModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="filterModalLabel">
                    <i class="fas fa-filter me-2"></i>
                    Filter Laporan Pesanan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="GET" action="{{ route('admin.reports.orders') }}">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="status" class="form-label">Status Pesanan</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Semua Status</option>
                            <option value="pending" {{ $statusFilter == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="schedule_requested" {{ $statusFilter == 'schedule_requested' ? 'selected' : '' }}>Menunggu Jadwal</option>
                            <option value="waiting_payment" {{ $statusFilter == 'waiting_payment' ? 'selected' : '' }}>Menunggu Pembayaran</option>
                            <option value="on_progress" {{ $statusFilter == 'on_progress' ? 'selected' : '' }}>Sedang Dikerjakan</option>
                            <option value="processing" {{ $statusFilter == 'processing' ? 'selected' : '' }}>Diproses</option>
                            <option value="finished" {{ $statusFilter == 'finished' ? 'selected' : '' }}>Selesai</option>
                            <option value="cancelled" {{ $statusFilter == 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                        </select>
                    </div>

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
                    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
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
.avatar-sm {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #6c757d;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: bold;
}

.border-left-primary {
    border-left: 0.25rem solid #4e73df !important;
}

.border-left-success {
    border-left: 0.25rem solid #1cc88a !important;
}

.border-left-warning {
    border-left: 0.25rem solid #f6c23e !important;
}

.border-left-danger {
    border-left: 0.25rem solid #e74a3b !important;
}

.text-xs {
    font-size: 0.7rem;
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 0, 0, 0.025);
}

.btn-group .btn {
    padding: 0.25rem 0.5rem;
}

.card:hover {
    transform: translateY(-2px);
    transition: all 0.3s ease;
}
</style>
@endsection
