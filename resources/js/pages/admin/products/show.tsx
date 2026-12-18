import { Head, Link, useForm } from '@inertiajs/react';
import { Heart } from 'lucide-react';
import { MediaImage } from '@/components/admin/media-image';
import { PageHeader } from '@/components/admin/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useFormat } from '@/hooks/use-format';
import AppLayout from '@/layouts/app-layout';
import adminRoutes from '@/routes/admin';
import type { BreadcrumbItem } from '@/types';
import type { AdminProduct } from '@/types/admin';

function typeBadge(type: string) {
    const map: Record<string, string> = {
        simple: 'bg-blue-100 text-blue-800 border-blue-200',
        variable: 'bg-purple-100 text-purple-800 border-purple-200',
        grouped: 'bg-orange-100 text-orange-800 border-orange-200',
        digital: 'bg-teal-100 text-teal-800 border-teal-200',
    };

    return <Badge className={map[type] ?? ''}>{type}</Badge>;
}

function BadgeForm({ productId, badge }: { productId: number; badge: string }) {
    const form = useForm({ badge });

    return (
        <form
            className="space-y-2"
            onSubmit={(e) => {
                e.preventDefault();
                form.patch(`/admin/products/${productId}/badge`, { preserveScroll: true });
            }}
        >
            <Input
                value={form.data.badge}
                maxLength={40}
                placeholder="e.g. Best Seller, New, -15% OFF"
                onChange={(e) => form.setData('badge', e.target.value)}
            />
            <p className="text-xs text-muted-foreground">Shown on the product card. Leave empty for no badge.</p>
            {form.errors.badge && <p className="text-xs text-destructive">{form.errors.badge}</p>}
            <Button type="submit" size="sm" disabled={form.processing || !form.isDirty}>
                {form.processing ? 'Saving...' : 'Save badge'}
            </Button>
        </form>
    );
}

