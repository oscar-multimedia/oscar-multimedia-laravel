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
    private const CHECKOUT_KEYS_SESSION = 'customer_checkout_keys';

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
            'design_link' => 'nullable|url:http,https|max:500',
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

        $mergedKey = $designFilePath === null
            ? $this->findMatchingCartKey($cart, $produk->id, $resolvedOptions['option_ids'], $data['notes'] ?? null, $designLink)
            : null;

        $projectedRowQty = $mergedKey !== null ? ($cart[$mergedKey]['quantity'] + $qty) : $qty;
        if ($projectedRowQty > 10000) {
            $this->deleteFileSafely($designFilePath);

            return back()->withInput()->withErrors([
                'quantity' => 'Total jumlah item ini di keranjang maksimal 10.000.',
            ]);
        }
        if ($produk->isProduct() && $produk->stock < $projectedRowQty) {
            $this->deleteFileSafely($designFilePath);

            return back()->withInput()->withErrors([
                'quantity' => "Stok untuk {$produk->nama_produk} tidak mencukupi (tersisa {$produk->stock}).",
            ]);
        }

        if ($mergedKey !== null) {
            $cart[$mergedKey]['quantity'] += $qty;
            $cart[$mergedKey]['selected_options'] = $resolvedOptions['snapshot'];
            $targetKey = $mergedKey;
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
            $targetKey = $key;
        }

        session([self::SESSION_KEY => $cart]);

        if (($data['action'] ?? 'add_to_cart') === 'buy_now') {
            session([self::CHECKOUT_KEYS_SESSION => [$targetKey]]);

            return redirect()->route('customer.checkout');
        }

        session()->forget(self::CHECKOUT_KEYS_SESSION);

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

        if ($produk && $produk->isProduct() && $produk->stock < $qty) {
            return back()->withErrors([
                'quantity' => "Stok untuk {$produk->nama_produk} hanya tersisa {$produk->stock}.",
            ]);
        }

        $cart[$key]['quantity'] = $qty;
        session([self::SESSION_KEY => $cart]);

        return redirect()->route('customer.cart.index')->with('success', 'Jumlah item keranjang diperbarui.');
    }

    public function editItem(Request $request, string $key, CustomerOrderService $service)
    {
        $cart = session(self::SESSION_KEY, []);
        if (!isset($cart[$key])) {
            return redirect()->route('customer.cart.index')->with('error', 'Item tidak ditemukan di keranjang.');
        }

        $cleanLink = is_string($request->design_link) ? trim($request->design_link) : null;
        $cleanNotes = is_string($request->notes) ? trim($request->notes) : null;

        $request->merge([
            'design_link' => $cleanLink !== '' ? $cleanLink : null,
            'notes' => $cleanNotes !== '' ? $cleanNotes : null,
            '_edit_key' => $key,
        ]);

        if ($request->hasFile('design_file') && !$request->user()) {
            return back()->withInput()->withErrors([
                'design_file' => 'Silakan masuk terlebih dahulu untuk mengunggah file desain, atau gunakan Link Desain.',
            ]);
        }

        $data = $request->validate([
            'quantity' => 'required|integer|min:1|max:10000',
            'notes' => 'nullable|string|max:500',
            'options' => 'nullable|array',
            'design_mode' => 'nullable|in:file,link,keep,none',
            'design_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
            'design_link' => 'nullable|url:http,https|max:500',
            'remove_design_file' => 'nullable|boolean',
        ], [
            'quantity.required' => 'Jumlah item wajib diisi.',
            'quantity.integer' => 'Jumlah item harus berupa angka bulat.',
            'quantity.min' => 'Jumlah item minimal 1.',
            'quantity.max' => 'Jumlah item maksimal 10.000.',
            'notes.max' => 'Catatan spesifikasi maksimal 500 karakter.',
            'design_file.file' => 'Lampiran desain harus berupa berkas yang valid.',
            'design_file.mimes' => 'Format file desain harus JPG, PNG, WEBP, atau PDF.',
            'design_file.max' => 'Ukuran file desain maksimal 4 MB.',
            'design_link.url' => 'Link desain harus berupa URL yang valid (diawali https://).',
            'design_link.max' => 'Link desain maksimal 500 karakter.',
        ]);

        $produk = Produk::with('optionGroups.values')->findOrFail($cart[$key]['produk_id']);
        if (!$produk->is_active || $produk->harga <= 0) {
            return redirect()->route('customer.cart.index')->with('error', 'Produk ini sudah tidak tersedia.');
        }

        $qty = (int) $data['quantity'];
        if ($produk->isProduct() && $produk->stock < $qty) {
            return back()->withInput()->withErrors([
                'quantity' => "Stok untuk {$produk->nama_produk} hanya tersisa {$produk->stock}.",
            ]);
        }

        $resolvedOptions = $service->resolveSelectedOptions($produk, $request->input('options', []));

        $oldFilePath = $cart[$key]['design_file_path'] ?? null;
        $newFilePath = $oldFilePath;
        $newDesignLink = $cart[$key]['design_link'] ?? null;
        $fileToDelete = null;

        if (!$produk->needs_design) {
            $fileToDelete = $oldFilePath;
            $newFilePath = null;
            $newDesignLink = null;
        } else {
            $mode = $data['design_mode'] ?? 'keep';
            if ($request->boolean('remove_design_file') || $mode === 'none') {
                $fileToDelete = $oldFilePath;
                $newFilePath = null;
                $newDesignLink = null;
            } elseif ($mode === 'file') {
                if ($request->hasFile('design_file')) {
                    $newFilePath = $request->file('design_file')->store('order-designs', 'cloudinary');
                    $fileToDelete = $oldFilePath;
                }
                $newDesignLink = null;
            } elseif ($mode === 'link') {
                $newDesignLink = $data['design_link'] ?? null;
                if ($oldFilePath) {
                    $fileToDelete = $oldFilePath;
                    $newFilePath = null;
                }
            }
        }

        $mergedKey = $newFilePath === null
            ? $this->findMatchingCartKey($cart, $produk->id, $resolvedOptions['option_ids'], $data['notes'] ?? null, $newDesignLink, $key)
            : null;

        if ($mergedKey !== null) {
            $combinedQty = $cart[$mergedKey]['quantity'] + $qty;
            if ($combinedQty > 10000) {
                $this->deleteFileSafely($newFilePath !== $oldFilePath ? $newFilePath : null);

                return back()->withInput()->withErrors([
                    'quantity' => 'Total jumlah item ini di keranjang maksimal 10.000.',
                ]);
            }
            if ($produk->isProduct() && $produk->stock < $combinedQty) {
                $this->deleteFileSafely($newFilePath !== $oldFilePath ? $newFilePath : null);

                return back()->withInput()->withErrors([
                    'quantity' => "Stok untuk {$produk->nama_produk} hanya tersisa {$produk->stock} (gabungan dengan item identik di keranjang melebihi stok).",
                ]);
            }

            $cart[$mergedKey]['quantity'] = $combinedQty;
            $cart[$mergedKey]['selected_options'] = $resolvedOptions['snapshot'];
            unset($cart[$key]);

            $checkoutKeys = session(self::CHECKOUT_KEYS_SESSION);
            if (is_array($checkoutKeys) && in_array($key, $checkoutKeys, true)) {
                $checkoutKeys = array_values(array_unique(array_map(
                    fn ($k) => $k === $key ? $mergedKey : $k,
                    $checkoutKeys
                )));
                session([self::CHECKOUT_KEYS_SESSION => $checkoutKeys]);
            }
        } else {
            $cart[$key] = [
                'key' => $key,
                'produk_id' => $produk->id,
                'quantity' => $qty,
                'notes' => $data['notes'] ?? null,
                'selected_option_ids' => $resolvedOptions['option_ids'],
                'selected_options' => $resolvedOptions['snapshot'],
                'design_file_path' => $newFilePath,
                'design_link' => $newDesignLink,
            ];
        }

        session([self::SESSION_KEY => $cart]);
        $this->deleteFileSafely($fileToDelete);

        return redirect()->route('customer.cart.index')->with('success', 'Spesifikasi item keranjang berhasil diperbarui.');
    }

    public function remove(string $key)
    {
        $cart = session(self::SESSION_KEY, []);
        if (isset($cart[$key])) {
            $filePath = $cart[$key]['design_file_path'] ?? null;
            unset($cart[$key]);
            session([self::SESSION_KEY => $cart]);
            $this->pruneCheckoutKeys([$key]);
            $this->deleteFileSafely($filePath);
        }

        return redirect()->route('customer.cart.index')->with('success', 'Item berhasil dihapus dari keranjang.');
    }

    public function removeSelected(Request $request)
    {
        $data = $request->validate([
            'selected_keys' => 'required|array|min:1',
            'selected_keys.*' => 'string',
        ], [
            'selected_keys.required' => 'Pilih minimal 1 item untuk dihapus.',
            'selected_keys.min' => 'Pilih minimal 1 item untuk dihapus.',
        ]);

        $cart = session(self::SESSION_KEY, []);
        $removedKeys = [];

        foreach ($data['selected_keys'] as $key) {
            if (isset($cart[$key])) {
                $filePath = $cart[$key]['design_file_path'] ?? null;
                unset($cart[$key]);
                $removedKeys[] = $key;
                $this->deleteFileSafely($filePath);
            }
        }

        session([self::SESSION_KEY => $cart]);
        if (!empty($removedKeys)) {
            $this->pruneCheckoutKeys($removedKeys);
        }

        return redirect()->route('customer.cart.index')
            ->with('success', count($removedKeys) . ' item berhasil dihapus dari keranjang.');
    }

    public function proceedToCheckout(Request $request, CustomerOrderService $service)
    {
        $data = $request->validate([
            'selected_keys' => 'required|array|min:1',
            'selected_keys.*' => 'string',
        ], [
            'selected_keys.required' => 'Pilih minimal 1 item untuk melanjutkan ke checkout.',
            'selected_keys.min' => 'Pilih minimal 1 item untuk melanjutkan ke checkout.',
        ]);

        $cart = session(self::SESSION_KEY, []);
        $selectedSet = array_flip($data['selected_keys']);
        $validKeys = array_values(array_filter(array_keys($cart), fn ($k) => isset($selectedSet[$k])));

        if (empty($validKeys)) {
            return redirect()->route('customer.cart.index')
                ->with('error', 'Item yang dipilih tidak ditemukan di keranjang.');
        }

        $summary = $service->hydrateCart($cart, $validKeys);
        foreach ($summary['items'] as $item) {
            if (!$item['is_available']) {
                return redirect()->route('customer.cart.index')
                    ->withErrors(['cart' => "Produk {$item['product_name']} saat ini tidak tersedia atau stok per baris tidak mencukupi."]);
            }
            if ($item['exceeds_aggregate_stock']) {
                return redirect()->route('customer.cart.index')
                    ->withErrors(['cart' => "Total gabungan jumlah {$item['product_name']} yang dipilih melebihi stok tersedia (tersisa {$item['product_stock']}). Kurangi jumlah atau pilih salah satu varian saja."]);
            }
        }

        session([self::CHECKOUT_KEYS_SESSION => $validKeys]);

        return redirect()->route('customer.checkout');
    }

    private function findMatchingCartKey(
        array $cart,
        int $produkId,
        array $optionIds,
        ?string $notes,
        ?string $designLink,
        ?string $excludeKey = null,
    ): ?string {
        foreach ($cart as $existingKey => $existingRow) {
            if ($excludeKey !== null && $existingKey === $excludeKey) {
                continue;
            }
            if (
                (int) ($existingRow['produk_id'] ?? 0) === $produkId
                && ($existingRow['selected_option_ids'] ?? []) === $optionIds
                && ($existingRow['notes'] ?? null) === $notes
                && ($existingRow['design_link'] ?? null) === $designLink
                && empty($existingRow['design_file_path'])
            ) {
                return (string) $existingKey;
            }
        }

        return null;
    }

    private function pruneCheckoutKeys(array $removedKeys): void
    {
        $checkoutKeys = session(self::CHECKOUT_KEYS_SESSION);
        if (!is_array($checkoutKeys)) {
            return;
        }
        $remaining = array_values(array_diff($checkoutKeys, $removedKeys));
        if (empty($remaining)) {
            session()->forget(self::CHECKOUT_KEYS_SESSION);
        } else {
            session([self::CHECKOUT_KEYS_SESSION => $remaining]);
        }
    }

    private function deleteFileSafely(?string $path): void
    {
        if (!$path) {
            return;
        }
        try {
            Storage::disk('cloudinary')->delete($path);
        } catch (\Throwable) {
            // Biarkan aksi keranjang tetap berhasil walau penghapusan file remote gagal.
        }
    }
}
