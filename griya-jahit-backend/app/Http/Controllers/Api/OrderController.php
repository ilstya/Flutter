<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class OrderController extends Controller
{
    protected $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    // Tampilkan semua pesanan milik user
    public function index(Request $request)
    {
        $orders = $request->user()->orders()->latest()->get();
        return response()->json($orders);
    }

    // Buat pesanan baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'model_type' => 'required|in:griyajahit,custom',
            'clothing_type' => 'required|string',
            'material_source' => 'required|in:sendiri,griyajahit',
            'schedule_date' => 'required|date',
            'design_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'notes' => 'nullable|string',
        ]);

        if ($request->hasFile('design_file')) {
            $path = $request->file('design_file')->store('designs', 'public');
            $validated['design_file'] = $path;
        }

        $validated['user_id'] = $request->user()->id;
        $validated['status'] = 'schedule_requested';

        $order = Order::create($validated);

        return response()->json([
            'message' => 'Pesanan berhasil dibuat',
            'order' => $order
        ], 201);
    }

    // Detail satu pesanan
    public function show(Request $request, $id)
    {
        $order = Order::where('user_id', $request->user()->id)->findOrFail($id);
        return response()->json($order);
    }

    // Batalkan pesanan
    public function cancel(Request $request, $id)
    {
        $order = Order::where('user_id', $request->user()->id)->findOrFail($id);

        if (in_array($order->status, ['cancelled', 'finished'])) {
            return response()->json(['message' => 'Pesanan tidak bisa dibatalkan.'], 400);
        }

        $order->status = 'cancelled';
        $order->save();

        return response()->json([
            'message' => 'Pesanan berhasil dibatalkan.',
            'order' => $order
        ]);
    }

    // Update pesanan
    public function update(Request $request, $id)
    {
        $order = Order::where('user_id', $request->user()->id)->findOrFail($id);

        if ($order->status !== 'schedule_requested') {
            return response()->json(['message' => 'Pesanan tidak bisa diubah.'], 403);
        }

        $validated = $request->validate([
            'model_type' => 'required|in:griyajahit,custom',
            'clothing_type' => 'required|string',
            'material_source' => 'required|in:sendiri,griyajahit',
            'schedule_date' => 'required|date',
            'design_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'notes' => 'nullable|string',
        ]);

        if ($request->hasFile('design_file')) {
            if ($order->design_file && Storage::disk('public')->exists($order->design_file)) {
                Storage::disk('public')->delete($order->design_file);
            }

            $validated['design_file'] = $request->file('design_file')->store('designs', 'public');
        }

        if (
            $validated['model_type'] === 'griyajahit' &&
            $order->design_file &&
            Storage::disk('public')->exists($order->design_file)
        ) {
            Storage::disk('public')->delete($order->design_file);
            $validated['design_file'] = null;
        }

        $order->update($validated);

        return response()->json([
            'message' => 'Pesanan berhasil diperbarui',
            'order' => $order
        ]);
    }

    //  Tambahan: Update Estimasi dan Generate Invoice (API style)
    public function updateEstimate(Request $request, $orderId)
{
    $request->validate([
        'price' => 'required|numeric|min:0',
        'estimated_finish_date' => 'required|date|after_or_equal:today',
        'payment_method' => 'required|in:transfer,cash,ewallet',
        'discount' => 'nullable|numeric|min:0|max:100',
        'invoice_notes' => 'nullable|string|max:500'
    ]);

    try {
        DB::beginTransaction();

        $order = Order::with(['user', 'payment', 'measurement'])
            ->where('id', $orderId)
            ->firstOrFail();

        // Update estimated_finish_date di order table
        $order->update([
            'estimated_finish_date' => $request->estimated_finish_date
        ]);

        // Update atau create payment record
        $paymentData = [
            'price' => $request->price,
            'payment_method' => $request->payment_method,
            'discount' => $request->discount ?? 0,
            'invoice_notes' => $request->invoice_notes,
            'raw_price' => $request->price, // Simpan harga asli sebelum diskon
            'final_price' => $request->price * (1 - ($request->discount ?? 0) / 100), // Harga setelah diskon
        ];

        if ($order->payment) {
            $order->payment->update($paymentData);
        } else {
            $order->payment()->create(array_merge($paymentData, [
                'order_id' => $order->id
            ]));
        }

        // Generate invoice PDF
        $invoiceFile = $this->generateInvoicePDF($order->fresh(['user', 'payment', 'measurement']));

        // Update payment dengan file invoice
        $order->payment->update([
            'invoice_file' => $invoiceFile
        ]);

        // Update status order jika masih pending
        if ($order->status === 'pending') {
            $order->update(['status' => 'waiting_payment']);
        }

        DB::commit();

        return redirect()
            ->route('admin.orders.manage', $order->id)
            ->with('success', 'Estimasi harga dan tanggal berhasil disimpan. Invoice telah di-generate otomatis.');

    } catch (\Exception $e) {
        DB::rollback();

        return redirect()
            ->back()
            ->withInput()
            ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
    }
}

