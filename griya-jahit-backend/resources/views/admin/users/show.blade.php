@extends('admin.layouts.app')

@section('title', 'Detail User - ' . $user->name)
@section('page-title', 'Detail Pengguna')
@section('page-description', 'Informasi lengkap dan manajemen pengguna')

@section('page-actions')
<div class="d-flex gap-2">
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i>
        Kembali
    </a>
    @if($user->id !== auth()->id())
        <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" style="display: inline;">
            @csrf
            @method('PUT')
            <button type="submit" class="btn btn-outline-{{ $user->email_verified_at ? 'warning' : 'success' }}">
                @if($user->email_verified_at)
                    <i class="fas fa-ban me-1"></i>
                    Nonaktifkan
                @else
                    <i class="fas fa-check me-1"></i>
                    Aktifkan
                @endif
            </button>
        </form>
    @endif
</div>
@endsection

@section('content')
<div class="row">
    <!-- User Information -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-user me-2"></i>
                    Informasi Pengguna
                </h5>
            </div>
            <div class="card-body">
                <!-- User Header -->
                <div class="d-flex align-items-center mb-4 p-3 bg-light rounded">
                    <div class="avatar-circle me-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <div>
                        <h4 class="mb-1">
                            {{ $user->name }}
                            @if($user->id === auth()->id())
                                <span class="badge bg-warning ms-2">Anda</span>
                            @endif
                        </h4>
                        <p class="text-muted mb-0">{{ $user->is_admin ? 'Admin' : 'Customer' }} sejak {{ $user->created_at->format('d F Y') }}</p>
                    </div>
                </div>

                <!-- User Details -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fw-bold">Nama Lengkap</label>
                            <p class="mb-0">{{ $user->name }}</p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted fw-bold">Email</label>
                            <p class="mb-0">{{ $user->email }}</p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted fw-bold">Nomor Telepon</label>
                            <p class="mb-0">{{ $user->phone ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label text-muted fw-bold">Role</label>
                            <div>
                                @if($user->is_admin)
                                    <span class="status-badge status-finished">
                                        <i class="fas fa-user-shield me-1"></i>
                                        Admin
                                    </span>
                                @else
                                    <span class="status-badge status-on_progress">
                                        <i class="fas fa-user me-1"></i>
                                        Customer
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted fw-bold">Tanggal Bergabung</label>
                            <p class="mb-0">
                                {{ $user->created_at->format('d F Y, H:i') }}
                                <br>
                                <small class="text-muted">{{ $user->created_at->diffForHumans() }}</small>
                            </p>
                        </div>
                    </div>
                </div>

                @if($user->address)
                <div class="row">
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label text-muted fw-bold">Alamat</label>
                            <p class="mb-0">{{ $user->address }}</p>
                        </div>
                    </div>
                </div>
                @endif

                <div class="row">
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label text-muted fw-bold">Terakhir Update</label>
                            <p class="mb-0">
                                {{ $user->updated_at->format('d F Y, H:i') }}
                                <br>
                                <small class="text-muted">{{ $user->updated_at->diffForHumans() }}</small>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar Info & Actions -->
    <div class="col-md-4">
        <!-- Quick Actions -->
        @if($user->id !== auth()->id())
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-bolt me-2"></i>
                    Aksi Cepat
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-3">

                    @if(!$user->is_admin)
                        <form method="POST"
                              action="{{ route('admin.users.delete', $user) }}"
                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus user {{ $user->name }}? Tindakan ini tidak dapat dibatalkan.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="fas fa-trash me-2"></i>
                                Hapus User
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
        @endif

        <!-- Account Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-info-circle me-2"></i>
                    Informasi Akun
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label text-muted fw-bold">ID User</label>
                    <p class="mb-0">#{{ $user->id }}</p>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted fw-bold">Tipe User</label>
                    <div>
                        @if($user->is_admin)
                            <span class="badge bg-danger">Administrator</span>
                        @else
                            <span class="badge bg-info">Customer</span>
                        @endif
                    </div>
                </div>
                @if($user->email_verified_at)
                <div class="mb-3">
                    <label class="form-label text-muted fw-bold">Tanggal Verifikasi</label>
                    <p class="mb-0">
                        {{ $user->email_verified_at->format('d F Y, H:i') }}
                        <br>
                        <small class="text-muted">{{ $user->email_verified_at->diffForHumans() }}</small>
                    </p>
                </div>
                @endif
            </div>
        </div>

        <!-- User Statistics -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-pie me-2"></i>
                    Statistik
                </h5>
            </div>
            <div class="card-body">
                {{-- Uncomment when Order model is available
                <div class="row text-center">
                    <div class="col-6">
                        <div class="border-end">
                            <h4 class="text-primary mb-0">{{ $user->orders()->count() }}</h4>
                            <small class="text-muted">Total Pesanan</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <h4 class="text-success mb-0">Rp {{ number_format($user->orders()->sum('total_amount'), 0, ',', '.') }}</h4>
                        <small class="text-muted">Total Belanja</small>
                    </div>
                </div>
                --}}

                <!-- Temporary stats while Order model is not available -->
                <div class="text-center">
                    <i class="fas fa-user-tag fa-3x text-muted mb-3"></i>
                    <p class="text-muted">Statistik pesanan akan ditampilkan<br>setelah model Order tersedia</p>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Enhanced user interactions
document.addEventListener('DOMContentLoaded', function() {
    // Add confirmation for status toggle
    const toggleForms = document.querySelectorAll('form[action*="toggle-status"]');
    toggleForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const isActive = {{ $user->email_verified_at ? 'true' : 'false' }};
            const action = isActive ? 'nonaktifkan' : 'aktifkan';
            const userName = '{{ $user->name }}';

            if (!confirm(`Apakah Anda yakin ingin ${action} user ${userName}?`)) {
                e.preventDefault();
            }
        });
    });
});
</script>
@endpush
