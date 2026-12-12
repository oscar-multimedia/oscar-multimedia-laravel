<?php

namespace App\Http\Controllers;

use App\Mail\OrderInvoiceMail;
use App\Models\Kontak;
use App\Models\Order;
use App\Services\CustomerOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CustomerOrderController extends Controller
{
    private const SESSION_KEY = 'customer_cart';

    public function checkout(CustomerOrderService $service)
    {
        $summary = $service->hydrateCart(session(self::SESSION_KEY, []));
        if (empty($summary['items'])) {
            return redirect()->route('customer.cart.index')
                ->with('error', 'Keranjang belanja masih kosong. Pilih produk terlebih dahulu.');
        }

        $kontak = Kontak::first();

        return view('customer.checkout', [
            'cartItems' => $summary['items'],
            'subtotal' => $summary['subtotal'],
            'kontak' => $kontak,
        ]);
    }

    public function store(Request $request, CustomerOrderService $service)
    {
        $cart = session(self::SESSION_KEY, []);
        if (empty($cart)) {
            return redirect()->route('customer.cart.index')
                ->with('error', 'Keranjang belanja masih kosong.');
        }

        $cleanPhone = is_string($request->customer_phone) ? trim($request->customer_phone) : $request->customer_phone;
        $cleanName = is_string($request->customer_name) ? trim($request->customer_name) : $request->customer_name;
        $cleanAddress = is_string($request->shipping_address) ? trim($request->shipping_address) : $request->shipping_address;
        $cleanNotes = is_string($request->notes) ? trim($request->notes) : $request->notes;
        $cleanPayNotes = is_string($request->payment_notes) ? trim($request->payment_notes) : $request->payment_notes;

        $request->merge([
            'customer_name' => $cleanName,
            'customer_phone' => $cleanPhone,
            'shipping_address' => $cleanAddress !== '' ? $cleanAddress : null,
            'notes' => $cleanNotes !== '' ? $cleanNotes : null,
            'payment_notes' => $cleanPayNotes !== '' ? $cleanPayNotes : null,
        ]);

        $data = $request->validate([
            'customer_name' => 'required|string|min:2|max:100',
            'customer_phone' => ['required', 'string', 'regex:/^[0-9]{8,15}$/'],
            'delivery_method' => 'required|in:pickup,delivery',
            'shipping_address' => 'required_if:delivery_method,delivery|nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'payment_option' => 'required|in:full,dp50',
            'upload_later' => 'nullable|boolean',
            'payment_method' => 'required_with:proof_image|nullable|in:transfer,qris',
            'claimed_amount' => 'required_with:proof_image|nullable|integer|min:1|max:1000000000',
            'proof_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'payment_notes' => 'nullable|string|max:255',
        ], [
            'customer_name.required' => 'Nama lengkap wajib diisi.',
            'customer_name.min' => 'Nama lengkap minimal 2 karakter.',
            'customer_phone.required' => 'No. WhatsApp / HP wajib diisi.',
            'customer_phone.regex' => 'No. WhatsApp / HP harus berupa angka saja (8–15 digit).',
            'delivery_method.required' => 'Pilih metode layanan (Ambil di Toko atau Diantar).',
            'shipping_address.required_if' => 'Alamat pengiriman wajib diisi jika memilih layanan Diantar.',
            'payment_option.required' => 'Pilih skema pembayaran (Lunas 100% atau DP 50%).',
            'payment_method.required_with' => 'Pilih metode transfer / QRIS sesuai bukti pembayaran.',
            'claimed_amount.required_with' => 'Masukkan nominal pembayaran yang Anda transfer.',
            'claimed_amount.integer' => 'Nominal pembayaran harus berupa angka bulat.',
            'claimed_amount.min' => 'Nominal pembayaran minimal Rp 1.',
            'proof_image.image' => 'Bukti pembayaran harus berupa gambar.',
            'proof_image.mimes' => 'Format bukti pembayaran harus JPG, PNG, atau WEBP.',
            'proof_image.max' => 'Ukuran gambar bukti pembayaran maksimal 2 MB.',
        ]);

        $proofPath = null;
        if (!$request->boolean('upload_later') && $request->hasFile('proof_image')) {
            $proofPath = $request->file('proof_image')->store('payment-proofs', 'cloudinary');
        }

        try {
            $order = $service->createFromCart($request->user(), array_values($cart), [
                ...$data,
                'customer_email' => $request->user()->email,
                'proof_image_path' => $proofPath,
            ]);
        } catch (\Throwable $e) {
            if ($proofPath) {
                try {
                    Storage::disk('cloudinary')->delete($proofPath);
                } catch (\Throwable) {
                }
            }
            throw $e;
        }

        session()->forget(self::SESSION_KEY);

        OrderInvoiceMail::sendSafe($order, 'created');

        return redirect()->route('customer.orders.show', $order)
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat!");
    }

    public function index(Request $request)
    {
        $orders = $request->user()
            ->customerOrders()
            ->with(['items', 'paymentProofs'])
            ->paginate(10);

        return view('customer.orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        $order->load(['items', 'payments', 'paymentProofs.verifier']);
        $kontak = Kontak::first();

        return view('customer.orders.show', compact('order', 'kontak'));
    }

    public function storeProof(Request $request, Order $order, CustomerOrderService $service)
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        $cleanPayNotes = is_string($request->payment_notes) ? trim($request->payment_notes) : $request->payment_notes;
        $request->merge([
            'payment_notes' => $cleanPayNotes !== '' ? $cleanPayNotes : null,
        ]);

        $data = $request->validate([
            'payment_method' => 'required|in:transfer,qris',
            'claimed_amount' => 'required|integer|min:1|max:1000000000',
            'proof_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'payment_notes' => 'nullable|string|max:255',
        ], [
            'payment_method.required' => 'Pilih metode pembayaran (Transfer Bank atau QRIS).',
            'claimed_amount.required' => 'Nominal transfer wajib diisi.',
            'claimed_amount.integer' => 'Nominal transfer harus berupa angka bulat.',
            'claimed_amount.min' => 'Nominal transfer minimal Rp 1.',
            'proof_image.required' => 'Foto bukti pembayaran wajib diunggah.',
            'proof_image.image' => 'Bukti pembayaran harus berupa gambar.',
            'proof_image.mimes' => 'Format bukti pembayaran harus JPG, PNG, atau WEBP.',
            'proof_image.max' => 'Ukuran gambar bukti pembayaran maksimal 2 MB.',
        ]);

        $proofPath = $request->file('proof_image')->store('payment-proofs', 'cloudinary');

        try {
            $service->submitPaymentProof($order, [
                ...$data,
                'proof_image_path' => $proofPath,
            ]);
        } catch (\Throwable $e) {
            try {
                Storage::disk('cloudinary')->delete($proofPath);
            } catch (\Throwable) {
            }
            throw $e;
        }

        return redirect()->route('customer.orders.show', $order)
            ->with('success', 'Bukti pembayaran berhasil diunggah dan sedang menunggu verifikasi admin.');
    }
}
