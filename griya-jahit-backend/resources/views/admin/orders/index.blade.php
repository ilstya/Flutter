@extends('admin.layouts.app')

@section('title', 'Kelola Pesanan')
@section('page-title', 'Kelola Pesanan')

@section('content')
<!-- Stats Overview - FIXED: Updated status references -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4>{{ $orders->where('status', 'pending')->count() }}</h4>
                        <p class="mb-0">Pending</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-clock fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4>{{ $orders->where('status', 'waiting_payment')->count() }}</h4>
                        <p class="mb-0">Menunggu Bayar</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-credit-card fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <!-- FIXED: Updated to use 'on_progress' instead of 'processing' -->
                        <h4>{{ $orders->whereIn('status', ['on_progress', 'processing'])->count() }}</h4>
                        <p class="mb-0">Diproses</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-cogs fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4>{{ $orders->where('status', 'finished')->count() }}</h4>
                        <p class="mb-0">Selesai</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-check-circle fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters and Search - FIXED: Updated status options -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-3">
                    <div class="col-md-3">
                        <label for="search" class="form-label">Cari Pesanan</label>
                        <input type="text" class="form-control" id="search" name="search"
                               value="{{ request('search') }}" placeholder="ID, nama, email...">
                    </div>
                    <div class="col-md-2">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Semua Status</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="schedule_requested" {{ request('status') == 'schedule_requested' ? 'selected' : '' }}>Menunggu Jadwal</option>
                            <option value="waiting_payment" {{ request('status') == 'waiting_payment' ? 'selected' : '' }}>Menunggu Bayar</option>
                            <!-- FIXED: Added both 'on_progress' and 'processing' options -->
                            <option value="on_progress" {{ request('status') == 'on_progress' ? 'selected' : '' }}>Sedang Dikerjakan</option>
                            <option value="processing" {{ request('status') == 'processing' ? 'selected' : '' }}>Diproses</option>
                            <option value="finished" {{ request('status') == 'finished' ? 'selected' : '' }}>Selesai</option>
                            <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="date_from" class="form-label">Dari Tanggal</label>
                        <input type="date" class="form-control" id="date_from" name="date_from"
                               value="{{ request('date_from') }}">
                    </div>
                    <div class="col-md-2">
                        <label for="date_to" class="form-label">Sampai Tanggal</label>
                        <input type="date" class="form-control" id="date_to" name="date_to"
                               value="{{ request('date_to') }}">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search me-1"></i> Filter
                        </button>
                        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-refresh me-1"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Orders Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-shopping-cart me-2"></i>
                    Daftar Pesanan
                    <span class="badge bg-primary ms-2">{{ $orders->total() }}</span>
                </h5>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary btn-sm btn-custom" onclick="window.location.reload()">
                        <i class="fas fa-refresh"></i>
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="ordersTable">
                        <thead class="table-light">
                            <tr>
                                <th>
                                    <input type="checkbox" class="form-check-input" id="selectAll">
                                </th>
                                <th>ID</th>
                                <th>Pelanggan</th>
                                <th>Jenis Pakaian</th>
                                <th>Status</th>
                                <th>Tanggal Pesan</th>
                                <th>Estimasi Selesai</th>
                                <th>Harga</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                            <tr>
                                <td>
                                    <input type="checkbox" class="form-check-input order-checkbox" value="{{ $order->id }}">
                                </td>
                                <td>
                                    <strong>#{{ $order->id }}</strong>
                                    <br>
                                    <small class="text-muted">{{ $order->created_at->diffForHumans() }}</small>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle me-2">
                                            {{ strtoupper(substr($order->user->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <strong>{{ $order->user->name }}</strong>
                                            <br>
                                            <small class="text-muted">{{ $order->user->email }}</small>
                                            @if($order->user->phone)
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-phone fa-xs me-1"></i>
                                                    {{ $order->user->phone }}
                                                </small>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $order->clothing_type }}</strong>
                                    @if($order->description)
                                        <br>
                                        <small class="text-muted">{{ Str::limit($order->description, 30) }}</small>
                                    @endif
                                </td>
                                <td>
                                    <!-- FIXED: Updated status badge with all possible values -->
                                    <span class="status-badge status-{{ $order->status }}">
                                        @switch($order->status)
                                            @case('pending')
                                                <i class="fas fa-clock me-1"></i>Pending
                                                @break
                                            @case('schedule_requested')
                                                <i class="fas fa-calendar-check me-1"></i>Menunggu Jadwal
                                                @break
                                            @case('waiting_payment')
                                                <i class="fas fa-credit-card me-1"></i>Menunggu Bayar
                                                @break
                                            @case('on_progress')
                                                <i class="fas fa-cogs me-1"></i>Sedang Dikerjakan
                                                @break
                                            @case('processing')
                                                <i class="fas fa-cogs me-1"></i>Diproses
                                                @break
                                            @case('finished')
                                                <i class="fas fa-check-circle me-1"></i>Selesai
                                                @break
                                            @case('cancelled')
                                                <i class="fas fa-times-circle me-1"></i>Dibatalkan
                                                @break
                                            @default
                                                <i class="fas fa-question-circle me-1"></i>{{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                        @endswitch
                                    </span>
                                    @if($order->payment && $order->payment->proof_file && !$order->payment->is_verified)
                                        <br>
                                        <small class="badge bg-warning text-dark mt-1">
                                            <i class="fas fa-exclamation-triangle fa-xs me-1"></i>
                                            Perlu Verifikasi
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $order->created_at->format('d/m/Y') }}</strong>
                                    <br>
                                    <small class="text-muted">{{ $order->created_at->format('H:i') }}</small>
                                </td>
                                <td>
                                    @if($order->estimated_finish_date)
                                        <strong>{{ \Carbon\Carbon::parse($order->estimated_finish_date)->format('d/m/Y') }}</strong>
                                        <br>
                                        <small class="text-muted">
                                            @php
                                                $estimatedDate = \Carbon\Carbon::parse($order->estimated_finish_date);
                                                $now = \Carbon\Carbon::now();
                                                $diff = $now->diffInDays($estimatedDate, false);
                                            @endphp
                                            @if($diff > 0)
                                                <span class="text-success">{{ $diff }} hari lagi</span>
                                            @elseif($diff == 0)
                                                <span class="text-warning">Hari ini</span>
                                            @else
                                                <span class="text-danger">Terlambat {{ abs($diff) }} hari</span>
                                            @endif
                                        </small>
                                    @else
                                        <span class="text-muted">Belum ditentukan</span>
                                    @endif
                                </td>
                                <td>
                                    @if($order->payment && $order->payment->price)
                                        <strong class="text-success">Rp {{ number_format($order->payment->price, 0, ',', '.') }}</strong>
                                        @if($order->payment->is_verified)
                                            <br>
                                            <small class="badge bg-success">
                                                <i class="fas fa-check fa-xs me-1"></i>
                                                Lunas
                                            </small>
                                        @endif
                                    @else
                                        <span class="text-muted">Belum ada estimasi</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('admin.orders.show', $order->id) }}"
                                           class="btn btn-sm btn-outline-primary btn-custom"
                                           title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.orders.manage', $order->id) }}"
                                           class="btn btn-sm btn-outline-success btn-custom"
                                           title="Kelola Pesanan">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        {{-- ENHANCED: Admin can cancel orders in multiple statuses --}}
                                        @if(!in_array($order->status, ['finished', 'cancelled']))
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger btn-custom"
                                                    title="Batalkan Pesanan"
                                                    onclick="showCancelModal({{ $order->id }}, '{{ $order->user->name }}', '{{ $order->status }}')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">Belum ada pesanan</h5>
                                        <p class="text-muted">Pesanan akan muncul di sini setelah pelanggan membuat pemesanan</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($orders->hasPages())
            <div class="card-footer bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted">
                            Menampilkan {{ $orders->firstItem() ?? 0 }} - {{ $orders->lastItem() ?? 0 }}
                            dari {{ $orders->total() }} pesanan
                        </small>
                    </div>
                    <div>
                        {{ $orders->withQueryString()->links() }}
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Bulk Actions -->
<div class="row mt-3" id="bulkActions" style="display: none;">
    <div class="col-12">
        <div class="card border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <span id="selectedCount">0 pesanan dipilih</span>
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="bulkAction('export')">
                            <i class="fas fa-download me-1"></i>
                            Export
                        </button>
                        <button type="button" class="btn btn-outline-warning btn-sm" onclick="bulkAction('update-status')">
                            <i class="fas fa-edit me-1"></i>
                            Update Status
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="bulkAction('cancel')">
                            <i class="fas fa-ban me-1"></i>
                            Batalkan
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="bulkAction('delete')">
                            <i class="fas fa-trash me-1"></i>
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ENHANCED: Cancel Order Modal --}}
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-labelledby="cancelOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="cancelOrderModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Batalkan Pesanan
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="cancelOrderForm" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Peringatan!</strong> Tindakan ini akan membatalkan pesanan dan tidak dapat dibatalkan.
                    </div>

                    <div class="mb-3">
                        <h6 class="fw-bold">Detail Pesanan:</h6>
                        <ul class="list-unstyled mb-0">
                            <li><strong>ID Pesanan:</strong> <span id="cancelOrderId"></span></li>
                            <li><strong>Pelanggan:</strong> <span id="cancelOrderCustomer"></span></li>
                            <li><strong>Status Saat Ini:</strong> <span id="cancelOrderStatus" class="badge bg-secondary"></span></li>
                        </ul>
                    </div>

                    <div class="mb-3">
                        <label for="cancelReason" class="form-label">
                            <strong>Alasan Pembatalan <span class="text-danger">*</span></strong>
                        </label>
                        <select class="form-select mb-2" id="cancelReasonSelect" onchange="toggleCustomReason()">
                            <option value="">Pilih alasan pembatalan...</option>
                            <option value="Pelanggan tidak dapat dihubungi">Pelanggan tidak dapat dihubungi</option>
                            <option value="Bahan/material tidak tersedia">Bahan/material tidak tersedia</option>
                            <option value="Ukuran tidak sesuai dan tidak dapat diperbaiki">Ukuran tidak sesuai dan tidak dapat diperbaiki</option>
                            <option value="Permintaan pelanggan">Permintaan pelanggan</option>
                            <option value="Pembayaran tidak dilakukan dalam batas waktu">Pembayaran tidak dilakukan dalam batas waktu</option>
                            <option value="Masalah teknis produksi">Masalah teknis produksi</option>
                            <option value="Force majeure (bencana alam, dll)">Force majeure (bencana alam, dll)</option>
                            <option value="custom">Alasan lainnya...</option>
                        </select>
                        <textarea class="form-control" id="cancelReason" name="cancel_reason" rows="3"
                                  placeholder="Jelaskan alasan pembatalan secara detail..."
                                  required style="display: none;"></textarea>
                        <div class="form-text">
                            Alasan ini akan dikirimkan ke pelanggan via email dan ditampilkan dalam history pesanan.
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="notifyCustomer" name="notify_customer" checked>
                            <label class="form-check-label" for="notifyCustomer">
                                Kirim notifikasi pembatalan ke pelanggan via email
                            </label>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Catatan:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Jika pembayaran sudah dilakukan, akan diproses refund sesuai kebijakan</li>
                            <li>Bahan yang sudah dipotong/diproses mungkin tidak dapat dikembalikan</li>
                            <li>Status pesanan akan berubah menjadi "Dibatalkan" secara permanen</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>
                        Batal
                    </button>
                    <button type="submit" class="btn btn-danger" id="confirmCancelBtn">
                        <i class="fas fa-ban me-1"></i>
                        Ya, Batalkan Pesanan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ENHANCED: Bulk Cancel Modal --}}
