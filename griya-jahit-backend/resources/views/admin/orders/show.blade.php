@extends('admin.layouts.app')

@section('title', 'Detail Pesanan #' . $order->id)
@section('page-title', 'Detail Pesanan #' . $order->id)

@section('content')

{{-- Alert Notifications --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i>
        <strong>Berhasil!</strong> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i>
        <strong>Error!</strong> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('warning'))
    <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Perhatian!</strong> {{ session('warning') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Error Handling --}}
@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Error!</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Debug Info (temporary) --}}
@if(config('app.debug'))
<div class="card mb-4 border-warning">
    <div class="card-header bg-warning text-dark">
        <h6 class="mb-0">
            <i class="fas fa-bug me-2"></i>
            Debug Info
        </h6>
    </div>
    <div class="card-body">
        <small>
            <strong>Order Status:</strong> {{ $order->status }}<br>
            <strong>Has Payment:</strong> {{ $order->payment ? 'Yes' : 'No' }}<br>
            @if($order->payment)
                <strong>Payment Price:</strong> {{ $order->payment->price ?? 'NULL' }}<br>
                <strong>Proof File:</strong> {{ $order->payment->proof_file ? 'Yes' : 'No' }}<br>
                <strong>Is Verified:</strong> {{ $order->payment->is_verified ? 'Yes' : 'No' }}<br>
                <strong>Verified At:</strong> {{ $order->payment->verified_at ?? 'NULL' }}<br>
                @if($order->payment->proof_file)
                    <strong>Proof File Path:</strong> {{ $order->payment->proof_file }}<br>
                @endif
            @endif
            <strong>Status Valid:</strong> {{ in_array($order->status, ['pending', 'schedule_requested', 'waiting_payment', 'on_progress', 'processing', 'finished', 'cancelled']) ? 'Yes' : 'No' }}<br>
            <strong>Timestamp:</strong> {{ now()->toISOString() }}<br>
        </small>
    </div>
</div>
@endif

