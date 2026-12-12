<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Services\CustomerOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CustomerCartController extends Controller
{
    private const SESSION_KEY = 'customer_cart';

    public function index(CustomerOrderService $service)
    {
        $summary = $service->hydrateCart(session(self::SESSION_KEY, []));

        return view('customer.cart', [
            'cartItems' => $summary['items'],
            'subtotal' => $summary['subtotal'],
            'totalQty' => $summary['total_qty'],
        ]);
    }

    public function add(Request $request, CustomerOrderService $service)
    {
        $cleanLink = is_string($request->design_link) ? trim($request->design_link) : null;
        $cleanNotes = is_string($request->notes) ? trim($request->notes) : null;

        $request->merge([
            'design_link' => $cleanLink !== '' ? $cleanLink : null,
            'notes' => $cleanNotes !== '' ? $cleanNotes : null,
        ]);

        if ($request->hasFile('design_file') && !$request->user()) {
            return back()->withInput()->withErrors([
                'design_file' => 'Silakan masuk terlebih dahulu untuk mengunggah file desain, atau gunakan tab Link Desain.',
            ]);
        }

        $data = $request->validate([
            'produk_id' => 'required|integer|exists:produks,id',
            'quantity' => 'required|integer|min:1|max:10000',
            'notes' => 'nullable|string|max:500',
            'options' => 'nullable|array',
            'design_mode' => 'nullable|in:file,link,none',
            'design_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
            'design_link' => 'nullable|url|max:500',
            'action' => 'nullable|in:add_to_cart,buy_now',
        ], [
            'produk_id.required' => 'Produk wajib dipilih.',
            'produk_id.exists' => 'Produk yang dipilih tidak ditemukan.',
            'quantity.required' => 'Jumlah pesanan wajib diisi.',
            'quantity.integer' => 'Jumlah pesanan harus berupa angka bulat.',
            'quantity.min' => 'Jumlah pesanan minimal 1.',
            'quantity.max' => 'Jumlah pesanan maksimal 10.000.',
            'notes.max' => 'Catatan spesifikasi maksimal 500 karakter.',
            'design_file.file' => 'Lampiran desain harus berupa berkas yang valid.',
            'design_file.mimes' => 'Format file desain harus JPG, PNG, WEBP, atau PDF.',
            'design_file.max' => 'Ukuran file desain maksimal 4 MB.',
            'design_link.url' => 'Link desain harus berupa URL yang valid (diawali https://).',
            'design_link.max' => 'Link desain maksimal 500 karakter.',
        ]);

        $produk = Produk::with('optionGroups.values')->findOrFail($data['produk_id']);
        if (!$produk->is_active || $produk->harga <= 0) {
            return back()->withInput()->with('error', 'Produk ini belum tersedia untuk pemesanan online.');
        }

        $resolvedOptions = $service->resolveSelectedOptions($produk, $request->input('options', []));

        $cart = session(self::SESSION_KEY, []);
        $qty = (int) $data['quantity'];

        if ($produk->isProduct()) {
            $existingQty = collect($cart)->where('produk_id', $produk->id)->sum('quantity');
            if ($produk->stock < ($existingQty + $qty)) {
                return back()->withInput()->withErrors([
                    'quantity' => "Stok untuk {$produk->nama_produk} tidak mencukupi (tersisa {$produk->stock}).",
                ]);
            }
        }

        $designFilePath = null;
        $designLink = null;
        if ($produk->needs_design) {
            $designMode = $data['design_mode'] ?? ($request->hasFile('design_file') ? 'file' : ($data['design_link'] ? 'link' : 'none'));
            if ($designMode === 'file' && $request->hasFile('design_file')) {
                $designFilePath = $request->file('design_file')->store('order-designs', 'cloudinary');
            } elseif ($designMode === 'link' && !empty($data['design_link'])) {
                $designLink = $data['design_link'];
            }
        }

        $mergedKey = null;
        if ($designFilePath === null) {
            foreach ($cart as $existingKey => $existingRow) {
                if (
                    (int) ($existingRow['produk_id'] ?? 0) === $produk->id
                    && ($existingRow['selected_option_ids'] ?? []) === $resolvedOptions['option_ids']
                    && ($existingRow['notes'] ?? null) === ($data['notes'] ?? null)
                    && ($existingRow['design_link'] ?? null) === $designLink
                    && empty($existingRow['design_file_path'])
                ) {
                    $mergedKey = $existingKey;
                    break;
                }
            }
        }

        if ($mergedKey !== null) {
            $cart[$mergedKey]['quantity'] += $qty;
            $cart[$mergedKey]['selected_options'] = $resolvedOptions['snapshot'];
        } else {
            $key = Str::lower(Str::random(10));
            $cart[$key] = [
                'key' => $key,
                'produk_id' => $produk->id,
                'quantity' => $qty,
                'notes' => $data['notes'] ?? null,
                'selected_option_ids' => $resolvedOptions['option_ids'],
                'selected_options' => $resolvedOptions['snapshot'],
                'design_file_path' => $designFilePath,
                'design_link' => $designLink,
            ];
        }

        session([self::SESSION_KEY => $cart]);

        if (($data['action'] ?? 'add_to_cart') === 'buy_now') {
            return redirect()->route('customer.checkout');
        }

        return back()->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, string $key)
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:1|max:10000',
        ], [
            'quantity.required' => 'Jumlah item wajib diisi.',
            'quantity.integer' => 'Jumlah item harus berupa angka bulat.',
            'quantity.min' => 'Jumlah item minimal 1.',
            'quantity.max' => 'Jumlah item maksimal 10.000.',
        ]);

        $cart = session(self::SESSION_KEY, []);
        if (!isset($cart[$key])) {
            return redirect()->route('customer.cart.index')->with('error', 'Item tidak ditemukan di keranjang.');
        }

        $produk = Produk::find($cart[$key]['produk_id'] ?? null);
        $qty = (int) $data['quantity'];

        if ($produk && $produk->isProduct()) {
            $otherQty = collect($cart)->except($key)->where('produk_id', $produk->id)->sum('quantity');
            if ($produk->stock < ($otherQty + $qty)) {
                return back()->withErrors([
                    'quantity' => "Stok untuk {$produk->nama_produk} hanya tersisa {$produk->stock}.",
                ]);
            }
        }

        $cart[$key]['quantity'] = $qty;
        session([self::SESSION_KEY => $cart]);

        return redirect()->route('customer.cart.index')->with('success', 'Jumlah item keranjang diperbarui.');
    }

    public function remove(string $key)
    {
        $cart = session(self::SESSION_KEY, []);
        if (isset($cart[$key])) {
            $filePath = $cart[$key]['design_file_path'] ?? null;
            unset($cart[$key]);
            session([self::SESSION_KEY => $cart]);

            if ($filePath) {
                try {
                    Storage::disk('cloudinary')->delete($filePath);
                } catch (\Throwable) {
                    // Biarkan proses hapus item tetap berhasil walau file remote gagal dihapus.
                }
            }
        }

        return redirect()->route('customer.cart.index')->with('success', 'Item berhasil dihapus dari keranjang.');
    }
}
