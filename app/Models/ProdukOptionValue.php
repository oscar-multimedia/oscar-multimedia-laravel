<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProdukOptionValue extends Model
{
    protected $fillable = [
        'option_group_id',
        'label',
        'price_delta',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_delta' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function group()
    {
        return $this->belongsTo(ProdukOptionGroup::class, 'option_group_id');
    }
}
