/**
 * Order and payment statuses, the same lists the storefront knows (frontend hooks/useOrders.ts) and the admin may
 * set (App\Models\Order::STATUSES / PAYMENT_STATUSES). Keep the three in step.
 */
export const ORDER_STATUSES = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as const;
export const PAYMENT_STATUSES = ['due', 'paid', 'refunded'] as const;
export const SYNC_STATUSES = ['pending', 'syncing', 'synced', 'failed'] as const;

export type OrderStatus = (typeof ORDER_STATUSES)[number];
export type PaymentStatus = (typeof PAYMENT_STATUSES)[number];

export const ORDER_STATUS_STYLES: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800 border-yellow-200',
    processing: 'bg-blue-100 text-blue-800 border-blue-200',
    shipped: 'bg-indigo-100 text-indigo-800 border-indigo-200',
    delivered: 'bg-green-100 text-green-800 border-green-200',
    cancelled: 'bg-red-100 text-red-800 border-red-200',
};

export const PAYMENT_STATUS_STYLES: Record<string, string> = {
    due: 'bg-amber-100 text-amber-800 border-amber-200',
    paid: 'bg-green-100 text-green-800 border-green-200',
    refunded: 'bg-slate-100 text-slate-700 border-slate-200',
};

export const SYNC_STATUS_STYLES: Record<string, string> = {
    synced: 'bg-green-100 text-green-800 border-green-200',
    pending: 'bg-yellow-100 text-yellow-800 border-yellow-200',
    syncing: 'bg-blue-100 text-blue-800 border-blue-200',
    failed: 'bg-red-100 text-red-800 border-red-200',
};

/** "pending" → "Pending". */
export function statusLabel(status: string | null | undefined): string {
    if (!status) {
return '—';
}

    return status.charAt(0).toUpperCase() + status.slice(1).replace(/[_-]/g, ' ');
}
