import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { PageHeader } from '@/components/admin/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useFormat } from '@/hooks/use-format';
import AppLayout from '@/layouts/app-layout';
import { ORDER_STATUSES, ORDER_STATUS_STYLES, PAYMENT_STATUSES, PAYMENT_STATUS_STYLES, SYNC_STATUS_STYLES, statusLabel } from '@/lib/order-status';
import adminRoutes from '@/routes/admin';
import type { BreadcrumbItem } from '@/types';
import type { AdminOrder } from '@/types/admin';

function StatusBadge({ label, status, styles }: { label: string; status: string; styles: Record<string, string> }) {
    return (
        <Badge variant="outline" className={styles[status] ?? ""} title={`${label} status`}>
            <span className="font-normal opacity-75">{label}:</span>&nbsp;{statusLabel(status)}
        </Badge>
    );
}

export default function OrderShow({ order }: { order: AdminOrder }) {
    const { erpConnected } = usePage().props;
    const f = useFormat();
    const money = (v: string | number | null | undefined) => f.money(v, order.currency);
    const { data, setData, patch, processing, errors, isDirty } = useForm({
        status: order.status,
        payment_status: order.payment_status,
    });
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Admin', href: adminRoutes.dashboard().url },
        { title: 'Orders', href: adminRoutes.orders.index().url },
        { title: order.invoice_no, href: adminRoutes.orders.show(order.id).url },
    ];

    const discount = parseFloat(order.discount_total) || 0;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Order ${order.invoice_no} — Admin`} />
            <div className="flex flex-col gap-6 p-6">
                <PageHeader
                    title={`Order ${order.invoice_no}`}
                    action={
                        <div className="flex flex-wrap items-center gap-2">
                            <StatusBadge label="Order" status={order.status} styles={ORDER_STATUS_STYLES} />
                            <StatusBadge label="Payment" status={order.payment_status} styles={PAYMENT_STATUS_STYLES} />
                            {erpConnected && <StatusBadge label="ERP sync" status={order.sync_status} styles={SYNC_STATUS_STYLES} />}
                        </div>
                    }
                />

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="lg:col-span-2 space-y-6">
                        {/* Customer */}
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle>Customer</CardTitle>
                                {order.user && (
                                    <Button asChild variant="outline" size="sm">
                                        <Link href={adminRoutes.users.show(order.user.id).url}>View Profile</Link>
                                    </Button>
                                )}
                            </CardHeader>
                            <CardContent className="space-y-2">
                                <Row label="Name" value={`${order.billing_first_name} ${order.billing_last_name}`} />
                                {order.billing_email && <Row label="Email" value={order.billing_email} />}
                                {order.billing_phone && <Row label="Phone" value={order.billing_phone} />}
                                {order.user?.email && order.user.email !== order.billing_email && (
                                    <Row label="Account Email" value={order.user.email} />
                                )}
                                {order.customer_note && (
                                    <div>
                                        <p className="text-sm text-muted-foreground">Note</p>
                                        <p className="text-sm mt-0.5 p-2 bg-muted rounded">{order.customer_note}</p>
                                    </div>
                                )}
                            </CardContent>
                        </Card>

                        {/* Addresses */}
                        <div className="grid gap-6 sm:grid-cols-2">
                            <Card>
                                <CardHeader><CardTitle>Billing Address</CardTitle></CardHeader>
                                <CardContent className="text-sm space-y-0.5">
                                    <p className="font-medium">{order.billing_first_name} {order.billing_last_name}</p>
                                    {order.billing_company && <p>{order.billing_company}</p>}
                                    <p>{order.billing_address_1}</p>
                                    {order.billing_address_2 && <p>{order.billing_address_2}</p>}
                                    <p>{order.billing_city}{order.billing_state ? `, ${order.billing_state}` : ''} {order.billing_postcode}</p>
                                    <p>{order.billing_country}</p>
                                    {order.billing_phone && <p className="text-muted-foreground">{order.billing_phone}</p>}
                                    {order.billing_email && <p className="text-muted-foreground">{order.billing_email}</p>}
                                </CardContent>
                            </Card>
                            <Card>
                                <CardHeader><CardTitle>Shipping Address</CardTitle></CardHeader>
                                <CardContent className="text-sm space-y-0.5">
                                    <p className="font-medium">{order.shipping_first_name} {order.shipping_last_name}</p>
                                    {order.shipping_company && <p>{order.shipping_company}</p>}
                                    <p>{order.shipping_address_1}</p>
                                    {order.shipping_address_2 && <p>{order.shipping_address_2}</p>}
                                    <p>{order.shipping_city}{order.shipping_state ? `, ${order.shipping_state}` : ''} {order.shipping_postcode}</p>
                                    <p>{order.shipping_country}</p>
                                    {order.shipping_phone && <p className="text-muted-foreground">{order.shipping_phone}</p>}
                                </CardContent>
                            </Card>
                        </div>

                        {/* Order Items */}
                        <Card>
                            <CardHeader><CardTitle>Order Items</CardTitle></CardHeader>
                            <CardContent className="p-0">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Product</TableHead>
                                            <TableHead>SKU</TableHead>
                                            <TableHead className="text-right">Unit Price</TableHead>
                                            <TableHead className="text-right">Tax</TableHead>
                                            <TableHead className="text-right">Qty</TableHead>
                                            <TableHead className="text-right">Line Total</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {order.items?.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell>
                                                    {item.product ? (
                                                        <Link href={adminRoutes.products.show(item.product.id).url} className="text-sm hover:underline font-medium">
                                                            {item.name}
                                                        </Link>
                                                    ) : (
                                                        <span className="text-sm font-medium">{item.name}</span>
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-sm font-mono text-muted-foreground">{item.sku}</TableCell>
                                                <TableCell className="text-right text-sm">{money(item.unit_price)}</TableCell>
                                                <TableCell className="text-right text-sm text-muted-foreground">{money(item.unit_tax)}</TableCell>
                                                <TableCell className="text-right text-sm">{item.quantity}</TableCell>
                                                <TableCell className="text-right text-sm font-medium">
                                                    {money(item.total ?? (parseFloat(item.unit_price) + parseFloat(item.unit_tax)) * item.quantity)}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>

                                {/* Totals */}
                                <div className="p-4 space-y-2 border-t">
                                    <TotalRow label="Subtotal" value={money(order.line_total)} />
                                    {discount > 0 && <TotalRow label="Discount" value={`-${money(discount)}`} className="text-green-600" />}
                                    <TotalRow label="Shipping" value={money(order.shipping_total)} />
                                    <TotalRow label="Tax" value={money(order.total_tax)} />
                                    <Separator />
                                    <TotalRow label="Total" value={money(order.total)} bold />
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    <div className="space-y-6">
                        {/* Status — what the customer sees under My orders */}
                        <Card>
                            <CardHeader><CardTitle>Update status</CardTitle></CardHeader>
                            <CardContent>
                                <form
                                    className="space-y-3"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        patch(adminRoutes.orders.updateStatus(order.id).url, { preserveScroll: true });
                                    }}
                                >
                                    <div className="space-y-1.5">
                                        <Label htmlFor="order-status">Order status</Label>
                                        <Select value={data.status} onValueChange={(v) => setData('status', v)}>
                                            <SelectTrigger id="order-status" className="w-full"><SelectValue /></SelectTrigger>
                                            <SelectContent>
                                                {ORDER_STATUSES.map((s) => <SelectItem key={s} value={s}>{statusLabel(s)}</SelectItem>)}
                                            </SelectContent>
                                        </Select>
                                        {errors.status && <p className="text-xs text-destructive">{errors.status}</p>}
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="payment-status">Payment status</Label>
                                        <Select value={data.payment_status} onValueChange={(v) => setData('payment_status', v)}>
                                            <SelectTrigger id="payment-status" className="w-full"><SelectValue /></SelectTrigger>
                                            <SelectContent>
                                                {PAYMENT_STATUSES.map((s) => <SelectItem key={s} value={s}>{statusLabel(s)}</SelectItem>)}
                                            </SelectContent>
                                        </Select>
                                        {errors.payment_status && <p className="text-xs text-destructive">{errors.payment_status}</p>}
                                    </div>
                                    <Button type="submit" size="sm" className="w-full" disabled={processing || !isDirty}>
                                        {processing ? 'Saving…' : 'Save status'}
                                    </Button>
                                    <p className="text-xs text-muted-foreground">The customer sees the new status in My orders on the store.</p>
                                </form>
                            </CardContent>
                        </Card>

                        {/* Order Info */}
                        <Card>
                            <CardHeader><CardTitle>Order Info</CardTitle></CardHeader>
                            <CardContent className="space-y-2">
                                <Row label="Invoice No" value={order.invoice_no} />
                                <Row label="Order Key" value={order.order_key} />
                                <Row label="Currency" value={order.currency} />
                                <Row label="Created Via" value={order.created_via ?? '—'} />
                                <Row label="Transaction Date" value={order.transaction_date ? f.date(order.transaction_date) : '—'} />
                                {erpConnected && <Row label="ERP Order ID" value={order.erp_order_id ?? '—'} />}
                                <Row label="Created" value={f.dateTime(order.created_at)} />
                            </CardContent>
                        </Card>

                        {/* ERP Sync — only when an ERP is connected (services.erp.order_webhook_url) */}
                        {erpConnected && (
                        <Card>
                            <CardHeader><CardTitle>ERP Sync</CardTitle></CardHeader>
                            <CardContent className="space-y-2">
                                <div className="flex items-center gap-2">
                                    <span className="text-sm text-muted-foreground w-28">Status</span>
                                    <Badge variant="outline" className={SYNC_STATUS_STYLES[order.sync_status] ?? ''}>{statusLabel(order.sync_status)}</Badge>
                                </div>
                                <Row label="Attempts" value={String(order.sync_attempts)} />
                                <Row label="Last Sync" value={f.dateTime(order.synced_at)} />
                                {order.sync_error && (
                                    <div>
                                        <p className="text-sm text-muted-foreground mb-1">Error</p>
                                        <p className="text-xs font-mono p-2 bg-red-50 dark:bg-red-950/20 text-red-700 dark:text-red-400 rounded border border-red-200 dark:border-red-900 break-all">
                                            {order.sync_error}
                                        </p>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                        )}

                        {/* Meta */}
                        {(order.customer_ip_address) && (
                            <Card>
                                <CardHeader><CardTitle>Technical</CardTitle></CardHeader>
                                <CardContent className="space-y-2">
                                    {order.customer_ip_address && <Row label="IP Address" value={order.customer_ip_address} />}
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

function Row({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex items-start gap-2">
            <span className="text-sm text-muted-foreground w-28 shrink-0">{label}</span>
            <span className="text-sm break-all">{value}</span>
        </div>
    );
}

function TotalRow({ label, value, bold, className }: { label: string; value: string; bold?: boolean; className?: string }) {
    return (
        <div className={`flex justify-between text-sm ${bold ? 'font-semibold text-base' : ''} ${className ?? ''}`}>
            <span className={bold ? '' : 'text-muted-foreground'}>{label}</span>
            <span>{value}</span>
        </div>
    );
}
