<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Produk;
use App\Models\Profile;
use App\Services\AdminOrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $this->filteredQuery($request)->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function create()
    {
        $produks = Produk::with('kategori')
            ->where('is_active', true)
            ->orderBy('nama_produk')
            ->get();

        $catalogItems = $produks->map(fn($p) => [
            'id' => $p->id,
            'nama_produk' => $p->nama_produk,
            'sku' => $p->sku,
            'type' => $p->type,
            'harga' => $p->harga,
            'stock' => $p->stock,
            'kategori' => $p->kategori?->nama_kategori ?? 'Lainnya',
        ])->values();

        $catalogCategories = $catalogItems->pluck('kategori')->filter()->unique()->values();

        return view('admin.orders.create', compact('produks', 'catalogItems', 'catalogCategories'));
    }

    public function store(Request $request, AdminOrderService $service)
    {
        $data = $request->validate([
            'channel' => 'required|in:walk_in,whatsapp',
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'nullable|string|max:20',
            'delivery_method' => 'required|in:pickup,delivery',
            'shipping_address' => 'required_if:delivery_method,delivery|nullable|string|max:1000',
            'discount' => 'nullable|integer|min:0',
            'shipping_cost' => 'nullable|integer|min:0',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'initial_payment_amount' => 'nullable|integer|min:0',
            'initial_payment_method' => 'nullable|in:cash,transfer,qris',
            'initial_payment_notes' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.produk_id' => 'required|integer|exists:produks,id',
            'items.*.quantity' => 'required|integer|min:1|max:10000',
            'items.*.unit_price' => 'nullable|integer|min:0',
            'items.*.notes' => 'nullable|string|max:500',
        ], [
            'shipping_address.required_if' => 'Alamat pengiriman wajib diisi jika metode pengambilan Diantar.',
            'items.required' => 'Tambahkan minimal 1 item pesanan.',
        ]);

        $order = $service->createOrder($request->user(), $data);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat.");
    }

    public function show(Order $order)
    {
        $order->load(['items', 'payments.receiver', 'creator']);

        return view('admin.orders.show', compact('order'));
    }

    public function storePayment(Request $request, Order $order, AdminOrderService $service)
    {
        $data = $request->validate([
            'amount' => 'required|integer|min:1',
            'method' => 'required|in:cash,transfer,qris',
            'notes' => 'nullable|string|max:255',
        ]);

        $service->recordPayment($order, $request->user(), $data);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function updateStatus(Request $request, Order $order, AdminOrderService $service)
    {
        $data = $request->validate([
            'status' => 'required|in:in_progress,ready,completed',
        ]);

        $service->updateStatus($order, $data['status']);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Status pesanan diperbarui.');
    }

    public function cancel(Request $request, Order $order, AdminOrderService $service)
    {
        $data = $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $service->cancelOrder($order, $request->user(), $data['reason']);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Pesanan dibatalkan dan stok barang fisik dikembalikan.');
    }

    public function receipt(Order $order)
    {
        $order->load(['items', 'payments', 'creator']);
        $profile = Profile::first();

        return view('admin.orders.receipt', compact('order', 'profile'));
    }

    public function exportCsv(Request $request)
    {
        $orders = $this->filteredQuery($request)->get();
        $filename = 'pesanan-oscar-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar kolom terbuka rapi di Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No Order', 'Tanggal', 'Channel', 'Pelanggan', 'No HP', 'Metode',
                'Status', 'Status Bayar', 'Subtotal', 'Diskon', 'Ongkir', 'Total', 'Terbayar', 'Sisa',
            ]);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->order_number,
                    $order->created_at->format('Y-m-d H:i'),
                    $order->channel,
                    $order->customer_name,
                    $order->customer_phone ?? '-',
                    $order->delivery_method,
                    $order->status,
                    $order->payment_status,
                    $order->subtotal,
                    $order->discount,
                    $order->shipping_cost,
                    $order->total,
                    $order->paid_amount,
                    $order->remaining_amount,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(Request $request)
    {
        $query = Order::with('items')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('search')) {
            $pattern = '%' . addcslashes(mb_strtolower(trim($request->search), 'UTF-8'), '%_\\') . '%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw('LOWER(order_number) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(customer_name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(customer_phone, \'\')) LIKE ?', [$pattern]);
            });
        }

        return $query;
    }
}