<div class="row">
    <div class="col-md-8">
        <!-- Order Details -->
        <div class="card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-info-circle me-2"></i>
                    Detail Pesanan
                </h5>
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
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">ID Pesanan:</th>
                                <td><strong>#{{ $order->id }}</strong></td>
                            </tr>
                            <tr>
                                <th>Model Type:</th>
                                <td>{{ $order->model_type ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Jenis Pakaian:</th>
                                <td>{{ $order->clothing_type ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Material Source:</th>
                                <td>{{ $order->material_source ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Tanggal Pesan:</th>
                                <td>{{ $order->created_at->format('d F Y, H:i') }}</td>
                            </tr>
                            <tr>
                                <th>Jadwal:</th>
                                <td>
                                    @if($order->schedule_date)
                                        {{ \Carbon\Carbon::parse($order->schedule_date)->format('d F Y') }}
                                    @else
                                        <span class="text-muted">Belum ditentukan</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">Nama Pelanggan:</th>
                                <td>{{ $order->user->name }}</td>
                            </tr>
                            <tr>
                                <th>Email:</th>
                                <td>{{ $order->user->email }}</td>
                            </tr>
                            <tr>
                                <th>Telepon:</th>
                                <td>{{ $order->user->phone ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Alamat:</th>
                                <td>{{ $order->user->address ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td>
                                    <span class="badge bg-{{
                                        $order->status === 'finished' ? 'success' : (
                                        $order->status === 'cancelled' ? 'danger' : (
                                        in_array($order->status, ['on_progress', 'processing']) ? 'primary' : 'warning'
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
                            </tr>
                        </table>
                    </div>
                </div>

                @if($order->notes)
                <div class="mt-4">
                    <h6>Catatan:</h6>
                    <div class="bg-light p-3 rounded">
                        {{ $order->notes }}
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Design Section -->
        @if($order->design_file)
        <div class="card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-paint-brush me-2 text-primary"></i>
                    Desain dari Pelanggan
                </h5>
                <span class="badge bg-primary">
                    <i class="fas fa-upload me-1"></i>Sudah Upload
                </span>
            </div>
            <div class="card-body">
                @php
                    $designPath = Storage::url($order->design_file);
                    $extension = pathinfo($designPath, PATHINFO_EXTENSION);
                    $fileName = basename($order->design_file);

                    // Get file info if possible
                    $fileSize = '';
                    $uploadDate = $order->updated_at;

                    try {
                        if (Storage::exists($order->design_file)) {
                            $fileSizeBytes = Storage::size($order->design_file);
                            if ($fileSizeBytes > 1048576) {
                                $fileSize = number_format($fileSizeBytes / 1048576, 2) . ' MB';
                            } else {
                                $fileSize = number_format($fileSizeBytes / 1024, 2) . ' KB';
                            }
                        }
                    } catch (Exception $e) {
                        // Handle error silently
                    }
                @endphp

                <div class="row">
                    <div class="col-md-8">
                        <!-- Image Preview -->
                        @if(in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']))
                            <div class="design-preview-container">
                                <img src="{{ $designPath }}"
                                     alt="Desain dari {{ $order->user->name }}"
                                     class="design-preview img-fluid rounded shadow-sm"
                                     data-bs-toggle="modal"
                                     data-bs-target="#designModal"
                                     style="cursor: pointer; max-height: 350px; width: 100%; object-fit: contain; border: 3px solid #e9ecef; background: #f8f9fa;">
                                <div class="text-center mt-3">
                                    <span class="badge bg-info">
                                        <i class="fas fa-search-plus me-1"></i>Klik untuk memperbesar
                                    </span>
                                </div>
                            </div>
                        @elseif(strtolower($extension) === 'pdf')
                            <div class="pdf-preview text-center p-4 bg-light rounded border">
                                <i class="fas fa-file-pdf fa-5x text-danger mb-3"></i>
                                <h5 class="text-danger">File PDF</h5>
                                <p class="text-muted mb-3">{{ $fileName }}</p>
                                <a href="{{ $designPath }}" target="_blank" class="btn btn-danger">
                                    <i class="fas fa-external-link-alt me-1"></i>
                                    Buka PDF
                                </a>
                            </div>
                        @elseif(in_array(strtolower($extension), ['doc', 'docx']))
                            <div class="file-preview text-center p-4 bg-light rounded border">
                                <i class="fas fa-file-word fa-5x text-primary mb-3"></i>
                                <h5 class="text-primary">Dokumen Word</h5>
                                <p class="text-muted mb-3">{{ $fileName }}</p>
                                <a href="{{ $designPath }}" target="_blank" class="btn btn-primary">
                                    <i class="fas fa-download me-1"></i>
                                    Download File
                                </a>
                            </div>
                        @else
                            <div class="file-preview text-center p-4 bg-light rounded border">
                                <i class="fas fa-file fa-5x text-secondary mb-3"></i>
                                <h5 class="text-secondary">File Desain</h5>
                                <p class="text-muted mb-2">{{ $fileName }}</p>
                                <p class="text-muted">Format: <span class="badge bg-secondary">{{ strtoupper($extension) }}</span></p>
                                <a href="{{ $designPath }}" target="_blank" class="btn btn-outline-secondary">
                                    <i class="fas fa-download me-1"></i>
                                    Download File
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="col-md-4">
                        <!-- File Information -->
                        <div class="file-info bg-light p-3 rounded border">
                            <h6 class="mb-3 text-primary">
                                <i class="fas fa-info-circle me-2"></i>Informasi File
                            </h6>

                            <table class="table table-sm table-borderless mb-3">
                                <tr>
                                    <th width="45%" class="text-muted">Nama File:</th>
                                    <td>
                                        <small class="text-break fw-bold">{{ $fileName }}</small>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Format:</th>
                                    <td>
                                        <span class="badge bg-info">{{ strtoupper($extension) }}</span>
                                    </td>
                                </tr>
                                @if($fileSize)
                                <tr>
                                    <th class="text-muted">Ukuran:</th>
                                    <td><span class="fw-bold">{{ $fileSize }}</span></td>
                                </tr>
                                @endif
                                <tr>
                                    <th class="text-muted">Upload:</th>
                                    <td>
                                        <small class="fw-bold">{{ $uploadDate->format('d/m/Y H:i') }}</small>
                                    </td>
                                </tr>
                            </table>

                            <!-- Action Buttons -->
                            <div class="d-grid gap-2">
                                <a href="{{ $designPath }}"
                                   target="_blank"
                                   class="btn btn-primary btn-sm">
                                    <i class="fas fa-external-link-alt me-1"></i>
                                    Buka di Tab Baru
                                </a>

                                <a href="{{ $designPath }}"
                                   download="{{ $fileName }}"
                                   class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-download me-1"></i>
                                    Download File
                                </a>

                                @if(in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                                <button type="button"
                                        class="btn btn-outline-info btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#designModal">
                                    <i class="fas fa-search-plus me-1"></i>
                                    Lihat Full Screen
                                </button>
                                @endif
                            </div>

                            <!-- File Status -->
                            <div class="mt-3 pt-3 border-top">
                                <div class="d-flex align-items-center text-success">
                                    <i class="fas fa-check-circle me-2"></i>
                                    <small class="fw-bold">File tersedia</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @else
        <!-- No Design Uploaded -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-paint-brush me-2 text-muted"></i>
                    Desain dari Pelanggan
                </h5>
            </div>
            <div class="card-body text-center py-5">
                <i class="fas fa-image fa-3x text-muted mb-3"></i>
                <h6 class="text-muted">Belum Ada Desain</h6>
                <p class="text-muted mb-0">Pelanggan belum mengupload file desain</p>
            </div>
        </div>
        @endif

        <!-- Measurement Details -->
        @if($order->measurement)
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-ruler me-2"></i>
                    Ukuran Tubuh
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            @if($order->measurement->chest)
                            <tr>
                                <th width="50%">Dada:</th>
                                <td>{{ $order->measurement->chest }} cm</td>
                            </tr>
                            @endif
                            @if($order->measurement->waist)
                            <tr>
                                <th>Pinggang:</th>
                                <td>{{ $order->measurement->waist }} cm</td>
                            </tr>
                            @endif
                            @if($order->measurement->hips)
                            <tr>
                                <th>Pinggul:</th>
                                <td>{{ $order->measurement->hips }} cm</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            @if($order->measurement->length)
                            <tr>
                                <th width="50%">Panjang:</th>
                                <td>{{ $order->measurement->length }} cm</td>
                            </tr>
                            @endif
                            @if($order->measurement->sleeve_length)
                            <tr>
                                <th>Panjang Lengan:</th>
                                <td>{{ $order->measurement->sleeve_length }} cm</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                </div>

                @if($order->measurement->notes)
                <div class="mt-3">
                    <h6>Catatan:</h6>
                    <div class="bg-light p-3 rounded">
                        {{ $order->measurement->notes }}
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- Payment Details Section - Fixed Logic -->
        @if($order->payment)
        <div class="card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-credit-card me-2"></i>
                    Detail Pembayaran
                </h5>

                {{-- Fixed Status Badge Pembayaran --}}
                @if($order->payment->is_verified)
                    <span class="badge bg-success fs-6">
                        <i class="fas fa-check-circle me-1"></i>
                        Terverifikasi
                    </span>
                @elseif($order->payment->proof_file)
                    <span class="badge bg-warning fs-6">
                        <i class="fas fa-clock me-1"></i>
                        Menunggu Verifikasi
                    </span>
                @elseif($order->payment->price)
                    <span class="badge bg-info fs-6">
                        <i class="fas fa-file-invoice me-1"></i>
                        Invoice Dibuat
                    </span>
                @else
                    <span class="badge bg-secondary fs-6">
                        <i class="fas fa-plus me-1"></i>
                        Perlu Invoice
                    </span>
                @endif
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="50%">Harga:</th>
                                <td>
                                    @if($order->payment->price)
                                        <strong class="text-primary fs-5">Rp {{ number_format($order->payment->price, 0, ',', '.') }}</strong>
                                    @else
                                        <span class="text-muted">Belum ada estimasi</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Metode Pembayaran:</th>
                                <td>
                                    <span class="badge bg-info">
                                        {{ ucfirst($order->payment->payment_method ?? 'Transfer') }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Status Verifikasi:</th>
                                <td>
                                    @if($order->payment->is_verified)
                                        <span class="badge bg-success">
                                            <i class="fas fa-check me-1"></i>Terverifikasi
                                        </span>
                                        <br>
                                        <small class="text-muted">
                                            Diverifikasi: {{ $order->payment->verified_at->format('d F Y, H:i') }}
                                        </small>
                                    @else
                                        <span class="badge bg-warning">
                                            <i class="fas fa-clock me-1"></i>Belum Verifikasi
                                        </span>
                                    @endif
                                </td>
                            </tr>

                            {{-- Info Verifikasi Detail --}}
                            @if($order->payment && $order->payment->verified_at)
                            <tr>
                                <th>Info Verifikasi:</th>
                                <td>
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i>
                                        Diverifikasi oleh:
                                        @if($order->payment->verified_by)
                                            {{ \App\Models\User::find($order->payment->verified_by)->name ?? 'Admin' }}
                                        @else
                                            Admin
                                        @endif
                                        <br>
                                        <i class="fas fa-clock me-1"></i>
                                        {{ $order->payment->verified_at->format('d F Y, H:i') }}
                                        ({{ $order->payment->verified_at->diffForHumans() }})
                                    </small>
                                </td>
                            </tr>
                            @endif

                            {{-- Tampilkan info penolakan jika ada --}}
                            @if($order->payment->rejected_at)
                            <tr>
                                <th>Penolakan Terakhir:</th>
                                <td>
                                    <span class="badge bg-danger">
                                        <i class="fas fa-times me-1"></i>Ditolak
                                    </span>
                                    <br>
                                    <small class="text-muted">
                                        {{ $order->payment->rejected_at->format('d F Y, H:i') }}
                                    </small>
                                    @if($order->payment->reject_reason)
                                        <br>
                                        <small class="text-danger">
                                            <strong>Alasan:</strong> {{ $order->payment->reject_reason }}
                                        </small>
                                    @endif
                                </td>
                            </tr>
                            @endif

                            @if($order->payment->discount && $order->payment->discount > 0)
                            <tr>
                                <th>Diskon:</th>
                                <td>
                                    <span class="text-success">{{ $order->payment->discount }}%</span>
                                </td>
                            </tr>
                            @endif
                        </table>
                    </div>
                    <div class="col-md-6">
                        @if($order->payment->invoice_file)
                        <div class="mb-3">
                            <h6>Invoice:</h6>
                            <div class="d-flex gap-2">
                                <a href="{{ Storage::url($order->payment->invoice_file) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-file-pdf me-1"></i>
                                    Lihat Invoice
                                </a>
                                <a href="{{ Storage::url($order->payment->invoice_file) }}" download="Invoice-{{ $order->id }}.pdf" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-download me-1"></i>
                                    Download
                                </a>
                            </div>
                        </div>
                        @endif

                        {{-- Bukti Pembayaran Section - Fixed Logic --}}
                        @if($order->payment->proof_file)
                        <div class="mb-3">
                            <h6 class="mb-3">
                                <i class="fas fa-receipt me-2"></i>
                                Bukti Pembayaran:
                            </h6>

                            <div class="proof-payment-container p-3 bg-light rounded border">
                                <div class="text-center mb-3">
                                    <img src="{{ Storage::url($order->payment->proof_file) }}"
                                         alt="Bukti Pembayaran"
                                         class="img-fluid rounded shadow-sm"
                                         style="cursor: pointer; max-height: 250px; border: 2px solid #dee2e6;"
                                         onclick="window.open('{{ Storage::url($order->payment->proof_file) }}', '_blank')">
                                </div>

                                <div class="text-center mb-3">
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Klik gambar untuk memperbesar
                                    </small>
                                </div>

                                {{-- TOMBOL VERIFIKASI / TOLAK - Fixed Logic --}}
                                <div class="verification-actions">
                                    @if(!$order->payment->is_verified)
                                        {{-- Alert Menunggu Verifikasi --}}
                                        <div class="alert alert-warning mb-3">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                                                <div>
                                                    <strong>Menunggu Verifikasi!</strong>
                                                    <br>
                                                    <small>Bukti pembayaran sudah diupload oleh pelanggan. Silakan verifikasi pembayaran.</small>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Tombol Aksi --}}
                                        <div class="d-grid gap-2">
                                            {{-- TOMBOL VERIFIKASI PEMBAYARAN - FIXED WITH PATCH METHOD --}}
                                            <form method="POST" action="{{ route('admin.orders.verify-payment', $order->id) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="btn btn-success w-100 verify-btn"
                                                        onclick="return confirm('Apakah Anda yakin ingin memverifikasi pembayaran ini?\n\n✅ Pembayaran akan ditandai sebagai TERVERIFIKASI\n🔄 Status pesanan akan OTOMATIS berubah ke \'Sedang Dikerjakan\'\n📧 Pelanggan akan mendapat notifikasi\n\nKlik OK untuk melanjutkan.')">
                                                    <i class="fas fa-check-circle me-2"></i>
                                                    <strong>Verifikasi Pembayaran</strong>
                                                    <br>
                                                    <small>Status akan berubah ke "Sedang Dikerjakan"</small>
                                                </button>
                                            </form>

                                            {{-- TOMBOL TOLAK PEMBAYARAN - FIXED WITH PATCH METHOD --}}
                                            <button type="button"
                                                    class="btn btn-outline-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#rejectPaymentModal">
                                                <i class="fas fa-times-circle me-2"></i>
                                                Tolak Pembayaran
                                            </button>
                                        </div>

                                    @else
                                        {{-- Alert Sudah Diverifikasi --}}
                                        <div class="alert alert-success mb-0">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-check-circle fa-2x me-3"></i>
                                                <div>
                                                    <strong>Pembayaran Terverifikasi</strong>
                                                    <br>
                                                    <small>
                                                        Diverifikasi pada {{ $order->payment->verified_at->format('d F Y, H:i') }}
                                                        @if(auth()->user() && $order->payment->verified_by)
                                                            oleh {{ \App\Models\User::find($order->payment->verified_by)->name ?? 'Admin' }}
                                                        @endif
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @else
                            {{-- Fixed Alert - Belum Ada Bukti Pembayaran --}}
                            <div class="alert alert-info">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-info-circle fa-2x me-3"></i>
                                    <div>
                                        @if($order->payment->price)
                                            <strong>Menunggu Upload Bukti Pembayaran</strong>
                                            <br>
                                            <small>Invoice sudah dibuat dengan harga Rp {{ number_format($order->payment->price, 0, ',', '.') }}</small>
                                            <br>
                                            <small class="text-muted">Pelanggan perlu mengupload bukti pembayaran melalui aplikasi mobile</small>
                                        @else
                                            <strong>Invoice Belum Dibuat</strong>
                                            <br>
                                            <small>Silakan buat invoice terlebih dahulu di halaman kelola pesanan</small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if($order->payment->invoice_notes)
                        <div class="mt-3">
                            <h6>Catatan Invoice:</h6>
                            <div class="bg-light p-3 rounded border">
                                <small>{{ $order->payment->invoice_notes }}</small>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Modal untuk Reject Payment - FIXED WITH PATCH METHOD --}}
        <div class="modal fade" id="rejectPaymentModal" tabindex="-1" aria-labelledby="rejectPaymentModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="rejectPaymentModalLabel">
                            <i class="fas fa-times-circle me-2"></i>
                            Tolak Pembayaran
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <form method="POST" action="{{ route('admin.orders.reject-payment', $order->id) }}">
                        @csrf
                        @method('PATCH')
                        <div class="modal-body">
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Perhatian!</strong> Menolak pembayaran akan:
                                <ul class="mb-0 mt-2">
                                    <li>Mengubah status pesanan kembali ke "Menunggu Pembayaran"</li>
                                    <li>Memberitahu pelanggan untuk upload bukti pembayaran baru</li>
                                    <li>Mencatat alasan penolakan dalam sistem</li>
                                </ul>
                            </div>

                            <div class="mb-3">
                                <label for="reject_reason" class="form-label">
                                    <strong>Alasan Penolakan</strong> <span class="text-danger">*</span>
                                </label>
                                <textarea class="form-control"
                                          id="reject_reason"
                                          name="reject_reason"
                                          rows="4"
                                          placeholder="Contoh: Bukti transfer tidak jelas, nominal tidak sesuai, rekening tujuan salah, dll..."
                                          required></textarea>
                                <div class="form-text">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Alasan ini akan dikirimkan ke pelanggan via email sebagai feedback.
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="fas fa-times me-1"></i>
                                Batal
                            </button>
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-times-circle me-1"></i>
                                Tolak Pembayaran
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>

    <!-- FIXED: Updated Quick Actions Section -->
    <div class="col-md-4">
        <!-- Quick Actions -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-bolt me-2"></i>
                    Aksi Cepat
                </h5>
            </div>
            <div class="card-body">
                <a href="{{ route('admin.orders.manage', $order->id) }}" class="btn btn-primary btn-custom w-100 mb-3">
                    <i class="fas fa-edit me-2"></i>
                    Kelola Pesanan
                </a>

                @if($order->status === 'pending')
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Langkah Selanjutnya:</strong>
                        <br>
                        1. Input ukuran pelanggan
                        <br>
                        2. Berikan estimasi harga
                    </div>
                @endif

                {{-- FIXED: Quick Actions Logic untuk waiting_payment --}}
                @if($order->status === 'waiting_payment')
                    @if($order->payment && $order->payment->proof_file && !$order->payment->is_verified)
                        {{-- Bukti pembayaran sudah diupload, siap diverifikasi --}}
                        <div class="alert alert-success">
                            <div class="text-center">
                                <i class="fas fa-check fa-2x mb-2"></i>
                                <h6 class="mb-2">Siap Verifikasi!</h6>
                                <p class="mb-3 small">Bukti pembayaran sudah diupload</p>

                                {{-- FIXED WITH PATCH METHOD --}}
                                <form method="POST" action="{{ route('admin.orders.verify-payment', $order->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn btn-success btn-sm w-100 verify-btn"
                                            onclick="return confirm('Verifikasi pembayaran ini?\n\n✅ Status akan otomatis berubah ke \'Sedang Dikerjakan\'\n📧 Pelanggan akan mendapat notifikasi\n\nKlik OK untuk melanjutkan.')">
                                        <i class="fas fa-check-circle me-1"></i>
                                        Verifikasi Sekarang
                                    </button>
                                </form>
                            </div>
                        </div>
                    @elseif($order->payment && $order->payment->is_verified)
                        {{-- FIXED: Pembayaran sudah diverifikasi, status harus berubah --}}
                        <div class="alert alert-warning">
                            <div class="text-center">
                                <i class="fas fa-exclamation-triangle fa-2x mb-2 text-warning"></i>
                                <h6 class="mb-1">Status Tidak Konsisten!</h6>
                                <small class="text-muted">Pembayaran sudah diverifikasi tapi status masih "Menunggu Pembayaran"</small>
                                <br>
                                <small class="text-muted">Diverifikasi pada {{ $order->payment->verified_at->format('d/m/Y H:i') }}</small>

                                {{-- Tombol untuk update status manual - FIXED WITH PATCH METHOD --}}
                                <div class="mt-2">
                                    <form method="POST" action="{{ route('admin.orders.update-status', $order->id) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="on_progress">
                                        <button type="submit" class="btn btn-warning btn-sm">
                                            <i class="fas fa-sync me-1"></i>
                                            Perbaiki Status ke "Sedang Dikerjakan"
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @elseif($order->payment && $order->payment->price && !$order->payment->proof_file)
                        {{-- Invoice sudah dibuat tapi belum ada bukti pembayaran --}}
                        <div class="alert alert-warning">
                            <div class="text-center">
                                <i class="fas fa-clock fa-2x mb-2"></i>
                                <h6 class="mb-1">Menunggu Upload</h6>
                                <small>Pelanggan belum upload bukti pembayaran</small>
                                <br>
                                <small class="text-muted">Invoice: Rp {{ number_format($order->payment->price, 0, ',', '.') }}</small>
                            </div>
                        </div>
                    @else
                        {{-- Belum ada invoice atau payment record --}}
                        <div class="alert alert-info">
                            <div class="text-center">
                                <i class="fas fa-info-circle fa-2x mb-2"></i>
                                <h6 class="mb-1">Perlu Invoice</h6>
                                <small>Silakan buat invoice terlebih dahulu</small>
                            </div>
                        </div>
                    @endif
                @endif

                {{-- FIXED: on_progress status actions --}}
                @if($order->status === 'on_progress')
                    <div class="alert alert-primary">
                        <div class="text-center">
                            <i class="fas fa-cogs fa-2x mb-2"></i>
                            <h6 class="mb-2">Sedang Dikerjakan</h6>
                            <p class="mb-3 small">Pesanan sudah bisa diselesaikan</p>

                            @if($order->payment && $order->payment->is_verified)
                                {{-- FIXED WITH PATCH METHOD --}}
                                <form method="POST" action="{{ route('admin.orders.mark-finished', $order->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn btn-primary btn-sm w-100"
                                            onclick="return confirm('Tandai pesanan sebagai selesai?\n\n✅ Status akan berubah ke \'Selesai\'\n📧 Pelanggan akan mendapat notifikasi bahwa pesanan sudah siap diambil.\n\nKlik OK untuk melanjutkan.')">
                                        <i class="fas fa-flag-checkered me-1"></i>
                                        Tandai Selesai
                                    </button>
                                </form>
                            @else
                                <div class="alert alert-warning mt-2">
                                    <small>
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        Pembayaran belum diverifikasi. Verifikasi pembayaran terlebih dahulu.
                                    </small>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- FIXED: processing status actions (for backward compatibility) --}}
                @if($order->status === 'processing')
                    <div class="alert alert-primary">
                        <div class="text-center">
                            <i class="fas fa-cogs fa-2x mb-2"></i>
                            <h6 class="mb-2">Diproses</h6>
                            <p class="mb-3 small">Pesanan sedang dikerjakan</p>

                            @if($order->payment && $order->payment->is_verified)
                                {{-- FIXED WITH PATCH METHOD --}}
                                <form method="POST" action="{{ route('admin.orders.mark-finished', $order->id) }}" class="mb-2">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn btn-primary btn-sm w-100"
                                            onclick="return confirm('Tandai pesanan sebagai selesai?')">
                                        <i class="fas fa-flag-checkered me-1"></i>
                                        Tandai Selesai
                                    </button>
                                </form>

                                {{-- Tombol untuk update status ke 'on_progress' - FIXED WITH PATCH METHOD --}}
                                <form method="POST" action="{{ route('admin.orders.update-status', $order->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="on_progress">
                                    <button type="submit" class="btn btn-outline-info btn-sm w-100">
                                        <i class="fas fa-sync me-1"></i>
                                        Update ke "Sedang Dikerjakan"
                                    </button>
                                </form>
                            @else
                                <div class="alert alert-warning mt-2">
                                    <small>
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        Pembayaran belum diverifikasi.
                                    </small>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- FIXED: finished status display --}}
                @if($order->status === 'finished')
                    <div class="alert alert-success">
                        <div class="text-center">
                            <i class="fas fa-flag-checkered fa-2x mb-2"></i>
                            <h6 class="mb-1">Pesanan Selesai</h6>
                            <small>Siap diambil pelanggan</small>
                            @if($order->finished_at)
                                <br>
                                <small class="text-muted">Diselesaikan pada {{ \Carbon\Carbon::parse($order->finished_at)->format('d/m/Y H:i') }}</small>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- ADDED: cancelled status display --}}
                @if($order->status === 'cancelled')
                    <div class="alert alert-danger">
                        <div class="text-center">
                            <i class="fas fa-times-circle fa-2x mb-2"></i>
                            <h6 class="mb-1">Pesanan Dibatalkan</h6>
                            @if($order->cancelled_at)
                                <small class="text-muted">Dibatalkan pada {{ \Carbon\Carbon::parse($order->cancelled_at)->format('d/m/Y H:i') }}</small>
                            @endif
                            @if($order->cancel_reason)
                                <br>
                                <small class="text-muted">Alasan: {{ $order->cancel_reason }}</small>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- ADDED: Status untuk yang tidak terduga --}}
                @if(!in_array($order->status, ['pending', 'schedule_requested', 'waiting_payment', 'on_progress', 'processing', 'finished', 'cancelled']))
                    <div class="alert alert-warning">
                        <div class="text-center">
                            <i class="fas fa-question-circle fa-2x mb-2"></i>
                            <h6 class="mb-1">Status Tidak Dikenal</h6>
                            <small>Status saat ini: <strong>{{ $order->status }}</strong></small>
                            <br>
                            <small class="text-muted">Silakan hubungi developer untuk mengatasi masalah ini.</small>

                            {{-- Tombol untuk reset ke status valid - FIXED WITH PATCH METHOD --}}
                            <div class="mt-2">
                                <form method="POST" action="{{ route('admin.orders.update-status', $order->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="form-select form-select-sm mb-2">
                                        <option value="pending">Pending</option>
                                        <option value="waiting_payment">Menunggu Pembayaran</option>
                                        <option value="on_progress">Sedang Dikerjakan</option>
                                        <option value="finished">Selesai</option>
                                        <option value="cancelled">Dibatalkan</option>
                                    </select>
                                    <button type="submit" class="btn btn-warning btn-sm">
                                        <i class="fas fa-sync me-1"></i>
                                        Perbaiki Status
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Payment Status Card (Additional Info) -->
        @if($order->payment)
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-money-check-alt me-2"></i>
                    Status Pembayaran
                </h5>
            </div>
            <div class="card-body">
                @if($order->payment->price)
                    <div class="text-center mb-3">
                        <h4 class="text-primary mb-1">Rp {{ number_format($order->payment->price, 0, ',', '.') }}</h4>
                        <small class="text-muted">Total Pembayaran</small>
                    </div>

                    <div class="payment-status-timeline">
                        <!-- Invoice Created -->
                        <div class="status-item {{ $order->payment->price ? 'completed' : '' }}">
                            <div class="status-icon {{ $order->payment->price ? 'bg-success' : 'bg-secondary' }}">
                                <i class="fas fa-file-invoice"></i>
                            </div>
                            <div class="status-content">
                                <h6>Invoice Dibuat</h6>
                                <small class="text-muted">
                                    {{ $order->payment->created_at ? $order->payment->created_at->format('d/m/Y H:i') : '-' }}
                                </small>
                            </div>
                        </div>

                        <!-- Payment Proof Uploaded -->
                        <div class="status-item {{ $order->payment->proof_file ? 'completed' : '' }}">
                            <div class="status-icon {{ $order->payment->proof_file ? 'bg-success' : 'bg-secondary' }}">
                                <i class="fas fa-upload"></i>
                            </div>
                            <div class="status-content">
                                <h6>Bukti Diupload</h6>
                                <small class="text-muted">
                                    {{ $order->payment->proof_file ? 'Sudah diupload' : 'Belum diupload' }}
                                </small>
                            </div>
                        </div>

                        <!-- Payment Verified -->
                        <div class="status-item {{ $order->payment->is_verified ? 'completed' : '' }}">
                            <div class="status-icon {{ $order->payment->is_verified ? 'bg-success' : 'bg-warning' }}">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="status-content">
                                <h6>Pembayaran Verified</h6>
                                <small class="text-muted">
                                    {{ $order->payment->verified_at ? $order->payment->verified_at->format('d/m/Y H:i') : 'Belum diverifikasi' }}
                                </small>
                            </div>
                        </div>
                    </div>

                    @if($order->payment->proof_file && !$order->payment->is_verified)
                        <div class="text-center mt-3">
                            {{-- FIXED WITH PATCH METHOD --}}
                            <form method="POST" action="{{ route('admin.orders.verify-payment', $order->id) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="btn btn-success btn-sm verify-btn"
                                        onclick="return confirm('Verifikasi pembayaran ini?')">
                                    <i class="fas fa-check-circle me-1"></i>
                                    Verifikasi Pembayaran
                                </button>
                            </form>
                        </div>
                    @endif
                @else
                    <div class="text-center text-muted">
                        <i class="fas fa-exclamation-circle fa-2x mb-2"></i>
                        <p>Invoice belum dibuat</p>
                        <a href="{{ route('admin.orders.manage', $order->id) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus me-1"></i>
                            Buat Invoice
                        </a>
                    </div>
                @endif
            </div>
        </div>
        @endif

        <!-- Customer Info -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-user me-2"></i>
                    Info Pelanggan
                </h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <div class="avatar-large">
                        {{ strtoupper(substr($order->user->name, 0, 2)) }}
                    </div>
                    <h5 class="mt-2">{{ $order->user->name }}</h5>
                    <p class="text-muted">{{ $order->user->email }}</p>
                </div>

                @if($order->user->phone)
                <a href="tel:{{ $order->user->phone }}" class="btn btn-outline-success btn-custom w-100 mb-2">
                    <i class="fas fa-phone me-2"></i>
                    {{ $order->user->phone }}
                </a>
                @endif

                <a href="mailto:{{ $order->user->email }}" class="btn btn-outline-primary btn-custom w-100">
                    <i class="fas fa-envelope me-2"></i>
                    Kirim Email
                </a>
            </div>
        </div>

        <!-- Navigation -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-compass me-2"></i>
                    Navigasi
                </h5>
            </div>
            <div class="card-body">
                <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary btn-custom w-100 mb-2">
                    <i class="fas fa-arrow-left me-2"></i>
                    Kembali ke Daftar
                </a>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-primary btn-custom w-100">
                    <i class="fas fa-tachometer-alt me-2"></i>
                    Dashboard
                </a>

                {{-- Debug Refresh Button --}}
                @if(config('app.debug'))
                    <button onclick="window.location.reload()" class="btn btn-outline-info btn-custom w-100 mt-2">
                        <i class="fas fa-sync me-2"></i>
                        Refresh Data
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Enhanced Styling --}}
<style>
/* Avatar */
.avatar-large {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 1.2rem;
    margin: 0 auto;
}

/* Status badge colors */
.status-badge.status-pending {
    background: linear-gradient(135deg, #6c757d, #5a6268);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    font-weight: 600;
    box-shadow: 0 2px 10px rgba(108, 117, 125, 0.3);
}

.status-badge.status-schedule_requested {
    background: linear-gradient(135deg, #e67e22, #d35400);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    font-weight: 600;
    box-shadow: 0 2px 10px rgba(230, 126, 34, 0.3);
}

.status-badge.status-waiting_payment {
    background: linear-gradient(135deg, #f39c12, #e67e22);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    font-weight: 600;
    box-shadow: 0 2px 10px rgba(243, 156, 18, 0.3);
}

.status-badge.status-on_progress,
.status-badge.status-processing {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    font-weight: 600;
    box-shadow: 0 2px 10px rgba(52, 152, 219, 0.3);
}

.status-badge.status-finished {
    background: linear-gradient(135deg, #27ae60, #229954);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    font-weight: 600;
    box-shadow: 0 2px 10px rgba(39, 174, 96, 0.3);
}

.status-badge.status-cancelled {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    font-weight: 600;
    box-shadow: 0 2px 10px rgba(231, 76, 60, 0.3);
}

/* Animasi pulse untuk highlight perubahan */
@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); box-shadow: 0 0 20px rgba(52, 152, 219, 0.6); }
    100% { transform: scale(1); }
}

/* Enhanced button styles */
.verification-actions .btn-success {
    background: linear-gradient(135deg, #27ae60, #229954);
    border: none;
    padding: 0.75rem 1.5rem;
    font-weight: 600;
    letter-spacing: 0.5px;
    box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
    transition: all 0.3s ease;
}

.verification-actions .btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(39, 174, 96, 0.4);
}

/* Enhanced alert styles */
.alert {
    border-left: 4px solid;
    border-radius: 8px;
}

.alert-success {
    border-left-color: #27ae60;
    background: linear-gradient(135deg, #d5f4e6, #a3e9c6);
}

.alert-warning {
    border-left-color: #f39c12;
    background: linear-gradient(135deg, #fdf2e9, #f8e6d2);
}

.alert-info {
    border-left-color: #3498db;
    background: linear-gradient(135deg, #ebf3fd, #d6e9f8);
}

.alert-primary {
    border-left-color: #3498db;
    background: linear-gradient(135deg, #ebf3fd, #d6e9f8);
}

.alert-danger {
    border-left-color: #e74c3c;
    background: linear-gradient(135deg, #fdeaea, #f5c6cb);
}

/* Loading state untuk button */
.btn:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}

/* Enhanced button states */
.verify-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.verify-btn:not(:disabled):hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);
}

/* Payment Status Timeline Styles */
.payment-status-timeline {
    position: relative;
    padding-left: 1rem;
}

.payment-status-timeline::before {
    content: '';
    position: absolute;
    left: 20px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e9ecef;
}

.status-item {
    position: relative;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
}

.status-item:last-child {
    margin-bottom: 0;
}

.status-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    margin-right: 1rem;
    position: relative;
    z-index: 2;
}

.status-content h6 {
    margin-bottom: 0.25rem;
    font-size: 0.9rem;
}

.status-content small {
    font-size: 0.8rem;
}

/* Proof Payment Container */
.proof-payment-container {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

/* Verification Actions */
.verification-actions .alert {
    margin-bottom: 1rem;
}

/* Enhanced hover effects for images */
.proof-payment-container img:hover {
    transform: scale(1.02);
    transition: all 0.3s ease;
    border-color: #667eea !important;
}

/* Button animations */
.btn-custom {
    transition: all 0.3s ease;
}

.btn-custom:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

/* Debug card styling */
.border-warning {
    border-color: #f39c12 !important;
}

/* Card styling */
.card {
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
}

.card:hover {
    box-shadow: 0 4px 20px rgba(0,0,0,0.12);
}

.card-header {
    border-bottom: 1px solid #f1f3f4;
    background: white !important;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .status-badge {
        font-size: 0.75rem;
        padding: 0.3rem 0.6rem;
    }

    .alert {
        font-size: 0.9rem;
    }

    .btn-sm {
        font-size: 0.8rem;
    }
}
</style>

{{-- Enhanced JavaScript with Debugging --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Enhanced debugging for payment verification
    console.log('🔍 Admin Order Detail Page Loaded');
    console.log('Order ID: {{ $order->id }}');
    console.log('Order Status: {{ $order->status }}');
    console.log('Has Payment: {{ $order->payment ? "true" : "false" }}');

    @if($order->payment)
    console.log('Payment Price: {{ $order->payment->price ?? "null" }}');
    console.log('Payment Verified: {{ $order->payment->is_verified ? "true" : "false" }}');
    console.log('Proof File: {{ $order->payment->proof_file ? "exists" : "none" }}');
    @endif

    // FIXED: Auto-detect status inconsistency
    @if($order->payment && $order->payment->is_verified && $order->status === 'waiting_payment')
        console.warn('⚠️ STATUS INCONSISTENCY DETECTED!');
        console.warn('Payment is verified but order status is still waiting_payment');

        // Show notification
        const inconsistencyAlert = document.createElement('div');
        inconsistencyAlert.className = 'alert alert-danger position-fixed';
        inconsistencyAlert.style.cssText = 'top: 10px; right: 10px; z-index: 9999; width: 300px;';
        inconsistencyAlert.innerHTML = `
            <strong>⚠️ Status Tidak Konsisten!</strong><br>
            <small>Pembayaran sudah diverifikasi tapi status masih "Menunggu Pembayaran"</small>
            <br>
            <button class="btn btn-sm btn-warning mt-1" onclick="location.reload()">
                <i class="fas fa-sync me-1"></i>Refresh
            </button>
        `;
        document.body.appendChild(inconsistencyAlert);

        // Auto remove after 10 seconds
        setTimeout(() => {
            inconsistencyAlert.remove();
        }, 10000);
    @endif

    // Enhanced verify button handling dengan loading state
    const verifyButtons = document.querySelectorAll('.verify-btn');
    verifyButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            // Confirm dialog dengan detail info
            const confirmMessage =
                'Apakah Anda yakin ingin memverifikasi pembayaran ini?\n\n' +
                '✅ Pembayaran akan ditandai sebagai TERVERIFIKASI\n' +
                '🔄 Status pesanan akan OTOMATIS berubah ke "Sedang Dikerjakan"\n' +
                '📧 Pelanggan akan mendapat notifikasi\n\n' +
                'Detail:\n' +
                '- Order ID: {{ $order->id }}\n' +
                '- Customer: {{ $order->user->name }}\n' +
                @if($order->payment && $order->payment->price)
                '- Amount: Rp {{ number_format($order->payment->price, 0, ",", ".") }}\n' +
                @endif
                '\nKlik OK untuk melanjutkan.';

            if (!confirm(confirmMessage)) {
                e.preventDefault();
                return false;
            }

            // Show loading state
            if (this.type === 'submit') {
                const form = this.closest('form');
                const originalText = this.innerHTML;

                // Disable button and show loading
                this.disabled = true;
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Memverifikasi...';

                // Submit form dengan delay untuk UX
                setTimeout(() => {
                    form.submit();
                }, 500);
            }
        });
    });

    // Auto-refresh mechanism untuk detect perubahan status
    let refreshCount = 0;
    const maxRefresh = 5;

    function checkForUpdates() {
        if (refreshCount >= maxRefresh) {
            console.log('🔄 Max refresh attempts reached');
            return;
        }

        // Check jika ada session success yang menandakan verifikasi berhasil
        @if(session('success'))
            const successMessage = '{{ session("success") }}';
            console.log('✅ Success detected:', successMessage);

            if (successMessage.includes('verifikasi') || successMessage.includes('BERHASIL')) {
                // Highlight status badge dengan animation
                const statusBadge = document.querySelector('.status-badge');
                if (statusBadge) {
                    statusBadge.style.animation = 'pulse 2s ease-in-out 3';
                    statusBadge.style.boxShadow = '0 0 20px rgba(52, 152, 219, 0.6)';
                }

                // Auto refresh halaman setelah 3 detik untuk memastikan data sinkron
                console.log('🔄 Auto-refreshing page to sync data...');
                setTimeout(() => {
                    window.location.reload();
                }, 3000);
            }
        @endif

        refreshCount++;
    }

    // Run check immediately
    checkForUpdates();

    // Periodic refresh jika status waiting_payment untuk detect upload bukti baru
    @if($order->status === 'waiting_payment')
        setInterval(() => {
            // Silent check untuk upload bukti payment baru
            if (!document.querySelector('.modal.show')) { // Jangan refresh jika modal terbuka
                console.log('🔄 Checking for new payment proof...');
                fetch(window.location.href, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.text())
                .then(html => {
                    // Parse response untuk check apakah ada bukti payment baru
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newProofSection = doc.querySelector('.proof-payment-container');
                    const currentProofSection = document.querySelector('.proof-payment-container');

                    if (newProofSection && !currentProofSection) {
                        // Ada bukti payment baru yang diupload!
                        console.log('🆕 New payment proof detected! Refreshing page...');
                        window.location.reload();
                    }
                })
                .catch(err => console.log('Silent refresh error:', err));
            }
        }, 30000); // Check every 30 seconds
    @endif

    // Debug button untuk development
    @if(config('app.debug'))
        // Add debug button di pojok kanan atas
        const debugButton = document.createElement('button');
        debugButton.innerHTML = '🐛 Debug';
        debugButton.className = 'btn btn-sm btn-outline-info position-fixed';
        debugButton.style.cssText = 'top: 80px; right: 20px; z-index: 9999;';
        debugButton.onclick = function() {
            // Fetch debug info
            fetch('/admin/orders/{{ $order->id }}/debug-status')
                .then(response => response.json())
                .then(data => {
                    console.log('🐛 Debug Info:', data);
                    alert('Debug info logged to console. Check browser developer tools.');
                })
                .catch(err => {
                    console.error('Debug fetch error:', err);
                    alert('Debug endpoint error: ' + err.message);
                });
        };
        document.body.appendChild(debugButton);

        // Force refresh button
        const refreshButton = document.createElement('button');
        refreshButton.innerHTML = '🔄 Force Refresh';
        refreshButton.className = 'btn btn-sm btn-outline-warning position-fixed';
        refreshButton.style.cssText = 'top: 120px; right: 20px; z-index: 9999;';
        refreshButton.onclick = function() {
            if (confirm('Force refresh order data from database?')) {
                fetch('/admin/orders/{{ $order->id }}/force-refresh', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => {
                    if (response.ok) {
                        window.location.reload();
                    } else {
                        alert('Force refresh failed');
                    }
                })
                .catch(err => alert('Error: ' + err.message));
            }
        };
        document.body.appendChild(refreshButton);
    @endif

    // Enhanced error handling untuk network issues
    window.addEventListener('beforeunload', function() {
        // Clear any pending requests
        console.log('🔄 Page unloading, cleaning up...');
    });

    // Handle form submission errors
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton && !submitButton.disabled) {
                // Store original state
                const originalText = submitButton.innerHTML;
                const originalDisabled = submitButton.disabled;

                // Show loading state
                setTimeout(() => {
                    if (!submitButton.disabled) {
                        submitButton.disabled = true;
                        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    }
                }, 100);

                // Reset state after timeout (fallback)
                setTimeout(() => {
                    submitButton.disabled = originalDisabled;
                    submitButton.innerHTML = originalText;
                }, 10000);
            }
        });
    });

    // Enhanced status monitoring
    const currentStatus = '{{ $order->status }}';
    const paymentVerified = {{ $order->payment && $order->payment->is_verified ? 'true' : 'false' }};

    console.log('📊 Status Monitor:', {
        current_status: currentStatus,
        payment_verified: paymentVerified,
        expected_status: paymentVerified && currentStatus === 'waiting_payment' ? 'on_progress' : currentStatus
    });

    // Auto-fix status inconsistency (optional)
    @if($order->payment && $order->payment->is_verified && $order->status === 'waiting_payment')
        setTimeout(() => {
            if (confirm('Status tidak konsisten terdeteksi!\n\nPembayaran sudah diverifikasi tapi status masih "Menunggu Pembayaran".\n\nIngin otomatis memperbaiki status ke "Sedang Dikerjakan"?')) {
                // Auto-submit form untuk fix status
                const fixForm = document.createElement('form');
                fixForm.method = 'POST';
                fixForm.action = '{{ route("admin.orders.update-status", $order->id) }}';

                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = '{{ csrf_token() }}';
                fixForm.appendChild(csrfInput);

                const methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = '_method';
                methodInput.value = 'PATCH';
                fixForm.appendChild(methodInput);

                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = 'on_progress';
                fixForm.appendChild(statusInput);

                document.body.appendChild(fixForm);
                fixForm.submit();
            }
        }, 2000);
    @endif
});

