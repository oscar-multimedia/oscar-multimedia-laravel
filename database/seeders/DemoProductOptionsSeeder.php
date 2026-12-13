<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DemoProductOptionsSeeder extends Seeder
{
    /**
     * Seeder aman & idempoten untuk 4 produk demo percetakan dinamis beserta opsi & price_basis.
     * Tidak menyentuh Profile, Kontak, User, atau Order.
     */
    public function run(): void
    {
        $katPrinting = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

        $productsConfig = [
            'Cetak Spanduk Flexi 280gr' => [
                'attributes' => [
                    'kategori_id' => $katPrinting->id,
                    'type' => 'service',
                    'harga' => 25000,
                    'pricing_mode' => 'area_m2',
                    'unit_label' => 'm2',
                    'min_order_qty' => 1,
                    'qty_step' => 1,
                    'min_area_m2' => 1.00,
                    'price_tiers' => null,
                    'stock' => 0,
                    'min_stock' => 0,
                    'is_active' => true,
                    'needs_design' => true,
                    'deskripsi' => "- Harga per m2\n- Gratis mata ayam",
                    'foto' => 'https://placehold.co/800x600/dbeafe/0f172a.png?text=Spanduk+Flexi',
                ],
                'groups' => [
                    [
                        'name' => 'Bahan Spanduk',
                        'is_required' => true,
                        'price_basis' => 'per_measure',
                        'values' => [
                            ['label' => 'Flexi China 280gr', 'price_delta' => 0],
                            ['label' => 'Flexi Korea 440gr', 'price_delta' => 15000],
                            ['label' => 'Albatros Indoor', 'price_delta' => 25000],
                        ],
                    ],
                    [
                        'name' => 'Finishing',
                        'is_required' => true,
                        'price_basis' => 'per_unit',
                        'values' => [
                            ['label' => 'Mata Ayam 4 Sudut', 'price_delta' => 0],
                            ['label' => 'Selongsong Bambu', 'price_delta' => 2500],
                            ['label' => 'Potong Pas Tanpa Sisa', 'price_delta' => 0],
                        ],
                    ],
                    [
                        'name' => 'Jasa Desain',
                        'is_required' => false,
                        'price_basis' => 'per_order',
                        'values' => [
                            ['label' => 'Tambah Jasa Desain Layout', 'price_delta' => 25000],
                        ],
                    ],
                ],
            ],
            'Pin Custom Peniti' => [
                'attributes' => [
                    'kategori_id' => $katPrinting->id,
                    'type' => 'service',
                    'harga' => 3500,
                    'pricing_mode' => 'unit',
                    'unit_label' => 'pcs',
                    'min_order_qty' => 10,
                    'qty_step' => 5,
                    'min_area_m2' => 1.00,
                    'price_tiers' => [
                        ['min_qty' => 50, 'unit_price' => 3000],
                        ['min_qty' => 100, 'unit_price' => 2500],
                    ],
                    'stock' => 0,
                    'min_stock' => 0,
                    'is_active' => true,
                    'needs_design' => true,
                    'deskripsi' => "- Ukuran 4,4 cm dan 5,8 cm\n- Laminasi glossy/doff",
                    'foto' => 'https://placehold.co/800x600/e0f2fe/0f172a.png?text=Pin+Custom',
                ],
                'groups' => [
                    [
                        'name' => 'Ukuran Pin',
                        'is_required' => true,
                        'price_basis' => 'per_unit',
                        'values' => [
                            ['label' => '4,4 cm', 'price_delta' => 0],
                            ['label' => '5,8 cm', 'price_delta' => 1500],
                        ],
                    ],
                    [
                        'name' => 'Laminasi',
                        'is_required' => false,
                        'price_basis' => 'per_unit',
                        'values' => [
                            ['label' => 'Glossy', 'price_delta' => 0],
                            ['label' => 'Doff / Matte', 'price_delta' => 500],
                            ['label' => 'Kanvas', 'price_delta' => 1000],
                        ],
                    ],
                ],
            ],
            'Cetak Stiker A3+' => [
                'attributes' => [
                    'kategori_id' => $katPrinting->id,
                    'type' => 'service',
                    'harga' => 15000,
                    'pricing_mode' => 'sheet_fit',
                    'unit_label' => 'lembar A3+',
                    'min_order_qty' => 1,
                    'qty_step' => 1,
                    'min_area_m2' => 1.00,
                    'price_tiers' => [
                        ['min_qty' => 10, 'unit_price' => 12000],
                        ['min_qty' => 50, 'unit_price' => 10000],
                    ],
                    'stock' => 0,
                    'min_stock' => 0,
                    'is_active' => true,
                    'needs_design' => true,
                    'deskripsi' => "- Area cetak A3+ 31 x 47 cm\n- Hitung otomatis jumlah pcs per lembar",
                    'foto' => 'https://placehold.co/800x600/fef9c3/0f172a.png?text=Stiker+A3%2B',
                ],
                'groups' => [
                    [
                        'name' => 'Bahan Stiker',
                        'is_required' => true,
                        'price_basis' => 'per_unit',
                        'values' => [
                            ['label' => 'Chromo Glossy', 'price_delta' => 0],
                            ['label' => 'Vinyl Glossy Anti Air', 'price_delta' => 5000],
                            ['label' => 'Transparan', 'price_delta' => 5000],
                        ],
                    ],
                    [
                        'name' => 'Cutting',
                        'is_required' => true,
                        'price_basis' => 'per_unit',
                        'values' => [
                            ['label' => 'Kiss Cut Setengah Putus', 'price_delta' => 0],
                            ['label' => 'Die Cut Putus Satuan', 'price_delta' => 3000],
                        ],
                    ],
                    [
                        'name' => 'Jasa Desain',
                        'is_required' => false,
                        'price_basis' => 'per_order',
                        'values' => [
                            ['label' => 'Setting Layout dan Cutting', 'price_delta' => 15000],
                        ],
                    ],
                ],
            ],
            'Cetak Dokumen & Buku' => [
                'attributes' => [
                    'kategori_id' => $katPrinting->id,
                    'type' => 'service',
                    'harga' => 500,
                    'pricing_mode' => 'pages',
                    'unit_label' => 'buku',
                    'min_order_qty' => 1,
                    'qty_step' => 1,
                    'min_area_m2' => 1.00,
                    'price_tiers' => null,
                    'stock' => 0,
                    'min_stock' => 0,
                    'is_active' => true,
                    'needs_design' => true,
                    'deskripsi' => "- Biaya cetak dihitung per halaman\n- Pilihan jilid dihitung per buku",
                    'foto' => 'https://placehold.co/800x600/dcfce7/0f172a.png?text=Cetak+Buku',
                ],
                'groups' => [
                    [
                        'name' => 'Jenis Cetak',
                        'is_required' => true,
                        'price_basis' => 'per_measure',
                        'values' => [
                            ['label' => 'Hitam Putih HVS 80gr', 'price_delta' => 0],
                            ['label' => 'Full Color HVS 80gr', 'price_delta' => 1000],
                        ],
                    ],
                    [
                        'name' => 'Jilid',
                        'is_required' => true,
                        'price_basis' => 'per_unit',
                        'values' => [
                            ['label' => 'Steples Tengah', 'price_delta' => 2000],
                            ['label' => 'Lakban Tebal', 'price_delta' => 5000],
                            ['label' => 'Spiral Kawat', 'price_delta' => 12000],
                        ],
                    ],
                    [
                        'name' => 'Jasa Desain Cover',
                        'is_required' => false,
                        'price_basis' => 'per_order',
                        'values' => [
                            ['label' => 'Desain Cover Custom', 'price_delta' => 25000],
                        ],
                    ],
                ],
            ],
        ];

        DB::transaction(function () use ($productsConfig) {
            foreach ($productsConfig as $namaProduk => $config) {
                $produk = Produk::where('nama_produk', $namaProduk)->first();
                if ($produk) {
                    $attrs = $config['attributes'];
                    // Pertahankan foto dan kategori existing jika sudah ada
                    unset($attrs['foto'], $attrs['kategori_id']);
                    $produk->update($attrs);
                } else {
                    $produk = Produk::create([
                        'nama_produk' => $namaProduk,
                        ...$config['attributes'],
                    ]);
                }

                $produk->optionGroups()->delete();

                foreach ($config['groups'] as $gIdx => $gData) {
                    $group = $produk->optionGroups()->create([
                        'name' => $gData['name'],
                        'is_required' => $gData['is_required'],
                        'price_basis' => $gData['price_basis'],
                        'sort_order' => $gIdx,
                    ]);

                    foreach ($gData['values'] as $vIdx => $vData) {
                        $group->values()->create([
                            'label' => $vData['label'],
                            'price_delta' => $vData['price_delta'],
                            'sort_order' => $vIdx,
                        ]);
                    }
                }
            }
        });

        Cache::forget('site_kategoris');
        Cache::forget('home_highlighted');
        Cache::forget('home_recent_photos');
        foreach (Kategori::pluck('id') as $katId) {
            Cache::forget('home_printing_' . $katId);
            Cache::forget('home_desain_' . $katId);
        }
    }
}
