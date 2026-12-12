<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'created_by',
        'customer_id',
        'channel',
        'customer_name',
        'customer_phone',
        'customer_email',
        'delivery_method',
        'shipping_address',
        'status',
        'payment_status',
        'subtotal',
        'discount',
        'shipping_cost',
        'total',
        'paid_amount',
        'stock_deducted_at',
        'due_date',
        'notes',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount' => 'integer',
            'shipping_cost' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
            'stock_deducted_at' => 'datetime',
            'due_date' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(OrderPayment::class)->orderByDesc('paid_at');
    }

    public function paymentProofs()
    {
        return $this->hasMany(OrderPaymentProof::class)->latest();
    }

    public function hasDeductedStock(): bool
    {
        return $this->stock_deducted_at !== null || $this->channel !== 'website';
    }

    public function channelLabel(): string
    {
        return match ($this->channel) {
            'whatsapp' => 'WhatsApp',
            'website' => 'Website',
            default => 'Walk-in',
        };
    }

    public function getRemainingAmountAttribute(): int
    {
        return max(0, $this->total - $this->paid_amount);
    }

    public function isPickup(): bool
    {
        return $this->delivery_method === 'pickup';
    }

    public function isDelivery(): bool
    {
        return $this->delivery_method === 'delivery';
    }

    private function formattedWhatsappPhone(): ?string
    {
        if (empty($this->customer_phone)) {
            return null;
        }

        $phone = preg_replace('/\D+/', '', $this->customer_phone);
        if ($phone === '') {
            return null;
        }

        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        return $phone;
    }

    public function whatsappSummaryText(): string
    {
        $lines = [
            "*NOTA PESANAN OSCAR MULTIMEDIA*",
            "No. Order: *{$this->order_number}*",
            "Pelanggan: {$this->customer_name}",
            "Metode: " . ($this->isPickup() ? 'Ambil di Toko' : 'Diantar'),
            "",
            "*Rincian Item:*",
        ];

        foreach ($this->items as $item) {
            $lines[] = "- {$item->product_name} ({$item->quantity}x) = Rp " . number_format($item->subtotal, 0, ',', '.');
        }

        $lines[] = "";
        $lines[] = "Total: *Rp " . number_format($this->total, 0, ',', '.') . "*";
        $lines[] = "Sudah Dibayar: Rp " . number_format($this->paid_amount, 0, ',', '.');
        $lines[] = "Sisa Tagihan: *Rp " . number_format($this->remaining_amount, 0, ',', '.') . "*";

        return implode("\n", $lines);
    }

    public function whatsappSummaryUrl(): ?string
    {
        $phone = $this->formattedWhatsappPhone();
        if (! $phone) {
            return null;
        }

        return 'https://wa.me/' . $phone . '?text=' . urlencode($this->whatsappSummaryText());
    }

    public function whatsappReadyUrl(): ?string
    {
        $phone = $this->formattedWhatsappPhone();
        if (! $phone) {
            return null;
        }

        $actionText = $this->isPickup()
            ? 'sudah selesai dan siap diambil di toko Oscar Multimedia.'
            : 'sudah selesai dan siap dikirim ke alamat Anda.';

        $msg = "Halo {$this->customer_name}, pesanan Anda *{$this->order_number}* {$actionText}";
        if ($this->remaining_amount > 0) {
            $msg .= " Sisa tagihan: *Rp " . number_format($this->remaining_amount, 0, ',', '.') . "*.";
        }

        return 'https://wa.me/' . $phone . '?text=' . urlencode($msg);
    }
}