export default function ProductShow({ product, wishlistCount }: { product: AdminProduct; wishlistCount: number }) {
    const f = useFormat();
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Admin', href: adminRoutes.dashboard().url },
        { title: 'Products', href: adminRoutes.products.index().url },
        { title: product.name, href: adminRoutes.products.show(product.id).url },
    ];

    const isOnSale = product.sale_price !== null && product.regular_price !== null &&
        parseFloat(product.sale_price) < parseFloat(product.regular_price);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${product.name} — Admin`} />
            <div className="flex flex-col gap-6 p-6">
                <PageHeader
                    title={product.name}
                    action={
                        <div className="flex items-center gap-2">
                            {typeBadge(product.type)}
                            {product.is_active
                                ? <Badge className="bg-green-100 text-green-800 border-green-200 dark:bg-green-900/20 dark:text-green-400">Active</Badge>
                                : <Badge variant="secondary">Inactive</Badge>
                            }
                        </div>
                    }
                />

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="lg:col-span-2 space-y-6">
                        {/* Core Details */}
                        <Card>
                            <CardHeader><CardTitle>Product Details</CardTitle></CardHeader>
                            <CardContent className="space-y-3">
                                <Row label="SKU" value={product.sku} />
                                <Row label="ERP Product ID" value={product.erp_product_id ?? '—'} />
                                <Row label="Category" value={product.category?.name ?? '—'} />
                                {product.sub_category && <Row label="Sub-category" value={product.sub_category.name} />}
                                <Row label="Brand" value={product.brand?.name ?? '—'} />
                                {product.parent && (
                                    <div className="flex items-center gap-2">
                                        <span className="text-sm text-muted-foreground w-32 shrink-0">Parent Product</span>
                                        <Link href={adminRoutes.products.show(product.parent.id).url} className="text-sm hover:underline">
                                            {product.parent.name}
                                        </Link>
                                    </div>
                                )}
                                <Row label="Last Synced" value={f.dateTime(product.synced_at)} />
                            </CardContent>
                        </Card>

                        {/* Description */}
                        {(product.description || product.short_description) && (
                            <Card>
                                <CardHeader><CardTitle>Description</CardTitle></CardHeader>
                                <CardContent className="space-y-3">
                                    {product.short_description && (
                                        <div>
                                            <p className="text-xs font-medium text-muted-foreground mb-1">Short Description</p>
                                            <p className="text-sm">{product.short_description}</p>
                                        </div>
                                    )}
                                    {product.description && (
                                        <div>
                                            <p className="text-xs font-medium text-muted-foreground mb-1">Full Description</p>
                                            <div className="text-sm prose prose-sm max-w-none" dangerouslySetInnerHTML={{ __html: product.description }} />
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        )}

                        {/* Attributes */}
                        {product.attributes && Object.keys(product.attributes).length > 0 && (
                            <Card>
                                <CardHeader><CardTitle>Attributes</CardTitle></CardHeader>
                                <CardContent>
                                    <div className="space-y-2">
                                        {Object.entries(product.attributes).map(([key, val]) => (
                                            <div key={key} className="flex gap-2 text-sm">
                                                <span className="text-muted-foreground w-32 capitalize">{key}</span>
                                                <span>{String(val)}</span>
                                            </div>
                                        ))}
                                    </div>
                                </CardContent>
                            </Card>
                        )}

                        {/* Variants */}
                        {(product.children?.length ?? 0) > 0 && (
                            <Card>
                                <CardHeader><CardTitle>Variants ({product.children!.length})</CardTitle></CardHeader>
                                <CardContent className="p-0">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Image</TableHead>
                                                <TableHead>Name</TableHead>
                                                <TableHead>SKU</TableHead>
                                                <TableHead className="text-right">Price</TableHead>
                                                <TableHead>Stock</TableHead>
                                                <TableHead>Status</TableHead>
                                                <TableHead />
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {product.children!.map((child) => (
                                                <TableRow key={child.id}>
                                                    <TableCell>
                                                        {child.primary_image?.public_url ? (
                                                            <img src={child.primary_image.public_url} alt={child.name} className="h-8 w-8 rounded object-cover" />
                                                        ) : (
                                                            <div className="h-8 w-8 rounded bg-muted" />
                                                        )}
                                                    </TableCell>
                                                    <TableCell className="text-sm">{child.name}</TableCell>
                                                    <TableCell className="text-sm font-mono text-muted-foreground">{child.sku}</TableCell>
                                                    <TableCell className="text-right text-sm">{f.money(child.regular_price)}</TableCell>
                                                    <TableCell>
                                                        {child.in_stock
                                                            ? <Badge className="bg-green-100 text-green-800 border-green-200 text-xs">In Stock</Badge>
                                                            : <Badge variant="destructive" className="text-xs">Out</Badge>
                                                        }
                                                    </TableCell>
                                                    <TableCell>
                                                        {child.is_active ? <Badge variant="secondary" className="text-xs">Active</Badge> : <Badge variant="outline" className="text-xs">Inactive</Badge>}
                                                    </TableCell>
                                                    <TableCell>
                                                        <Button asChild variant="ghost" size="sm">
                                                            <Link href={adminRoutes.products.show(child.id).url}>View</Link>
                                                        </Button>
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </CardContent>
                            </Card>
                        )}
                    </div>

                    <div className="space-y-6">
                        {/* Wishlist Stats */}
                        <Card className="border-rose-200 dark:border-rose-900">
                            <CardHeader className="pb-2">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Heart className="h-4 w-4 text-rose-500" />
                                    Wishlist
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p className="text-3xl font-bold">{wishlistCount}</p>
                                <p className="text-sm text-muted-foreground mt-1">
                                    {wishlistCount === 1 ? 'user has' : 'users have'} wishlisted this product
                                </p>
                            </CardContent>
                        </Card>

                        {/* Pricing */}
                        <Card>
                            <CardHeader><CardTitle>Pricing</CardTitle></CardHeader>
                            <CardContent className="space-y-3">
                                <Row label="Regular Price" value={f.money(product.regular_price)} />
                                <Row label="Sale Price" value={f.money(product.sale_price)} />
                                {isOnSale && <Badge className="bg-red-100 text-red-800 border-red-200">On Sale</Badge>}
                            </CardContent>
                        </Card>

                        {/* Storefront card badge */}
                        <Card>
                            <CardHeader><CardTitle>Storefront Badge</CardTitle></CardHeader>
                            <CardContent>
                                <BadgeForm productId={product.id} badge={(product as AdminProduct & { badge?: string | null }).badge ?? ''} />
                            </CardContent>
                        </Card>

                        {/* Stock */}
                        <Card>
                            <CardHeader><CardTitle>Stock</CardTitle></CardHeader>
                            <CardContent className="space-y-3">
                                <div className="flex items-center gap-2">
                                    <span className="text-sm text-muted-foreground w-28 shrink-0">In Stock</span>
                                    {product.in_stock
                                        ? <Badge className="bg-green-100 text-green-800 border-green-200 dark:bg-green-900/20 dark:text-green-400">Yes</Badge>
                                        : <Badge variant="destructive">No</Badge>
                                    }
                                </div>
                                <Row label="Manage Stock" value={product.manage_stock ? 'Yes' : 'No'} />
                                {product.manage_stock && <Row label="Quantity" value={product.stock_quantity !== null ? String(product.stock_quantity) : '—'} />}
                            </CardContent>
                        </Card>

                        {/* Gallery */}
                        {(product.media?.length ?? 0) > 0 && (
                            <Card>
                                <CardHeader><CardTitle>Images ({product.media!.length})</CardTitle></CardHeader>
                                <CardContent>
                                    <div className="grid grid-cols-2 gap-2">
                                        {product.media!.map((m) => (
                                            <div key={m.id} className="relative">
                                                <MediaImage src={m.public_url ?? m.url} alt={m.alt ?? product.name} className="w-full rounded object-cover aspect-square bg-muted" />
                                                {m.is_primary && <Badge className="absolute top-1 left-1 text-xs">Primary</Badge>}
                                            </div>
                                        ))}
                                    </div>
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
            <span className="text-sm text-muted-foreground w-32 shrink-0">{label}</span>
            <span className="text-sm">{value}</span>
        </div>
    );
}
