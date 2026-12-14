<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kontak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ShippingSettingController extends Controller
{
    public function index()
    {
        $kontak = Kontak::first();

        return view('admin.shipping.index', compact('kontak'));
    }

    public function storeOrUpdate(Request $request)
    {
        $rawZones = $request->input('shipping_zones');
        $normalizedZones = [];

        if (is_array($rawZones)) {
            foreach (array_values($rawZones) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $name = is_string($row['name'] ?? null) ? trim($row['name']) : '';
                $rawCost = $row['cost'] ?? '';
                if ($name === '' && ($rawCost === '' || $rawCost === null)) {
                    continue;
                }
                $normalizedZones[] = [
                    'name' => $name,
                    'cost' => $rawCost,
                ];
            }
        }

        $cleanFlat = $request->input('shipping_flat_rate');
        $cleanMinFree = $request->input('free_shipping_min_subtotal');

        $request->merge([
            'shipping_flat_rate' => ($cleanFlat === '' || $cleanFlat === null) ? 0 : $cleanFlat,
            'free_shipping_min_subtotal' => ($cleanMinFree === '' || $cleanMinFree === null) ? null : $cleanMinFree,
            'shipping_zones' => $normalizedZones,
        ]);

        $data = $request->validate([
            'shipping_flat_rate' => 'required|integer|min:0|max:10000000',
            'free_shipping_min_subtotal' => 'nullable|integer|min:0|max:1000000000',
            'shipping_zones' => 'nullable|array|max:20',
            'shipping_zones.*.name' => 'required|string|max:100',
            'shipping_zones.*.cost' => 'required|integer|min:0|max:10000000',
        ], [
            'shipping_flat_rate.required' => 'Tarif ongkos kirim flat wajib diisi.',
            'shipping_flat_rate.integer' => 'Tarif ongkos kirim flat harus berupa angka bulat.',
            'shipping_flat_rate.min' => 'Tarif ongkos kirim flat tidak boleh bernilai negatif.',
            'shipping_flat_rate.max' => 'Tarif ongkos kirim flat maksimal Rp 10.000.000.',
            'free_shipping_min_subtotal.integer' => 'Minimal belanja gratis ongkir harus berupa angka bulat.',
            'free_shipping_min_subtotal.min' => 'Minimal belanja gratis ongkir tidak boleh bernilai negatif.',
            'free_shipping_min_subtotal.max' => 'Minimal belanja gratis ongkir melebihi batas maksimum.',
            'shipping_zones.max' => 'Daftar zona pengiriman maksimal 20 baris.',
            'shipping_zones.*.name.required' => 'Nama area atau zona wajib diisi pada setiap baris zona.',
            'shipping_zones.*.name.max' => 'Nama zona maksimal 100 karakter.',
            'shipping_zones.*.cost.required' => 'Tarif ongkir wajib diisi pada setiap baris zona.',
            'shipping_zones.*.cost.integer' => 'Tarif zona harus berupa angka bulat.',
            'shipping_zones.*.cost.min' => 'Tarif zona tidak boleh bernilai negatif.',
            'shipping_zones.*.cost.max' => 'Tarif zona maksimal Rp 10.000.000.',
        ]);

        $cleanZones = collect($data['shipping_zones'] ?? [])
            ->map(fn ($row) => [
                'name' => trim((string) $row['name']),
                'cost' => (int) $row['cost'],
            ])
            ->values()
            ->all();

        $payload = [
            'shipping_flat_rate' => (int) $data['shipping_flat_rate'],
            'free_shipping_min_subtotal' => isset($data['free_shipping_min_subtotal']) && (int) $data['free_shipping_min_subtotal'] > 0
                ? (int) $data['free_shipping_min_subtotal']
                : null,
            'shipping_zones' => !empty($cleanZones) ? $cleanZones : null,
        ];

        $kontak = Kontak::first();
        if ($kontak) {
            $kontak->update($payload);
        } else {
            Kontak::create([
                'alamat' => '-',
                'email' => 'toko@oscarmultimedia.id',
                ...$payload,
            ]);
        }

        Cache::forget('site_kontak');

        return redirect()->route('admin.shipping.index')
            ->with('success', 'Pengaturan ongkos kirim berhasil disimpan!');
    }
}
