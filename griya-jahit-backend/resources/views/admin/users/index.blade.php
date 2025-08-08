@extends('admin.layouts.app')

@section('title', 'Kelola Pengguna')
@section('page-title', 'Kelola Pengguna')
@section('page-description', 'Manajemen data pengguna admin dan customer')

@section('content')
<!-- Stats Overview -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-1">{{ $users->total() }}</h4>
                        <p class="mb-0">Total Pengguna</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-users fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-1">{{ \App\Models\User::where('is_admin', 1)->count() }}</h4>
                        <p class="mb-0">Admin</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-user-shield fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-1">{{ \App\Models\User::where('is_admin', 0)->count() }}</h4>
                        <p class="mb-0">Customer</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-user fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-1">{{ \App\Models\User::whereNotNull('email_verified_at')->count() }}</h4>
                        <p class="mb-0">Aktif</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-user-check fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters and Search -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.users.index') }}" class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label">Cari Pengguna</label>
                        <input type="text" class="form-control" id="search" name="search"
                               value="{{ request('search') }}" placeholder="Nama atau email...">
                    </div>
                    <div class="col-md-3">
                        <label for="role" class="form-label">Role</label>
                        <select class="form-select" id="role" name="role">
                            <option value="">Semua Role</option>
                            <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="customer" {{ request('role') === 'customer' ? 'selected' : '' }}>Customer</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="sort_by" class="form-label">Urutkan</label>
                        <select class="form-select" id="sort_by" name="sort_by">
                            <option value="created_at" {{ request('sort_by') === 'created_at' ? 'selected' : '' }}>Tanggal Daftar</option>
                            <option value="name" {{ request('sort_by') === 'name' ? 'selected' : '' }}>Nama</option>
                            <option value="email" {{ request('sort_by') === 'email' ? 'selected' : '' }}>Email</option>
                            <option value="role" {{ request('sort_by') === 'role' ? 'selected' : '' }}>Role</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search me-1"></i> Filter
                        </button>
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-refresh me-1"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Users Table -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-users me-2"></i>
                    Daftar Pengguna
                    <span class="badge bg-primary ms-2">{{ $users->total() }}</span>
                </h5>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary btn-sm btn-custom" onclick="window.location.reload()">
                        <i class="fas fa-refresh"></i>
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="usersTable">
                        <thead class="table-light">
                            <tr>
                                <th>
                                    <input type="checkbox" class="form-check-input" id="selectAll">
                                </th>
                                <th>Pengguna</th>
                                <th>Email</th>
                                <th>Telepon</th>
                                <th>Role</th>
                                <th>Tanggal Daftar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                            <tr>
                                <td>
                                    <input type="checkbox" class="form-check-input user-checkbox" value="{{ $user->id }}">
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle me-2">
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <strong>{{ $user->name }}</strong>
                                            @if($user->id === auth()->id())
                                                <span class="badge bg-warning ms-1">Anda</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->phone ?? '-' }}</td>
                                <td>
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
                                </td>
                                <td>
                                    <strong>{{ $user->created_at->format('d/m/Y') }}</strong>
                                    <br>
                                    <small class="text-muted">{{ $user->created_at->diffForHumans() }}</small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('admin.users.show', $user) }}"
                                           class="btn btn-sm btn-outline-primary btn-custom"
                                           title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        @if($user->id !== auth()->id())

                                            @if(!$user->is_admin)
                                                <form method="POST"
                                                      action="{{ route('admin.users.delete', $user) }}"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus user {{ $user->name }}?')"
                                                      style="display: inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger btn-custom"
                                                            title="Hapus User">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">Belum ada pengguna</h5>
                                        <p class="text-muted">Data pengguna akan muncul di sini</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($users->hasPages())
            <div class="card-footer bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted">
                            Menampilkan {{ $users->firstItem() ?? 0 }} - {{ $users->lastItem() ?? 0 }}
                            dari {{ $users->total() }} pengguna
                        </small>
                    </div>
                    <div>
                        {{ $users->withQueryString()->links() }}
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
                    <span id="selectedCount">0 pengguna dipilih</span>
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="bulkAction('export')">
                            <i class="fas fa-download me-1"></i>
                            Export
                        </button>
                        <button type="button" class="btn btn-outline-warning btn-sm" onclick="bulkAction('toggle-status')">
                            <i class="fas fa-edit me-1"></i>
                            Toggle Status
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

@endsection

@push('scripts')
<script>
// Select All Functionality
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = this.checked;
    });
    updateBulkActions();
});

// Individual checkbox change
document.querySelectorAll('.user-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', updateBulkActions);
});

function updateBulkActions() {
    const selected = document.querySelectorAll('.user-checkbox:checked');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');

    if (selected.length > 0) {
        bulkActions.style.display = 'block';
        selectedCount.textContent = `${selected.length} pengguna dipilih`;
    } else {
        bulkActions.style.display = 'none';
    }

    // Update select all checkbox
    const selectAll = document.getElementById('selectAll');
    const allCheckboxes = document.querySelectorAll('.user-checkbox');
    selectAll.checked = selected.length === allCheckboxes.length;
    selectAll.indeterminate = selected.length > 0 && selected.length < allCheckboxes.length;
}

// Bulk Actions
function bulkAction(action) {
    const selected = Array.from(document.querySelectorAll('.user-checkbox:checked')).map(cb => cb.value);

    if (selected.length === 0) {
        alert('Pilih pengguna terlebih dahulu');
        return;
    }

    switch(action) {
        case 'export':
            exportSelected(selected);
            break;
        case 'toggle-status':
            if (confirm(`Yakin ingin mengubah status ${selected.length} pengguna?`)) {
                toggleStatusBulk(selected);
            }
            break;
        case 'delete':
            if (confirm(`Yakin ingin menghapus ${selected.length} pengguna?`)) {
                deleteSelected(selected);
            }
            break;
    }
}

function exportSelected(userIds) {
    // Create form and submit to export endpoint
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/admin/users/export';

    // Add CSRF token
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = '_token';
    csrfInput.value = csrfToken;
    form.appendChild(csrfInput);

    // Add user IDs
    userIds.forEach(id => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'user_ids[]';
        input.value = id;
        form.appendChild(input);
    });

    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

// Search functionality
let searchTimeout;
document.getElementById('search').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        this.form.submit();
    }, 500);
});

// Role filter quick change
document.getElementById('role').addEventListener('change', function() {
    this.form.submit();
});

// Sort change
document.getElementById('sort_by').addEventListener('change', function() {
    this.form.submit();
});
</script>
@endpush
