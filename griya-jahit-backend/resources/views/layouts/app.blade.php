<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Admin Panel') - {{ config('app.name', 'Griya Jahit') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Figtree', sans-serif;
            background: #f8f9fa;
            overflow-x: hidden;
        }

        .navbar-brand {
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Sidebar Styles */
        .sidebar {
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }

        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.75rem 1rem;
            border-radius: 0.375rem;
            margin-bottom: 0.25rem;
            transition: all 0.3s ease;
            border: none;
            background: transparent;
            text-decoration: none;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
            text-decoration: none;
        }

        .sidebar .nav-link i {
            width: 20px;
            margin-right: 0.5rem;
        }

        .sidebar hr {
            border-color: rgba(255, 255, 255, 0.2);
            margin: 1rem 0;
        }

        .sidebar .navbar-brand {
            color: white !important;
            background: none !important;
            -webkit-text-fill-color: white !important;
        }

        /* Main content styles */
        .main-content {
            margin-left: 250px;
            min-height: 100vh;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
        }

        /* Page header */
        .page-header {
            background: white;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid #dee2e6;
            margin-bottom: 2rem;
        }

        .page-title {
            color: #2c3e50;
            margin-bottom: 0;
            font-weight: 600;
        }

        /* Card styles - menggunakan style yang sudah ada */
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        .card-header {
            background-color: white;
            border-bottom: 1px solid #f1f3f4;
            font-weight: 600;
            color: #2c3e50;
            border-radius: 15px 15px 0 0 !important;
        }

        /* Button styles - menggunakan style yang sudah ada */
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            padding: 0.75rem 2rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-sm {
            padding: 0.375rem 1rem;
            border-radius: 15px;
        }

        .btn-custom {
            border-radius: 8px !important;
        }

        /* Table styles */
        .table {
            margin-bottom: 0;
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

        .table-hover tbody tr:hover {
            background-color: rgba(102, 126, 234, 0.05);
        }

        /* Badge styles */
        .badge {
            font-size: 0.75em;
            font-weight: 500;
            border-radius: 12px;
        }

        /* Alert styles */
        .alert {
            border: none;
            border-radius: 15px;
            border-left: 4px solid;
        }

        .alert-success {
            border-left-color: #27ae60;
            background-color: rgba(39, 174, 96, 0.1);
            color: #155724;
        }

        .alert-danger {
            border-left-color: #e74c3c;
            background-color: rgba(231, 76, 60, 0.1);
            color: #721c24;
        }

        .alert-warning {
            border-left-color: #f39c12;
            background-color: rgba(243, 156, 18, 0.1);
            color: #856404;
        }

        /* Statistics cards with gradient backgrounds */
        .card.bg-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        }

        .card.bg-success {
            background: linear-gradient(135deg, #27ae60, #229954) !important;
        }

        .card.bg-info {
            background: linear-gradient(135deg, #3498db, #2980b9) !important;
        }

        .card.bg-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22) !important;
        }

        .card.bg-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b) !important;
        }

        /* Avatar styles */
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

        /* Form styles */
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #dee2e6;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        /* Status badge styles */
        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
        }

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

        /* Button group styles */
        .btn-group .btn {
            border-radius: 8px !important;
            margin: 0 2px;
        }

        /* Pagination styles */
        .pagination {
            --bs-pagination-border-radius: 15px;
        }

        .pagination .page-link {
            border-radius: 8px !important;
            margin: 0 2px;
            border: none;
            color: #667eea;
        }

        .pagination .page-link:hover {
            background-color: #667eea;
            color: white;
            transform: translateY(-1px);
        }

        .pagination .page-item.active .page-link {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }

        /* Table responsive */
        .table-responsive {
            border-radius: 0 0 15px 15px;
        }

        /* Empty state */
        .empty-state {
            padding: 2rem;
        }

        /* Content padding */
        .content-wrapper {
            padding: 0 2rem 2rem 2rem;
        }

        /* Responsive styles */
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -250px;
            }

            .sidebar.show {
                margin-left: 0;
            }

            .main-content {
                margin-left: 0;
            }

            .mobile-toggle {
                display: block !important;
            }

            .content-wrapper {
                padding: 0 1rem 1rem 1rem;
            }

            .page-header {
                padding: 1rem;
            }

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

        @media (min-width: 769px) {
            .mobile-toggle {
                display: none !important;
            }
        }

        /* Loading animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Custom scrollbar */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }

        /* Authentication error styles */
        .auth-error {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }

        .auth-error .btn {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            margin-top: 0.5rem;
        }

        .auth-error .btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
    </style>

    @stack('styles')
