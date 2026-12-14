<?php

namespace App\Services;

use App\Models\Kontak;
use App\Models\Order;
use App\Models\OrderPaymentProof;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerOrderService
{
    public function __construct(private readonly AdminOrderService $adminOrderService) {}

    /**
     * Validate and resolve selected option IDs for a product using database prices.
     *
     * @return array{option_ids: array<int, int>, snapshot: array<int, array<string, mixed>>, price_delta: int, measure_delta: int, unit_delta: int, order_delta: int}
     */
    public function resolveSelectedOptions(Produk $produk, array $rawSelections): array
    {
        $produk->loadMissing('optionGroups.values');

        $validGroupIds = $produk->optionGroups->pluck('id')->all();
        foreach ($rawSelections as $groupKey => $val) {
            if ($val !== null && $val !== '') {
                if (!is_scalar($val)) {
                    throw ValidationException::withMessages([
                        'options.' . $groupKey => 'Format pilihan opsi tidak valid.',
                    ]);
                }
                if (!in_array((int) $groupKey, $validGroupIds, true)) {
                    throw ValidationException::withMessages([
                        'options' => 'Opsi yang dipilih tidak sesuai dengan produk ini.',
                    ]);
                }
            }
        }

        $optionIds = [];
        $snapshot = [];
        $measureDelta = 0;
        $unitDelta = 0;
        $orderDelta = 0;

        foreach ($produk->optionGroups as $group) {
            $rawValue = $rawSelections[$group->id] ?? $rawSelections[(string) $group->id] ?? null;

            if ($rawValue === null || $rawValue === '') {
                if ($group->is_required) {
                    throw ValidationException::withMessages([
                        'options.' . $group->id => "Pilihan {$group->name} wajib dipilih.",
                    ]);
                }
                continue;
            }

            if (!is_scalar($rawValue) || filter_var($rawValue, FILTER_VALIDATE_INT) === false) {
                throw ValidationException::withMessages([
                    'options.' . $group->id => "Pilihan untuk {$group->name} tidak valid.",
                ]);
            }

            $value = $group->values->firstWhere('id', (int) $rawValue);
            if (!$value) {
                throw ValidationException::withMessages([
                    'options.' . $group->id => "Pilihan untuk {$group->name} tidak valid.",
                ]);
            }

            $basis = $group->priceBasis();
            $delta = (int) $value->price_delta;

            $optionIds[(int) $group->id] = (int) $value->id;
            $entry = [
                'group' => $group->name,
                'label' => $value->label,
                'price_delta' => $delta,
            ];
            if ($basis !== 'per_unit') {
                $entry['price_basis'] = $basis;
            }
            $snapshot[] = $entry;

            if ($basis === 'per_measure') {
                $measureDelta += $delta;
            } elseif ($basis === 'per_order') {
                $orderDelta += $delta;
            } else {
                $unitDelta += $delta;
            }
        }

        return [
            'option_ids' => $optionIds,
            'snapshot' => $snapshot,
            'price_delta' => $measureDelta + $unitDelta + $orderDelta,
            'measure_delta' => $measureDelta,
            'unit_delta' => $unitDelta,
            'order_delta' => $orderDelta,
        ];
    }

    /**
     * Authoritative pricing calculator for all printing modes (unit, area_m2, pages, sheet_fit).
     *
     * @param  array<string, mixed>  $resolvedOptions
     * @param  array<string, mixed>  $specs
     * @return array<string, mixed>
     */
    public function calculateItemPricing(
        Produk $produk,
        int $requestedQty,
        array $resolvedOptions,
        array $specs = [],
        bool $enforceOverflow = true,
    ): array {
        $minOrderQty = max(1, (int) ($produk->min_order_qty ?? 1));
        $qtyStep = max(1, (int) ($produk->qty_step ?? 1));
        $unitLabel = $produk->unitLabel();

        if ($requestedQty < $minOrderQty) {
            throw ValidationException::withMessages([
                'quantity' => "Jumlah pesanan minimal {$minOrderQty} {$unitLabel}.",
            ]);
        }

        if ($qtyStep > 1 && (($requestedQty - $minOrderQty) % $qtyStep) !== 0) {
            throw ValidationException::withMessages([
                'quantity' => "Jumlah pesanan harus kelipatan {$qtyStep} mulai dari minimal {$minOrderQty} {$unitLabel}.",
            ]);
        }

        $mode = $produk->pricingMode();
        $measure = 1.0;
        $billableQty = $requestedQty;
        $rawM2 = null;
        $pcsPerSheet = null;
        $normalizedSpecs = [];
        $specSnapshot = [];
        $specSummary = null;

        if ($mode === 'area_m2') {
            $rawWidth = $specs['width_cm'] ?? null;
            $rawHeight = $specs['height_cm'] ?? null;

            if ($rawWidth === null || $rawWidth === '' || !is_numeric($rawWidth) || (float) $rawWidth < 10 || (float) $rawWidth > 5000) {
                throw ValidationException::withMessages([
                    'width_cm' => 'Panjang harus antara 10 sampai 5.000 cm.',
                ]);
            }
            if ($rawHeight === null || $rawHeight === '' || !is_numeric($rawHeight) || (float) $rawHeight < 10 || (float) $rawHeight > 5000) {
                throw ValidationException::withMessages([
                    'height_cm' => 'Lebar harus antara 10 sampai 5.000 cm.',
                ]);
            }

            $widthCm = round((float) $rawWidth, 2);
            $heightCm = round((float) $rawHeight, 2);
            $rawM2 = round(($widthCm / 100) * ($heightCm / 100), 2);
            $minArea = max(0.01, (float) ($produk->min_area_m2 ?? 1.00));
            $measure = max($minArea, $rawM2);
            $billableQty = $requestedQty;
            $normalizedSpecs = [
                'width_cm' => $widthCm,
                'height_cm' => $heightCm,
            ];

            $wLabel = $this->formatDimension($widthCm);
            $hLabel = $this->formatDimension($heightCm);
            $rawAreaLabel = number_format($rawM2, 2, ',', '.');
            if ($rawM2 < $minArea) {
                $minAreaLabel = number_format($minArea, 2, ',', '.');
                $specSummary = "{$wLabel} x {$hLabel} cm ({$rawAreaLabel} m2, min. {$minAreaLabel} m2)";
            } else {
                $specSummary = "{$wLabel} x {$hLabel} cm ({$rawAreaLabel} m2)";
            }

            $specSnapshot = [
                ['group' => 'Ukuran', 'label' => $specSummary, 'price_delta' => 0],
            ];
        } elseif ($mode === 'pages') {
            $rawPages = $specs['page_count'] ?? null;
            if (!is_scalar($rawPages) || filter_var($rawPages, FILTER_VALIDATE_INT) === false || (int) $rawPages < 1 || (int) $rawPages > 2000) {
                throw ValidationException::withMessages([
                    'page_count' => 'Jumlah halaman harus antara 1 sampai 2.000.',
                ]);
            }

            $pageCount = (int) $rawPages;
            $measure = (float) $pageCount;
            $billableQty = $requestedQty;
            $normalizedSpecs = ['page_count' => $pageCount];
            $specSummary = "{$pageCount} halaman";
            $specSnapshot = [
                ['group' => 'Jumlah Halaman', 'label' => $specSummary, 'price_delta' => 0],
            ];
        } elseif ($mode === 'sheet_fit') {
            $rawWidth = $specs['width_cm'] ?? null;
            $rawHeight = $specs['height_cm'] ?? null;

            if ($rawWidth === null || $rawWidth === '' || !is_numeric($rawWidth) || (float) $rawWidth < 1 || (float) $rawWidth > 47) {
                throw ValidationException::withMessages([
                    'width_cm' => 'Ukuran stiker harus antara 1 sampai 47 cm.',
                ]);
            }
            if ($rawHeight === null || $rawHeight === '' || !is_numeric($rawHeight) || (float) $rawHeight < 1 || (float) $rawHeight > 47) {
                throw ValidationException::withMessages([
                    'height_cm' => 'Ukuran stiker harus antara 1 sampai 47 cm.',
                ]);
            }

            $widthCm = round((float) $rawWidth, 2);
            $heightCm = round((float) $rawHeight, 2);

            $orient1 = (int) floor(((31 + 0.3) / ($widthCm + 0.3)) + 1e-9) * (int) floor(((47 + 0.3) / ($heightCm + 0.3)) + 1e-9);
            $orient2 = (int) floor(((31 + 0.3) / ($heightCm + 0.3)) + 1e-9) * (int) floor(((47 + 0.3) / ($widthCm + 0.3)) + 1e-9);
            $pcsPerSheet = max($orient1, $orient2);

            if ($pcsPerSheet <= 0) {
                throw ValidationException::withMessages([
                    'width_cm' => 'Ukuran stiker melebihi area cetak A3+ (maksimal 31 x 47 cm).',
                ]);
            }

            $sheetsNeeded = (int) ceil($requestedQty / $pcsPerSheet);
            $measure = 1.0;
            $billableQty = $sheetsNeeded;
            $normalizedSpecs = [
                'width_cm' => $widthCm,
                'height_cm' => $heightCm,
            ];

            $wLabel = $this->formatDimension($widthCm);
            $hLabel = $this->formatDimension($heightCm);
            $specSummary = "{$wLabel} x {$hLabel} cm ({$pcsPerSheet} pcs/lembar, {$requestedQty} pcs = {$sheetsNeeded} lembar A3+)";
            $specSnapshot = [
                ['group' => 'Ukuran Stiker', 'label' => $specSummary, 'price_delta' => 0],
            ];
        }

        $baseRate = $produk->resolveTierUnitPrice($billableQty);
        $measureDelta = (int) ($resolvedOptions['measure_delta'] ?? 0);
        $unitDelta = (int) ($resolvedOptions['unit_delta'] ?? ($resolvedOptions['price_delta'] ?? 0));
        $orderDelta = (int) ($resolvedOptions['order_delta'] ?? 0);

        $unitPriceFloat = round($measure * ($baseRate + $measureDelta)) + $unitDelta;
        if ($enforceOverflow && $unitPriceFloat > 2000000000) {
            throw ValidationException::withMessages([
                'quantity' => 'Harga satuan item melebihi batas maksimum transaksi.',
            ]);
        }
        $unitPrice = (int) $unitPriceFloat;

        $subtotalFloat = ($unitPriceFloat * $billableQty) + $orderDelta;
        if ($enforceOverflow && $subtotalFloat > 2000000000) {
            throw ValidationException::withMessages([
                'quantity' => 'Total nominal pesanan melebihi batas maksimum transaksi.',
            ]);
        }
        $subtotal = (int) $subtotalFloat;

        return [
            'pricing_mode' => $mode,
            'unit_label' => $unitLabel,
            'requested_qty' => $requestedQty,
            'billable_qty' => $billableQty,
            'measure' => $measure,
            'raw_area_m2' => $rawM2,
            'pcs_per_sheet' => $pcsPerSheet,
            'base_rate' => $baseRate,
            'measure_delta' => $measureDelta,
            'unit_delta' => $unitDelta,
            'order_delta' => $orderDelta,
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
            'specs' => $normalizedSpecs,
            'spec_snapshot' => $specSnapshot,
            'spec_summary' => $specSummary,
        ];
    }

    private function formatDimension(float $value): string
    {
        $formatted = number_format($value, 2, ',', '.');
        if (str_contains($formatted, ',')) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return $formatted;
    }

    /**
     * Hydrate session cart entries with live Produk models and compute totals.
     *
     * @param  array<int, string>|null  $selectedKeys
     * @return array{items: array<int, array<string, mixed>>, subtotal: int, total_qty: int}
     */
    public function hydrateCart(array $cart, ?array $selectedKeys = null): array
    {
        if ($selectedKeys !== null) {
            $allowed = array_flip($selectedKeys);
            $cart = array_filter(
                $cart,
                fn ($row, $k) => isset($allowed[(string) ($row['key'] ?? $k)]),
                ARRAY_FILTER_USE_BOTH
            );
        }

        if (empty($cart)) {
            return ['items' => [], 'subtotal' => 0, 'total_qty' => 0];
        }

        $productIds = collect($cart)->pluck('produk_id')->filter()->unique()->values()->all();
        $products = Produk::with(['kategori', 'optionGroups.values'])->whereIn('id', $productIds)->get()->keyBy('id');

        $aggregateQtyByProduct = [];
        $items = [];
        $subtotal = 0;
        $totalQty = 0;

        foreach ($cart as $key => $row) {
            $produk = $products->get($row['produk_id'] ?? null);
            $qty = max(1, (int) ($row['quantity'] ?? 1));
            $selectedOptions = is_array($row['selected_options'] ?? null) ? $row['selected_options'] : [];
            $selectedOptionIds = is_array($row['selected_option_ids'] ?? null) ? $row['selected_option_ids'] : [];
            $rawSpecs = is_array($row['specs'] ?? null) ? $row['specs'] : [];
            $optionsDelta = 0;
            $orderDelta = 0;
            $optionsValid = true;
            $specsValid = true;
            $resolved = [
                'option_ids' => [],
                'snapshot' => [],
                'price_delta' => 0,
                'measure_delta' => 0,
                'unit_delta' => 0,
                'order_delta' => 0,
            ];

            $pricingMode = $produk ? $produk->pricingMode() : 'unit';
            $unitLabel = $produk ? $produk->unitLabel() : 'item';
            $basePrice = $produk ? (int) $produk->harga : 0;
            $unitPrice = $basePrice;
            $lineSubtotal = $basePrice * $qty;
            $billableQty = $qty;
            $measure = 1.0;
            $pcsPerSheet = null;
            $normalizedSpecs = $rawSpecs;
            $specSummary = null;

            if ($produk) {
                try {
                    $resolved = $this->resolveSelectedOptions($produk, $selectedOptionIds);
                    $selectedOptionIds = $resolved['option_ids'];
                    $optionsDelta = $resolved['price_delta'];
                    $orderDelta = $resolved['order_delta'];
                } catch (ValidationException) {
                    $optionsValid = false;
                }

                try {
                    $pricing = $this->calculateItemPricing($produk, $qty, $resolved, $rawSpecs, false);
                    $pricingMode = $pricing['pricing_mode'];
                    $unitLabel = $pricing['unit_label'];
                    $basePrice = $pricing['base_rate'];
                    $unitPrice = $pricing['unit_price'];
                    $lineSubtotal = $pricing['subtotal'];
                    $billableQty = $pricing['billable_qty'];
                    $measure = $pricing['measure'];
                    $pcsPerSheet = $pricing['pcs_per_sheet'];
                    $normalizedSpecs = $pricing['specs'];
                    $specSummary = $pricing['spec_summary'];
                    $selectedOptions = array_merge($pricing['spec_snapshot'], $resolved['snapshot']);
                } catch (ValidationException) {
                    $specsValid = false;
                }

                $aggregateQtyByProduct[$produk->id] = ($aggregateQtyByProduct[$produk->id] ?? 0) + $billableQty;
                $subtotal += $lineSubtotal;
                $totalQty += $qty;
            }

            $available = $produk
                && $optionsValid
                && $specsValid
                && $produk->is_active
                && $produk->harga > 0
                && ($produk->isService() || $produk->stock >= $billableQty);

            $items[] = [
                'key' => (string) ($row['key'] ?? $key),
                'produk' => $produk,
                'produk_id' => $row['produk_id'] ?? null,
                'product_name' => $produk?->nama_produk ?? 'Produk tidak ditemukan',
                'base_price' => $basePrice,
                'options_price_delta' => $optionsDelta,
                'order_delta' => $orderDelta,
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'billable_qty' => $billableQty,
                'subtotal' => $lineSubtotal,
                'pricing_mode' => $pricingMode,
                'unit_label' => $unitLabel,
                'measure' => $measure,
                'pcs_per_sheet' => $pcsPerSheet,
                'specs' => $normalizedSpecs,
                'spec_summary' => $specSummary,
                'notes' => $row['notes'] ?? null,
                'selected_option_ids' => $selectedOptionIds,
                'selected_options' => $selectedOptions,
                'design_file_path' => $row['design_file_path'] ?? null,
                'design_link' => $row['design_link'] ?? null,
                'is_available' => $available,
                'product_stock' => $produk?->stock ?? 0,
                'exceeds_aggregate_stock' => false,
            ];
        }

        foreach ($items as &$item) {
            $produk = $item['produk'];
            if ($produk && $produk->isProduct()) {
                $aggregateQty = $aggregateQtyByProduct[$produk->id] ?? $item['billable_qty'];
                $item['exceeds_aggregate_stock'] = $aggregateQty > $produk->stock;
            }
        }
        unset($item);

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'total_qty' => $totalQty,
        ];
    }

    public function createFromCart(User $customer, array $cartItems, array $payload): Order
    {
        if (empty($cartItems)) {
            throw ValidationException::withMessages([
                'cart' => 'Keranjang belanja masih kosong.',
            ]);
        }

        return DB::transaction(function () use ($customer, $cartItems, $payload) {
            $productIds = collect($cartItems)->pluck('produk_id')->filter()->unique()->values()->all();
            $products = Produk::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $products->load('optionGroups.values');

            $subtotal = 0;
            $preparedItems = [];
            $requestedQtyByProduct = [];

            foreach ($cartItems as $row) {
                $qty = (int) ($row['quantity'] ?? 1);
                if ($qty < 1 || $qty > 10000) {
                    throw ValidationException::withMessages([
                        'cart' => 'Jumlah per item harus antara 1 sampai 10.000.',
                    ]);
                }

                $produk = $products->get($row['produk_id'] ?? null);
                if (!$produk || !$produk->is_active || $produk->harga <= 0) {
                    throw ValidationException::withMessages([
                        'cart' => 'Salah satu produk di keranjang sudah tidak tersedia untuk dipesan online.',
                    ]);
                }

                try {
                    $resolvedOptions = $this->resolveSelectedOptions($produk, $row['selected_option_ids'] ?? []);
                    $specs = is_array($row['specs'] ?? null) ? $row['specs'] : [];
                    $pricing = $this->calculateItemPricing($produk, $qty, $resolvedOptions, $specs, true);
                } catch (ValidationException $e) {
                    $firstMessage = collect($e->errors())->flatten()->first() ?? 'Spesifikasi item di keranjang tidak valid.';
                    throw ValidationException::withMessages([
                        'cart' => $firstMessage,
                    ]);
                }

                if ($produk->isProduct()) {
                    $requestedQtyByProduct[$produk->id] = ($requestedQtyByProduct[$produk->id] ?? 0) + $pricing['billable_qty'];
                    if ($produk->stock < $requestedQtyByProduct[$produk->id]) {
                        throw ValidationException::withMessages([
                            'cart' => "Stok untuk {$produk->nama_produk} tidak mencukupi (tersisa {$produk->stock}).",
                        ]);
                    }
                }

                $lineSubtotal = $pricing['subtotal'];
                if (($subtotal + $lineSubtotal) > 2000000000) {
                    throw ValidationException::withMessages([
                        'cart' => 'Total nominal pesanan melebihi batas maksimum transaksi.',
                    ]);
                }
                $subtotal += $lineSubtotal;

                $combinedSnapshot = array_merge($pricing['spec_snapshot'], $resolvedOptions['snapshot']);

                $preparedItems[] = [
                    'produk_id' => $produk->id,
                    'item_type' => $produk->type ?? 'product',
                    'product_name' => $produk->nama_produk,
                    'unit_price' => $pricing['unit_price'],
                    'quantity' => $pricing['billable_qty'],
                    'subtotal' => $lineSubtotal,
                    'notes' => $row['notes'] ?? null,
                    'selected_options' => !empty($combinedSnapshot) ? $combinedSnapshot : null,
                    'design_file_path' => $row['design_file_path'] ?? null,
                    'design_link' => $row['design_link'] ?? null,
                ];
            }

            $deliveryMethod = $payload['delivery_method'] ?? 'pickup';
            $zoneIndex = isset($payload['shipping_zone']) && $payload['shipping_zone'] !== ''
                ? (int) $payload['shipping_zone']
                : null;
            $kontak = Kontak::first();
            $shippingInfo = $kontak
                ? $kontak->resolveShippingCost($deliveryMethod, $subtotal, $zoneIndex)
                : ['cost' => 0, 'base_cost' => 0, 'zone_name' => null, 'is_free' => false];

            $shippingCost = (int) $shippingInfo['cost'];
            if (($subtotal + $shippingCost) > 2000000000) {
                throw ValidationException::withMessages([
                    'cart' => 'Total nominal pesanan melebihi batas maksimum transaksi.',
                ]);
            }
            $total = $subtotal + $shippingCost;

            $shippingAddress = null;
            if ($deliveryMethod === 'delivery') {
                $rawAddress = trim((string) ($payload['shipping_address'] ?? ''));
                if ($rawAddress !== '' && !empty($shippingInfo['zone_name'])) {
                    $shippingAddress = mb_substr("[Area {$shippingInfo['zone_name']}] {$rawAddress}", 0, 1000, 'UTF-8');
                } else {
                    $shippingAddress = $rawAddress !== '' ? $rawAddress : null;
                }
            }

            $order = Order::create([
                'order_number' => $this->adminOrderService->generateOrderNumber(),
                'created_by' => null,
                'customer_id' => $customer->id,
                'channel' => 'website',
                'customer_name' => $payload['customer_name'],
                'customer_phone' => $payload['customer_phone'],
                'customer_email' => $payload['customer_email'] ?? $customer->email,
                'delivery_method' => $deliveryMethod,
                'shipping_address' => $shippingAddress,
                'status' => 'new',
                'payment_status' => 'unpaid',
                'subtotal' => $subtotal,
                'discount' => 0,
                'shipping_cost' => $shippingCost,
                'total' => $total,
                'paid_amount' => 0,
                'stock_deducted_at' => null,
                'notes' => $payload['notes'] ?? null,
            ]);

            foreach ($preparedItems as $itemData) {
                $order->items()->create($itemData);
            }

            if (empty($payload['proof_image_path'])) {
                throw ValidationException::withMessages([
                    'proof_image' => 'Foto bukti pembayaran wajib diunggah untuk menyelesaikan pesanan.',
                ]);
            }

            $order->paymentProofs()->create([
                'method' => $payload['payment_method'],
                'claimed_amount' => $order->total,
                'proof_image_path' => $payload['proof_image_path'],
                'notes' => $payload['payment_notes'] ?? null,
                'status' => 'pending',
            ]);

            return $order->load(['items', 'paymentProofs']);
        });
    }

    public function submitPaymentProof(Order $order, array $payload): OrderPaymentProof
    {
        return DB::transaction(function () use ($order, $payload) {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'proof_image' => 'Pesanan sudah dibatalkan sehingga tidak dapat mengunggah bukti pembayaran.',
                ]);
            }

            if ($lockedOrder->remaining_amount <= 0) {
                throw ValidationException::withMessages([
                    'proof_image' => 'Tagihan pesanan ini sudah lunas.',
                ]);
            }

            if ($lockedOrder->paymentProofs()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages([
                    'proof_image' => 'Bukti pembayaran sebelumnya masih menunggu verifikasi admin.',
                ]);
            }

            return $lockedOrder->paymentProofs()->create([
                'method' => $payload['payment_method'],
                'claimed_amount' => $lockedOrder->remaining_amount,
                'proof_image_path' => $payload['proof_image_path'],
                'notes' => $payload['payment_notes'] ?? null,
                'status' => 'pending',
            ]);
        });
    }
}
