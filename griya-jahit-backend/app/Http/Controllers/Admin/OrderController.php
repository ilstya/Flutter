<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class OrderController extends Controller
{
    /**
     * Constructor - pastikan user adalah admin
     */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!auth()->check() || !auth()->user()->is_admin) {
                return redirect()->route('admin.login')->with('error', 'Akses ditolak. Anda harus login sebagai admin.');
            }
            return $next($request);
        });
    }

    /**
     * Tampilkan daftar semua pesanan
     */
    public function index(Request $request)
{
    $query = Order::with(['user', 'payment'])->orderBy('created_at', 'desc');

    // Filter by status
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // Filter by date range
    if ($request->filled('date_from')) {
        $query->whereDate('created_at', '>=', $request->date_from);
    }

    if ($request->filled('date_to')) {
        $query->whereDate('created_at', '<=', $request->date_to);
    }

    // Search by ID, name, or email
    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function ($q) use ($search) {
            if (is_numeric($search)) {
                $q->where('id', $search); // Cari ID secara tepat
            }

            $q->orWhereHas('user', function ($userQuery) use ($search) {
                $userQuery->where('name', 'like', "%{$search}%")
                          ->orWhere('email', 'like', "%{$search}%");
            });
        });
    }

    $orders = $query->paginate(20)->appends($request->all()); // Penting agar filter tetap aktif di pagination

    return view('admin.orders.index', compact('orders'));
}

    /**
     * Tampilkan detail pesanan
     */
    public function show($id)
    {
        $order = Order::with(['user', 'payment', 'measurement'])
            ->findOrFail($id);

        return view('admin.orders.show', compact('order'));
    }

    /**
     * Tampilkan halaman kelola pesanan (input ukuran, harga, dll)
     */
    public function manage($id)
    {
        $order = Order::with(['user', 'payment', 'measurement'])
            ->findOrFail($id);

        return view('admin.orders.manage', compact('order'));
    }

    /**
     * FIXED: VERIFIKASI PEMBAYARAN - Dengan handling yang lebih robust
     */
    public function verifyPayment(Request $request, $id)
    {
        try {
            // Start transaction dengan retry mechanism
            return DB::transaction(function () use ($id) {
                // Lock row untuk mencegah concurrent updates
                $order = Order::with(['payment', 'user'])
                    ->lockForUpdate()
                    ->findOrFail($id);

                // VALIDASI 1: Payment harus ada
                if (!$order->payment) {
                    throw new \Exception('Data pembayaran tidak ditemukan! Silakan buat invoice terlebih dahulu.');
                }

                // VALIDASI 2: Sudah diverifikasi sebelumnya
                if ($order->payment->is_verified) {
                    throw new \Exception('Pembayaran sudah diverifikasi sebelumnya pada ' .
                           $order->payment->verified_at->format('d F Y, H:i'));
                }

                // VALIDASI 3: Bukti pembayaran harus ada
                if (!$order->payment->proof_file) {
                    throw new \Exception('Bukti pembayaran belum diupload oleh pelanggan! Tidak dapat memverifikasi.');
                }

                // VALIDASI 4: File bukti pembayaran harus benar-benar ada
                if (!Storage::exists($order->payment->proof_file)) {
                    throw new \Exception('File bukti pembayaran tidak ditemukan di storage! Minta pelanggan upload ulang.');
                }

                // VALIDASI 5: Harga harus sudah ditentukan
                if (!$order->payment->price || $order->payment->price <= 0) {
                    throw new \Exception('Harga pembayaran belum ditentukan! Silakan set harga terlebih dahulu.');
                }

                // Simpan status lama untuk logging dan rollback
                $oldStatus = $order->status;
                $oldPaymentStatus = $order->payment->is_verified;

                // UPDATE PAYMENT dengan explicit values
                $paymentUpdateData = [
                    'is_verified' => true,
                    'verified_at' => Carbon::now(),
                    'verified_by' => auth()->id(),
                    'reject_reason' => null, // Clear reject reason jika ada
                    'rejected_at' => null,
                    'rejected_by' => null,
                    'updated_at' => Carbon::now()
                ];

                $paymentUpdateResult = $order->payment->update($paymentUpdateData);

                if (!$paymentUpdateResult) {
                    throw new \Exception('Gagal mengupdate status pembayaran! Database error.');
                }

                // TENTUKAN STATUS BARU
                $newStatus = $this->determineNewOrderStatus($order->status);

                // UPDATE ORDER STATUS dengan explicit values
                $orderUpdateData = [
                    'status' => $newStatus,
                    'status_updated_by' => auth()->id(),
                    'updated_at' => Carbon::now()
                ];

                $orderUpdateResult = $order->update($orderUpdateData);

                if (!$orderUpdateResult) {
                    throw new \Exception('Gagal mengupdate status pesanan! Database error.');
                }

                // REFRESH MODEL untuk memastikan data terbaru
                $order->refresh();
                $order->payment->refresh();

                // FINAL VALIDATION - Pastikan perubahan benar-benar tersimpan
                if (!$order->payment->is_verified || $order->status !== $newStatus) {
                    throw new \Exception('Data inconsistency detected after update! Rolling back transaction.');
                }

                // Clear any relevant caches
                $this->clearOrderCaches($order->id);

                // LOG SUCCESS untuk audit trail
                Log::info("Payment successfully verified by admin", [
                    'order_id' => $order->id,
                    'customer_name' => $order->user->name,
                    'customer_email' => $order->user->email,
                    'admin_name' => auth()->user()->name,
                    'admin_id' => auth()->id(),
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'old_payment_verified' => $oldPaymentStatus,
                    'new_payment_verified' => true,
                    'payment_amount' => $order->payment->price,
                    'verified_at' => $order->payment->verified_at->toISOString(),
                    'timestamp' => Carbon::now()->toISOString()
                ]);

                // Return success response
                return redirect()->back()
                    ->with('success',
                        "✅ BERHASIL! Pembayaran telah diverifikasi dan status pesanan diubah dari '" .
                        $this->formatStatusDisplay($oldStatus) . "' menjadi '" .
                        $this->formatStatusDisplay($newStatus) . "'. Pelanggan akan mendapat notifikasi."
                    );

            }, 3); // Retry 3 kali jika deadlock

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error("Order not found for payment verification", [
                'order_id' => $id,
                'admin_id' => auth()->id(),
                'error' => $e->getMessage()
            ]);
            return redirect()->back()
                ->with('error', 'Pesanan tidak ditemukan!');

        } catch (\Illuminate\Database\QueryException $e) {
            Log::error("Database error during payment verification", [
                'order_id' => $id,
                'admin_id' => auth()->id(),
                'error' => $e->getMessage(),
                'sql_state' => $e->errorInfo[0] ?? null,
                'error_code' => $e->errorInfo[1] ?? null
            ]);
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan database! Coba lagi atau hubungi teknisi. Error: ' . $e->getMessage());

        } catch (\Exception $e) {
            Log::error("Unexpected error during payment verification", [
                'order_id' => $id,
                'admin_id' => auth()->id(),
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * IMPROVED: Tentukan status baru setelah pembayaran diverifikasi
     */
    private function determineNewOrderStatus($currentStatus)
    {
        switch ($currentStatus) {
            case 'pending':
            case 'schedule_requested':
            case 'waiting_payment':
            case 'processing': // Unify processing ke on_progress
                return 'on_progress'; // Status untuk "Sedang Dikerjakan"

            case 'on_progress':
                return 'on_progress'; // Tetap on_progress jika sudah

            case 'finished':
            case 'cancelled':
                // Jangan ubah status yang sudah final
                return $currentStatus;

            default:
                // Default ke on_progress jika status tidak dikenal
                Log::warning("Unknown order status encountered", [
                    'status' => $currentStatus,
                    'admin_id' => auth()->id()
                ]);
                return 'on_progress';
        }
    }

    /**
     * NEW: Clear caches terkait order
     */
    private function clearOrderCaches($orderId)
    {
        try {
            // Clear various cache keys that might be used
            Cache::forget("order.{$orderId}");
            Cache::forget("order_detail.{$orderId}");
            Cache::forget("order_payment.{$orderId}");
            Cache::tags(['orders', "order.{$orderId}"])->flush();
        } catch (\Exception $e) {
            // Silent fail untuk cache clearing
            Log::debug("Cache clearing failed for order {$orderId}: " . $e->getMessage());
        }
    }

    /**
     * IMPROVED: Tolak pembayaran dengan alasan
     */
    public function rejectPayment(Request $request, $id)
    {
        $request->validate([
            'reject_reason' => 'required|string|min:10|max:500'
        ], [
            'reject_reason.required' => 'Alasan penolakan wajib diisi',
            'reject_reason.min' => 'Alasan penolakan minimal 10 karakter',
            'reject_reason.max' => 'Alasan penolakan maksimal 500 karakter'
        ]);

        try {
            return DB::transaction(function () use ($request, $id) {
                $order = Order::with(['payment', 'user'])
                    ->lockForUpdate()
                    ->findOrFail($id);

                if (!$order->payment) {
                    throw new \Exception('Data pembayaran tidak ditemukan!');
                }

                // Update payment dengan data penolakan
                $order->payment->update([
                    'is_verified' => false,
                    'verified_at' => null,
                    'verified_by' => null,
                    'reject_reason' => $request->reject_reason,
                    'rejected_at' => Carbon::now(),
                    'rejected_by' => auth()->id(),
                    'updated_at' => Carbon::now()
                ]);

                // Update status order kembali ke waiting_payment
                $order->update([
                    'status' => 'waiting_payment',
                    'status_updated_by' => auth()->id(),
                    'updated_at' => Carbon::now()
                ]);

                // Clear caches
                $this->clearOrderCaches($order->id);

                // Log penolakan
                Log::info("Payment rejected by admin", [
                    'order_id' => $order->id,
                    'customer' => $order->user->name,
                    'admin' => auth()->user()->name,
                    'reason' => $request->reject_reason,
                    'rejected_at' => Carbon::now()
                ]);

                return redirect()->back()
                    ->with('success',
                        '❌ Pembayaran berhasil ditolak. Status pesanan dikembalikan ke "Menunggu Pembayaran". ' .
                        'Pelanggan akan mendapat notifikasi untuk mengupload bukti pembayaran yang baru.'
                    );
            });

        } catch (\Exception $e) {
            Log::error("Error rejecting payment for Order #{$id}", [
                'error' => $e->getMessage(),
                'admin' => auth()->user()->name
            ]);

            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat menolak pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * IMPROVED: Tandai pesanan sebagai selesai
     */
    public function markAsFinished(Request $request, $id)
    {
        try {
            return DB::transaction(function () use ($id) {
                $order = Order::with(['payment', 'user'])
                    ->lockForUpdate()
                    ->findOrFail($id);

                // Validasi pembayaran sudah diverifikasi
                if (!$order->payment || !$order->payment->is_verified) {
                    throw new \Exception('Pembayaran belum diverifikasi! Tidak dapat menyelesaikan pesanan.');
                }

                // Validasi status saat ini
                if (!in_array($order->status, ['on_progress', 'processing'])) {
                    throw new \Exception('Pesanan harus dalam status "Sedang Dikerjakan" untuk dapat diselesaikan!');
                }

                // Update status menjadi finished
                $order->update([
                    'status' => 'finished',
                    'finished_at' => Carbon::now(),
                    'status_updated_by' => auth()->id(),
                    'updated_at' => Carbon::now()
                ]);

                // Clear caches
                $this->clearOrderCaches($order->id);

                Log::info("Order marked as finished by admin", [
                    'order_id' => $order->id,
                    'customer' => $order->user->name,
                    'admin' => auth()->user()->name,
                    'finished_at' => Carbon::now()
                ]);

                return redirect()->back()
                    ->with('success',
                        '🎉 Pesanan berhasil ditandai sebagai selesai! Pelanggan akan mendapat notifikasi.'
                    );
            });

        } catch (\Exception $e) {
            Log::error("Error marking order as finished #{$id}", [
                'error' => $e->getMessage(),
                'admin' => auth()->user()->name
            ]);

            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat menyelesaikan pesanan: ' . $e->getMessage());
        }
    }

    /**
     * IMPROVED: Update status pesanan secara manual
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,schedule_requested,waiting_payment,on_progress,processing,finished,cancelled',
            'notes' => 'nullable|string|max:500'
        ]);

        try {
            return DB::transaction(function () use ($request, $id) {
                $order = Order::lockForUpdate()->findOrFail($id);
                $oldStatus = $order->status;

                $order->update([
                    'status' => $request->status,
                    'status_updated_by' => auth()->id(),
                    'updated_at' => Carbon::now()
                ]);

                // Jika diubah ke finished, set finished_at
                if ($request->status === 'finished' && !$order->finished_at) {
                    $order->update(['finished_at' => Carbon::now()]);
                }

                // Clear caches
                $this->clearOrderCaches($order->id);

                Log::info("Order status manually updated by admin", [
                    'order_id' => $order->id,
                    'old_status' => $oldStatus,
                    'new_status' => $request->status,
                    'notes' => $request->notes,
                    'admin' => auth()->user()->name
                ]);

                return redirect()->back()
                    ->with('success',
                        "Status pesanan berhasil diubah dari '" .
                        $this->formatStatusDisplay($oldStatus) . "' ke '" .
                        $this->formatStatusDisplay($request->status) . "'"
                    );
            });

        } catch (\Exception $e) {
            Log::error("Error updating order status #{$id}", [
                'error' => $e->getMessage(),
                'admin' => auth()->user()->name
            ]);

            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat mengubah status: ' . $e->getMessage());
        }
    }

    /**
     * IMPROVED: Cancel pesanan
     */
    public function cancelOrder(Request $request, $id)
    {
        $request->validate([
            'cancel_reason' => 'required|string|min:10|max:500'
        ]);

        try {
            return DB::transaction(function () use ($request, $id) {
                $order = Order::with('user')->lockForUpdate()->findOrFail($id);

                if ($order->status === 'cancelled') {
                    throw new \Exception('Pesanan sudah dibatalkan sebelumnya.');
                }

                if ($order->status === 'finished') {
                    throw new \Exception('Pesanan yang sudah selesai tidak dapat dibatalkan.');
                }

                $order->update([
                    'status' => 'cancelled',
                    'cancel_reason' => $request->cancel_reason,
                    'cancelled_at' => Carbon::now(),
                    'cancelled_by' => auth()->id(),
                    'status_updated_by' => auth()->id(),
                    'updated_at' => Carbon::now()
                ]);

                // Clear caches
                $this->clearOrderCaches($order->id);

                Log::info("Order cancelled by admin", [
                    'order_id' => $order->id,
                    'customer' => $order->user->name,
                    'reason' => $request->cancel_reason,
                    'admin' => auth()->user()->name
                ]);

                return redirect()->back()
                    ->with('success', 'Pesanan berhasil dibatalkan.');
            });

        } catch (\Exception $e) {
            Log::error("Error cancelling order #{$id}", [
                'error' => $e->getMessage(),
                'admin' => auth()->user()->name
            ]);

            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat membatalkan pesanan: ' . $e->getMessage());
        }
    }

    /**
     * NEW: Debug order status (hanya untuk development)
     */
    public function debugOrderStatus($id)
    {
        if (!config('app.debug')) {
            abort(404);
        }

        $order = Order::with(['payment', 'user'])->findOrFail($id);

        return response()->json([
            'order_id' => $order->id,
            'order_status' => $order->status,
            'order_updated_at' => $order->updated_at->toISOString(),
            'payment_exists' => $order->payment ? true : false,
            'payment_verified' => $order->payment ? $order->payment->is_verified : null,
            'payment_verified_at' => $order->payment ? $order->payment->verified_at?->toISOString() : null,
            'payment_verified_by' => $order->payment ? $order->payment->verified_by : null,
            'payment_price' => $order->payment ? $order->payment->price : null,
            'payment_proof_file' => $order->payment ? $order->payment->proof_file : null,
            'payment_updated_at' => $order->payment ? $order->payment->updated_at->toISOString() : null,
            'database_connection' => DB::connection()->getDatabaseName(),
            'current_timestamp' => Carbon::now()->toISOString(),
            'cache_status' => [
                'order_cached' => Cache::has("order.{$id}"),
                'order_detail_cached' => Cache::has("order_detail.{$id}"),
            ]
        ]);
    }

    /**
     * NEW: Force refresh order cache
     */
    public function forceRefreshOrder($id)
    {
        try {
            $order = Order::with(['payment', 'user', 'measurement'])->findOrFail($id);

            // Clear caches
            $this->clearOrderCaches($id);

            // Force model refresh
            $order->refresh();
            if ($order->payment) {
                $order->payment->refresh();
            }

            return redirect()->back()
                ->with('success', 'Data pesanan berhasil direfresh dari database.');

        } catch (\Exception $e) {
            Log::error("Error refreshing order #{$id}", [
                'error' => $e->getMessage(),
                'admin_id' => auth()->id()
            ]);

            return redirect()->back()
                ->with('error', 'Gagal merefresh data: ' . $e->getMessage());
        }
    }

    /**
     * Format status untuk display
     */
    private function formatStatusDisplay($status)
    {
        $statusMap = [
            'pending' => 'Pending',
            'schedule_requested' => 'Menunggu Jadwal',
            'waiting_payment' => 'Menunggu Pembayaran',
            'on_progress' => 'Sedang Dikerjakan',
            'processing' => 'Sedang Dikerjakan',
            'finished' => 'Selesai',
            'cancelled' => 'Dibatalkan'
        ];

        return $statusMap[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats()
    {
        $stats = [
            'total_orders' => Order::count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'waiting_payment' => Order::where('status', 'waiting_payment')->count(),
            'on_progress' => Order::where('status', 'on_progress')->count(),
            'finished_orders' => Order::where('status', 'finished')->count(),
            'cancelled_orders' => Order::where('status', 'cancelled')->count(),
            'total_revenue' => Payment::where('is_verified', true)->sum('price') ?? 0,
            'pending_verifications' => Payment::where('is_verified', false)
                ->whereNotNull('proof_file')
                ->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Export orders data
     */
    public function export(Request $request)
    {
        // Implementasi export Excel/CSV
        // Bisa menggunakan Laravel Excel atau custom CSV export

        return redirect()->back()
            ->with('info', 'Fitur export sedang dalam pengembangan.');
    }
}
