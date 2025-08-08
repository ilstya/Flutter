<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPayment extends Model
{
    protected $fillable = [
        'order_id',
        'price',
        'invoice_file',
        'proof_file',
        'is_verified',
        'verified_at',
        'payment_method',
        'discount',
        'invoice_notes',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'discount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relasi ke pesanan
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
