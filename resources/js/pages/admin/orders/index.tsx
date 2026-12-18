import { Head, Link, router, usePage } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { DataTablePagination } from '@/components/admin/data-table';
import { PageHeader } from '@/components/admin/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useFormat } from '@/hooks/use-format';
import AppLayout from '@/layouts/app-layout';
import {
    ORDER_STATUSES,
    ORDER_STATUS_STYLES,
    PAYMENT_STATUSES,
    PAYMENT_STATUS_STYLES,
    SYNC_STATUSES,
    SYNC_STATUS_STYLES,
    statusLabel,
} from '@/lib/order-status';
import adminRoutes from '@/routes/admin';
import type { BreadcrumbItem } from '@/types';
import type { AdminOrder, Paginated } from '@/types/admin';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: adminRoutes.dashboard().url },
    { title: 'Orders', href: adminRoutes.orders.index().url },
];

interface Filters extends Record<string, string | number | undefined> {
    search?: string;
    status?: string;
    payment_status?: string;
    sync_status?: string;
    date_from?: string;
    date_to?: string;
    per_page?: string;
}

function StatusBadge({ status, styles }: { status: string; styles: Record<string, string> }) {
    return (
        <Badge variant="outline" className={`text-xs ${styles[status] ?? ''}`}>
            {statusLabel(status)}
        </Badge>
    );
}

export default function OrdersIndex({ orders, filters }: { orders: Paginated<AdminOrder>; filters: Filters }) {
    const { erpConnected } = usePage().props;
    const f = useFormat();

    function applyFilter(key: string, value: string) {
        router.get(adminRoutes.orders.index().url, { ...filters, [key]: value, page: 1 }, { preserveState: true, preserveScroll: true });
    }

    const exportQuery = new URLSearchParams(
        Object.entries(filters).filter(([k, v]) => k !== 'per_page' && v !== undefined && v !== null && v !== '') as [string, string][],
    ).toString();
    const exportUrl = adminRoutes.orders.export().url + (exportQuery ? `?${exportQuery}` : '');

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Orders — Admin" />
            <div className="flex flex-col gap-6 p-6">
                <PageHeader
                    title="Orders"
                    description={`${orders.meta.total} total`}
                    action={
                        <Button asChild variant="outline" size="sm">
                            {/* A plain link: the browser downloads the CSV (Inertia would try to render it). */}
                            <a href={exportUrl}>
                                <Download className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                Export CSV
                            </a>
                        </Button>
                    }
                />

                <div className="flex flex-wrap items-end gap-3">
                    <Input
                        type="search"
                        aria-label="Search orders"
                        placeholder="Invoice, name, company, email…"
                        className="h-9 w-64"
                        defaultValue={filters.search ?? ''}
                        onChange={(e) => applyFilter('search', e.target.value)}
                    />
                    <Select value={filters.status || '__all__'} onValueChange={(v) => applyFilter('status', v === '__all__' ? '' : v)}>
                        <SelectTrigger className="h-9 w-36" aria-label="Order status">
                            <SelectValue placeholder="Order status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__all__">All statuses</SelectItem>
                            {ORDER_STATUSES.map((s) => (
                                <SelectItem key={s} value={s}>{statusLabel(s)}</SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Select value={filters.payment_status || '__all__'} onValueChange={(v) => applyFilter('payment_status', v === '__all__' ? '' : v)}>
                        <SelectTrigger className="h-9 w-40" aria-label="Payment status">
                            <SelectValue placeholder="Payment" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__all__">All payments</SelectItem>
                            {PAYMENT_STATUSES.map((s) => (
                                <SelectItem key={s} value={s}>{statusLabel(s)}</SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    {erpConnected && (
                        <Select value={filters.sync_status || '__all__'} onValueChange={(v) => applyFilter('sync_status', v === '__all__' ? '' : v)}>
                            <SelectTrigger className="h-9 w-36" aria-label="ERP sync status">
                                <SelectValue placeholder="Sync status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__all__">All sync</SelectItem>
                                {SYNC_STATUSES.map((s) => (
                                    <SelectItem key={s} value={s}>{statusLabel(s)}</SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                    <div className="flex flex-col gap-1">
                        <Label htmlFor="orders-date-from" className="text-xs text-muted-foreground">From</Label>
                        <Input
                            id="orders-date-from"
                            type="date"
                            className="h-9 w-40"
                            value={filters.date_from ?? ''}
                            max={filters.date_to || undefined}
                            onChange={(e) => applyFilter('date_from', e.target.value)}
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <Label htmlFor="orders-date-to" className="text-xs text-muted-foreground">To</Label>
                        <Input
                            id="orders-date-to"
                            type="date"
                            className="h-9 w-40"
                            value={filters.date_to ?? ''}
                            min={filters.date_from || undefined}
                            onChange={(e) => applyFilter('date_to', e.target.value)}
                        />
                    </div>
                </div>

                <div className="rounded-lg border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Invoice</TableHead>
                                <TableHead>Customer</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Payment</TableHead>
                                {erpConnected && <TableHead>Sync</TableHead>}
                                <TableHead className="text-right">Total</TableHead>
                                <TableHead className="text-right">Items</TableHead>
                                <TableHead>Date</TableHead>
                                <TableHead><span className="sr-only">Actions</span></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {orders.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={erpConnected ? 9 : 8} className="text-center text-muted-foreground py-8">No orders found</TableCell>
                                </TableRow>
                            )}
                            {orders.data.map((order) => (
                                <TableRow key={order.id}>
                                    <TableCell className="font-mono text-sm">{order.invoice_no}</TableCell>
                                    <TableCell>
                                        {order.user ? (
                                            <Link href={adminRoutes.users.show(order.user.id).url} className="text-sm hover:underline">
                                                {order.billing_first_name} {order.billing_last_name}
                                            </Link>
                                        ) : (
                                            <span className="text-sm">{order.billing_first_name} {order.billing_last_name}</span>
                                        )}
                                    </TableCell>
                                    <TableCell><StatusBadge status={order.status} styles={ORDER_STATUS_STYLES} /></TableCell>
                                    <TableCell><StatusBadge status={order.payment_status} styles={PAYMENT_STATUS_STYLES} /></TableCell>
                                    {erpConnected && <TableCell><StatusBadge status={order.sync_status} styles={SYNC_STATUS_STYLES} /></TableCell>}
                                    <TableCell className="text-right text-sm font-medium">{f.money(order.total, order.currency)}</TableCell>
                                    <TableCell className="text-right text-muted-foreground">{order.items_count ?? 0}</TableCell>
                                    <TableCell className="text-sm text-muted-foreground">{f.date(order.created_at)}</TableCell>
                                    <TableCell>
                                        <Button asChild variant="ghost" size="sm">
                                            <Link href={adminRoutes.orders.show(order.id).url} aria-label={`View order ${order.invoice_no}`}>View</Link>
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
                <DataTablePagination meta={orders.meta} filters={filters} routeUrl={adminRoutes.orders.index().url} />
            </div>
        </AppLayout>
    );
}
