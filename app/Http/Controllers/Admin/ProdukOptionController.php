<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProdukOptionController extends Controller
{
    public function edit(Produk $produk)
    {
        $produk->loadMissing(['kategori', 'optionGroups.values']);

        return view('admin.produk.options', compact('produk'));
    }

    public function update(Request $request, Produk $produk)
    {
        $rawGroups = $request->input('groups', []);
        if (is_array($rawGroups)) {
            $normalizedGroups = [];
            foreach (array_values($rawGroups) as $group) {
                if (!is_array($group)) {
                    continue;
                }
                $values = [];
                if (!empty($group['values']) && is_array($group['values'])) {
                    foreach (array_values($group['values']) as $val) {
                        if (!is_array($val)) {
                            continue;
                        }
                        $values[] = [
                            'label' => is_string($val['label'] ?? null) ? trim($val['label']) : ($val['label'] ?? ''),
                            'price_delta' => ($val['price_delta'] ?? '') === '' ? 0 : $val['price_delta'],
                        ];
                    }
                }
                $normalizedGroups[] = [
                    'name' => is_string($group['name'] ?? null) ? trim($group['name']) : ($group['name'] ?? ''),
                    'is_required' => !empty($group['is_required']),
                    'price_basis' => $group['price_basis'] ?? 'per_unit',
                    'values' => $values,
                ];
            }
            $request->merge(['groups' => $normalizedGroups]);
        }

        $data = $request->validate([
            'needs_design' => 'nullable|boolean',
            'groups' => 'nullable|array|max:15',
            'groups.*.name' => 'required|string|min:2|max:100',
            'groups.*.is_required' => 'nullable|boolean',
            'groups.*.price_basis' => 'nullable|in:per_unit,per_measure,per_order',
            'groups.*.values' => 'required|array|min:1|max:30',
            'groups.*.values.*.label' => 'required|string|min:1|max:100',
            'groups.*.values.*.price_delta' => 'nullable|integer|min:0|max:1000000000',
        ], [
            'groups.max' => 'Maksimal 15 grup opsi per produk.',
            'groups.*.name.required' => 'Nama grup opsi wajib diisi.',
            'groups.*.name.min' => 'Nama grup opsi minimal 2 karakter.',
            'groups.*.name.max' => 'Nama grup opsi maksimal 100 karakter.',
            'groups.*.price_basis.in' => 'Basis tambahan harga tidak valid.',
            'groups.*.values.required' => 'Setiap grup opsi wajib memiliki minimal 1 pilihan.',
            'groups.*.values.min' => 'Setiap grup opsi wajib memiliki minimal 1 pilihan.',
            'groups.*.values.max' => 'Maksimal 30 pilihan per grup opsi.',
            'groups.*.values.*.label.required' => 'Label pilihan opsi wajib diisi.',
            'groups.*.values.*.label.max' => 'Label pilihan opsi maksimal 100 karakter.',
            'groups.*.values.*.price_delta.integer' => 'Tambahan harga harus berupa angka bulat.',
            'groups.*.values.*.price_delta.min' => 'Tambahan harga tidak boleh negatif.',
            'groups.*.values.*.price_delta.max' => 'Tambahan harga terlalu besar.',
        ]);

        DB::transaction(function () use ($request, $produk, $data) {
            $produk->update([
                'needs_design' => $request->boolean('needs_design'),
            ]);

            $produk->optionGroups()->delete();

            foreach (($data['groups'] ?? []) as $gIndex => $groupData) {
                $group = $produk->optionGroups()->create([
                    'name' => $groupData['name'],
                    'is_required' => (bool) ($groupData['is_required'] ?? false),
                    'price_basis' => $groupData['price_basis'] ?? 'per_unit',
                    'sort_order' => $gIndex,
                ]);

                foreach ($groupData['values'] as $vIndex => $valData) {
                    $group->values()->create([
                        'label' => $valData['label'],
                        'price_delta' => (int) ($valData['price_delta'] ?? 0),
                        'sort_order' => $vIndex,
                    ]);
                }
            }
        });

        return redirect()->route('admin.produk.options.edit', $produk)
            ->with('success', 'Pengaturan opsi produk berhasil disimpan.');
    }
}