<div class="modal fade" id="bulkCancelModal" tabindex="-1" aria-labelledby="bulkCancelModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="bulkCancelModalLabel">
                    <i class="fas fa-ban me-2"></i>
                    Batalkan Beberapa Pesanan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="bulkCancelForm" method="POST" action="{{ route('admin.orders.bulk-cancel') }}">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Anda akan membatalkan <strong id="bulkCancelCount">0</strong> pesanan sekaligus.
                    </div>

                    <div class="mb-3">
                        <label for="bulkCancelReason" class="form-label">
                            <strong>Alasan Pembatalan <span class="text-danger">*</span></strong>
                        </label>
                        <select class="form-select mb-2" id="bulkCancelReasonSelect" onchange="toggleBulkCustomReason()">
                            <option value="">Pilih alasan pembatalan...</option>
                            <option value="Operasional terhenti sementara">Operasional terhenti sementara</option>
                            <option value="Masalah sistem pembayaran">Masalah sistem pembayaran</option>
                            <option value="Bahan habis/tidak tersedia">Bahan habis/tidak tersedia</option>
                            <option value="Force majeure">Force majeure</option>
                            <option value="custom">Alasan lainnya...</option>
                        </select>
                        <textarea class="form-control" id="bulkCancelReason" name="cancel_reason" rows="3"
                                  placeholder="Jelaskan alasan pembatalan..."
                                  required style="display: none;"></textarea>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="bulkNotifyCustomer" name="notify_customer" checked>
                            <label class="form-check-label" for="bulkNotifyCustomer">
                                Kirim notifikasi ke semua pelanggan
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-ban me-1"></i>
                        Batalkan Semua
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 0.9rem;
}

