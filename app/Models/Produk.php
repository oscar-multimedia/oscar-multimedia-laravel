<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_produk',
        'kategori_id',
        'type',
        'sku',
        'harga',
        'pricing_mode',
        'unit_label',
        'min_order_qty',
        'qty_step',
        'min_area_m2',
        'price_tiers',
        'cost_price',
        'stock',
        'min_stock',
        'is_active',
        'needs_design',
        'deskripsi',
        'foto',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'cost_price' => 'integer',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'min_order_qty' => 'integer',
            'qty_step' => 'integer',
            'min_area_m2' => 'float',
            'price_tiers' => 'array',
            'is_active' => 'boolean',
            'needs_design' => 'boolean',
        ];
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function optionGroups()
    {
        return $this->hasMany(ProdukOptionGroup::class, 'produk_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    protected static function booted(): void
    {
        static::creating(function (Produk $produk) {
            if (!array_key_exists('needs_design', $produk->attributes) && ($produk->type ?? 'product') === 'service') {
                $produk->needs_design = true;
            }
        });
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class, 'produk_id');
    }

    public function isProduct(): bool
    {
        return ($this->type ?? 'product') === 'product';
    }

    public function isService(): bool
    {
        return $this->type === 'service';
    }

    public function isLowStock(): bool
    {
        return $this->isProduct() && $this->stock <= $this->min_stock;
    }

    public function pricingMode(): string
    {
        return in_array($this->pricing_mode, ['unit', 'area_m2', 'pages', 'sheet_fit'], true)
            ? $this->pricing_mode
            : 'unit';
    }

    public function unitLabel(): string
    {
        $label = trim((string) ($this->unit_label ?? ''));

        return $label !== '' ? $label : 'item';
    }

    public function normalizedPriceTiers(): array
    {
        if (!is_array($this->price_tiers)) {
            return [];
        }

        $tiers = [];
        foreach ($this->price_tiers as $tier) {
            if (!is_array($tier) || !isset($tier['min_qty'], $tier['unit_price'])) {
                continue;
            }
            $minQty = (int) $tier['min_qty'];
            $unitPrice = (int) $tier['unit_price'];
            if ($minQty < 1 || $unitPrice < 0) {
                continue;
            }
            $tiers[$minQty] = [
                'min_qty' => $minQty,
                'unit_price' => $unitPrice,
            ];
        }

        ksort($tiers);

        return array_values($tiers);
    }

    public function resolveTierUnitPrice(int $qty): int
    {
        $rate = (int) $this->harga;

        foreach ($this->normalizedPriceTiers() as $tier) {
            if ($qty >= $tier['min_qty']) {
                $rate = $tier['unit_price'];
            } else {
                break;
            }
        }

        return $rate;
    }
}
