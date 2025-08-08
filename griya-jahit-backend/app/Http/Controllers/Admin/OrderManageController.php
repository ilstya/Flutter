<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderMeasurement;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class OrderManageController extends Controller
{
    // Valid status values based on your database enum
    private const VALID_STATUSES = [
        'pending',
        'schedule_requested',
        'schedule_confirmed',
        'measured',
        'quoted',
        'waiting_payment',
        'payment_verification',
        'paid',
        'on_progress',      // Sesuai dengan blade template
        'processing',       // Added for flexibility
        'finished',         // Sesuai dengan blade template
        'cancelled',
        'rejected'
    ];

    // Statuses that can be cancelled by admin
    private const CANCELLABLE_STATUSES = [
        'pending',
        'schedule_requested',
        'schedule_confirmed',
        'measured',
        'quoted',
        'waiting_payment',
        'payment_verification',
        'paid',
        'on_progress',
        'processing'
    ];

    public function index(Request $request)
    {
        $query = Order::with(['user', 'payment'])->orderBy('created_at', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                if (is_numeric($search)) {
                    $q->where('id', $search);
                }

                $q->orWhereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                              ->orWhere('email', 'like', "%{$search}%");
                });
            });
        }

        $orders = $query->paginate(20)->appends($request->all());

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'payment', 'measurement']);
        return view('admin.orders.show', compact('order'));
    }

    public function manage(Order $order)
    {
        $order->load(['user', 'payment', 'measurement']);
        return view('admin.orders.manage', compact('order'));
    }

    public function storeMeasurement(Request $request, Order $order)
    {
        $validated = $request->validate([
            'chest' => 'nullable|numeric',
            'waist' => 'nullable|numeric',
            'hips' => 'nullable|numeric',
            'length' => 'nullable|numeric',
            'sleeve_length' => 'nullable|numeric',
            'notes' => 'nullable|string',
        ]);

        $measurement = OrderMeasurement::updateOrCreate(
            ['order_id' => $order->id],
            $validated
        );

        return response()->json([
            'message' => 'Data ukuran berhasil disimpan',
            'data' => $measurement
        ]);
    }

    public function storeEstimate(Request $request, Order $order)
    {
        $validated = $request->validate([
            'price' => 'required|numeric|min:0',
            'estimated_finish_date' => 'required|date',
            'invoice_file' => 'nullable|file|mimes:pdf|max:2048',
        ]);

        $invoicePath = null;

        if ($request->hasFile('invoice_file')) {
            $invoicePath = $request->file('invoice_file')->store('invoices', 'public');
        }

        OrderPayment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'price' => $validated['price'],
                'invoice_file' => $invoicePath ?? optional($order->payment)->invoice_file,
            ]
        );

        $order->update([
            'status' => 'waiting_payment',
            'estimated_finish_date' => $validated['estimated_finish_date'],
        ]);

        return response()->json(['message' => 'Estimasi harga & invoice berhasil disimpan']);
    }

    /**
     * MAIN FIX: Verify payment and update status
     * Using correct enum values from database
     */
    public function verifyPayment(Request $request, Order $order)
    {
        try {
            DB::beginTransaction();

            // Load relations
            $order->load(['payment', 'user']);

            // Enhanced logging
            Log::info('=== PAYMENT VERIFICATION STARTED ===', [
                'order_id' => $order->id,
                'current_status' => $order->status,
                'admin_id' => auth()->id(),
                'timestamp' => now()->toISOString()
            ]);

            // Validations
            if (!$order->payment) {
                DB::rollBack();
                Log::error('❌ No payment record found', ['order_id' => $order->id]);
                return redirect()->back()->with('error', 'Data pembayaran tidak ditemukan.');
            }

            if (!$order->payment->proof_file) {
                DB::rollBack();
                Log::error('❌ No proof file found', ['order_id' => $order->id]);
                return redirect()->back()->with('error', 'Bukti pembayaran belum diupload.');
            }

            if ($order->payment->is_verified) {
                DB::rollBack();
                Log::warning('⚠️ Payment already verified', ['order_id' => $order->id]);
                return redirect()->back()->with('warning', 'Pembayaran sudah terverifikasi sebelumnya.');
            }

            Log::info('✅ Validations passed, starting updates...');

            // STEP 1: Update payment verification
            $paymentUpdateResult = $order->payment->update([
                'is_verified' => true,
                'verified_at' => now(),
                'verified_by' => auth()->id(),
                'reject_reason' => null,
                'rejected_at' => null
            ]);

            Log::info('💳 Payment verification update', [
                'success' => $paymentUpdateResult,
                'verified_at' => $order->payment->verified_at
            ]);

            if (!$paymentUpdateResult) {
                DB::rollBack();
                Log::error('❌ Failed to update payment verification');
                return redirect()->back()->with('error', 'Gagal memverifikasi pembayaran.');
            }

            // STEP 2: Update order status - USING CORRECT ENUM VALUE
            $targetStatus = 'on_progress'; // This matches both database enum and blade template

            if (!in_array($targetStatus, self::VALID_STATUSES)) {
                DB::rollBack();
                Log::error('❌ Invalid target status', ['target_status' => $targetStatus]);
                return redirect()->back()->with('error', 'Status target tidak valid: ' . $targetStatus);
            }

            Log::info('📋 Updating order status', [
                'from' => $order->status,
                'to' => $targetStatus
            ]);

            $orderUpdateResult = $order->update([
                'status' => $targetStatus
            ]);

            Log::info('📋 Order status update', [
                'success' => $orderUpdateResult,
                'new_status' => $order->status
            ]);

            if (!$orderUpdateResult) {
                DB::rollBack();
                Log::error('❌ Failed to update order status');
                return redirect()->back()->with('error', 'Gagal mengupdate status pesanan.');
            }

            // STEP 3: Verify changes were saved
            $order->refresh();
            $order->payment->refresh();

            // Final verification
            if (!$order->payment->is_verified || $order->status !== $targetStatus) {
                DB::rollBack();
                Log::error('❌ Changes not properly saved', [
                    'payment_verified' => $order->payment->is_verified,
                    'order_status' => $order->status,
                    'expected_status' => $targetStatus
                ]);
                return redirect()->back()->with('error', 'Perubahan tidak tersimpan dengan benar. Silakan coba lagi.');
            }

            // SUCCESS - Commit transaction
            DB::commit();

            Log::info('🎉 === PAYMENT VERIFICATION COMPLETED SUCCESSFULLY ===', [
                'order_id' => $order->id,
                'admin_id' => auth()->id(),
                'customer_email' => $order->user->email,
                'final_status' => $order->status,
                'verified_at' => $order->payment->verified_at,
                'timestamp' => now()->toISOString()
            ]);

            // Optional: Send email notification
            try {
                // Mail::to($order->user->email)->send(new PaymentVerifiedMail($order));
                Log::info('📧 Email notification would be sent here');
            } catch (\Exception $e) {
                Log::error('📧 Email notification failed', ['error' => $e->getMessage()]);
                // Don't fail the main process for email issues
            }

            return redirect()->back()->with('success', '🎉 BERHASIL! Pembayaran telah diverifikasi dan status pesanan berubah ke "Sedang Dikerjakan".');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('💥 PAYMENT VERIFICATION FAILED', [
                'order_id' => $order->id,
                'admin_id' => auth()->id(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage() . ' (Line: ' . $e->getLine() . ')');
        }
    }

    public function markAsFinished(Request $request, Order $order)
    {
        try {
            Log::info('Marking order as finished', [
                'order_id' => $order->id,
                'current_status' => $order->status,
                'admin_id' => auth()->id()
            ]);

            // Check valid statuses for finishing
            $validFinishStatuses = ['on_progress', 'processing', 'paid'];

            if (!in_array($order->status, $validFinishStatuses)) {
                Log::warning('Cannot finish order - invalid status', [
                    'order_id' => $order->id,
                    'current_status' => $order->status,
                    'valid_statuses' => $validFinishStatuses
                ]);
                return redirect()->back()->with('error', 'Pesanan tidak dapat diselesaikan dari status: ' . $order->status);
            }

            // Check payment verification
            if (!$order->payment || !$order->payment->is_verified) {
                return redirect()->back()->with('error', 'Pembayaran belum diverifikasi.');
            }

            $updateData = [
                'status' => 'finished',
                'finished_at' => now()
            ];

            $updated = $order->update($updateData);

            if (!$updated) {
                Log::error('Failed to mark order as finished', ['order_id' => $order->id]);
                return redirect()->back()->with('error', 'Gagal menandai pesanan sebagai selesai.');
            }

            Log::info('Order marked as finished successfully', [
                'order_id' => $order->id,
                'admin_id' => auth()->id(),
                'finished_at' => $order->finished_at
            ]);

            return redirect()->back()->with('success', 'Pesanan berhasil ditandai selesai dan siap diambil pelanggan.');

        } catch (\Exception $e) {
            Log::error('Error marking order as finished', [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);

            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function rejectPayment(Request $request, Order $order)
    {
        try {
            $request->validate([
                'reject_reason' => 'required|string|max:500'
            ]);

            DB::beginTransaction();

            $order->load(['payment', 'user']);

            if (!$order->payment || !$order->payment->proof_file) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Tidak ada bukti pembayaran untuk ditolak.');
            }

            $oldProofFile = $order->payment->proof_file;

            // Update payment
            $order->payment->update([
                'is_verified' => false,
                'verified_at' => null,
                'verified_by' => null,
                'reject_reason' => $request->reject_reason,
                'rejected_at' => now(),
                'proof_file' => null
            ]);

            // Update order status
            $order->update([
                'status' => 'waiting_payment'
            ]);

            // Delete old proof file
            if ($oldProofFile && Storage::disk('public')->exists($oldProofFile)) {
                Storage::disk('public')->delete($oldProofFile);
            }

            DB::commit();

            Log::info('Payment rejected successfully', [
                'order_id' => $order->id,
                'admin_id' => auth()->id(),
                'reject_reason' => $request->reject_reason
            ]);

            return redirect()->back()->with('success', 'Pembayaran berhasil ditolak. Pelanggan akan diminta mengupload bukti pembayaran baru.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error rejecting payment', [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);

            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * ENHANCED: Cancel single order with detailed reason and notification
     */
    public function cancelOrder(Request $request, Order $order)
    {
        try {
            $request->validate([
                'cancel_reason' => 'required|string|max:1000',
                'notify_customer' => 'boolean'
            ]);

            DB::beginTransaction();

            // Load necessary relations
            $order->load(['user', 'payment']);

            Log::info('=== ORDER CANCELLATION STARTED ===', [
                'order_id' => $order->id,
                'current_status' => $order->status,
                'admin_id' => auth()->id(),
                'customer_id' => $order->user_id,
                'reason' => $request->cancel_reason
            ]);

            // Check if order can be cancelled
            if (!in_array($order->status, self::CANCELLABLE_STATUSES)) {
                DB::rollBack();
                Log::warning('❌ Order cannot be cancelled - invalid status', [
                    'order_id' => $order->id,
                    'current_status' => $order->status,
                    'cancellable_statuses' => self::CANCELLABLE_STATUSES
                ]);
                return redirect()->back()->with('error',
                    'Pesanan dengan status "' . $this->getStatusDisplayName($order->status) . '" tidak dapat dibatalkan.'
                );
            }

            if ($order->status === 'cancelled') {
                DB::rollBack();
                return redirect()->back()->with('warning', 'Pesanan ini sudah dibatalkan sebelumnya.');
            }

            // Determine refund status based on current status and payment
            $refundStatus = $this->determineRefundStatus($order);

            // Update order with cancellation details
            $updateData = [
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
                'cancel_reason' => $request->cancel_reason,
                'refund_status' => $refundStatus['status'],
                'refund_notes' => $refundStatus['notes']
            ];

            $updated = $order->update($updateData);

            if (!$updated) {
                DB::rollBack();
                Log::error('❌ Failed to update order for cancellation', ['order_id' => $order->id]);
                return redirect()->back()->with('error', 'Gagal membatalkan pesanan. Silakan coba lagi.');
            }

            // Handle payment-related cancellation
            if ($order->payment && $order->payment->is_verified) {
                $order->payment->update([
                    'refund_requested_at' => now(),
                    'refund_status' => 'pending',
                    'refund_notes' => 'Otomatis diminta karena pembatalan admin: ' . $request->cancel_reason
                ]);

                Log::info('💰 Refund request created for cancelled order', [
                    'order_id' => $order->id,
                    'payment_amount' => $order->payment->price
                ]);
            }

            // Send notification email if requested
            if ($request->boolean('notify_customer')) {
                try {
                    $this->sendCancellationNotification($order);
                    Log::info('📧 Cancellation notification sent to customer', [
                        'order_id' => $order->id,
                        'customer_email' => $order->user->email
                    ]);
                } catch (\Exception $e) {
                    Log::error('📧 Failed to send cancellation notification', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage()
                    ]);
                    // Don't fail the cancellation for email issues
                }
            }

            DB::commit();

            Log::info('🎉 === ORDER CANCELLATION COMPLETED ===', [
                'order_id' => $order->id,
                'admin_id' => auth()->id(),
                'customer_email' => $order->user->email,
                'refund_status' => $refundStatus['status'],
                'notification_sent' => $request->boolean('notify_customer')
            ]);

            $successMessage = 'Pesanan #' . $order->id . ' berhasil dibatalkan.';
            if ($refundStatus['status'] === 'required') {
                $successMessage .= ' Refund akan diproses sesuai kebijakan perusahaan.';
            }

            return redirect()->back()->with('success', $successMessage);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('💥 ORDER CANCELLATION FAILED', [
                'order_id' => $order->id ?? 'unknown',
                'admin_id' => auth()->id(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine()
            ]);

            return redirect()->back()->with('error', 'Terjadi kesalahan saat membatalkan pesanan: ' . $e->getMessage());
        }
    }

    /**
     * ENHANCED: Bulk cancel multiple orders
     */
    public function bulkCancel(Request $request)
    {
        try {
            $request->validate([
                'order_ids' => 'required|array|min:1',
                'order_ids.*' => 'exists:orders,id',
                'cancel_reason' => 'required|string|max:1000',
                'notify_customer' => 'boolean'
            ]);

            DB::beginTransaction();

            // Load orders with relations
            $orders = Order::with(['user', 'payment'])
                          ->whereIn('id', $request->order_ids)
                          ->get();

            Log::info('=== BULK ORDER CANCELLATION STARTED ===', [
                'order_count' => $orders->count(),
                'order_ids' => $request->order_ids,
                'admin_id' => auth()->id(),
                'reason' => $request->cancel_reason
            ]);

            $successCount = 0;
            $failedOrders = [];
            $refundRequiredOrders = [];

            foreach ($orders as $order) {
                try {
                    // Check if order can be cancelled
                    if (!in_array($order->status, self::CANCELLABLE_STATUSES)) {
                        $failedOrders[] = [
                            'id' => $order->id,
                            'reason' => 'Status tidak dapat dibatalkan: ' . $this->getStatusDisplayName($order->status)
                        ];
                        continue;
                    }

                    if ($order->status === 'cancelled') {
                        $failedOrders[] = [
                            'id' => $order->id,
                            'reason' => 'Sudah dibatalkan sebelumnya'
                        ];
                        continue;
                    }

                    // Determine refund status
                    $refundStatus = $this->determineRefundStatus($order);

                    // Update order
                    $updateData = [
                        'status' => 'cancelled',
                        'cancelled_at' => now(),
                        'cancelled_by' => auth()->id(),
                        'cancel_reason' => $request->cancel_reason,
                        'refund_status' => $refundStatus['status'],
                        'refund_notes' => $refundStatus['notes']
                    ];

                    $updated = $order->update($updateData);

                    if (!$updated) {
                        $failedOrders[] = [
                            'id' => $order->id,
                            'reason' => 'Gagal mengupdate database'
                        ];
                        continue;
                    }

                    // Handle payment refund
                    if ($order->payment && $order->payment->is_verified) {
                        $order->payment->update([
                            'refund_requested_at' => now(),
                            'refund_status' => 'pending',
                            'refund_notes' => 'Bulk cancellation by admin: ' . $request->cancel_reason
                        ]);

                        $refundRequiredOrders[] = $order->id;
                    }

                    // Send notification if requested
                    if ($request->boolean('notify_customer')) {
                        try {
                            $this->sendCancellationNotification($order);
                        } catch (\Exception $e) {
                            Log::error('Failed to send bulk cancellation notification', [
                                'order_id' => $order->id,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }

                    $successCount++;

                } catch (\Exception $e) {
                    Log::error('Error in bulk cancel for order', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage()
                    ]);

                    $failedOrders[] = [
                        'id' => $order->id,
                        'reason' => 'Error: ' . $e->getMessage()
                    ];
                }
            }

            if ($successCount === 0) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Tidak ada pesanan yang berhasil dibatalkan. Periksa status pesanan yang dipilih.');
            }

            DB::commit();

            // Prepare success message
            $message = "Berhasil membatalkan {$successCount} pesanan.";

            if (!empty($refundRequiredOrders)) {
                $message .= " " . count($refundRequiredOrders) . " pesanan memerlukan refund.";
            }

            if (!empty($failedOrders)) {
                $message .= " " . count($failedOrders) . " pesanan gagal dibatalkan.";

                // Log failed orders for admin review
                Log::warning('Some orders failed in bulk cancellation', [
                    'failed_orders' => $failedOrders,
                    'admin_id' => auth()->id()
                ]);
            }

            Log::info('🎉 === BULK ORDER CANCELLATION COMPLETED ===', [
                'success_count' => $successCount,
                'failed_count' => count($failedOrders),
                'refund_required_count' => count($refundRequiredOrders),
                'admin_id' => auth()->id()
            ]);

            return redirect()->back()->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('💥 BULK ORDER CANCELLATION FAILED', [
                'admin_id' => auth()->id(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine()
            ]);

            return redirect()->back()->with('error', 'Terjadi kesalahan dalam pembatalan massal: ' . $e->getMessage());
        }
    }

    /**
     * Determine refund status based on order state
     */
    private function determineRefundStatus(Order $order): array
    {
        // No payment made yet
        if (!$order->payment || !$order->payment->is_verified) {
            return [
                'status' => 'not_required',
                'notes' => 'Tidak ada pembayaran yang perlu dikembalikan'
            ];
        }

        // Payment made but work not started significantly
        if (in_array($order->status, ['waiting_payment', 'payment_verification', 'paid'])) {
            return [
                'status' => 'full',
                'notes' => 'Refund penuh - pekerjaan belum dimulai'
            ];
        }

        // Work in progress
        if (in_array($order->status, ['on_progress', 'processing'])) {
            return [
                'status' => 'partial',
                'notes' => 'Refund sebagian - pekerjaan sudah dimulai, biaya material mungkin tidak dapat dikembalikan'
            ];
        }

        // Default case
        return [
            'status' => 'required',
            'notes' => 'Perlu evaluasi refund berdasarkan progress pekerjaan'
        ];
    }

    /**
     * Get display name for status
     */
    private function getStatusDisplayName(string $status): string
    {
        $statusNames = [
            'pending' => 'Pending',
            'schedule_requested' => 'Menunggu Jadwal',
            'schedule_confirmed' => 'Jadwal Dikonfirmasi',
            'measured' => 'Sudah Diukur',
            'quoted' => 'Sudah Dikutip',
            'waiting_payment' => 'Menunggu Pembayaran',
            'payment_verification' => 'Verifikasi Pembayaran',
            'paid' => 'Sudah Dibayar',
            'on_progress' => 'Sedang Dikerjakan',
            'processing' => 'Diproses',
            'finished' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'rejected' => 'Ditolak'
        ];

        return $statusNames[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    /**
     * Send cancellation notification email
     */
    private function sendCancellationNotification(Order $order)
    {
        // This would typically send an email
        // For now, just log what would be sent

        Log::info('📧 CANCELLATION EMAIL CONTENT', [
            'to' => $order->user->email,
            'order_id' => $order->id,
            'customer_name' => $order->user->name,
            'cancel_reason' => $order->cancel_reason,
            'cancelled_at' => $order->cancelled_at,
            'refund_status' => $order->refund_status
        ]);

        // Uncomment and implement actual email sending:
        /*
        Mail::to($order->user->email)->send(new OrderCancelledMail([
            'order' => $order,
            'customer_name' => $order->user->name,
            'cancel_reason' => $order->cancel_reason,
            'refund_info' => $this->getRefundInfo($order)
        ]));
        */
    }

    // Additional methods untuk support route yang lengkap...
    public function updateMeasurement(Request $request, Order $order)
    {
        return $this->storeMeasurement($request, $order);
    }

    public function deleteMeasurement(Order $order)
    {
        try {
            if ($order->measurement) {
                $order->measurement->delete();
                return response()->json(['message' => 'Data ukuran berhasil dihapus']);
            }
            return response()->json(['message' => 'Data ukuran tidak ditemukan'], 404);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal menghapus data ukuran'], 500);
        }
    }

    public function updateEstimate(Request $request, Order $order)
    {
        return $this->storeEstimate($request, $order);
    }

    public function updateStatus(Request $request, Order $order)
    {
        try {
            $request->validate([
                'status' => 'required|in:' . implode(',', self::VALID_STATUSES)
            ]);

            $order->update(['status' => $request->status]);

            Log::info('Order status updated manually', [
                'order_id' => $order->id,
                'new_status' => $request->status,
                'admin_id' => auth()->id()
            ]);

            return redirect()->back()->with('success', 'Status pesanan berhasil diupdate ke: ' . $this->getStatusDisplayName($request->status));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengupdate status: ' . $e->getMessage());
        }
    }

    // Method untuk debugging - dapat dipanggil dari browser
    public function debugStatus(Order $order)
    {
        if (!config('app.debug')) {
            abort(404);
        }

        return response()->json([
            'order_id' => $order->id,
            'current_status' => $order->status,
            'valid_statuses' => self::VALID_STATUSES,
            'cancellable_statuses' => self::CANCELLABLE_STATUSES,
            'status_valid' => in_array($order->status, self::VALID_STATUSES),
            'can_be_cancelled' => in_array($order->status, self::CANCELLABLE_STATUSES),
            'payment' => $order->payment ? [
                'id' => $order->payment->id,
                'is_verified' => $order->payment->is_verified,
                'has_proof' => !!$order->payment->proof_file,
                'verified_at' => $order->payment->verified_at,
            ] : null,
            'timestamps' => [
                'created_at' => $order->created_at,
                'updated_at' => $order->updated_at,
                'cancelled_at' => $order->cancelled_at,
            ]
        ]);
    }

    /**
     * Export orders (existing method - enhanced)
     */
    public function export(Request $request)
    {
        // Implementation for exporting orders
        // This would typically generate Excel/CSV file

        Log::info('Order export requested', [
            'admin_id' => auth()->id(),
            'filters' => $request->all()
        ]);

        return redirect()->back()->with('info', 'Fitur export akan segera tersedia.');
    }
}