.btn-group .btn {
    border-radius: 8px !important;
    margin: 0 2px;
}

.form-select, .form-control {
    border-radius: 8px;
}

.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
    background: #f8f9fa !important;
}

.table td {
    vertical-align: middle;
    border-color: #f1f3f4;
}

.empty-state {
    padding: 2rem;
}

.status-badge {
    padding: 0.4rem 0.8rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-block;
}

/* FIXED: Added missing status badge styles */
.status-badge.status-pending {
    background: linear-gradient(135deg, #6c757d, #5a6268);
    color: white;
    box-shadow: 0 2px 10px rgba(108, 117, 125, 0.3);
}

.status-badge.status-schedule_requested {
    background: linear-gradient(135deg, #e67e22, #d35400);
    color: white;
    box-shadow: 0 2px 10px rgba(230, 126, 34, 0.3);
}

.status-badge.status-waiting_payment {
    background: linear-gradient(135deg, #f39c12, #e67e22);
    color: white;
    box-shadow: 0 2px 10px rgba(243, 156, 18, 0.3);
}

.status-badge.status-on_progress,
.status-badge.status-processing {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    box-shadow: 0 2px 10px rgba(52, 152, 219, 0.3);
}

.status-badge.status-finished {
    background: linear-gradient(135deg, #27ae60, #229954);
    color: white;
    box-shadow: 0 2px 10px rgba(39, 174, 96, 0.3);
}

.status-badge.status-cancelled {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    box-shadow: 0 2px 10px rgba(231, 76, 60, 0.3);
}

.card-header {
    border-bottom: 1px solid #f1f3f4;
}

.badge {
    font-size: 0.7rem;
}

.table-responsive {
    border-radius: 0 0 15px 15px;
}

/* Enhanced modal styles */
.modal-content {
    border-radius: 15px;
    border: none;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.modal-header {
    border-radius: 15px 15px 0 0;
}

.modal-footer {
    border-radius: 0 0 15px 15px;
}

@media (max-width: 768px) {
    .btn-group .btn {
        margin-bottom: 0.25rem;
    }

    .table-responsive {
        font-size: 0.9rem;
    }

    .avatar-circle {
        width: 30px;
        height: 30px;
        font-size: 0.8rem;
    }
}
</style>

@endsection

@push('scripts')
<script>
// Global variables
let selectedOrderIds = [];

// Select All Functionality
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.order-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = this.checked;
    });
    updateBulkActions();
});

// Individual checkbox change
document.querySelectorAll('.order-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', updateBulkActions);
});

