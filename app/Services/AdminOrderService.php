<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderPaymentProof;
use App\Models\Produk;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminOrderService
{
    public function createOrder(User $admin, array $payload): Order
    {
        $items = $payload['items'] ?? [];
        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'Minimal harus ada 1 item pesanan.',
            ]);
        }

        return DB::transaction(function () use ($admin, $payload, $items) {
            $productIds = collect($items)->pluck('produk_id')->filter()->unique()->values()->all();
            $lockedProducts = Produk::whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $preparedItems = [];
            $stockLogs = [];

            foreach ($items as $row) {
                $qty = (int) ($row['quantity'] ?? 1);
                if ($qty < 1 || $qty > 10000) {
                    throw ValidationException::withMessages([
                        'items' => 'Jumlah per item harus antara 1 sampai 10.000.',
                    ]);
                }

                $produk = $lockedProducts->get($row['produk_id']);
                if (!$produk || !$produk->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'Produk yang dipilih tidak ditemukan atau tidak aktif.',
                    ]);
                }

                if ($produk->isProduct()) {
                    if ($produk->stock < $qty) {
                        throw ValidationException::withMessages([
                            'items' => "Stok untuk {$produk->nama_produk} tidak mencukupi (tersisa {$produk->stock}).",
                        ]);
                    }

                    $before = $produk->stock;
                    $after = $before - $qty;
                    $produk->update(['stock' => $after]);

                    $stockLogs[] = [
                        'produk_id' => $produk->id,
                        'user_id' => $admin->id,
                        'type' => 'order_out',
                        'quantity' => -$qty,
                        'stock_before' => $before,
                        'stock_after' => $after,
                        'unit_cost' => $produk->cost_price,
                    ];

                    $unitPrice = $produk->harga;
                } else {
                    $unitPrice = isset($row['unit_price']) && $row['unit_price'] !== ''
                        ? max(0, (int) $row['unit_price'])
                        : $produk->harga;
                }

                if ($unitPrice > 2000000000) {
                    throw ValidationException::withMessages([
                        'items' => 'Harga satuan item melebihi batas maksimum transaksi.',
                    ]);
                }
                $lineSubtotal = $unitPrice * $qty;
                if ($lineSubtotal > 2000000000 || ($subtotal + $lineSubtotal) > 2000000000) {
                    throw ValidationException::withMessages([
                        'items' => 'Total nominal pesanan melebihi batas maksimum transaksi.',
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
                ];
            }

            $deliveryMethod = $payload['delivery_method'] ?? 'pickup';
            $discount = max(0, (int) ($payload['discount'] ?? 0));
            $shippingCost = $deliveryMethod === 'delivery' ? max(0, (int) ($payload['shipping_cost'] ?? 0)) : 0;
            $total = max(0, $subtotal - $discount + $shippingCost);
            if ($total > 2000000000) {
                throw ValidationException::withMessages([
                    'items' => 'Total tagihan pesanan melebihi batas maksimum transaksi.',
                ]);
            }

            $initialPaid = max(0, (int) ($payload['initial_payment_amount'] ?? 0));
            if ($initialPaid > $total) {
                throw ValidationException::withMessages([
                    'initial_payment_amount' => 'Pembayaran awal tidak boleh melebihi total tagihan.',
                ]);
            }

            $paymentStatus = match (true) {
                $total === 0 || $initialPaid >= $total => 'paid',
                $initialPaid > 0 => 'partial',
                default => 'unpaid',
            };

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'created_by' => $admin->id,
                'channel' => $payload['channel'] ?? 'walk_in',
                'customer_name' => $payload['customer_name'],
                'customer_phone' => $payload['customer_phone'] ?? null,
                'customer_email' => $payload['customer_email'] ?? null,
                'delivery_method' => $deliveryMethod,
                'shipping_address' => $deliveryMethod === 'delivery' ? ($payload['shipping_address'] ?? null) : null,
                'status' => 'new',
                'payment_status' => $paymentStatus,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_cost' => $shippingCost,
                'total' => $total,
                'paid_amount' => $initialPaid,
                'stock_deducted_at' => now(),
                'due_date' => $payload['due_date'] ?? null,
                'notes' => $payload['notes'] ?? null,
            ]);

            foreach ($preparedItems as $itemData) {
                $order->items()->create($itemData);
            }

            if ($initialPaid > 0) {
                $order->payments()->create([
                    'received_by' => $admin->id,
                    'type' => $initialPaid >= $total ? 'full' : 'down_payment',
                    'method' => $payload['initial_payment_method'] ?? 'cash',
                    'amount' => $initialPaid,
                    'paid_at' => now(),
                    'notes' => $payload['initial_payment_notes'] ?? null,
                ]);
            }

            foreach ($stockLogs as $log) {
                StockMovement::create([
                    ...$log,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'notes' => "Pesanan {$order->order_number} ({$order->customer_name})",
                ]);
            }

            return $order->load(['items', 'payments']);
        });
    }

    public function recordPayment(Order $order, User $admin, array $payload): OrderPayment
    {
        return DB::transaction(function () use ($order, $admin, $payload) {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            return $this->applyPayment($lockedOrder, $admin, $payload);
        });
    }

    public function approvePaymentProof(OrderPaymentProof $proof, User $admin, ?int $verifiedAmount = null): OrderPayment
    {
        return DB::transaction(function () use ($proof, $admin, $verifiedAmount) {
            $lockedProof = OrderPaymentProof::where('id', $proof->id)->lockForUpdate()->firstOrFail();

            if ($lockedProof->status !== 'pending' || $lockedProof->order_payment_id !== null) {
                throw ValidationException::withMessages([
                    'proof' => 'Bukti pembayaran ini sudah diverifikasi sebelumnya.',
                ]);
            }

            $lockedOrder = Order::with('items')->where('id', $lockedProof->order_id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'proof' => 'Pesanan sudah dibatalkan sehingga bukti pembayaran tidak dapat disetujui.',
                ]);
            }

            if (!$lockedOrder->hasDeductedStock()) {
                $productIds = $lockedOrder->items
                    ->where('item_type', 'product')
                    ->pluck('produk_id')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $lockedProducts = Produk::whereIn('id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($lockedOrder->items as $item) {
                    if ($item->item_type !== 'product' || !$item->produk_id) {
                        continue;
                    }

                    $produk = $lockedProducts->get($item->produk_id);
                    if (!$produk) {
                        throw ValidationException::withMessages([
                            'proof' => "Produk {$item->product_name} tidak ditemukan di katalog.",
                        ]);
                    }

                    if ($produk->stock < $item->quantity) {
                        throw ValidationException::withMessages([
                            'proof' => "Stok untuk {$produk->nama_produk} tidak mencukupi (tersisa {$produk->stock}).",
                        ]);
                    }

                    $before = $produk->stock;
                    $after = $before - $item->quantity;
                    $produk->update(['stock' => $after]);

                    StockMovement::create([
                        'produk_id' => $produk->id,
                        'user_id' => $admin->id,
                        'type' => 'order_out',
                        'quantity' => -$item->quantity,
                        'stock_before' => $before,
                        'stock_after' => $after,
                        'unit_cost' => $produk->cost_price,
                        'reference_type' => Order::class,
                        'reference_id' => $lockedOrder->id,
                        'notes' => "Pesanan {$lockedOrder->order_number} ({$lockedOrder->customer_name})",
                    ]);
                }

                $lockedOrder->update(['stock_deducted_at' => now()]);
            }

            $amount = $verifiedAmount ?? $lockedProof->claimed_amount;
            $payment = $this->applyPayment($lockedOrder, $admin, [
                'amount' => $amount,
                'method' => $lockedProof->method,
                'notes' => 'Verifikasi bukti bayar #' . $lockedProof->id,
            ]);

            $lockedProof->update([
                'status' => 'approved',
                'order_payment_id' => $payment->id,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            if ($lockedOrder->fresh()->remaining_amount <= 0) {
                $lockedOrder->paymentProofs()
                    ->where('status', 'pending')
                    ->where('id', '!=', $lockedProof->id)
                    ->update([
                        'status' => 'rejected',
                        'verified_by' => $admin->id,
                        'verified_at' => now(),
                        'rejection_reason' => 'Pesanan sudah lunas oleh bukti pembayaran lain',
                    ]);
            }

            return $payment;
        });
    }

    public function rejectPaymentProof(OrderPaymentProof $proof, User $admin, string $reason): OrderPaymentProof
    {
        return DB::transaction(function () use ($proof, $admin, $reason) {
            $lockedProof = OrderPaymentProof::where('id', $proof->id)->lockForUpdate()->firstOrFail();

            if ($lockedProof->status !== 'pending') {
                throw ValidationException::withMessages([
                    'rejection_reason' => 'Hanya bukti pembayaran berstatus menunggu yang dapat ditolak.',
                ]);
            }

            $lockedProof->update([
                'status' => 'rejected',
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => trim($reason),
            ]);

            return $lockedProof->fresh();
        });
    }

    private function applyPayment(Order $lockedOrder, User $admin, array $payload): OrderPayment
    {
        if ($lockedOrder->status === 'cancelled') {
            throw ValidationException::withMessages([
                'amount' => 'Tidak dapat mencatat pembayaran untuk pesanan yang sudah dibatalkan.',
            ]);
        }

        if ($lockedOrder->payment_status === 'paid' || $lockedOrder->remaining_amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Pesanan ini sudah lunas.',
            ]);
        }

        $amount = (int) $payload['amount'];
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran harus lebih dari 0.',
            ]);
        }

        if ($amount > $lockedOrder->remaining_amount) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran melebihi sisa tagihan (Rp ' . number_format($lockedOrder->remaining_amount, 0, ',', '.') . ').',
            ]);
        }

        $newPaid = $lockedOrder->paid_amount + $amount;
        $isSettlement = $newPaid >= $lockedOrder->total;

        $payment = $lockedOrder->payments()->create([
            'received_by' => $admin->id,
            'type' => $isSettlement ? 'settlement' : 'down_payment',
            'method' => $payload['method'] ?? 'cash',
            'amount' => $amount,
            'paid_at' => now(),
            'notes' => $payload['notes'] ?? null,
        ]);

        $lockedOrder->update([
            'paid_amount' => $newPaid,
            'payment_status' => $isSettlement ? 'paid' : 'partial',
        ]);

        return $payment;
    }

    public function updateStatus(Order $order, string $targetStatus): Order
    {
        $validStatuses = ['new', 'in_progress', 'ready', 'completed'];
        if (!in_array($targetStatus, $validStatuses, true)) {
            throw ValidationException::withMessages([
                'status' => "Status '{$targetStatus}' tidak valid.",
            ]);
        }

        return DB::transaction(function () use ($order, $targetStatus) {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan yang sudah dibatalkan tidak dapat diubah statusnya.',
                ]);
            }

            if ($targetStatus === 'completed' && $lockedOrder->payment_status !== 'paid') {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan belum lunas. Catat pelunasan terlebih dahulu sebelum menyelesaikan pesanan.',
                ]);
            }

            if ($lockedOrder->status === $targetStatus) {
                return $lockedOrder->fresh();
            }

            $updates = ['status' => $targetStatus];
            if ($targetStatus === 'completed') {
                $updates['completed_at'] = now();
            } elseif ($lockedOrder->status === 'completed') {
                $updates['completed_at'] = null;
            }

            $lockedOrder->update($updates);

            return $lockedOrder->fresh();
        });
    }

    public function cancelOrder(Order $order, User $admin, string $reason): Order
    {
        return DB::transaction(function () use ($order, $admin, $reason) {
            $lockedOrder = Order::with('items')->where('id', $order->id)->lockForUpdate()->firstOrFail();

            if (!in_array($lockedOrder->status, ['new', 'in_progress', 'ready'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan dengan status saat ini tidak dapat dibatalkan.',
                ]);
            }

            if ($lockedOrder->hasDeductedStock()) {
                foreach ($lockedOrder->items as $item) {
                    if ($item->item_type === 'product' && $item->produk_id) {
                        $produk = Produk::where('id', $item->produk_id)->lockForUpdate()->first();
                        if ($produk) {
                            $before = $produk->stock;
                            $after = $before + $item->quantity;
                            $produk->update(['stock' => $after]);

                            StockMovement::create([
                                'produk_id' => $produk->id,
                                'user_id' => $admin->id,
                                'type' => 'order_cancel_in',
                                'quantity' => $item->quantity,
                                'stock_before' => $before,
                                'stock_after' => $after,
                                'unit_cost' => $produk->cost_price,
                                'reference_type' => Order::class,
                                'reference_id' => $lockedOrder->id,
                                'notes' => "Pembatalan pesanan {$lockedOrder->order_number}: {$reason}",
                            ]);
                        }
                    }
                }
            }

            $lockedOrder->paymentProofs()
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'verified_by' => $admin->id,
                    'verified_at' => now(),
                    'rejection_reason' => 'Pesanan dibatalkan',
                ]);

            $existingNotes = $lockedOrder->notes ? $lockedOrder->notes . "\n" : '';
            $lockedOrder->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'notes' => $existingNotes . '[Dibatalkan] ' . $reason,
            ]);

            return $lockedOrder->fresh();
        });
    }

    public function generateOrderNumber(): string
    {
        do {
            $code = 'ORD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Order::where('order_number', $code)->exists());

        return $code;
    }
}
