<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderInvoiceMail;
use App\Models\Kontak;
use App\Models\Order;
use App\Models\OrderPaymentProof;
use App\Models\Produk;
use App\Models\Profile;
use App\Services\AdminOrderService;
use App\Services\ExcelExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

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
        $kontak = Kontak::first();
        $shippingFlatRate = (int) ($kontak->shipping_flat_rate ?? 0);
        $shippingZones = $kontak ? $kontak->shippingZonesList() : [];
        $freeShippingMin = (int) ($kontak->free_shipping_min_subtotal ?? 0);

        return view('admin.orders.create', compact(
            'produks',
            'catalogItems',
            'catalogCategories',
            'shippingFlatRate',
            'shippingZones',
            'freeShippingMin'
        ));
    }

    public function store(Request $request, AdminOrderService $service)
    {
        $cleanPhone = is_string($request->customer_phone) ? trim($request->customer_phone) : $request->customer_phone;
        $cleanName = is_string($request->customer_name) ? trim($request->customer_name) : $request->customer_name;
        $request->merge([
            'customer_name' => $cleanName,
            'customer_phone' => $cleanPhone !== '' ? $cleanPhone : null,
        ]);

        $data = $request->validate([
            'channel' => 'required|in:walk_in,whatsapp',
            'customer_name' => 'required|string|min:2|max:100',
            'customer_phone' => ['nullable', 'string', 'regex:/^[0-9]{8,15}$/'],
            'delivery_method' => 'required|in:pickup,delivery',
            'shipping_address' => 'required_if:delivery_method,delivery|nullable|string|max:1000',
            'discount' => 'nullable|integer|min:0|max:1000000000',
            'shipping_cost' => 'nullable|integer|min:0|max:1000000000',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'initial_payment_amount' => 'nullable|integer|min:0|max:1000000000',
            'initial_payment_method' => 'nullable|in:cash,transfer,qris',
            'initial_payment_notes' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.produk_id' => 'required|integer|exists:produks,id',
            'items.*.quantity' => 'required|integer|min:1|max:10000',
            'items.*.unit_price' => 'nullable|integer|min:0|max:1000000000',
            'items.*.notes' => 'nullable|string|max:500',
        ], [
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'customer_name.min' => 'Nama pelanggan minimal 2 karakter.',
            'customer_phone.regex' => 'No. WhatsApp / HP harus berupa angka saja (8–15 digit).',
            'shipping_address.required_if' => 'Alamat pengiriman wajib diisi jika metode pengambilan Diantar.',
            'discount.min' => 'Diskon tidak boleh bernilai negatif.',
            'discount.max' => 'Nominal diskon terlalu besar.',
            'shipping_cost.min' => 'Ongkos kirim tidak boleh bernilai negatif.',
            'shipping_cost.max' => 'Nominal ongkos kirim terlalu besar.',
            'initial_payment_amount.min' => 'Nominal pembayaran awal tidak boleh bernilai negatif.',
            'initial_payment_amount.max' => 'Nominal pembayaran awal terlalu besar.',
            'items.required' => 'Tambahkan minimal 1 item pesanan.',
            'items.*.quantity.min' => 'Jumlah item minimal 1.',
            'items.*.unit_price.min' => 'Harga satuan item tidak boleh bernilai negatif.',
            'items.*.unit_price.max' => 'Harga satuan item terlalu besar.',
        ]);

        $order = $service->createOrder($request->user(), $data);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat.");
    }

    public function show(Order $order)
    {
        $order->load(['items', 'payments.receiver', 'paymentProofs.verifier', 'creator', 'customer']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateCustomer(Request $request, Order $order)
    {
        if ($order->status === 'cancelled') {
            return redirect()->route('admin.orders.show', $order)
                ->withErrors(['customer' => 'Informasi pelanggan tidak dapat diubah karena pesanan sudah dibatalkan.']);
        }

        $cleanName = is_string($request->customer_name) ? trim($request->customer_name) : $request->customer_name;
        $cleanPhone = is_string($request->customer_phone) ? trim($request->customer_phone) : $request->customer_phone;
        $cleanEmail = is_string($request->customer_email) ? trim($request->customer_email) : $request->customer_email;
        $cleanAddress = is_string($request->shipping_address) ? trim($request->shipping_address) : $request->shipping_address;
        $cleanNotes = is_string($request->notes) ? trim($request->notes) : $request->notes;

        $request->merge([
            'customer_name' => $cleanName,
            'customer_phone' => $cleanPhone !== '' ? $cleanPhone : null,
            'customer_email' => $cleanEmail !== '' ? $cleanEmail : null,
            'shipping_address' => $cleanAddress !== '' ? $cleanAddress : null,
            'notes' => $cleanNotes !== '' ? $cleanNotes : null,
        ]);

        $data = $request->validate([
            'customer_name' => 'required|string|min:2|max:100',
            'customer_phone' => ['nullable', 'string', 'regex:/^[0-9]{8,15}$/'],
            'customer_email' => 'nullable|email|max:255',
            'shipping_address' => ($order->isDelivery() ? 'required' : 'nullable') . '|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ], [
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'customer_name.min' => 'Nama pelanggan minimal 2 karakter.',
            'customer_name.max' => 'Nama pelanggan maksimal 100 karakter.',
            'customer_phone.regex' => 'No. WhatsApp / HP harus berupa angka saja (8–15 digit).',
            'customer_email.email' => 'Format alamat email pelanggan tidak valid.',
            'shipping_address.required' => 'Alamat pengiriman wajib diisi jika metode pengambilan Diantar.',
            'shipping_address.max' => 'Alamat pengiriman maksimal 1000 karakter.',
            'notes.max' => 'Catatan pesanan maksimal 1000 karakter.',
        ]);

        $order->update($data);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Informasi pelanggan berhasil diperbarui.');
    }

    public function storePayment(Request $request, Order $order, AdminOrderService $service)
    {
        $data = $request->validate([
            'amount' => 'required|integer|min:1|max:1000000000',
            'method' => 'required|in:cash,transfer,qris',
            'notes' => 'nullable|string|max:255',
        ], [
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.integer' => 'Nominal pembayaran harus berupa angka bulat.',
            'amount.min' => 'Nominal pembayaran minimal Rp 1.',
            'amount.max' => 'Nominal pembayaran terlalu besar.',
            'method.required' => 'Metode pembayaran wajib dipilih.',
            'method.in' => 'Metode pembayaran tidak valid.',
        ]);

        $service->recordPayment($order, $request->user(), $data);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function updateStatus(Request $request, Order $order, AdminOrderService $service)
    {
        $data = $request->validate([
            'status' => 'required|in:new,in_progress,ready,completed',
        ], [
            'status.required' => 'Tahap pesanan wajib dipilih.',
            'status.in' => 'Tahap pesanan tidak valid.',
        ]);

        $service->updateStatus($order, $data['status']);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Status pesanan diperbarui.');
    }

    public function cancel(Request $request, Order $order, AdminOrderService $service)
    {
        $request->merge([
            'reason' => is_string($request->reason) ? trim($request->reason) : $request->reason,
        ]);

        $data = $request->validate([
            'reason' => 'required|string|min:3|max:255',
        ], [
            'reason.required' => 'Alasan pembatalan wajib diisi.',
            'reason.min' => 'Alasan pembatalan minimal 3 karakter.',
        ]);

        $service->cancelOrder($order, $request->user(), $data['reason']);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Pesanan dibatalkan dan stok barang fisik dikembalikan.');
    }

    public function approveProof(Request $request, Order $order, OrderPaymentProof $proof, AdminOrderService $service)
    {
        abort_unless($proof->order_id === $order->id, 404);

        $data = $request->validate([
            'verified_amount' => 'nullable|integer|min:1|max:1000000000',
        ], [
            'verified_amount.integer' => 'Nominal terverifikasi harus berupa angka bulat.',
            'verified_amount.min' => 'Nominal terverifikasi minimal Rp 1.',
            'verified_amount.max' => 'Nominal terverifikasi terlalu besar.',
        ]);

        $verifiedAmount = isset($data['verified_amount']) ? (int) $data['verified_amount'] : null;
        $service->approvePaymentProof($proof, $request->user(), $verifiedAmount);

        OrderInvoiceMail::sendSafe($order->fresh(['items', 'payments']), 'payment_approved');

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Bukti pembayaran disetujui dan pembayaran tercatat.');
    }

    public function rejectProof(Request $request, Order $order, OrderPaymentProof $proof, AdminOrderService $service)
    {
        abort_unless($proof->order_id === $order->id, 404);

        $request->merge([
            'rejection_reason' => is_string($request->rejection_reason) ? trim($request->rejection_reason) : $request->rejection_reason,
        ]);

        $data = $request->validate([
            'rejection_reason' => 'required|string|min:3|max:255',
        ], [
            'rejection_reason.required' => 'Alasan penolakan bukti wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan bukti minimal 3 karakter.',
            'rejection_reason.max' => 'Alasan penolakan bukti maksimal 255 karakter.',
        ]);

        $service->rejectPaymentProof($proof, $request->user(), $data['rejection_reason']);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Bukti pembayaran ditolak.');
    }

    public function sendInvoiceEmail(Order $order)
    {
        if (empty($order->customer_email)) {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'Alamat email pelanggan belum diisi. Lengkapi terlebih dahulu melalui Edit Info Pelanggan.');
        }

        $mailType = $order->payment_status === 'paid' ? 'payment_approved' : 'created';
        $order->loadMissing(['items', 'payments', 'creator']);

        try {
            Mail::to($order->customer_email)->send(new OrderInvoiceMail($order, $mailType));
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim ulang email nota pesanan oleh admin', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'email' => $order->customer_email,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.orders.show', $order)
                ->with('error', "Gagal mengirim email nota ke {$order->customer_email}. Periksa konfigurasi email dan coba lagi.");
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "Nota pesanan {$order->order_number} berhasil dikirim ke {$order->customer_email}.");
    }

    public function receipt(Order $order)
    {
        $order->load(['items', 'payments.receiver', 'creator']);
        $profile = Profile::first();
        $kontak = Kontak::first();

        return view('admin.orders.receipt', compact('order', 'profile', 'kontak'));
    }

    public function exportExcel(Request $request, ExcelExportService $excel)
    {
        $orders = $this->filteredQuery($request)->get();
        $filename = 'pesanan-oscar-' . now()->format('Ymd-His') . '.xlsx';

        $rows = $orders->map(fn ($order) => [
            (string) $order->order_number,
            $order->created_at->format('Y-m-d H:i'),
            (string) $order->channel,
            (string) $order->customer_name,
            (string) ($order->customer_phone ?? '-'),
            (string) $order->delivery_method,
            (string) $order->status,
            (string) $order->payment_status,
            (int) $order->subtotal,
            (int) $order->discount,
            (int) $order->shipping_cost,
            (int) $order->total,
            (int) $order->paid_amount,
            (int) $order->remaining_amount,
        ]);

        return $excel->download(
            $filename,
            'Pesanan Oscar',
            [
                'No Order', 'Tanggal', 'Channel', 'Pelanggan', 'No HP', 'Metode',
                'Status', 'Status Bayar', 'Subtotal', 'Diskon', 'Ongkir', 'Total', 'Terbayar', 'Sisa',
            ],
            $rows,
            [8, 9, 10, 11, 12, 13],
        );
    }

    private function filteredQuery(Request $request)
    {
        $query = Order::with(['items', 'paymentProofs'])->latest();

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
