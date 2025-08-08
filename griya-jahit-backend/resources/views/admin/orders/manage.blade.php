@extends('admin.layouts.app')

@section('title', 'Kelola Pesanan #' . $order->id)
@section('page-title', 'Kelola Pesanan #' . $order->id)

@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Order Status Progress -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="progress-steps">
                    <div class="step {{ $order->status === 'pending' ? 'active' : ($order->status !== 'cancelled' ? 'completed' : '') }}">
                        <div class="step-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="step-label">Pending</div>
                    </div>
                    <div class="step {{ $order->status === 'waiting_payment' ? 'active' : (in_array($order->status, ['processing', 'finished']) ? 'completed' : '') }}">
                        <div class="step-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <div class="step-label">Menunggu Bayar</div>
                    </div>
                    <div class="step {{ $order->status === 'processing' ? 'active' : ($order->status === 'finished' ? 'completed' : '') }}">
                        <div class="step-icon">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <div class="step-label">Diproses</div>
                    </div>
                    <div class="step {{ $order->status === 'finished' ? 'active completed' : '' }}">
                        <div class="step-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="step-label">Selesai</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <!-- Measurement Form -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-ruler me-2"></i>
                    Ukuran Tubuh Pelanggan
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.orders.measurement', $order->id) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Dada (cm)</label>
                                <input type="number"
                                       class="form-control @error('chest') is-invalid @enderror"
                                       name="chest"
                                       value="{{ old('chest', $order->measurement->chest ?? '') }}"
                                       step="0.1"
                                       placeholder="Masukkan ukuran dada">
                                @error('chest')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Pinggang (cm)</label>
                                <input type="number"
                                       class="form-control @error('waist') is-invalid @enderror"
                                       name="waist"
                                       value="{{ old('waist', $order->measurement->waist ?? '') }}"
                                       step="0.1"
                                       placeholder="Masukkan ukuran pinggang">
                                @error('waist')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Pinggul (cm)</label>
                                <input type="number"
                                       class="form-control @error('hips') is-invalid @enderror"
                                       name="hips"
                                       value="{{ old('hips', $order->measurement->hips ?? '') }}"
                                       step="0.1"
                                       placeholder="Masukkan ukuran pinggul">
                                @error('hips')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Panjang (cm)</label>
                                <input type="number"
                                       class="form-control @error('length') is-invalid @enderror"
                                       name="length"
                                       value="{{ old('length', $order->measurement->length ?? '') }}"
                                       step="0.1"
                                       placeholder="Masukkan panjang">
                                @error('length')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Panjang Lengan (cm)</label>
                                <input type="number"
                                       class="form-control @error('sleeve_length') is-invalid @enderror"
                                       name="sleeve_length"
                                       value="{{ old('sleeve_length', $order->measurement->sleeve_length ?? '') }}"
                                       step="0.1"
                                       placeholder="Masukkan panjang lengan">
                                @error('sleeve_length')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan Rekening untuk Transaksi</label>
                        <textarea class="form-control @error('notes') is-invalid @enderror"
                                  name="notes"
                                  rows="3"
                                  placeholder="Catatan tambahan...">{{ old('notes', $order->measurement->notes ?? '') }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary btn-custom">
                        <i class="fas fa-save me-2"></i>
                        Simpan Ukuran
                    </button>
                </form>
            </div>
        </div>

        <!-- Price Estimate Form -->
        <div class="card mb-4">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0">
            <i class="fas fa-dollar-sign me-2"></i>
            Estimasi Harga & Invoice Otomatis
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.orders.estimate', $order->id) }}">
            @csrf
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Harga (Rp)</label>
                        <input type="number"
                               class="form-control @error('price') is-invalid @enderror"
                               name="price"
                               value="{{ old('price', $order->payment->price ?? '') }}"
                               min="0"
                               required
                               placeholder="Masukkan estimasi harga">
                        @error('price')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            <i class="fas fa-info-circle me-1"></i>
                            Invoice akan di-generate otomatis setelah menyimpan harga
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Estimasi Selesai</label>
                        <input type="date"
                               class="form-control @error('estimated_finish_date') is-invalid @enderror"
                               name="estimated_finish_date"
                               value="{{ old('estimated_finish_date', $order->estimated_finish_date ? \Carbon\Carbon::parse($order->estimated_finish_date)->format('Y-m-d') : '') }}"
                               required>
                        @error('estimated_finish_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            <i class="fas fa-calendar me-1"></i>
                            Tanggal perkiraan pesanan akan selesai
                        </div>
                    </div>
                </div>
            </div>

            {{-- Additional Invoice Details --}}
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Metode Pembayaran</label>
                        <select class="form-control @error('payment_method') is-invalid @enderror"
                                name="payment_method">
                            <option value="transfer" {{ old('payment_method', $order->payment->payment_method ?? 'transfer') == 'transfer' ? 'selected' : '' }}>
                                Transfer Bank
                            </option>
                            <option value="cash" {{ old('payment_method', $order->payment->payment_method ?? '') == 'cash' ? 'selected' : '' }}>
                                Cash
                            </option>
                            <option value="ewallet" {{ old('payment_method', $order->payment->payment_method ?? '') == 'ewallet' ? 'selected' : '' }}>
                                E-Wallet
                            </option>
                        </select>
                        @error('payment_method')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Diskon (%)</label>
                        <input type="number"
                               class="form-control @error('discount') is-invalid @enderror"
                               name="discount"
                               value="{{ old('discount', $order->payment->discount ?? 0) }}"
                               min="0"
                               max="100"
                               step="0.1"
                               placeholder="0">
                        @error('discount')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Catatan Invoice</label>
                <textarea class="form-control @error('invoice_notes') is-invalid @enderror"
                          name="invoice_notes"
                          rows="3"
                          placeholder="Catatan tambahan untuk invoice (opsional)">{{ old('invoice_notes', $order->payment->invoice_notes ?? '') }}</textarea>
                @error('invoice_notes')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Preview Current Invoice --}}
            @if($order->payment && $order->payment->invoice_file)
                <div class="alert alert-info">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-file-pdf me-3 fa-2x text-primary"></i>
                        <div class="flex-grow-1">
                            <h6 class="mb-1">Invoice Tersedia</h6>
                            <p class="mb-2">Invoice sudah di-generate otomatis</p>
                            <div class="d-flex gap-2">
                                <a href="{{ Storage::url($order->payment->invoice_file) }}"
                                   target="_blank"
                                   class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye me-1"></i>
                                    Lihat Invoice
                                </a>
                                <a href="{{ Storage::url($order->payment->invoice_file) }}"
                                   download="Invoice-{{ $order->id }}.pdf"
                                   class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-download me-1"></i>
                                    Download
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <button type="submit" class="btn btn-success btn-custom">
                <i class="fas fa-magic me-2"></i>
                {{ $order->payment && $order->payment->invoice_file ? 'Update & Generate Ulang Invoice' : 'Generate Invoice Otomatis' }}
            </button>
        </form>
    </div>