</head>

<body>
    <!-- Check if user is authenticated -->
    @auth
        <!-- Mobile toggle button -->
        <button class="btn btn-primary mobile-toggle position-fixed"
                style="top: 10px; left: 10px; z-index: 1001; display: none;"
                onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>

        <div class="d-flex">
            <!-- Sidebar -->
            <div class="sidebar">
                <div class="p-3">
                    <h4 class="text-white mb-4 navbar-brand">
                        <i class="fas fa-cut me-2"></i>
                        Griya Jahit
                    </h4>
                    <nav class="nav flex-column">
                        <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                           href="{{ route('admin.dashboard') }}">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                        <a class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}"
                           href="{{ route('admin.orders.index') }}">
                            <i class="fas fa-shopping-cart"></i>
                            Kelola Pesanan
                        </a>
                        <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}"
                           href="{{ route('admin.users.index') }}">
                            <i class="fas fa-users"></i>
                            Kelola Pengguna
                        </a>
                        <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}"
                           href="#">
                            <i class="fas fa-chart-bar"></i>
                            Laporan
                        </a>
                        <hr class="text-white">
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="nav-link border-0 bg-transparent w-100 text-start">
                                <i class="fas fa-sign-out-alt"></i>
                                Logout
                            </button>
                        </form>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="main-content flex-grow-1">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="page-title">@yield('page-title', 'Admin Panel')</h1>
                            @if(View::hasSection('page-description'))
                                <p class="text-muted mb-0">@yield('page-description')</p>
                            @endif
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="navbar-text me-3">
                                <i class="fas fa-user-circle me-1"></i>
                                {{ auth()->user()->name ?? 'Unknown User' }}
                            </span>
                            @if(View::hasSection('page-actions'))
                                @yield('page-actions')
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Content -->
                <div class="content-wrapper">
                    <!-- Success/Error Messages -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            {{ session('warning') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>
        </div>

    @else
    <div class="container-fluid vh-100 d-flex align-items-center justify-content-center">
    <div class="col-md-6">
        <div class="auth-error">
            <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
            <h3>Access Denied</h3>
            <p class="mb-3">You are not authenticated or your session has expired. Please log in to access the admin panel.</p>
            <a href="{{ route('admin.login') }}" class="btn btn-outline-light">
                <i class="fas fa-sign-in-alt me-2"></i>
                Login to Admin Panel
            </a>
            <a href="/simple-home" class="btn btn-outline-light ms-2">
                <i class="fas fa-home me-2"></i>
                Back to Home
            </a>
        </div>
    </div>
</div>
    @endauth

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JavaScript -->
    <script>
        // Mobile sidebar toggle
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('show');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.querySelector('.sidebar');
            const toggle = document.querySelector('.mobile-toggle');

            if (window.innerWidth <= 768 &&
                !sidebar.contains(e.target) &&
                !toggle.contains(e.target) &&
                sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        });

        // Auto-close alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert[data-bs-dismiss="alert"]');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });

        // Form loading states
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(function(form) {
                form.addEventListener('submit', function() {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn && !submitBtn.disabled) {
                        const originalText = submitBtn.innerHTML;
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="loading"></span> Loading...';

                        // Re-enable after 10 seconds as fallback
                        setTimeout(function() {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalText;
                        }, 10000);
                    }
                });
            });
        });

        // Confirmation dialogs
        function confirmDelete(message) {
            return confirm(message || 'Apakah Anda yakin ingin menghapus item ini?');
        }

        // Enhanced hover effects for cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card:not(.bg-primary):not(.bg-success):not(.bg-info):not(.bg-warning):not(.bg-danger)');
            cards.forEach(function(card) {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });

        // Auto-redirect to login if session expires during page interaction
        @auth
        document.addEventListener('DOMContentLoaded', function() {
            // Check authentication status periodically
            setInterval(function() {
                fetch('{{ route('admin.check-auth') }}', {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => {
                    if (!response.ok || response.status === 401) {
                        window.location.href = '{{ route('admin.login') }}';
                    }
                })
                .catch(() => {
                    // Network error - could be connectivity issue
                    console.log('Unable to verify authentication status');
                });
            }, 300000); // Check every 5 minutes
        });
        @endauth
    </script>

    @stack('scripts')
</body>
</html>
