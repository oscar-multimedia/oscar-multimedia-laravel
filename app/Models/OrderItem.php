<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'produk_id',
        'item_type',
        'product_name',
        'unit_price',
        'quantity',
        'subtotal',
        'notes',
        'selected_options',
        'design_file_path',
        'design_link',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'subtotal' => 'integer',
            'selected_options' => 'array',
        ];
    }

    public static function formatOptionsList(?array $options): string
    {
        if (empty($options)) {
            return '';
        }

        return collect($options)->map(function ($opt) {
            $group = $opt['group'] ?? '';
            $label = $opt['label'] ?? '';
            $delta = (int) ($opt['price_delta'] ?? 0);
            $text = "{$group}: {$label}";
            if ($delta > 0) {
                $suffix = ($opt['price_basis'] ?? 'per_unit') === 'per_order' ? ' sekali bayar' : '';
                $text .= ' (+Rp ' . number_format($delta, 0, ',', '.') . $suffix . ')';
            }

            return $text;
        })->implode(', ');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
