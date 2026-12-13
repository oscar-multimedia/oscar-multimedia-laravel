<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProdukOptionGroup extends Model
{
    protected $fillable = [
        'produk_id',
        'name',
        'is_required',
        'price_basis',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function values()
    {
        return $this->hasMany(ProdukOptionValue::class, 'option_group_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function priceBasis(): string
    {
        return in_array($this->price_basis, ['per_unit', 'per_measure', 'per_order'], true)
            ? $this->price_basis
            : 'per_unit';
    }

    public function priceBasisLabel(): string
    {
        return match ($this->priceBasis()) {
            'per_measure' => 'Per m2 / Halaman',
            'per_order' => 'Sekali Bayar per Pesanan',
            default => 'Per Item / Unit',
        };
    }
}
