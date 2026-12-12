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
        'bank_accounts',
        'qris_image_path',
    ];

    protected function casts(): array
    {
        return [
            'bank_accounts' => 'array',
        ];
    }

    /**
     * Return normalized list of configured bank accounts with single-bank fallback.
     *
     * @return array<int, array{bank_name: string, account_number: string, account_holder: string}>
     */
    public function bankAccountsList(): array
    {
        $list = [];
        if (is_array($this->bank_accounts)) {
            foreach ($this->bank_accounts as $row) {
                $name = trim((string) ($row['bank_name'] ?? ''));
                $number = trim((string) ($row['account_number'] ?? ''));
                $holder = trim((string) ($row['account_holder'] ?? ''));
                if ($name !== '' && $number !== '') {
                    $list[] = [
                        'bank_name' => $name,
                        'account_number' => $number,
                        'account_holder' => $holder,
                    ];
                }
            }
        }

        if (empty($list) && !empty($this->bank_name) && !empty($this->bank_account_number)) {
            $list[] = [
                'bank_name' => trim((string) $this->bank_name),
                'account_number' => trim((string) $this->bank_account_number),
                'account_holder' => trim((string) ($this->bank_account_holder ?? '')),
            ];
        }

        return $list;
    }
}
