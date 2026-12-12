<?php

namespace App\Services;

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
     * @return array{option_ids: array<int, int>, snapshot: array<int, array<string, mixed>>, price_delta: int}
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
        $priceDelta = 0;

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

            $optionIds[(int) $group->id] = (int) $value->id;
            $snapshot[] = [
                'group' => $group->name,
                'label' => $value->label,
                'price_delta' => (int) $value->price_delta,
            ];
            $priceDelta += (int) $value->price_delta;
        }

        return [
            'option_ids' => $optionIds,
            'snapshot' => $snapshot,
            'price_delta' => $priceDelta,
        ];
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
        foreach ($cart as $row) {
            $pid = $row['produk_id'] ?? null;
            if ($pid) {
                $aggregateQtyByProduct[$pid] = ($aggregateQtyByProduct[$pid] ?? 0) + max(1, (int) ($row['quantity'] ?? 1));
            }
        }

        $items = [];
        $subtotal = 0;
        $totalQty = 0;

        foreach ($cart as $key => $row) {
            $produk = $products->get($row['produk_id'] ?? null);
            $qty = max(1, (int) ($row['quantity'] ?? 1));
            $selectedOptions = is_array($row['selected_options'] ?? null) ? $row['selected_options'] : [];
            $selectedOptionIds = is_array($row['selected_option_ids'] ?? null) ? $row['selected_option_ids'] : [];
            $optionsDelta = 0;
            $optionsValid = true;

            if ($produk) {
                try {
                    $resolved = $this->resolveSelectedOptions($produk, $selectedOptionIds);
                    $selectedOptions = $resolved['snapshot'];
                    $selectedOptionIds = $resolved['option_ids'];
                    $optionsDelta = $resolved['price_delta'];
                } catch (ValidationException) {
                    $optionsValid = false;
                }
            }

            $basePrice = $produk ? (int) $produk->harga : 0;
            $unitPrice = $produk ? ($basePrice + $optionsDelta) : 0;
            $lineSubtotal = $unitPrice * $qty;
            $available = $produk
                && $optionsValid
                && $produk->is_active
                && $produk->harga > 0
                && ($produk->isService() || $produk->stock >= $qty);

            $aggregateQty = $produk ? ($aggregateQtyByProduct[$produk->id] ?? $qty) : $qty;
            $exceedsAggregateStock = $produk && $produk->isProduct() && $aggregateQty > $produk->stock;

            if ($produk) {
                $subtotal += $lineSubtotal;
                $totalQty += $qty;
            }

            $items[] = [
                'key' => (string) ($row['key'] ?? $key),
                'produk' => $produk,
                'produk_id' => $row['produk_id'] ?? null,
                'product_name' => $produk?->nama_produk ?? 'Produk tidak ditemukan',
                'base_price' => $basePrice,
                'options_price_delta' => $optionsDelta,
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'subtotal' => $lineSubtotal,
                'notes' => $row['notes'] ?? null,
                'selected_option_ids' => $selectedOptionIds,
                'selected_options' => $selectedOptions,
                'design_file_path' => $row['design_file_path'] ?? null,
                'design_link' => $row['design_link'] ?? null,
                'is_available' => $available,
                'product_stock' => $produk?->stock ?? 0,
                'exceeds_aggregate_stock' => $exceedsAggregateStock,
            ];
        }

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

                if ($produk->isProduct()) {
                    $requestedQtyByProduct[$produk->id] = ($requestedQtyByProduct[$produk->id] ?? 0) + $qty;
                    if ($produk->stock < $requestedQtyByProduct[$produk->id]) {
                        throw ValidationException::withMessages([
                            'cart' => "Stok untuk {$produk->nama_produk} tidak mencukupi (tersisa {$produk->stock}).",
                        ]);
                    }
                }

                $resolvedOptions = $this->resolveSelectedOptions($produk, $row['selected_option_ids'] ?? []);
                $unitPrice = (int) $produk->harga + $resolvedOptions['price_delta'];
                if ($unitPrice > 2000000000) {
                    throw ValidationException::withMessages([
                        'cart' => 'Harga satuan item melebihi batas maksimum transaksi.',
                    ]);
                }
                $lineSubtotal = $unitPrice * $qty;
                if ($lineSubtotal > 2000000000 || ($subtotal + $lineSubtotal) > 2000000000) {
                    throw ValidationException::withMessages([
                        'cart' => 'Total nominal pesanan melebihi batas maksimum transaksi.',
                    ]);
                }
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'produk_id' => $produk->id,
                    'item_type' => $produk->type ?? 'product',
                    'product_name' => $produk->nama_produk,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $lineSubtotal,
                    'notes' => $row['notes'] ?? null,
                    'selected_options' => !empty($resolvedOptions['snapshot']) ? $resolvedOptions['snapshot'] : null,
                    'design_file_path' => $row['design_file_path'] ?? null,
                    'design_link' => $row['design_link'] ?? null,
                ];
            }

            $deliveryMethod = $payload['delivery_method'] ?? 'pickup';
            $total = $subtotal;

            $order = Order::create([
                'order_number' => $this->adminOrderService->generateOrderNumber(),
                'created_by' => null,
                'customer_id' => $customer->id,
                'channel' => 'website',
                'customer_name' => $payload['customer_name'],
                'customer_phone' => $payload['customer_phone'],
                'customer_email' => $payload['customer_email'] ?? $customer->email,
                'delivery_method' => $deliveryMethod,
                'shipping_address' => $deliveryMethod === 'delivery' ? ($payload['shipping_address'] ?? null) : null,
                'status' => 'new',
                'payment_status' => 'unpaid',
                'subtotal' => $subtotal,
                'discount' => 0,
                'shipping_cost' => 0,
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
