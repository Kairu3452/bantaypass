<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Pass;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = now()->startOfDay();

        return view('dashboard', [
            'salesToday' => Sale::where('created_at', '>=', $today)->count(),
            'revenueToday' => (float) Sale::where('created_at', '>=', $today)->sum('total_price'),
            'onSite' => Pass::where('status', Pass::CHECKED_IN)->sum('admits'),
            'visitorCount' => Customer::count(),
            'lowStock' => Product::where('stock_quantity', '<=', config('bantaypass.low_stock_threshold'))
                ->orderBy('stock_quantity')->take(5)->get(),
            'recentSales' => Sale::with(['product', 'customer', 'seller', 'pass'])->latest('id')->take(6)->get(),
            'weekly' => $this->lastSevenDays(),
        ]);
    }

    /**
     * @return array<int, array{label: string, total: float, count: int}>
     */
    private function lastSevenDays(): array
    {
        $rows = Sale::where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->get(['created_at', 'total_price'])
            ->groupBy(fn (Sale $sale) => $sale->created_at->format('Y-m-d'));

        return collect(range(6, 0))->map(function (int $daysAgo) use ($rows) {
            $date = now()->subDays($daysAgo);
            $group = $rows->get($date->format('Y-m-d'), collect());

            return [
                'label' => $date->format('D'),
                'total' => (float) $group->sum('total_price'),
                'count' => $group->count(),
            ];
        })->all();
    }
}
