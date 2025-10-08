<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** @use HasFactory<\Database\Factories\PaymentFactory> */
    use HasFactory;

    protected $fillable = [
        'item_id',
        'transaction_id',
        'amount',
        'currency',
        'state',
        'payment_url',
        'bml_response',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'bml_response' => 'array',
            'confirmed_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function isConfirmed(): bool
    {
        return $this->state === 'CONFIRMED';
    }

    public function isPending(): bool
    {
        return $this->state === 'INITIATED';
    }

    public function scopeConfirmed($query)
    {
        return $query->where('state', 'CONFIRMED');
    }

    public function scopePending($query)
    {
        return $query->where('state', 'INITIATED');
    }
}
