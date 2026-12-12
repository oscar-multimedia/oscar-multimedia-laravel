<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderPaymentProof extends Model
{
    protected $fillable = [
        'order_id',
        'order_payment_id',
        'method',
        'claimed_amount',
        'proof_image_path',
        'notes',
        'status',
        'verified_by',
        'verified_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'claimed_amount' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function payment()
    {
        return $this->belongsTo(OrderPayment::class, 'order_payment_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
