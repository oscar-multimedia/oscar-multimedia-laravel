<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Produk;

class DashboardController extends Controller
{
    public function index()
    {
        $totalProduk = Produk::count();
        $totalKategori = Kategori::count();

        $monthlyRevenue = (int) OrderPayment::whereHas('order', fn($q) => $q->where('status', '!=', 'cancelled'))
            ->whereYear('paid_at', now()->year)
            ->whereMonth('paid_at', now()->month)
            ->sum('amount');

        $activeOrdersCount = Order::whereIn('status', ['new', 'in_progress', 'ready'])->count();

        $totalReceivables = (int) Order::where('status', '!=', 'cancelled')
            ->where('payment_status', '!=', 'paid')
            ->get()
            ->sum('remaining_amount');

        $lowStockProducts = Produk::with('kategori')
            ->where('type', 'product')
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get();

        $recentOrders = Order::latest()->take(5)->get();

        return view('dashboard', compact(
            'totalProduk',
            'totalKategori',
            'monthlyRevenue',
            'activeOrdersCount',
            'totalReceivables',
            'lowStockProducts',
            'recentOrders'
        ));
    }
}
