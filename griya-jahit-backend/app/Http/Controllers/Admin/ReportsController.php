<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportsController extends Controller
{
    /**
     * Halaman utama laporan
     */
    public function index(Request $request)
    {
        // Pastikan user adalah admin (middleware sudah handle di routes)
        if (!auth()->check() || !auth()->user()->is_admin) {
            return redirect()->route('admin.login')->with('error', 'Akses ditolak.');
        }

        $dateRange = $this->getDateRange($request);
        $stats = $this->getOverallStats($dateRange);

        return view('admin.reports.index', compact('stats', 'dateRange'));
    }

    /**
     * Laporan Pesanan
     */
    public function orders(Request $request)
    {
        // Check admin access
        if (!auth()->check() || !auth()->user()->is_admin) {
            return redirect()->route('admin.login')->with('error', 'Akses ditolak.');
        }

        $dateRange = $this->getDateRange($request);
        $statusFilter = $request->input('status');

        // Query orders dengan filter - menggunakan relasi payment
        $ordersQuery = Order::with(['user', 'payment'])
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);

        if ($statusFilter) {
            $ordersQuery->where('status', $statusFilter);
        }

        $orders = $ordersQuery->orderBy('created_at', 'desc')->paginate(20);

        // Statistics
        $stats = $this->getOrderStats($dateRange, $statusFilter);

        return view('admin.reports.orders', compact('orders', 'stats', 'dateRange', 'statusFilter'));
    }

    /**
     * Laporan Pembayaran
     */
    public function payments(Request $request)
    {
        // Check admin access
        if (!auth()->check() || !auth()->user()->is_admin) {
            return redirect()->route('admin.login')->with('error', 'Akses ditolak.');
        }

        $dateRange = $this->getDateRange($request);
        $statusFilter = $request->input('status'); // verified, pending, rejected

        // Query payments dengan filter - menggunakan OrderPayment model
        $paymentsQuery = OrderPayment::with(['order', 'order.user'])
            ->whereHas('order', function($query) use ($dateRange) {
                $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
            });

        if ($statusFilter === 'verified') {
            $paymentsQuery->where('is_verified', true);
        } elseif ($statusFilter === 'pending') {
            $paymentsQuery->where('is_verified', false)->whereNotNull('proof_file');
        } elseif ($statusFilter === 'rejected') {
            $paymentsQuery->whereNotNull('rejected_at');
        }

        $payments = $paymentsQuery->orderBy('created_at', 'desc')->paginate(20);

        // Statistics
        $stats = $this->getPaymentStats($dateRange);

        return view('admin.reports.payments', compact('payments', 'stats', 'dateRange', 'statusFilter'));
    }

    /**
     * Laporan Pendapatan
     */
    public function revenue(Request $request)
    {
        // Check admin access
        if (!auth()->check() || !auth()->user()->is_admin) {
            return redirect()->route('admin.login')->with('error', 'Akses ditolak.');
        }

        $dateRange = $this->getDateRange($request);
        $groupBy = $request->input('group_by', 'month'); // day, week, month, year

        // Revenue statistics
        $revenueStats = $this->getRevenueStats($dateRange, $groupBy);

        // Top customers
        $topCustomers = $this->getTopCustomers($dateRange);

        // Revenue by status
        $revenueByStatus = $this->getRevenueByStatus($dateRange);

        return view('admin.reports.revenue', compact(
            'revenueStats',
            'topCustomers',
            'revenueByStatus',
            'dateRange',
            'groupBy'
        ));
    }

    /**
     * Laporan Pelanggan
     */
    public function customers(Request $request)
    {
        // Check admin access
        if (!auth()->check() || !auth()->user()->is_admin) {
            return redirect()->route('admin.login')->with('error', 'Akses ditolak.');
        }

        $dateRange = $this->getDateRange($request);

        // Customer statistics
        $customerStats = $this->getCustomerStats($dateRange);

        // Top customers - menggunakan relasi payment
        $topCustomers = User::withCount(['orders' => function($query) use ($dateRange) {
                $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
            }])
            ->with(['orders' => function($query) use ($dateRange) {
                $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                      ->with('payment'); // Menggunakan payment relasi
            }])
            ->having('orders_count', '>', 0)
            ->orderBy('orders_count', 'desc')
            ->limit(20)
            ->get();

        // Calculate total spent for each customer
        $topCustomers->each(function($customer) {
            $customer->total_spent = $customer->orders->sum(function($order) {
                return $order->payment && $order->payment->is_verified ? $order->payment->price : 0;
            });
        });

        return view('admin.reports.customers', compact('customerStats', 'topCustomers', 'dateRange'));
    }

    /**
     * Export laporan ke PDF
     */
    public function exportPdf(Request $request)
    {
        // Check admin access
        if (!auth()->check() || !auth()->user()->is_admin) {
            return redirect()->route('admin.login')->with('error', 'Akses ditolak.');
        }

        $type = $request->input('type', 'orders'); // orders, payments, revenue, customers
        $dateRange = $this->getDateRange($request);

        $data = [];
        $viewName = '';

        switch ($type) {
            case 'orders':
                $data = $this->getOrdersForExport($dateRange);
                $viewName = 'admin.reports.exports.orders';
                break;
            case 'payments':
                $data = $this->getPaymentsForExport($dateRange);
                $viewName = 'admin.reports.exports.payments';
                break;
            case 'revenue':
                $data = $this->getRevenueForExport($dateRange);
                $viewName = 'admin.reports.exports.revenue';
                break;
            case 'customers':
                $data = $this->getCustomersForExport($dateRange);
                $viewName = 'admin.reports.exports.customers';
                break;
        }

        // Simple HTML export jika PDF library belum diinstall
        //return view($viewName, compact('data', 'dateRange', 'type'));

        // Uncomment jika sudah install dompdf

        $pdf = Pdf::loadView($viewName, compact('data', 'dateRange', 'type'));
        $filename = "laporan_{$type}_" . $dateRange['start']->format('Y-m-d') . "_to_" . $dateRange['end']->format('Y-m-d') . ".pdf";
        return $pdf->download($filename);

    }

    /**
     * Export laporan ke Excel
     */
    public function exportExcel(Request $request)
    {
        // Check admin access
        if (!auth()->check() || !auth()->user()->is_admin) {
            return redirect()->route('admin.login')->with('error', 'Akses ditolak.');
        }

        $type = $request->input('type', 'orders');
        $dateRange = $this->getDateRange($request);

        // Implementation menggunakan Laravel Excel
        return Excel::download(new OrdersExport($dateRange), 'laporan.xlsx');

        //return redirect()->back()->with('info', 'Fitur export Excel sedang dalam pengembangan.');
    }

    /**
     * API: Get revenue chart data
     */
    public function getRevenueChartData(Request $request)
    {
        // Check admin access
        if (!auth()->check() || !auth()->user()->is_admin) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $dateRange = $this->getDateRange($request);
        $groupBy = $request->input('group_by', 'month');

        $data = $this->getRevenueStats($dateRange, $groupBy);

        return response()->json([
            'success' => true,
            'data' => $data,
            'dateRange' => $dateRange
        ]);
    }

    /**
     * API: Get orders chart data
     */
    public function getOrdersChartData(Request $request)
    {
        // Check admin access
        if (!auth()->check() || !auth()->user()->is_admin) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $dateRange = $this->getDateRange($request);
        $stats = $this->getOrderStats($dateRange);

        return response()->json([
            'success' => true,
            'data' => $stats,
            'dateRange' => $dateRange
        ]);
    }

    /**
     * API: Get customers chart data
     */
    public function getCustomersChartData(Request $request)
    {
        // Check admin access
        if (!auth()->check() || !auth()->user()->is_admin) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $dateRange = $this->getDateRange($request);
        $stats = $this->getCustomerStats($dateRange);

        return response()->json([
            'success' => true,
            'data' => $stats,
            'dateRange' => $dateRange
        ]);
    }

    /**
     * API: Get payments chart data
     */
    public function getPaymentsChartData(Request $request)
    {
        // Check admin access
        if (!auth()->check() || !auth()->user()->is_admin) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $dateRange = $this->getDateRange($request);
        $stats = $this->getPaymentStats($dateRange);

        return response()->json([
            'success' => true,
            'data' => $stats,
            'dateRange' => $dateRange
        ]);
    }

    /**
     * Get date range dari request
     */
    private function getDateRange(Request $request)
    {
        $period = $request->input('period', 'month');
        $customStart = $request->input('start_date');
        $customEnd = $request->input('end_date');

        if ($period === 'custom' && $customStart && $customEnd) {
            return [
                'start' => Carbon::parse($customStart)->startOfDay(),
                'end' => Carbon::parse($customEnd)->endOfDay(),
                'period' => 'custom'
            ];
        }

        switch ($period) {
            case 'today':
                return [
                    'start' => Carbon::today(),
                    'end' => Carbon::today()->endOfDay(),
                    'period' => 'today'
                ];
            case 'week':
                return [
                    'start' => Carbon::now()->startOfWeek(),
                    'end' => Carbon::now()->endOfWeek(),
                    'period' => 'week'
                ];
            case 'month':
                return [
                    'start' => Carbon::now()->startOfMonth(),
                    'end' => Carbon::now()->endOfMonth(),
                    'period' => 'month'
                ];
            case 'year':
                return [
                    'start' => Carbon::now()->startOfYear(),
                    'end' => Carbon::now()->endOfYear(),
                    'period' => 'year'
                ];
            default:
                return [
                    'start' => Carbon::now()->startOfMonth(),
                    'end' => Carbon::now()->endOfMonth(),
                    'period' => 'month'
                ];
        }
    }

    /**
     * Get overall statistics - menggunakan relasi payment
     */
    private function getOverallStats($dateRange)
    {
        $totalOrders = Order::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])->count();

        $totalRevenue = OrderPayment::where('is_verified', true)
            ->whereHas('order', function($query) use ($dateRange) {
                $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
            })
            ->sum('price') ?? 0;

        $pendingPayments = OrderPayment::where('is_verified', false)
            ->whereNotNull('proof_file')
            ->whereHas('order', function($query) use ($dateRange) {
                $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
            })
            ->count();

        $newCustomers = User::where('is_admin', false)
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        return compact('totalOrders', 'totalRevenue', 'pendingPayments', 'newCustomers');
    }

    /**
     * Get order statistics
     */
    private function getOrderStats($dateRange, $statusFilter = null)
    {
        $baseQuery = Order::whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);

        if ($statusFilter) {
            $baseQuery->where('status', $statusFilter);
        }

        $total = $baseQuery->count();

        $statusCounts = Order::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return compact('total', 'statusCounts');
    }

    /**
     * Get payment statistics - menggunakan OrderPayment
     */
    private function getPaymentStats($dateRange)
    {
        $baseQuery = OrderPayment::whereHas('order', function($query) use ($dateRange) {
            $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
        });

        $total = $baseQuery->count();
        $verified = $baseQuery->where('is_verified', true)->count();
        $pending = $baseQuery->where('is_verified', false)->whereNotNull('proof_file')->count();
        $rejected = $baseQuery->whereNotNull('rejected_at')->count();

        $totalAmount = $baseQuery->where('is_verified', true)->sum('price') ?? 0;
        $pendingAmount = $baseQuery->where('is_verified', false)->whereNotNull('proof_file')->sum('price') ?? 0;

        return compact('total', 'verified', 'pending', 'rejected', 'totalAmount', 'pendingAmount');
    }

    /**
     * Get revenue statistics - menggunakan OrderPayment
     */
    private function getRevenueStats($dateRange, $groupBy = 'month')
    {
        $dateFormat = match($groupBy) {
            'day' => '%Y-%m-%d',
            'week' => '%Y-%u',
            'month' => '%Y-%m',
            'year' => '%Y',
            default => '%Y-%m'
        };

        return OrderPayment::where('is_verified', true)
            ->whereHas('order', function($query) use ($dateRange) {
                $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
            })
            ->select(
                DB::raw("DATE_FORMAT(created_at, '{$dateFormat}') as period"),
                DB::raw('SUM(price) as total'),
                DB::raw('COUNT(*) as count')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();
    }

    /**
     * Get top customers - menggunakan order_payments table
     */
    private function getTopCustomers($dateRange, $limit = 10)
    {
        return User::select('users.*')
            ->selectRaw('COUNT(orders.id) as orders_count')
            ->selectRaw('SUM(CASE WHEN order_payments.is_verified = 1 THEN order_payments.price ELSE 0 END) as total_spent')
            ->leftJoin('orders', 'users.id', '=', 'orders.user_id')
            ->leftJoin('order_payments', 'orders.id', '=', 'order_payments.order_id')
            ->where('users.is_admin', false)
            ->whereBetween('orders.created_at', [$dateRange['start'], $dateRange['end']])
            ->groupBy('users.id')
            ->orderBy('total_spent', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get revenue by status - menggunakan order_payments table
     */
    private function getRevenueByStatus($dateRange)
    {
        return Order::select('status')
            ->selectRaw('COUNT(*) as count')
            ->selectRaw('SUM(CASE WHEN order_payments.is_verified = 1 THEN order_payments.price ELSE 0 END) as revenue')
            ->leftJoin('order_payments', 'orders.id', '=', 'order_payments.order_id')
            ->whereBetween('orders.created_at', [$dateRange['start'], $dateRange['end']])
            ->groupBy('status')
            ->get();
    }

    /**
     * Get customer statistics
     */
    private function getCustomerStats($dateRange)
    {
        $newCustomers = User::where('is_admin', false)
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        $returningCustomers = User::where('is_admin', false)
            ->whereHas('orders', function($query) use ($dateRange) {
                $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
            })
            ->withCount(['orders' => function($query) use ($dateRange) {
                $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
            }])
            ->having('orders_count', '>', 1)
            ->count();

        return compact('newCustomers', 'returningCustomers');
    }

    /**
     * Get orders data for export - menggunakan payment relasi
     */
    private function getOrdersForExport($dateRange)
    {
        return Order::with(['user', 'payment'])
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get payments data for export - menggunakan OrderPayment
     */
    private function getPaymentsForExport($dateRange)
    {
        return OrderPayment::with(['order', 'order.user'])
            ->whereHas('order', function($query) use ($dateRange) {
                $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get revenue data for export
     */
    private function getRevenueForExport($dateRange)
    {
        return [
            'stats' => $this->getOverallStats($dateRange),
            'revenue_trend' => $this->getRevenueStats($dateRange, 'month'),
            'top_customers' => $this->getTopCustomers($dateRange),
            'revenue_by_status' => $this->getRevenueByStatus($dateRange)
        ];
    }

    /**
     * Get customers data for export
     */
    private function getCustomersForExport($dateRange)
    {
        return [
            'stats' => $this->getCustomerStats($dateRange),
            'top_customers' => $this->getTopCustomers($dateRange, 50)
        ];
    }
}
