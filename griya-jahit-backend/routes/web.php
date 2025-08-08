<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderManageController;
use App\Http\Controllers\Admin\ReportsController;

Route::get('/debug-home', function () {
    return [
        'routes' => [
            'home_exists' => Route::has('home'),
            'home_url' => Route::has('home') ? route('home') : 'Route not found',
        ],
        'urls' => [
            'url_to_root' => url('/'),
            'app_url' => config('app.url'),
            'request_root' => request()->root(),
        ],
        'view_exists' => [
            'welcome_view' => view()->exists('welcome'),
        ]
    ];
});


// Homepage route
Route::get('/', function () {
    return view('welcome');
})->name('/simple-home');

// Admin Routes
Route::prefix('admin')->name('admin.')->group(function () {

    // ===================================
    // GUEST ROUTES (Tidak perlu login)
    // ===================================
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminController::class, 'login'])->name('login.submit');
    });

    // ===================================
    // PROTECTED ADMIN ROUTES
    // ===================================
    Route::middleware(['auth', 'is_admin'])->group(function () {

        // ===================================
        // AUTHENTICATION CHECK (untuk session monitoring)
        // ===================================
        Route::get('/check-auth', function () {
            return response()->json(['authenticated' => true]);
        })->name('check-auth');

        // ===================================
        // DASHBOARD
        // ===================================
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/stats', [DashboardController::class, 'getStats'])->name('dashboard.stats');

        // ===================================
        // PROFILE MANAGEMENT
        // ===================================
        Route::get('/profile', [AdminController::class, 'profile'])->name('profile');
        Route::put('/profile', [AdminController::class, 'updateProfile'])->name('profile.update');
        Route::get('/profile/change-password', [AdminController::class, 'showChangePassword'])->name('profile.change-password');
        Route::put('/profile/change-password', [AdminController::class, 'changePassword'])->name('profile.change-password.submit');
        Route::get('/profile/info', [AdminController::class, 'getAdminInfo'])->name('profile.info');

        // ===================================
        // SETTINGS
        
        // ===================================
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');

        // ===================================
        // ORDERS MANAGEMENT - ENHANCED WITH CANCEL FEATURES
        // ===================================
        Route::prefix('orders')->name('orders.')->group(function () {

            // Basic CRUD Operations
            Route::get('/', [OrderManageController::class, 'index'])->name('index');
            Route::get('/{order}', [OrderManageController::class, 'show'])->name('show');
            Route::get('/{order}/manage', [OrderManageController::class, 'manage'])->name('manage');

            // ===============================
            // MEASUREMENT & ESTIMATION
            // ===============================
            Route::post('/{order}/measurement', [OrderManageController::class, 'storeMeasurement'])->name('measurement');
            Route::put('/{order}/measurement', [OrderManageController::class, 'updateMeasurement'])->name('measurement.update');
            Route::delete('/{order}/measurement', [OrderManageController::class, 'deleteMeasurement'])->name('measurement.delete');

            Route::post('/{order}/estimate', [OrderManageController::class, 'storeEstimate'])->name('estimate');
            Route::put('/{order}/estimate', [OrderManageController::class, 'updateEstimate'])->name('estimate.update');

            // ===============================
            // PAYMENT VERIFICATION & STATUS
            // ===============================
            Route::patch('/{order}/verify-payment', [OrderManageController::class, 'verifyPayment'])->name('verify-payment');
            Route::patch('/{order}/reject-payment', [OrderManageController::class, 'rejectPayment'])->name('reject-payment');

            // Status Management
            Route::patch('/{order}/mark-finished', [OrderManageController::class, 'markAsFinished'])->name('mark-finished');
            Route::patch('/{order}/update-status', [OrderManageController::class, 'updateStatus'])->name('update-status');

            // ===============================
            // ENHANCED: CANCEL ORDER FEATURES
            // ===============================
            Route::patch('/{order}/cancel', [OrderManageController::class, 'cancelOrder'])->name('cancel');
            Route::post('/bulk-cancel', [OrderManageController::class, 'bulkCancel'])->name('bulk-cancel');

            // ===============================
            // INVOICE MANAGEMENT
            // ===============================
            Route::get('/{order}/invoice', [OrderManageController::class, 'showInvoice'])->name('invoice.show');
            Route::get('/{order}/invoice/download', [OrderManageController::class, 'downloadInvoice'])->name('invoice.download');
            Route::post('/{order}/invoice/generate', [OrderManageController::class, 'generateInvoice'])->name('invoice.generate');
            Route::post('/{order}/invoice/regenerate', [OrderManageController::class, 'regenerateInvoice'])->name('invoice.regenerate');

            // ===============================
            // BULK OPERATIONS & EXPORT - ENHANCED
            // ===============================
            Route::post('/bulk-action', [OrderManageController::class, 'bulkAction'])->name('bulk-action');
            Route::get('/export', [OrderManageController::class, 'exportOrders'])->name('export');
            Route::post('/export', [OrderManageController::class, 'exportOrdersPost'])->name('export.post');

            // ===============================
            // API ENDPOINTS (untuk AJAX)
            // ===============================
            Route::get('/api/stats', [OrderManageController::class, 'getOrderStats'])->name('api.stats');
            Route::get('/{order}/api/details', [OrderManageController::class, 'getOrderDetails'])->name('api.details');
            Route::post('/{order}/api/notes', [OrderManageController::class, 'addNote'])->name('api.notes');

            // ===============================
            // ENHANCED: DEBUG & MONITORING ROUTES
            // ===============================
            Route::get('/{order}/debug-status', [OrderManageController::class, 'debugStatus'])->name('debug-status');
        });

        // ===================================
        // REPORTS & ANALYTICS MODULE
        // ===================================
        Route::prefix('reports')->name('reports.')->group(function () {

            // Main Reports Dashboard
            Route::get('/', [ReportsController::class, 'index'])->name('index');

            // Detailed Reports by Category
            Route::get('/orders', [ReportsController::class, 'orders'])->name('orders');
            Route::get('/payments', [ReportsController::class, 'payments'])->name('payments');
            Route::get('/revenue', [ReportsController::class, 'revenue'])->name('revenue');
            Route::get('/customers', [ReportsController::class, 'customers'])->name('customers');

            // Export Functions
            Route::get('/export/pdf', [ReportsController::class, 'exportPdf'])->name('export-pdf');
            Route::get('/export/excel', [ReportsController::class, 'exportExcel'])->name('export-excel');

            // Real-time Data API for Charts
            Route::get('/api/revenue-chart', [ReportsController::class, 'getRevenueChartData'])->name('api.revenue-chart');
            Route::get('/api/orders-chart', [ReportsController::class, 'getOrdersChartData'])->name('api.orders-chart');
            Route::get('/api/customers-chart', [ReportsController::class, 'getCustomersChartData'])->name('api.customers-chart');
            Route::get('/api/payments-chart', [ReportsController::class, 'getPaymentsChartData'])->name('api.payments-chart');

            // Advanced Analytics
            Route::get('/analytics/performance', [ReportsController::class, 'performanceAnalytics'])->name('analytics.performance');
            Route::get('/analytics/trends', [ReportsController::class, 'trendsAnalytics'])->name('analytics.trends');
            Route::get('/analytics/forecast', [ReportsController::class, 'forecastAnalytics'])->name('analytics.forecast');
        });

        // ===================================
        // USER MANAGEMENT (Optional)
        // ===================================
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [AdminController::class, 'manageUsers'])->name('index');
            Route::get('/{user}', [AdminController::class, 'showUser'])->name('show');
            Route::put('/{user}/toggle-status', [AdminController::class, 'toggleUserStatus'])->name('toggle-status');
            Route::delete('/{user}', [AdminController::class, 'deleteUser'])->name('delete');
        });

        // ===================================
        // SYSTEM MANAGEMENT
        // ===================================
        Route::prefix('system')->name('system.')->group(function () {
            Route::get('/settings', [AdminController::class, 'systemSettings'])->name('settings');
            Route::put('/settings', [AdminController::class, 'updateSystemSettings'])->name('settings.update');
            Route::get('/logs', [AdminController::class, 'systemLogs'])->name('logs');
            Route::get('/backup', [AdminController::class, 'systemBackup'])->name('backup');
            Route::post('/backup/create', [AdminController::class, 'createBackup'])->name('backup.create');
        });

        // ===================================
        // NOTIFICATIONS & ALERTS
        // ===================================
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [AdminController::class, 'notifications'])->name('index');
            Route::post('/{notification}/mark-read', [AdminController::class, 'markNotificationRead'])->name('mark-read');
            Route::post('/mark-all-read', [AdminController::class, 'markAllNotificationsRead'])->name('mark-all-read');
            Route::delete('/{notification}', [AdminController::class, 'deleteNotification'])->name('delete');
        });

        // ===================================
        // LOGOUT
        // ===================================
        Route::post('/logout', [AdminController::class, 'logout'])->name('logout');
    });
});

