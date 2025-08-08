<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class InvoiceService
{
    /**
     * Generate invoice PDF for order
     */
    public function generateInvoice(Order $order, OrderPayment $payment)
    {
        // Prepare invoice data
        $invoiceData = $this->prepareInvoiceData($order, $payment);

        // Generate PDF
        $pdf = PDF::loadView('admin.invoices.template', $invoiceData);
        $pdf->setPaper('A4', 'portrait');

        // Generate unique filename
        $fileName = $this->generateFileName($order);
        $filePath = 'invoices/' . $fileName;

        // Save PDF to storage
        Storage::put($filePath, $pdf->output());

        return $filePath;
    }

    /**
     * Prepare data for invoice template
     */
    private function prepareInvoiceData(Order $order, OrderPayment $payment)
    {
        // Calculate pricing
        $subtotal = $payment->price;
        $discountAmount = ($subtotal * ($payment->discount ?? 0)) / 100;
        $total = $subtotal - $discountAmount;
        $tax = $total * 0.11; // PPN 11%
        $grandTotal = $total + $tax;

        // Company info (you can move this to config)
        $company = [
            'name' => 'Griya Jahit Custom',
            'address' => 'Jl. Raya Custom No. 123, Jakarta',
            'phone' => '+62 21 1234 5678',
            'email' => 'info@griyajahit.com',
            'website' => 'www.griyajahit.com',
            'logo' => public_path('assets/img/logo.png'), // Optional logo
        ];

        return [
            'invoice' => [
                'number' => $this->generateInvoiceNumber($order),
                'date' => Carbon::now()->format('d F Y'),
                'due_date' => Carbon::parse($order->schedule_date)->format('d F Y'),
                'created_at' => $order->created_at->format('d F Y'),
            ],
            'company' => $company,
            'customer' => [
                'name' => $order->user->name,
                'email' => $order->user->email,
                'phone' => $order->user->phone,
                'address' => $order->user->address,
            ],
            'order' => [
                'id' => $order->id,
                'clothing_type' => $order->clothing_type,
                'model_type' => $order->model_type,
                'material_source' => $order->material_source,
                'notes' => $order->notes,
                'status' => $order->status,
                'schedule_date' => $order->schedule_date ? Carbon::parse($order->schedule_date)->format('d F Y') : null,
            ],
            'measurements' => $order->measurement ? [
                'chest' => $order->measurement->chest,
                'waist' => $order->measurement->waist,
                'hips' => $order->measurement->hips,
                'length' => $order->measurement->length,
                'sleeve_length' => $order->measurement->sleeve_length,
                'notes' => $order->measurement->notes,
            ] : null,
            'pricing' => [
                'subtotal' => $subtotal,
                'discount_percent' => $payment->discount ?? 0,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'tax_percent' => 11,
                'tax_amount' => $tax,
                'grand_total' => $grandTotal,
                'payment_method' => $payment->payment_method,
            ],
            'payment' => [
                'method' => $this->getPaymentMethodName($payment->payment_method),
                'bank_details' => $this->getBankDetails($payment->payment_method),
                'notes' => $payment->invoice_notes,
            ],
            'terms' => [
                'payment' => 'Pembayaran dilakukan maksimal H-1 sebelum jadwal pengerjaan',
                'warranty' => 'Garansi jahit 1 bulan dari tanggal selesai',
                'pickup' => 'Barang siap diambil sesuai jadwal yang telah ditentukan',
            ]
        ];
    }

    /**
     * Generate unique invoice number
     */
    private function generateInvoiceNumber(Order $order)
    {
        $prefix = 'INV';
        $year = Carbon::now()->format('Y');
        $month = Carbon::now()->format('m');
        $orderNumber = str_pad($order->id, 4, '0', STR_PAD_LEFT);

        return "{$prefix}-{$year}{$month}-{$orderNumber}";
    }

    /**
     * Generate unique filename
     */
    private function generateFileName(Order $order)
    {
        $invoiceNumber = $this->generateInvoiceNumber($order);
        $timestamp = Carbon::now()->format('YmdHis');

        return "invoice-{$invoiceNumber}-{$timestamp}.pdf";
    }

    /**
     * Get payment method display name
     */
    private function getPaymentMethodName($method)
    {
        $methods = [
            'transfer' => 'Transfer Bank',
            'cash' => 'Cash/Tunai',
            'ewallet' => 'E-Wallet',
        ];

        return $methods[$method] ?? 'Transfer Bank';
    }

    /**
     * Get bank details based on payment method
     */
    private function getBankDetails($method)
    {
        if ($method === 'transfer') {
            return [
                'bank_name' => 'Bank BCA',
                'account_number' => '1234567890',
                'account_name' => 'Griya Jahit Custom',
            ];
        }

        if ($method === 'ewallet') {
            return [
                'ewallet_name' => 'GoPay / OVO / Dana',
                'ewallet_number' => '081234567890',
                'ewallet_name_owner' => 'Griya Jahit Custom',
            ];
        }

        return null;
    }

    /**
     * Calculate total with tax and discount
     */
    public function calculateTotal(OrderPayment $payment)
    {
        $subtotal = $payment->price;
        $discountAmount = ($subtotal * ($payment->discount ?? 0)) / 100;
        $total = $subtotal - $discountAmount;
        $tax = $total * 0.11; // PPN 11%

        return [
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'total_before_tax' => $total,
            'tax_amount' => $tax,
            'grand_total' => $total + $tax,
        ];
    }
}