</div>

{{-- Bagian Order Info yang diperbaiki --}}
<div class="card mb-4">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0">
            <i class="fas fa-info-circle me-2"></i>
            Informasi Pesanan
        </h5>
    </div>
    <div class="card-body">
        <table class="table table-borderless table-sm">
            <tr>
                <th>ID:</th>
                <td><strong>#{{ $order->id }}</strong></td>
            </tr>
            <tr>
                <th>Pelanggan:</th>
                <td>{{ $order->user->name }}</td>
            </tr>
            <tr>
                <th>Email:</th>
                <td>{{ $order->user->email }}</td>
            </tr>
            <tr>
                <th>Jenis Pakaian:</th>
                <td>{{ $order->clothing_type }}</td>
            </tr>
            <tr>
                <th>Status:</th>
                <td>
                    <span class="status-badge status-{{ $order->status }}">
                        @switch($order->status)
                            @case('pending')
                                Pending
                                @break
                            @case('waiting_payment')
                                Menunggu Bayar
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
                        @endswitch
                    </span>
                </td>
            </tr>
            <tr>
                <th>Tanggal Pesan:</th>
                <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
            </tr>
            {{-- Menampilkan schedule_date untuk pengukuran jika ada --}}
            @if($order->schedule_date)
                <tr>
                    <th>Jadwal Pengukuran:</th>
                    <td>
                        {{ \Carbon\Carbon::parse($order->schedule_date)->format('d/m/Y') }}
                        <small class="text-muted">
                            ({{ \Carbon\Carbon::parse($order->schedule_date)->diffForHumans() }})
                        </small>
                    </td>
                </tr>
            @endif
            {{-- Menampilkan estimated_finish_date untuk estimasi selesai --}}
            @if($order->estimated_finish_date)
                <tr>
                    <th>Estimasi Selesai:</th>
                    <td>
                        {{ \Carbon\Carbon::parse($order->estimated_finish_date)->format('d/m/Y') }}
                        @php
                            $estimatedDate = \Carbon\Carbon::parse($order->estimated_finish_date);
                            $now = \Carbon\Carbon::now();
                            $diff = $now->diffInDays($estimatedDate, false);
                        @endphp
                        <small class="d-block">
                            @if($diff > 0)
                                <span class="text-success">{{ $diff }} hari lagi</span>
                            @elseif($diff == 0)
                                <span class="text-warning">Hari ini</span>
                            @else
                                <span class="text-danger">Terlambat {{ abs($diff) }} hari</span>
                            @endif
                        </small>
                    </td>
                </tr>
            @endif
        </table>

        @if($order->description)
            <div class="mt-3">
                <h6>Deskripsi:</h6>
                <p class="text-muted">{{ $order->description }}</p>
            </div>
        @endif
    </div>
