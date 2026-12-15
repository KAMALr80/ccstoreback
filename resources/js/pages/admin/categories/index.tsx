import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { CategoryFormDialog } from '@/components/admin/category-form-dialog';
import { DataTablePagination } from '@/components/admin/data-table';
import { PageHeader } from '@/components/admin/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import adminRoutes from '@/routes/admin';
import type { BreadcrumbItem } from '@/types';
import type { AdminCategory, Paginated } from '@/types/admin';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: adminRoutes.dashboard().url },
    { title: 'Categories', href: adminRoutes.categories.index().url },
];

interface Filters extends Record<string, string | number | undefined> { search?: string; parent_id?: string; is_active?: string; per_page?: string }

export default function CategoriesIndex({
    categories,
    parentCategories,
    filters,
}: {
    categories: Paginated<AdminCategory>;
    parentCategories: { id: number; name: string }[];
    filters: Filters;
}) {
    // The dialog is keyed on the category so its form starts from that category's values each time.
    const [editing, setEditing] = useState<AdminCategory | 'new' | null>(null);

    function remove(category: AdminCategory) {
        if (!confirm(`Delete category "${category.name}"? Only empty categories can be deleted.`)) {
            return;
        }

        router.delete(adminRoutes.categories.destroy(category.id).url, { preserveScroll: true });
    }

    function applyFilter(key: string, value: string) {
        router.get(adminRoutes.categories.index().url, { ...filters, [key]: value, page: 1 }, { preserveState: true, preserveScroll: true });
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Categories — Admin" />
            <div className="flex flex-col gap-6 p-6">
                <PageHeader
                    title="Categories"
                    description={`${categories.meta.total} total · these build the storefront's All Categories menu and category pages`}
                    action={
                        <Button onClick={() => setEditing('new')}>
                            <Plus className="mr-2 h-4 w-4" /> New category
                        </Button>
                    }
                />

                <div className="flex flex-wrap gap-3">
                    <Input
                        placeholder="Search name or slug…"
                        className="h-9 w-64"
                        defaultValue={filters.search ?? ''}
                        onChange={(e) => applyFilter('search', e.target.value)}
                    />
                    <Select value={filters.parent_id || '__all__'} onValueChange={(v) => applyFilter('parent_id', v === '__all__' ? '' : v)}>
                        <SelectTrigger className="h-9 w-44">
                            <SelectValue placeholder="Parent category" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__all__">All categories</SelectItem>
                            <SelectItem value="root">Top-level only</SelectItem>
                            {parentCategories.map((p) => (
                                <SelectItem key={p.id} value={String(p.id)}>{p.name}</SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Select value={filters.is_active || '__all__'} onValueChange={(v) => applyFilter('is_active', v === '__all__' ? '' : v)}>
                        <SelectTrigger className="h-9 w-36">
                            <SelectValue placeholder="Active status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="__all__">All</SelectItem>
                            <SelectItem value="true">Active</SelectItem>
                            <SelectItem value="false">Inactive</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div className="rounded-lg border bg-card">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="w-10">Icon</TableHead>
                                <TableHead>Name</TableHead>
                                <TableHead>Slug</TableHead>
                                <TableHead>Parent</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Sort</TableHead>
                                <TableHead className="text-right">Products</TableHead>
                                <TableHead />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {categories.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={8} className="text-center text-muted-foreground py-8">No categories found</TableCell>
                                </TableRow>
                            )}
                            {categories.data.map((cat) => (
                                <TableRow key={cat.id}>
                                    <TableCell className="text-center text-muted-foreground">
                                        <i className={cat.icon || 'fa-solid fa-tag'} />
                                    </TableCell>
                                    <TableCell className="font-medium">{cat.name}</TableCell>
                                    <TableCell className="text-muted-foreground text-sm font-mono">{cat.slug}</TableCell>
                                    <TableCell className="text-sm text-muted-foreground">
                                        {cat.parent ? (
                                            <Link href={adminRoutes.categories.show(cat.parent.id).url} className="hover:underline">
                                                {cat.parent.name}
                                            </Link>
                                        ) : '—'}
                                    </TableCell>
                                    <TableCell>
                                        {cat.is_active
                                            ? <Badge className="bg-green-100 text-green-800 border-green-200 dark:bg-green-900/20 dark:text-green-400">Active</Badge>
                                            : <Badge variant="secondary">Inactive</Badge>
                                        }
                                    </TableCell>
                                    <TableCell className="text-muted-foreground">{cat.sort_order}</TableCell>
                                    <TableCell className="text-right">{cat.products_count ?? 0}</TableCell>
                                    <TableCell>
                                        <div className="flex justify-end gap-1">
                                            <Button asChild variant="ghost" size="sm">
                                                <Link href={adminRoutes.categories.show(cat.id).url}>View</Link>
                                            </Button>
                                            <Button variant="ghost" size="sm" onClick={() => setEditing(cat)} aria-label={`Edit ${cat.name}`}>
                                                <Pencil className="h-4 w-4" />
                                            </Button>
                                            <Button variant="ghost" size="sm" onClick={() => remove(cat)} aria-label={`Delete ${cat.name}`} className="text-destructive hover:text-destructive">
                                                <Trash2 className="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
                <DataTablePagination meta={categories.meta} filters={filters} routeUrl={adminRoutes.categories.index().url} />
                {editing && (
                    <CategoryFormDialog
                        key={editing === 'new' ? 'new' : editing.id}
                        open
                        onOpenChange={(open) => !open && setEditing(null)}
                        category={editing === 'new' ? null : editing}
                        parentCategories={parentCategories}
                    />
                )}
            </div>
        </AppLayout>
    );
}
