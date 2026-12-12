<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderPaymentProof;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    private function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin yang dapat mengelola akun pengguna.');
    }

    public function index(Request $request)
    {
        $stats = [
            'totalUsers' => User::count(),
            'totalCustomers' => User::where('role', 'customer')->count(),
            'totalInternal' => User::whereIn('role', ['admin', 'staff'])->count(),
            'newCustomersLast30Days' => User::where('role', 'customer')
                ->where('created_at', '>=', now()->subDays(30))
                ->count(),
        ];

        $query = User::query()
            ->withCount('customerOrders')
            ->withSum(['customerOrders as total_spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total');

        $role = $request->input('role');
        if (is_string($role) && in_array($role, ['customer', 'staff', 'admin'], true)) {
            $query->where('role', $role);
        }

        $search = $request->input('search');
        if (is_string($search) && trim($search) !== '') {
            $pattern = '%' . addcslashes(mb_strtolower(trim($search), 'UTF-8'), '%_\\') . '%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(phone, '')) LIKE ?", [$pattern]);
            });
        }

        $users = $query->latest('id')->paginate(10)->withQueryString();

        return view('admin.users.index', compact('users', 'stats'));
    }

    public function show(User $user)
    {
        $summary = [
            'totalOrders' => $user->customerOrders()->count(),
            'activeOrders' => $user->customerOrders()->whereIn('status', ['new', 'in_progress', 'ready'])->count(),
            'totalSpent' => (int) $user->customerOrders()->where('status', '!=', 'cancelled')->sum('total'),
        ];

        $orders = $user->customerOrders()
            ->with(['items', 'paymentProofs'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.show', compact('user', 'orders', 'summary'));
    }

    public function store(Request $request)
    {
        $this->ensureSuperAdmin($request);

        $cleanPhone = is_string($request->phone) ? trim($request->phone) : $request->phone;
        $request->merge([
            'name' => is_string($request->name) ? trim($request->name) : $request->name,
            'email' => is_string($request->email) ? mb_strtolower(trim($request->email), 'UTF-8') : $request->email,
            'phone' => $cleanPhone !== '' ? $cleanPhone : null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9]{8,15}$/'],
            'role' => ['required', 'in:admin,staff'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'phone.regex' => 'No. WhatsApp / HP harus berupa angka saja (8 sampai 15 digit).',
            'role.required' => 'Role pengguna wajib dipilih.',
            'role.in' => 'Role akun baru hanya dapat diisi Admin atau Staf.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'role' => $data['role'],
            'password' => $data['password'],
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $this->ensureSuperAdmin($request);

        $cleanPhone = is_string($request->phone) ? trim($request->phone) : $request->phone;
        $request->merge([
            'name' => is_string($request->name) ? trim($request->name) : $request->name,
            'email' => is_string($request->email) ? mb_strtolower(trim($request->email), 'UTF-8') : $request->email,
            'phone' => $cleanPhone !== '' ? $cleanPhone : null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'regex:/^[0-9]{8,15}$/'],
            'role' => ['required', 'in:admin,staff,customer'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
            'phone.regex' => 'No. WhatsApp / HP harus berupa angka saja (8 sampai 15 digit).',
            'role.required' => 'Role pengguna wajib dipilih.',
            'role.in' => 'Role yang dipilih tidak valid.',
        ]);

        if ($user->id === $request->user()->id && $data['role'] !== 'admin') {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat menurunkan role akun Anda sendiri.',
            ]);
        }

        DB::transaction(function () use ($user, $data) {
            $lockedUsers = User::where('role', 'admin')
                ->orWhere('id', $user->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $lockedUser = $lockedUsers->firstWhere('id', $user->id);
            if (! $lockedUser) {
                abort(404);
            }

            $adminCount = $lockedUsers->where('role', 'admin')->count();

            if ($lockedUser->isAdmin() && $data['role'] !== 'admin' && $adminCount <= 1) {
                throw ValidationException::withMessages([
                    'role' => 'Tidak dapat menurunkan role satu-satunya admin yang tersisa.',
                ]);
            }

            $lockedUser->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => $data['role'],
            ]);
        });

        return back(302, [], route('admin.users.index'))
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function updatePassword(Request $request, User $user)
    {
        $this->ensureSuperAdmin($request);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->update([
            'password' => $validated['password'],
        ]);

        return back(302, [], route('admin.users.index'))
            ->with('success', 'Kata sandi pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        $this->ensureSuperAdmin($request);

        $errorMessage = DB::transaction(function () use ($request, $user) {
            $lockedUsers = User::where('role', 'admin')
                ->orWhere('id', $user->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $lockedUser = $lockedUsers->firstWhere('id', $user->id);
            if (! $lockedUser) {
                abort(404);
            }

            if ($lockedUser->id === $request->user()->id) {
                return 'Anda tidak dapat menghapus akun Anda sendiri.';
            }

            $adminCount = $lockedUsers->where('role', 'admin')->count();
            if ($lockedUser->isAdmin() && $adminCount <= 1) {
                return 'Tidak dapat menghapus satu-satunya akun admin yang tersisa.';
            }

            $hasRelations = Order::where('customer_id', $lockedUser->id)->exists()
                || Order::where('created_by', $lockedUser->id)->exists()
                || OrderPayment::where('received_by', $lockedUser->id)->exists()
                || OrderPaymentProof::where('verified_by', $lockedUser->id)->exists()
                || StockMovement::where('user_id', $lockedUser->id)->exists()
                || StockOpname::where('user_id', $lockedUser->id)->exists();

            if ($hasRelations) {
                return 'Akun tidak dapat dihapus karena masih memiliki riwayat pesanan atau aktivitas operasional.';
            }

            $lockedUser->delete();

            return null;
        });

        if ($errorMessage !== null) {
            return redirect()->route('admin.users.index')
                ->with('error', $errorMessage);
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }
}
