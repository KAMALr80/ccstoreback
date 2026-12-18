<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\StoreTimezone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin → Orders: list with filters, the order page, changing the order / payment status (the same values the
 * storefront shows, Order::STATUSES / PAYMENT_STATUSES) and a CSV export of what the filters select.
 */
class OrderController extends Controller
{
    private const FILTERS = ['search', 'status', 'payment_status', 'sync_status', 'date_from', 'date_to', 'per_page'];

    public function index(Request $request)
    {
        $orders = $this->filtered($request)->with('user')->withCount('items')
            ->latest()->paginate($this->perPage($request))->withQueryString();

        return Inertia::render('admin/orders/index', [
            'orders'          => $this->paginatedData($orders),
            'filters'         => $request->only(self::FILTERS),
            'statuses'        => Order::STATUSES,
            'paymentStatuses' => Order::PAYMENT_STATUSES,
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.product']);

        return Inertia::render('admin/orders/show', [
            'order'           => $order,
            'statuses'        => Order::STATUSES,
            'paymentStatuses' => Order::PAYMENT_STATUSES,
        ]);
    }

    /** The buyer sees the new status on the storefront (My orders) straight away. */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status'         => ['required', Rule::in(Order::STATUSES)],
            'payment_status' => ['required', Rule::in(Order::PAYMENT_STATUSES)],
        ], [
            'status.in'         => 'Choose an order status from the list.',
            'payment_status.in' => 'Choose a payment status from the list.',
        ]);

        $before = $order->only(['status', 'payment_status']);
        $order->update($data);
        Log::info('order.status_updated', ['admin' => $request->user()->id, 'order' => $order->id, 'from' => $before, 'to' => $data]);

        return back()->with('success', "Order {$order->invoice_no} is now ".ucfirst($data['status']).' and '.ucfirst($data['payment_status']).'.');
    }

    /** The orders the list's filters select (all of them without a filter), newest first, one row per order. */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->withCount('items')->latest();
        Log::info('orders.exported', ['admin' => $request->user()->id, 'count' => (clone $query)->count()]);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Invoice', 'Date', 'Customer', 'Email', 'Company', 'Items', 'Subtotal', 'Discount', 'Shipping', 'Tax', 'Total', 'Currency', 'Status', 'Payment'], ',', '"', '');
            $timezone = StoreTimezone::current();
            $query->chunk(500, function ($orders) use ($out, $timezone) {
                foreach ($orders as $o) {
                    fputcsv($out, array_map(fn ($v) => is_string($v) ? NewsletterController::csvSafe($v) : $v, [
                        $o->invoice_no,
                        $o->created_at?->copy()->setTimezone($timezone)->format('Y-m-d H:i'),
                        trim("{$o->billing_first_name} {$o->billing_last_name}"),
                        (string) $o->billing_email,
                        (string) $o->billing_company,
                        $o->items_count,
                        $o->line_total, $o->discount_total, $o->shipping_total, $o->total_tax, $o->total,
                        $o->currency, $o->status, $o->payment_status,
                    ]), ',', '"', '');
                }
                flush();
            });
            fclose($out);
        }, 'orders-'.now()->utc()->format('Ymd-His').'.csv', [
            'Content-Type'           => 'text/csv; charset=UTF-8',
            'Cache-Control'          => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Search, statuses and an inclusive date range; each date is a whole day in the store time zone. */
    private function filtered(Request $request): Builder
    {
        $query = Order::query();

        if ($search = trim((string) $request->input('search'))) {
            $like = '%'.addcslashes($search, '\\%_').'%';
            $query->where(function ($q) use ($like) {
                $q->where('invoice_no', 'like', $like)
                  ->orWhere('billing_first_name', 'like', $like)
                  ->orWhere('billing_last_name', 'like', $like)
                  ->orWhere('billing_company', 'like', $like)
                  ->orWhere('billing_email', 'like', $like);
            });
        }
        foreach (['status', 'payment_status', 'sync_status'] as $field) {
            if ($value = $request->input($field)) {
                $query->where($field, $value);
            }
        }

        $timezone = StoreTimezone::current();
        if (($from = $request->input('date_from')) && $this->isDate($from)) {
            $query->where('created_at', '>=', Carbon::createFromFormat('Y-m-d', $from, $timezone)->startOfDay()->utc());
        }
        if (($to = $request->input('date_to')) && $this->isDate($to)) {
            $query->where('created_at', '<=', Carbon::createFromFormat('Y-m-d', $to, $timezone)->endOfDay()->utc());
        }

        return $query;
    }

    private function isDate(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false;
    }
}
