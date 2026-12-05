<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Produk;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index()
    {
        $now = now();
        $todayEnd = $now->copy()->endOfDay();

        // Single query covering up to 60 days of non-cancelled payments (for 7d/30d/month + previous comparison)
        $prevMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $sixtyDaysAgo = $now->copy()->subDays(59)->startOfDay();
        $earliestPayAt = $prevMonthStart->lt($sixtyDaysAgo) ? $prevMonthStart : $sixtyDaysAgo;

        $payments = OrderPayment::query()
            ->select(['amount', 'method', 'paid_at'])
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->whereBetween('paid_at', [$earliestPayAt, $todayEnd])
            ->get();

        // Single query covering non-cancelled order items for top-selling items across periods
        $earliestOrderAt = $now->copy()->startOfMonth()->lt($now->copy()->subDays(29)->startOfDay())
            ? $now->copy()->startOfMonth()
            : $now->copy()->subDays(29)->startOfDay();

        $orderItems = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.status', '!=', 'cancelled')
            ->whereBetween('orders.created_at', [$earliestOrderAt, $todayEnd])
            ->get([
                'order_items.id',
                'order_items.product_name',
                'order_items.item_type',
                'order_items.quantity',
                'order_items.subtotal',
                'orders.created_at as order_created_at',
            ]);

        $periodAnalytics = [
            '7d' => $this->buildPeriodData(
                label: '7 Hari',
                compareLabel: 'vs 7 hari lalu',
                start: $now->copy()->subDays(6)->startOfDay(),
                end: $todayEnd,
                prevStart: $now->copy()->subDays(13)->startOfDay(),
                prevEnd: $now->copy()->subDays(7)->endOfDay(),
                payments: $payments,
                orderItems: $orderItems,
                bucketMode: 'daily',
            ),
            '30d' => $this->buildPeriodData(
                label: '30 Hari',
                compareLabel: 'vs 30 hari lalu',
                start: $now->copy()->subDays(29)->startOfDay(),
                end: $todayEnd,
                prevStart: $now->copy()->subDays(59)->startOfDay(),
                prevEnd: $now->copy()->subDays(30)->endOfDay(),
                payments: $payments,
                orderItems: $orderItems,
                bucketMode: '5day',
            ),
            'month' => $this->buildPeriodData(
                label: 'Bulan Ini',
                compareLabel: 'vs bulan lalu',
                start: $now->copy()->startOfMonth(),
                end: $todayEnd,
                prevStart: $now->copy()->subMonthNoOverflow()->startOfMonth(),
                prevEnd: $now->copy()->subMonthNoOverflow()->endOfMonth(),
                payments: $payments,
                orderItems: $orderItems,
                bucketMode: 'daily_trimmed',
            ),
        ];

        $monthlyRevenue = $periodAnalytics['month']['revenue'];

        $statusCounts = Order::query()
            ->whereIn('status', ['new', 'in_progress', 'ready'])
            ->selectRaw('status, COUNT(*) as agg')
            ->groupBy('status')
            ->pluck('agg', 'status');

        $activeBreakdown = [
            'new' => (int) ($statusCounts['new'] ?? 0),
            'in_progress' => (int) ($statusCounts['in_progress'] ?? 0),
            'ready' => (int) ($statusCounts['ready'] ?? 0),
        ];
        $activeOrdersCount = array_sum($activeBreakdown);

        $unpaidOrders = Order::query()
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', '!=', 'paid')
            ->latest()
            ->get();

        $totalReceivables = (int) $unpaidOrders->sum('remaining_amount');
        $unpaidOrdersCount = $unpaidOrders->count();
        $topUnpaidOrders = $unpaidOrders->take(5);

        $lowStockProducts = Produk::with('kategori')
            ->where('type', 'product')
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get();

        $recentOrders = Order::latest()->take(5)->get();

        return view('dashboard', compact(
            'monthlyRevenue',
            'periodAnalytics',
            'activeOrdersCount',
            'activeBreakdown',
            'totalReceivables',
            'unpaidOrdersCount',
            'topUnpaidOrders',
            'lowStockProducts',
            'recentOrders'
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPeriodData(
        string $label,
        string $compareLabel,
        Carbon $start,
        Carbon $end,
        Carbon $prevStart,
        Carbon $prevEnd,
        Collection $payments,
        Collection $orderItems,
        string $bucketMode,
    ): array {
        $currentPayments = $payments->filter(fn ($p) => $p->paid_at && $p->paid_at->between($start, $end));
        $previousPayments = $payments->filter(fn ($p) => $p->paid_at && $p->paid_at->between($prevStart, $prevEnd));

        $revenue = (int) $currentPayments->sum('amount');
        $prevRevenue = (int) $previousPayments->sum('amount');
        $deltaPercent = null;
        if ($prevRevenue > 0) {
            $deltaPercent = round((($revenue - $prevRevenue) / $prevRevenue) * 100, 1);
        } elseif ($revenue > 0) {
            $deltaPercent = 100.0;
        }

        // Payment method distribution
        $methodSums = [
            'qris' => (int) $currentPayments->where('method', 'qris')->sum('amount'),
            'transfer' => (int) $currentPayments->where('method', 'transfer')->sum('amount'),
            'cash' => (int) $currentPayments->where('method', 'cash')->sum('amount'),
        ];
        $methodTotal = array_sum($methodSums);
        $methodShare = [];
        foreach ($methodSums as $method => $amount) {
            $methodShare[$method] = [
                'amount' => $amount,
                'percent' => $methodTotal > 0 ? (int) round(($amount / $methodTotal) * 100) : 0,
            ];
        }

        // Series buckets for area/bar SVG chart
        $series = $this->buildSeriesBuckets($currentPayments, $start, $end, $bucketMode);

        // Top 3 sold items in this period
        $topItems = $orderItems
            ->filter(function ($item) use ($start, $end) {
                $dt = Carbon::parse($item->order_created_at);
                return $dt->between($start, $end);
            })
            ->groupBy('product_name')
            ->map(function (Collection $group, string $name) {
                return [
                    'name' => $name,
                    'qty' => (int) $group->sum('quantity'),
                    'revenue' => (int) $group->sum('subtotal'),
                    'max_id' => (int) $group->max('id'),
                ];
            })
            ->sort(function (array $a, array $b) {
                return ($b['qty'] <=> $a['qty']) ?: ($b['max_id'] <=> $a['max_id']);
            })
            ->take(3)
            ->values()
            ->map(fn (array $row) => [
                'name' => $row['name'],
                'qty' => $row['qty'],
                'revenue' => $row['revenue'],
            ])
            ->all();

        return [
            'label' => $label,
            'compare_label' => $compareLabel,
            'revenue' => $revenue,
            'revenue_formatted' => 'Rp ' . number_format($revenue, 0, ',', '.'),
            'prev_revenue' => $prevRevenue,
            'delta_percent' => $deltaPercent,
            'tx_count' => $currentPayments->count(),
            'methods' => $methodShare,
            'labels' => $series['labels'],
            'values' => $series['values'],
            'counts' => $series['counts'],
            'top_items' => $topItems,
        ];
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, int>, counts: array<int, int>}
     */
    private function buildSeriesBuckets(Collection $payments, Carbon $start, Carbon $end, string $bucketMode): array
    {
        $byDay = [];
        $countByDay = [];
        foreach ($payments as $payment) {
            $key = $payment->paid_at->toDateString();
            $byDay[$key] = ($byDay[$key] ?? 0) + (int) $payment->amount;
            $countByDay[$key] = ($countByDay[$key] ?? 0) + 1;
        }

        $labels = [];
        $values = [];
        $counts = [];

        if ($bucketMode === '5day') {
            $cursor = $start->copy()->startOfDay();
            $endDay = $end->copy()->startOfDay();
            while ($cursor->lte($endDay)) {
                $chunkEnd = $cursor->copy()->addDays(4);
                if ($chunkEnd->gt($endDay)) {
                    $chunkEnd = $endDay->copy();
                }

                $sum = 0;
                $cnt = 0;
                $scan = $cursor->copy();
                while ($scan->lte($chunkEnd)) {
                    $k = $scan->toDateString();
                    $sum += $byDay[$k] ?? 0;
                    $cnt += $countByDay[$k] ?? 0;
                    $scan->addDay();
                }

                $labels[] = $cursor->format('d/m') . '-' . $chunkEnd->format('d/m');
                $values[] = $sum;
                $counts[] = $cnt;
                $cursor = $chunkEnd->copy()->addDay();
            }

            return compact('labels', 'values', 'counts');
        }

        // Daily points (for 7d, or current month compressed into ~6-10 readable points if > 10 days elapsed)
        $days = [];
        $scan = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();
        while ($scan->lte($endDay)) {
            $days[] = $scan->copy();
            $scan->addDay();
        }

        if ($bucketMode === 'daily_trimmed' && count($days) > 10) {
            $chunkSize = (int) ceil(count($days) / 7);
            foreach (array_chunk($days, $chunkSize) as $chunk) {
                $sum = 0;
                $cnt = 0;
                foreach ($chunk as $day) {
                    $k = $day->toDateString();
                    $sum += $byDay[$k] ?? 0;
                    $cnt += $countByDay[$k] ?? 0;
                }
                $first = $chunk[0];
                $last = $chunk[count($chunk) - 1];
                $labels[] = $first->isSameDay($last) ? $first->translatedFormat('d M') : $first->format('d') . '-' . $last->translatedFormat('d M');
                $values[] = $sum;
                $counts[] = $cnt;
            }

            return compact('labels', 'values', 'counts');
        }

        foreach ($days as $day) {
            $k = $day->toDateString();
            $labels[] = $day->translatedFormat('d M');
            $values[] = $byDay[$k] ?? 0;
            $counts[] = $countByDay[$k] ?? 0;
        }

        return compact('labels', 'values', 'counts');
    }
}
