<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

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
        'shipping_flat_rate',
        'free_shipping_min_subtotal',
        'shipping_zones',
    ];

    protected function casts(): array
    {
        return [
            'bank_accounts' => 'array',
            'shipping_flat_rate' => 'integer',
            'free_shipping_min_subtotal' => 'integer',
            'shipping_zones' => 'array',
        ];
    }

    /**
     * Return normalized shipping zones configured by admin.
     *
     * @return array<int, array{name: string, cost: int}>
     */
    public function shippingZonesList(): array
    {
        $zones = [];
        if (is_array($this->shipping_zones)) {
            foreach ($this->shipping_zones as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $name = trim((string) ($row['name'] ?? ''));
                $cost = max(0, (int) ($row['cost'] ?? 0));
                if ($name !== '') {
                    $zones[] = [
                        'name' => $name,
                        'cost' => $cost,
                    ];
                }
            }
        }

        return $zones;
    }

    /**
     * Calculate authoritative shipping cost and selected zone label for checkout.
     *
     * @return array{cost: int, base_cost: int, zone_name: ?string, is_free: bool}
     */
    public function resolveShippingCost(string $deliveryMethod, int $subtotal, ?int $zoneIndex = null): array
    {
        if ($deliveryMethod !== 'delivery') {
            return [
                'cost' => 0,
                'base_cost' => 0,
                'zone_name' => null,
                'is_free' => false,
            ];
        }

        $zones = $this->shippingZonesList();
        if (!empty($zones)) {
            if ($zoneIndex === null || !array_key_exists($zoneIndex, $zones)) {
                throw ValidationException::withMessages([
                    'shipping_zone' => 'Pilih area atau zona pengiriman terlebih dahulu.',
                ]);
            }
            $baseCost = (int) $zones[$zoneIndex]['cost'];
            $zoneName = (string) $zones[$zoneIndex]['name'];
        } else {
            $baseCost = max(0, (int) ($this->shipping_flat_rate ?? 0));
            $zoneName = null;
        }

        $minFree = (int) ($this->free_shipping_min_subtotal ?? 0);
        $isFree = $minFree > 0 && $subtotal >= $minFree;

        return [
            'cost' => $isFree ? 0 : $baseCost,
            'base_cost' => $baseCost,
            'zone_name' => $zoneName,
            'is_free' => $isFree,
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
