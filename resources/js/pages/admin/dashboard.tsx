import { Head, Link, usePage } from '@inertiajs/react';
import { AlertTriangle, ArrowRight, Layers, Package, ShoppingCart, Tag, UserCheck, Users } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useFormat } from '@/hooks/use-format';
import AppLayout from '@/layouts/app-layout';
import { ORDER_STATUS_STYLES, PAYMENT_STATUS_STYLES, statusLabel } from '@/lib/order-status';
import adminRoutes from '@/routes/admin';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Admin', href: adminRoutes.dashboard().url }];

interface Props {
    stats: { users: number; orders: number; products: number; brands: number; categories: number };
    sales: {
        today: { orders: number; revenue: number };
        month: { orders: number; revenue: number };
        month_label: string;
        open_orders: number;
        payments_due: number;
    };
    pendingApprovals: { id: number; name: string; email: string; created_at: string }[];
    recentOrders: {
        id: number;
        invoice_no: string;
        billing_first_name: string;
        billing_last_name: string;
        total: string;
        currency: string;
        status: string;
        payment_status: string;
        created_at: string;
        items_count: number;
    }[];
    lowStock: { threshold: number; count: number; out: number; items: { id: number; name: string; sku: string; stock_quantity: number }[] };
}

function Stat({ title, value, sub, href }: { title: string; value: string; sub?: string; href?: string }) {
    const body = (
        <Card className={href ? 'h-full transition-colors hover:bg-muted/50' : 'h-full'}>
            <CardHeader className="pb-2">
                <CardTitle className="text-sm font-medium text-muted-foreground">{title}</CardTitle>
            </CardHeader>
            <CardContent>
                <p className="text-2xl font-bold tabular-nums">{value}</p>
                {sub && <p className="mt-1 text-xs text-muted-foreground">{sub}</p>}
            </CardContent>
        </Card>
    );

    return href ? <Link href={href} className="block rounded-xl focus-visible:outline-2 focus-visible:outline-ring">{body}</Link> : body;
}

