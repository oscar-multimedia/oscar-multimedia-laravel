<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kontak extends Model
{
    protected $fillable = [
        'id',            // tambahkan ini
        'alamat',
        'email',
        'maps_link',
        'whatsapp_link',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'qris_image_path',
    ];
}