// CSS untuk animations
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        0% { transform: scale(1); box-shadow: 0 0 0 rgba(52, 152, 219, 0.7); }
        50% { transform: scale(1.05); box-shadow: 0 0 20px rgba(52, 152, 219, 0.6); }
        100% { transform: scale(1); box-shadow: 0 0 0 rgba(52, 152, 219, 0.7); }
    }

    .status-badge {
        transition: all 0.3s ease;
    }

    .verification-actions .btn-success:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(39, 174, 96, 0.4);
    }

    .verification-actions .btn:disabled {
        opacity: 0.7;
        cursor: not-allowed;
        transform: none !important;
    }

    /* Loading spinner */
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    .fa-spinner.fa-spin {
        animation: spin 1s linear infinite;
    }

    /* Enhanced notification styles */
    .position-fixed.alert {
        animation: slideInRight 0.3s ease-out;
    }

    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
`;
document.head.appendChild(style);
</script>

{{-- Add CSRF token meta tag if not exists --}}
@if(!View::hasSection('meta'))
<meta name="csrf-token" content="{{ csrf_token() }}">
@endif

{{-- Enhanced alert handling --}}
<script>
// Enhanced alert auto-dismiss dengan progress bar
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        // Add progress bar
        const progressBar = document.createElement('div');
        progressBar.style.cssText = `
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: rgba(255,255,255,0.3);
            width: 100%;
            animation: alertProgress 5s linear;
        `;

        alert.style.position = 'relative';
        alert.style.overflow = 'hidden';
        alert.appendChild(progressBar);

        // Auto dismiss after 5 seconds
        setTimeout(() => {
            const closeBtn = alert.querySelector('.btn-close');
            if (closeBtn) {
                closeBtn.click();
            }
        }, 5000);
    });
});

// CSS untuk progress bar animation
const alertStyle = document.createElement('style');
alertStyle.textContent = `
    @keyframes alertProgress {
        from { width: 100%; }
        to { width: 0%; }
    }
`;
document.head.appendChild(alertStyle);
</script>

{{-- Design Modal for Full Screen View --}}
@if($order->design_file && in_array(strtolower(pathinfo(Storage::url($order->design_file), PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']))
<div class="modal fade" id="designModal" tabindex="-1" aria-labelledby="designModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="designModalLabel">
                    <i class="fas fa-paint-brush me-2"></i>
                    Desain dari {{ $order->user->name }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img src="{{ Storage::url($order->design_file) }}"
                     alt="Desain dari {{ $order->user->name }}"
                     class="img-fluid rounded shadow"
                     style="max-height: 80vh; width: auto;">
            </div>
            <div class="modal-footer">
                <a href="{{ Storage::url($order->design_file) }}"
                   target="_blank"
                   class="btn btn-primary">
                    <i class="fas fa-external-link-alt me-1"></i>
                    Buka di Tab Baru
                </a>
                <a href="{{ Storage::url($order->design_file) }}"
                   download="{{ basename($order->design_file) }}"
                   class="btn btn-secondary">
                    <i class="fas fa-download me-1"></i>
                    Download
                </a>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endif

@endsection