// ===================================
// REDIRECTS & UTILITIES
// ===================================

// Redirect admin root
Route::get('/admin', function () {
    if (auth()->check() && auth()->user()->is_admin) {
        return redirect()->route('admin.dashboard');
    }
    return redirect()->route('admin.login');
})->name('admin.index');

// ===================================
// DEBUG & DEVELOPMENT ROUTES
// ===================================
if (app()->environment(['local', 'development'])) {
    Route::prefix('debug')->name('debug.')->group(function () {
        Route::get('/logout', function () {
            \Illuminate\Support\Facades\Auth::logout();
            session()->invalidate();
            session()->regenerateToken();
            return redirect('/admin/login')->with('success', 'Sesi dihapus. Silakan login kembali.');
        })->name('logout');

        Route::get('/session', function () {
            return response()->json([
                'user' => auth()->user(),
                'is_admin' => auth()->check() ? auth()->user()->is_admin : false,
                'session' => session()->all(),
                'timestamp' => now()->toISOString(),
            ]);
        })->name('session');

        Route::get('/routes', function () {
            return response()->json([
                'routes' => collect(\Route::getRoutes())->map(function ($route) {
                    return [
                        'method' => $route->methods[0],
                        'uri' => $route->uri,
                        'name' => $route->getName(),
                        'action' => $route->getActionName(),
                    ];
                })->filter(function ($route) {
                    return str_starts_with($route['name'], 'admin.');
                })->values(),
            ]);
        })->name('routes');

        Route::get('/clear-cache', function () {
            \Artisan::call('cache:clear');
            \Artisan::call('config:clear');
            \Artisan::call('route:clear');
            \Artisan::call('view:clear');

            return response()->json([
                'message' => 'Cache cleared successfully',
                'timestamp' => now()->toISOString(),
            ]);
        })->name('clear-cache');

        // ===================================
        // ENHANCED: ORDER DEBUGGING ROUTES
        // ===================================
        Route::prefix('orders')->name('orders.')->middleware(['auth', 'is_admin'])->group(function () {
            Route::get('/{order}/debug', [OrderManageController::class, 'debugStatus'])->name('debug');
            Route::get('/test-cancel/{order}', function (\App\Models\Order $order) {
                return response()->json([
                    'order_id' => $order->id,
                    'current_status' => $order->status,
                    'can_be_cancelled' => !in_array($order->status, ['finished', 'cancelled']),
                    'cancellable_statuses' => [
                        'pending', 'schedule_requested', 'schedule_confirmed',
                        'measured', 'quoted', 'waiting_payment', 'payment_verification',
                        'paid', 'on_progress', 'processing'
                    ],
                    'payment_info' => $order->payment ? [
                        'is_verified' => $order->payment->is_verified,
                        'amount' => $order->payment->price,
                        'proof_uploaded' => !!$order->payment->proof_file
                    ] : null,
                    'user_info' => [
                        'name' => $order->user->name,
                        'email' => $order->user->email
                    ],
                    'timestamps' => [
                        'created_at' => $order->created_at,
                        'updated_at' => $order->updated_at,
                        'cancelled_at' => $order->cancelled_at
                    ]
                ]);
            })->name('test-cancel');
        });
    });
}

// ===================================
// FALLBACK ROUTES
// ===================================
Route::fallback(function () {
    return response()->view('errors.404', [], 404);
});
