<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\StoreTimezone;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

/**
 * Admin home: what needs attention (accounts waiting for approval, low stock, new orders) and sales so far today and
 * this month. "Today" and "this month" are the store's days (Settings → Store time zone); cancelled orders are left
 * out of sales.
 */
class DashboardController extends Controller
{
    public function index()
    {
        $timezone = StoreTimezone::current();
        $now = Carbon::now($timezone);
        $threshold = (int) config('catalog.low_stock_threshold', 100);

        $sales = fn (Carbon $from) => Order::query()
            ->where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $from->copy()->utc())
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(total), 0) as revenue')
            ->first();
        $today = $sales($now->copy()->startOfDay());
        $month = $sales($now->copy()->startOfMonth());

        return Inertia::render('admin/dashboard', [
            'stats' => [
                'users'      => User::count(),
                'orders'     => Order::count(),
                'products'   => Product::count(),
                'brands'     => Brand::count(),
                'categories' => Category::count(),
            ],
            'sales' => [
                'today'        => ['orders' => (int) $today->orders, 'revenue' => round((float) $today->revenue, 2)],
                'month'        => ['orders' => (int) $month->orders, 'revenue' => round((float) $month->revenue, 2)],
                'month_label'  => $now->format('F Y'),
                'open_orders'  => Order::whereIn('status', ['pending', 'processing'])->count(),
                'payments_due' => Order::where('payment_status', 'due')->where('status', '!=', 'cancelled')->count(),
            ],
            'pendingApprovals' => User::where('approval_status', 'pending')
                ->latest()->limit(5)->get(['id', 'name', 'email', 'created_at']),
            'recentOrders' => Order::query()->withCount('items')->latest()->limit(5)
                ->get(['id', 'invoice_no', 'billing_first_name', 'billing_last_name', 'total', 'currency', 'status', 'payment_status', 'created_at']),
            'lowStock' => [
                'threshold' => $threshold,
                'count'     => Product::lowStock()->count(),
                'out'       => Product::where('in_stock', false)->count(),
                'items'     => Product::lowStock()->orderBy('stock_quantity')->limit(5)->get(['id', 'name', 'sku', 'stock_quantity']),
            ],
        ]);
    }
}