export default function AdminDashboard({ stats, sales, pendingApprovals, recentOrders, lowStock }: Props) {
    const { pendingUsers } = usePage().props;
    const f = useFormat();
    const ordersText = (n: number) => `${n.toLocaleString('en-US')} order${n === 1 ? '' : 's'}`;

    const counts = [
        { title: 'Users', value: stats.users, icon: Users, href: adminRoutes.users.index().url },
        { title: 'Orders', value: stats.orders, icon: ShoppingCart, href: adminRoutes.orders.index().url },
        { title: 'Products', value: stats.products, icon: Package, href: adminRoutes.products.index().url },
        { title: 'Categories', value: stats.categories, icon: Layers, href: adminRoutes.categories.index().url },
        { title: 'Brands', value: stats.brands, icon: Tag, href: adminRoutes.brands.index().url },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Admin Dashboard" />
            <div className="flex flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Admin Dashboard</h1>
                    <p className="text-sm text-muted-foreground">Times and “today” follow the store time zone ({f.timeZone}). Cancelled orders are not counted in sales.</p>
                </div>

                {/* Sales and what needs attention */}
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 [&>*]:min-w-0">
                    <Stat title="Sales today" value={f.money(sales.today.revenue)} sub={ordersText(sales.today.orders)} />
                    <Stat title={`Sales in ${sales.month_label}`} value={f.money(sales.month.revenue)} sub={ordersText(sales.month.orders)} />
                    <Stat
                        title="Open orders"
                        value={sales.open_orders.toLocaleString('en-US')}
                        sub={`Pending or processing · ${sales.payments_due.toLocaleString('en-US')} with payment due`}
                        href={adminRoutes.orders.index({ query: { status: 'pending' } }).url}
                    />
                    <Stat
                        title="Waiting for approval"
                        value={pendingUsers.toLocaleString('en-US')}
                        sub={pendingUsers ? 'Accounts that cannot see prices yet' : 'No accounts waiting'}
                        href={adminRoutes.users.index({ query: { approval_status: 'pending' } }).url}
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    {/* Recent orders */}
                    <Card className="min-w-0 lg:col-span-2">
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>Recent orders</CardTitle>
                            <Button asChild variant="ghost" size="sm">
                                <Link href={adminRoutes.orders.index().url}>
                                    All orders <ArrowRight className="ml-1 h-4 w-4" aria-hidden="true" />
                                </Link>
                            </Button>
                        </CardHeader>
                        <CardContent className="p-0">
                            {recentOrders.length === 0 ? (
                                <p className="px-6 pb-6 text-sm text-muted-foreground">No orders yet.</p>
                            ) : (
                                <ul className="divide-y">
                                    {recentOrders.map((o) => (
                                        <li key={o.id}>
                                            <Link href={adminRoutes.orders.show(o.id).url} className="flex flex-wrap items-center gap-x-4 gap-y-1 px-6 py-3 text-sm hover:bg-muted/50">
                                                <span className="font-mono">{o.invoice_no}</span>
                                                <span className="min-w-0 flex-1 truncate">{o.billing_first_name} {o.billing_last_name}</span>
                                                <Badge variant="outline" className={ORDER_STATUS_STYLES[o.status] ?? ''}>{statusLabel(o.status)}</Badge>
                                                <Badge variant="outline" className={PAYMENT_STATUS_STYLES[o.payment_status] ?? ''}>{statusLabel(o.payment_status)}</Badge>
                                                <span className="ml-auto text-right font-medium tabular-nums">{f.money(o.total, o.currency)}</span>
                                                <span className="text-right text-muted-foreground sm:w-28">{f.date(o.created_at)}</span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>

                    <div className="min-w-0 space-y-6">
                        {/* Pending approvals */}
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle className="flex items-center gap-2">
                                    <UserCheck className="h-4 w-4 text-muted-foreground" aria-hidden="true" /> Approvals
                                </CardTitle>
                                {pendingUsers > 0 && <Badge className="bg-amber-100 text-amber-800 border-amber-200">{pendingUsers} waiting</Badge>}
                            </CardHeader>
                            <CardContent>
                                {pendingApprovals.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">Nobody is waiting for approval.</p>
                                ) : (
                                    <ul className="space-y-2">
                                        {pendingApprovals.map((u) => (
                                            <li key={u.id}>
                                                <Link href={adminRoutes.users.show(u.id).url} className="block rounded-md px-2 py-1.5 -mx-2 hover:bg-muted/50">
                                                    <p className="truncate text-sm font-medium">{u.name}</p>
                                                    <p className="truncate text-xs text-muted-foreground">{u.email} · applied {f.date(u.created_at)}</p>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardContent>
                        </Card>

                        {/* Low stock */}
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between">
                                <CardTitle className="flex items-center gap-2">
                                    <AlertTriangle className="h-4 w-4 text-muted-foreground" aria-hidden="true" /> Low stock
                                </CardTitle>
                                <Button asChild variant="ghost" size="sm">
                                    <Link href={adminRoutes.products.index({ query: { stock: 'low' } }).url}>View {lowStock.count.toLocaleString('en-US')}</Link>
                                </Button>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                <p className="text-xs text-muted-foreground">
                                    Under {lowStock.threshold} units ·{' '}
                                    <Link href={adminRoutes.products.index({ query: { stock: 'out' } }).url} className="underline-offset-2 hover:underline">
                                        {lowStock.out.toLocaleString('en-US')} out of stock
                                    </Link>
                                </p>
                                {lowStock.items.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">Nothing is running low.</p>
                                ) : (
                                    <ul className="space-y-1">
                                        {lowStock.items.map((p) => (
                                            <li key={p.id}>
                                                <Link href={adminRoutes.products.show(p.id).url} className="flex items-center justify-between gap-3 rounded-md px-2 py-1 -mx-2 text-sm hover:bg-muted/50">
                                                    <span className="truncate">{p.name}</span>
                                                    <span className="shrink-0 font-medium tabular-nums text-amber-700 dark:text-amber-400">{p.stock_quantity} left</span>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>

                {/* Catalogue counts */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                    {counts.map(({ title, value, icon: Icon, href }) => (
                        <Link key={title} href={href} className="block rounded-xl focus-visible:outline-2 focus-visible:outline-ring">
                            <Card className="transition-colors hover:bg-muted/50">
                                <CardHeader className="flex flex-row items-center justify-between pb-2">
                                    <CardTitle className="text-sm font-medium text-muted-foreground">{title}</CardTitle>
                                    <Icon className="h-4 w-4 text-muted-foreground" aria-hidden="true" />
                                </CardHeader>
                                <CardContent>
                                    <p className="text-2xl font-bold tabular-nums">{value.toLocaleString('en-US')}</p>
                                </CardContent>
                            </Card>
                        </Link>
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
