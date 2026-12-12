<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProdukOptionGroup extends Model
{
    protected $fillable = [
        'produk_id',
        'name',
        'is_required',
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
}