</div>

    <div class="col-md-4">
        <!-- Order Info -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-info-circle me-2"></i>
                    Informasi Pesanan
                </h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless table-sm">
                    <tr>
                        <th>ID:</th>
                        <td><strong>#{{ $order->id }}</strong></td>
                    </tr>
                    <tr>
                        <th>Pelanggan:</th>
                        <td>{{ $order->user->name }}</td>
                    </tr>
                    <tr>
                        <th>Email:</th>
                        <td>{{ $order->user->email }}</td>
                    </tr>
                    <tr>
                        <th>Jenis Pakaian:</th>
                        <td>{{ $order->clothing_type }}</td>
                    </tr>
                    <tr>
                        <th>Status:</th>
                        <td>
                            <span class="status-badge status-{{ $order->status }}">
                                @switch($order->status)
                                    @case('pending')
                                        Pending
                                        @break
                                    @case('waiting_payment')
                                        Menunggu Bayar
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
                                @endswitch
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Tanggal Pesan:</th>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                    @if($order->estimated_finish_date)
                        <tr>
                            <th>Estimasi Selesai:</th>
                            <td>{{ \Carbon\Carbon::parse($order->estimated_finish_date)->format('d/m/Y') }}</td>
                        </tr>
                    @endif
                </table>

                @if($order->description)
                    <div class="mt-3">
                        <h6>Deskripsi:</h6>
                        <p class="text-muted">{{ $order->description }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Payment Actions -->
        @if($order->payment)
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-credit-card me-2"></i>
                        Aksi Pembayaran
                    </h5>
                </div>
                <div class="card-body">
                    @if($order->payment->proof_file)
                        <div class="mb-3">
                            <h6>Bukti Pembayaran:</h6>
                            <img src="{{ Storage::url($order->payment->proof_file) }}"
                                 alt="Bukti Pembayaran"
                                 class="img-fluid rounded mb-3"
                                 style="cursor: pointer;"
                                 onclick="window.open('{{ Storage::url($order->payment->proof_file) }}', '_blank')">
                        </div>

                        @if(!$order->payment->is_verified)
                            <form method="POST" action="{{ route('admin.orders.verify-payment', $order->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-success btn-custom w-100 mb-2">
                                    <i class="fas fa-check me-2"></i>
                                    Verifikasi Pembayaran
                                </button>
                            </form>
                        @else
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                Pembayaran sudah diverifikasi
                                <br>
                                <small>{{ $order->payment->verified_at->format('d/m/Y H:i') }}</small>
                            </div>
                        @endif
                    @else
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Pelanggan belum upload bukti pembayaran
                        </div>
                    @endif

                    @if($order->payment->price)
                        <div class="mt-3">
                            <h6>Harga:</h6>
                            <h4 class="text-primary">Rp {{ number_format($order->payment->price, 0, ',', '.') }}</h4>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- Order Actions -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-cogs me-2"></i>
                    Aksi Pesanan
                </h5>
            </div>
            <div class="card-body">
                @if($order->status === 'processing')
                    <form method="POST" action="{{ route('admin.orders.mark-finished', $order->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-custom w-100 mb-2">
                            <i class="fas fa-flag-checkered me-2"></i>
                            Tandai Selesai
                        </button>
                    </form>
                @endif

                <a href="{{ route('admin.orders.show', $order->id) }}"
                   class="btn btn-outline-primary btn-custom w-100 mb-2">
                    <i class="fas fa-eye me-2"></i>
                    Lihat Detail
                </a>

                <a href="{{ route('admin.orders.index') }}"
                   class="btn btn-outline-secondary btn-custom w-100">
                    <i class="fas fa-arrow-left me-2"></i>
                    Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.progress-steps {
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    margin: 2rem 0;
}

.progress-steps::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 4px;
    background: #e9ecef;
    z-index: 1;
}

.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    z-index: 2;
    background: white;
    padding: 0 1rem;
}

.step-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e9ecef;
    color: #6c757d;
    font-size: 1.2rem;
    margin-bottom: 0.5rem;
    transition: all 0.3s ease;
}

.step.active .step-icon {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.step.completed .step-icon {
    background: #28a745;
    color: white;
}

.step-label {
    font-size: 0.9rem;
    font-weight: 500;
    color: #6c757d;
    text-align: center;
}

.step.active .step-label {
    color: #667eea;
    font-weight: bold;
}

.step.completed .step-label {
    color: #28a745;
}

.form-label {
    font-weight: 600;
    color: #495057;
}

.table th {
    font-weight: 600;
    color: #495057;
    width: 40%;
}

.img-fluid {
    max-height: 200px;
    object-fit: cover;
}
</style>

@endsection