function updateBulkActions() {
    const selected = document.querySelectorAll('.order-checkbox:checked');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');

    selectedOrderIds = Array.from(selected).map(cb => cb.value);

    if (selected.length > 0) {
        bulkActions.style.display = 'block';
        selectedCount.textContent = `${selected.length} pesanan dipilih`;
    } else {
        bulkActions.style.display = 'none';
    }

    // Update select all checkbox
    const selectAll = document.getElementById('selectAll');
    const allCheckboxes = document.querySelectorAll('.order-checkbox');
    selectAll.checked = selected.length === allCheckboxes.length;
    selectAll.indeterminate = selected.length > 0 && selected.length < allCheckboxes.length;
}

// ENHANCED: Show cancel modal with order details
function showCancelModal(orderId, customerName, currentStatus) {
    // Set form action
    const form = document.getElementById('cancelOrderForm');
    form.action = `/admin/orders/${orderId}/cancel`;

    // Fill order details
    document.getElementById('cancelOrderId').textContent = `#${orderId}`;
    document.getElementById('cancelOrderCustomer').textContent = customerName;

    // Set status badge
    const statusBadge = document.getElementById('cancelOrderStatus');
    statusBadge.textContent = getStatusText(currentStatus);
    statusBadge.className = `badge bg-secondary status-${currentStatus}`;

    // Reset form
    document.getElementById('cancelReasonSelect').value = '';
    document.getElementById('cancelReason').style.display = 'none';
    document.getElementById('cancelReason').value = '';
    document.getElementById('notifyCustomer').checked = true;

    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('cancelOrderModal'));
    modal.show();
}

// Toggle custom reason input
function toggleCustomReason() {
    const select = document.getElementById('cancelReasonSelect');
    const textarea = document.getElementById('cancelReason');

    if (select.value === 'custom') {
        textarea.style.display = 'block';
        textarea.required = true;
        textarea.focus();
    } else {
        textarea.style.display = 'none';
        textarea.required = false;
        textarea.value = select.value;
    }
}

