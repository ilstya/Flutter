<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'model_type',
        'clothing_type',
        'material_source',
        'design_file',
        'schedule_date',
        'estimated_finish_date',
        'status',
        'notes'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function measurement(): HasOne
    {
        return $this->hasOne(OrderMeasurement::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(OrderPayment::class);
    }

     // Accessor untuk format tanggal yang mudah dibaca
    public function getFormattedScheduleDateAttribute()
    {
        return $this->schedule_date ?
            \Carbon\Carbon::parse($this->schedule_date)->format('d M Y') :
            null;
    }

    public function getFormattedEstimatedFinishDateAttribute()
    {
        return $this->estimated_finish_date ?
            \Carbon\Carbon::parse($this->estimated_finish_date)->format('d M Y') :
            null;
    }

    // Scope untuk filter berdasarkan estimasi selesai
    public function scopeEstimatedFinishToday($query)
    {
        return $query->whereDate('estimated_finish_date', today());
    }

    public function scopeOverdue($query)
    {
        return $query->where('estimated_finish_date', '<', today())
                    ->whereNotIn('status', ['finished', 'cancelled']);
    }
}
