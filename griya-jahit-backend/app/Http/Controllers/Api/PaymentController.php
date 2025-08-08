<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use App\Models\OrderPayment;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class PaymentController extends Controller
{
    // Tampilkan detail invoice
    public function show(Request $request, $id)
    {
        $order = Order::with('payment')
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json([
            'order_id' => $order->id,
            'status' => $order->status,
            'price' => $order->payment->price ?? null,
            'proof_file' => $order->payment->proof_file ?? null,
            'is_verified' => $order->payment->is_verified ?? false,
        ]);
    }

    // NEW: Cek status payment/invoice - untuk fixing loading issue di Flutter
    public function getPaymentStatus(Request $request, $id)
    {
        try {
            // Cari order berdasarkan user yang login dengan relasi measurement
            $order = Order::with(['payment', 'measurement', 'user'])
                ->where('user_id', $request->user()->id)
                ->findOrFail($id);

            $payment = $order->payment;
            $measurement = $order->measurement;

            // Log untuk debugging
            \Log::info('Order data for debugging:', [
                'order_id' => $order->id,
                'estimated_finish_date' => $order->estimated_finish_date,
                'schedule_date' => $order->schedule_date ?? 'null',
                'measurement_exists' => $measurement ? true : false,
                'measurement_data' => $measurement ? $measurement->toArray() : null
            ]);

            // Jika payment belum ada atau price belum diset (invoice belum dibuat admin)
            if (!$payment || !$payment->price) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice belum dibuat oleh admin. Hubungi admin untuk membuat invoice terlebih dahulu.',
                    'data' => null
                ], 404);
            }

            // Tentukan estimated finish date dengan fallback
            $estimatedFinishDate = null;
            if ($order->estimated_finish_date) {
                $estimatedFinishDate = \Carbon\Carbon::parse($order->estimated_finish_date)->format('d/m/Y');
            } elseif ($order->schedule_date) {
                $estimatedFinishDate = \Carbon\Carbon::parse($order->schedule_date)->format('d/m/Y');
            }

            // Return data payment yang sudah ada beserta informasi order lengkap
            return response()->json([
                'success' => true,
                'message' => 'Invoice ditemukan',
                'data' => [
                    // Order Info
                    'order_id' => $order->id,
                    'clothing_type' => $order->clothing_type ?? 'Tidak ditentukan',
                    'description' => $order->description,
                    'status' => $order->status,
                    'order_date' => $order->created_at?->format('d/m/Y H:i'),
                    'estimated_finish_date' => $estimatedFinishDate,

                    // Payment Info
                    'price' => number_format($payment->price, 0, ',', '.'), // Format currency Indonesia
                    'raw_price' => $payment->price, // Price mentah untuk perhitungan
                    'is_verified' => $payment->is_verified ?? false,
                    'proof_file' => $payment->proof_file,
                    'payment_method' => $payment->payment_method ?? 'transfer',
                    'discount' => $payment->discount ?? 0,
                    'invoice_notes' => $payment->invoice_notes,
                    'payment_created_at' => $payment->created_at?->format('d/m/Y H:i'),
                    'verified_at' => $payment->verified_at?->format('d/m/Y H:i'),
                    'invoice_file' => $payment->invoice_file ? asset('storage/' . $payment->invoice_file) : null,

                    // Measurement Info (jika ada)
                    'measurement' => $measurement ? [
                        'chest' => $measurement->chest ?? null,
                        'waist' => $measurement->waist ?? null,
                        'hips' => $measurement->hips ?? null,
                        'length' => $measurement->length ?? null,
                        'sleeve_length' => $measurement->sleeve_length ?? null,
                        'notes' => $measurement->notes,
                        'measurement_taken_at' => $measurement->created_at?->format('d/m/Y H:i'),
                        'has_measurements' => ($measurement->chest || $measurement->waist || $measurement->hips || $measurement->length || $measurement->sleeve_length) ? true : false
                    ] : null,

                    // Customer Info
                    'customer' => [
                        'name' => $order->user->name,
                        'email' => $order->user->email,
                    ],

                    // Debug info (remove this in production)
                    'debug_info' => [
                        'estimated_finish_date_raw' => $order->estimated_finish_date,
                        'schedule_date_raw' => $order->schedule_date,
                        'measurement_table_exists' => $measurement ? true : false,
                        'measurement_count' => $measurement ? 1 : 0
                    ]
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan atau Anda tidak memiliki akses.',
                'data' => null
            ], 404);
        } catch (\Exception $e) {
            \Log::error('Error getting payment status: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data payment.',
                'data' => null
            ], 500);
        }
    }

    // Upload bukti pembayaran
    public function uploadProof(Request $request, $id)
    {
        $request->validate([
            'proof_file' => 'required|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        try {
            $order = Order::where('user_id', $request->user()->id)->findOrFail($id);

            // Validasi: pastikan payment sudah ada dan price sudah diset
            if (!$order->payment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invoice belum dibuat admin. Hubungi admin terlebih dahulu.'
                ], 400);
            }

            if (!$order->payment->price) {
                return response()->json([
                    'success' => false,
                    'message' => 'Harga belum ditetapkan admin. Hubungi admin terlebih dahulu.'
                ], 400);
            }

            // Hapus file lama jika ada
            if ($order->payment->proof_file && \Storage::disk('public')->exists($order->payment->proof_file)) {
                \Storage::disk('public')->delete($order->payment->proof_file);
            }

            // Upload file baru
            $path = $request->file('proof_file')->store('payment_proofs', 'public');

            // Update payment record
            $order->payment->update([
                'proof_file' => $path,
                'is_verified' => false,
                'verified_at' => null
            ]);

            // Update order status
            $order->update(['status' => 'waiting_payment']); // Sesuaikan dengan status yang diinginkan

            return response()->json([
                'success' => true,
                'message' => 'Bukti pembayaran berhasil diupload',
                'data' => [
                    'proof_file' => $path,
                    'proof_file_url' => asset('storage/' . $path)
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan atau Anda tidak memiliki akses.'
            ], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Error uploading payment proof: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengupload bukti pembayaran.'
            ], 500);
        }
    }
}