// Toggle bulk custom reason
function toggleBulkCustomReason() {
    const select = document.getElementById('bulkCancelReasonSelect');
    const textarea = document.getElementById('bulkCancelReason');

    if (select.value === 'custom') {
        textarea.style.display = 'block';
        textarea.required = true;
        textarea.focus();
    } else {
        textarea.style.display = 'none';
        textarea.required = false;
        textarea.value = select.value;
    }
}

// Get status text
function getStatusText(status) {
    const statusTexts = {
        'pending': 'Pending',
        'schedule_requested': 'Menunggu Jadwal',
        'waiting_payment': 'Menunggu Bayar',
        'on_progress': 'Sedang Dikerjakan',
        'processing': 'Diproses',
        'finished': 'Selesai',
        'cancelled': 'Dibatalkan'
    };
    return statusTexts[status] || status;
}

// Handle cancel form submission
document.getElementById('cancelOrderForm').addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('confirmCancelBtn');
    const originalText = submitBtn.innerHTML;

    // Disable button and show loading
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Memproses...';

    // Re-enable after 10 seconds as fallback
    setTimeout(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }, 10000);
});

// Bulk Actions
function bulkAction(action) {
    const selected = Array.from(document.querySelectorAll('.order-checkbox:checked')).map(cb => cb.value);

    if (selected.length === 0) {
        alert('Pilih pesanan terlebih dahulu');
        return;
    }

    switch(action) {
        case 'export':
            exportSelected(selected);
            break;
        case 'update-status':
            updateStatusBulk(selected);
            break;
        case 'cancel':
            showBulkCancelModal(selected);
            break;
        case 'delete':
            if (confirm(`Yakin ingin menghapus ${selected.length} pesanan?`)) {
                deleteSelected(selected);
            }
            break;
    }
}

// Show bulk cancel modal
function showBulkCancelModal(orderIds) {
    document.getElementById('bulkCancelCount').textContent = orderIds.length;

    // Reset form
    document.getElementById('bulkCancelReasonSelect').value = '';
    document.getElementById('bulkCancelReason').style.display = 'none';
    document.getElementById('bulkCancelReason').value = '';
    document.getElementById('bulkNotifyCustomer').checked = true;

    // Add hidden inputs for order IDs
    const form = document.getElementById('bulkCancelForm');

    // Remove existing order ID inputs
    const existingInputs = form.querySelectorAll('input[name="order_ids[]"]');
    existingInputs.forEach(input => input.remove());

    // Add current order IDs
    orderIds.forEach(id => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'order_ids[]';
        input.value = id;
        form.appendChild(input);
    });

    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('bulkCancelModal'));
    modal.show();
}

function exportSelected(orderIds) {
    // Create form and submit to export endpoint
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/admin/orders/export';

    // Add CSRF token
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = '_token';
    csrfInput.value = csrfToken;
    form.appendChild(csrfInput);

    // Add order IDs
    orderIds.forEach(id => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'order_ids[]';
        input.value = id;
        form.appendChild(input);
    });

    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

function exportToExcel() {
    window.location.href = '/admin/orders/export?' + window.location.search.substring(1);
}

// Auto refresh every 30 seconds
setInterval(function() {
    const now = new Date();
    const lastRefresh = localStorage.getItem('lastOrderRefresh');

    if (!lastRefresh || (now.getTime() - parseInt(lastRefresh)) > 30000) {
        // Only refresh if no user interaction in last 10 seconds
        if (!document.querySelector(':focus') && document.hidden === false) {
            window.location.reload();
        }
    }
}, 30000);

// Store last refresh time
localStorage.setItem('lastOrderRefresh', new Date().getTime());

// Search functionality
let searchTimeout;
document.getElementById('search').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        this.form.submit();
    }, 500);
});

// Status filter quick change
document.getElementById('status').addEventListener('change', function() {
    this.form.submit();
});

// Show success message after actions
function showSuccessMessage(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-success alert-dismissible fade show';
    alertDiv.innerHTML = `
        <i class="fas fa-check-circle me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    const container = document.querySelector('.content-wrapper');
    container.insertBefore(alertDiv, container.firstChild);

    // Auto dismiss after 5 seconds
    setTimeout(() => {
        const alert = new bootstrap.Alert(alertDiv);
        alert.close();
    }, 5000);
}

// Handle modal close events
document.getElementById('cancelOrderModal').addEventListener('hidden.bs.modal', function() {
    // Reset form validation states
    const form = document.getElementById('cancelOrderForm');
    form.classList.remove('was-validated');
});

document.getElementById('bulkCancelModal').addEventListener('hidden.bs.modal', function() {
    const form = document.getElementById('bulkCancelForm');
    form.classList.remove('was-validated');
});
</script>
@endpush
