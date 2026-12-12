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
}