// Method untuk generate invoice PDF
private function generateInvoicePDF($order)
{
    $pdf = PDF::loadView('admin.invoices.template', [
        'order' => $order,
        'company' => [
            'name' => config('app.name', 'Tailor Shop'),
            'address' => 'Jl. Contoh No. 123, Jakarta',
            'phone' => '081234567890',
            'email' => 'info@tailorshop.com'
        ]
    ]);

    $fileName = 'invoices/invoice_' . $order->id . '_' . time() . '.pdf';
    $filePath = storage_path('app/public/' . $fileName);

    // Pastikan direktori ada
    if (!Storage::disk('public')->exists('invoices')) {
        Storage::disk('public')->makeDirectory('invoices');
    }

    $pdf->save($filePath);

    return $fileName;
}

// API method untuk Flutter - mendapatkan status payment/invoice
public function getPaymentStatus($orderId)
{
    try {
        $order = Order::with(['user', 'payment', 'measurement'])
            ->where('id', $orderId)
            ->firstOrFail();

        // Pastikan user yang login adalah pemilik order
        if (auth()->id() !== $order->user_id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke pesanan ini.'
            ], 403);
        }

        $data = [
            'order_id' => $order->id,
            'clothing_type' => $order->clothing_type ?? 'Tidak ditentukan',
            'estimated_finish_date' => $order->estimated_finish_date
                ? \Carbon\Carbon::parse($order->estimated_finish_date)->format('d M Y')
                : null,
            'schedule_date' => $order->schedule_date
                ? \Carbon\Carbon::parse($order->schedule_date)->format('d M Y')
                : null,
            'status' => $order->status,
            'description' => $order->description,
        ];

        // Payment information
        if ($order->payment) {
            $data['raw_price'] = $order->payment->raw_price;
            $data['price'] = 'Rp ' . number_format($order->payment->final_price ?? $order->payment->price, 0, ',', '.');
            $data['payment_method'] = $order->payment->payment_method;
            $data['discount'] = $order->payment->discount ?? 0;
            $data['is_verified'] = $order->payment->is_verified;
            $data['proof_file'] = $order->payment->proof_file;
            $data['invoice_file'] = $order->payment->invoice_file;
            $data['invoice_notes'] = $order->payment->invoice_notes;
        } else {
            $data['raw_price'] = null;
            $data['price'] = null;
            $data['payment_method'] = null;
            $data['discount'] = 0;
            $data['is_verified'] = false;
            $data['proof_file'] = null;
            $data['invoice_file'] = null;
            $data['invoice_notes'] = null;
        }

        // Measurement information
        if ($order->measurement) {
            $data['measurement'] = [
                'has_measurements' => true,
                'chest' => $order->measurement->chest,
                'waist' => $order->measurement->waist,
                'hips' => $order->measurement->hips,
                'length' => $order->measurement->length,
                'sleeve_length' => $order->measurement->sleeve_length,
                'notes' => $order->measurement->notes,
            ];
        } else {
            $data['measurement'] = [
                'has_measurements' => false,
                'chest' => null,
                'waist' => null,
                'hips' => null,
                'length' => null,
                'sleeve_length' => null,
                'notes' => null,
            ];
        }

        // Debug info
        $data['debug_info'] = [
            'order_table_estimated_finish_date' => $order->estimated_finish_date,
            'order_table_schedule_date' => $order->schedule_date,
            'payment_exists' => $order->payment ? true : false,
            'measurement_exists' => $order->measurement ? true : false,
        ];

        return response()->json([
            'success' => true,
            'data' => $data
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ], 500);
    }
}

    //  Unduh Invoice
    public function downloadInvoice(Order $order)
    {
        $this->authorize('view', $order);

        if (!$order->payment || !$order->payment->invoice_file) {
            return response()->json(['message' => 'Invoice tidak ditemukan.'], 404);
        }

        $path = $order->payment->invoice_file;

        if (!Storage::exists($path)) {
            return response()->json(['message' => 'File tidak ditemukan.'], 404);
        }

        return response()->download(storage_path("app/{$path}"), "Invoice-{$order->id}.pdf");
    }

    //  Regenerate Invoice
    public function regenerateInvoice(Order $order)
    {
        $this->authorize('update', $order);

        if (!$order->payment) {
            return response()->json(['message' => 'Data pembayaran tidak ditemukan.'], 404);
        }

        try {
            if ($order->payment->invoice_file && Storage::exists($order->payment->invoice_file)) {
                Storage::delete($order->payment->invoice_file);
            }

            $invoiceFile = $this->invoiceService->generateInvoice($order, $order->payment);

            $order->payment->update(['invoice_file' => $invoiceFile]);

            return response()->json([
                'message' => 'Invoice berhasil di-generate ulang.',
                'invoice_file' => $invoiceFile
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal regenerate invoice.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
