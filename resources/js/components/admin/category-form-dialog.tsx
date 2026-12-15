import { useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import adminRoutes from '@/routes/admin';
import type { AdminCategory } from '@/types/admin';

/** Font Awesome icons that suit a convenience-store catalog; any other Font Awesome class can be typed in. */
const ICON_CHOICES = [
    'fa-solid fa-smoking',
    'fa-solid fa-box-archive',
    'fa-solid fa-spray-can-sparkles',
    'fa-solid fa-pump-soap',
    'fa-solid fa-bottle-water',
    'fa-solid fa-wine-bottle',
    'fa-solid fa-droplet',
    'fa-solid fa-bolt',
    'fa-solid fa-mug-hot',
    'fa-solid fa-candy-cane',
    'fa-solid fa-cookie',
    'fa-solid fa-cookie-bite',
    'fa-solid fa-bowl-food',
    'fa-solid fa-ice-cream',
    'fa-solid fa-lemon',
    'fa-solid fa-carrot',
    'fa-solid fa-basket-shopping',
    'fa-solid fa-store',
    'fa-solid fa-fire',
    'fa-solid fa-tag',
];

interface CategoryFormData {
    name: string;
    parent_id: string;
    description: string;
    icon: string;
    sort_order: string;
    is_active: boolean;
}

/**
 * Create or edit a category. A category with a parent is a sub-category; the storefront's All Categories menu shows
 * top-level categories with their sub-categories in a flyout, each with the icon chosen here.
 */
export function CategoryFormDialog({
    open,
    onOpenChange,
    category,
    parentCategories,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** The category to edit; null to create one. */
    category: AdminCategory | null;
    parentCategories: { id: number; name: string }[];
}) {
    const form = useForm<CategoryFormData>({
        name: category?.name ?? '',
        parent_id: category?.parent_id ? String(category.parent_id) : '',
        description: category?.description ?? '',
        icon: category?.icon ?? '',
        sort_order: String(category?.sort_order ?? 0),
        is_active: category?.is_active ?? true,
    });

    const hasChildren = (category?.children_count ?? category?.children?.length ?? 0) > 0;
    const parents = parentCategories.filter((parent) => parent.id !== category?.id);

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            parent_id: data.parent_id ? Number(data.parent_id) : null,
            sort_order: data.sort_order === '' ? 0 : Number(data.sort_order),
        }));
        const options = { preserveScroll: true, onSuccess: () => onOpenChange(false) };

        if (category) {
            form.patch(adminRoutes.categories.update(category.id).url, options);
        } else {
            form.post(adminRoutes.categories.store().url, options);
        }
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{category ? `Edit “${category.name}”` : 'New category'}</DialogTitle>
                </DialogHeader>
                <form onSubmit={submit} className="grid gap-4">
                    <div className="grid gap-2">
                        <Label htmlFor="category-name">Name</Label>
                        <Input id="category-name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required autoFocus />
                        <InputError message={form.errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label>Parent category</Label>
                        <Select
                            value={form.data.parent_id || '__none__'}
                            onValueChange={(value) => form.setData('parent_id', value === '__none__' ? '' : value)}
                            disabled={hasChildren}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__none__">None (top-level category)</SelectItem>
                                {parents.map((parent) => (
                                    <SelectItem key={parent.id} value={String(parent.id)}>
                                        {parent.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <p className="text-xs text-muted-foreground">
                            {hasChildren
                                ? 'This category has sub-categories, so it stays top-level.'
                                : 'Top-level categories appear in the All Categories menu; sub-categories open from them.'}
                        </p>
                        <InputError message={form.errors.parent_id} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="category-icon">Menu icon</Label>
                        <div className="flex items-center gap-3">
                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border bg-muted text-base">
                                <i className={form.data.icon || 'fa-solid fa-tag'} />
                            </span>
                            <Input
                                id="category-icon"
                                placeholder="fa-solid fa-bolt"
                                value={form.data.icon}
                                onChange={(e) => form.setData('icon', e.target.value)}
                            />
                        </div>
                        <div className="flex flex-wrap gap-1.5">
                            {ICON_CHOICES.map((icon) => (
                                <button
                                    key={icon}
                                    type="button"
                                    title={icon}
                                    onClick={() => form.setData('icon', icon)}
                                    className={`flex h-8 w-8 items-center justify-center rounded-md border text-sm transition-colors hover:bg-muted ${form.data.icon === icon ? 'border-primary bg-primary/10 text-primary' : ''}`}
                                >
                                    <i className={icon} />
                                </button>
                            ))}
                        </div>
                        <InputError message={form.errors.icon} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="category-description">Description</Label>
                        <textarea
                            id="category-description"
                            rows={3}
                            className="rounded-md border bg-background px-3 py-2 text-sm"
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                        />
                        <InputError message={form.errors.description} />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor="category-sort">Sort order</Label>
                            <Input
                                id="category-sort"
                                type="number"
                                min={0}
                                value={form.data.sort_order}
                                onChange={(e) => form.setData('sort_order', e.target.value)}
                            />
                            <p className="text-xs text-muted-foreground">Lower numbers come first in the menu.</p>
                            <InputError message={form.errors.sort_order} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="category-active">Visible on the storefront</Label>
                            <Switch id="category-active" checked={form.data.is_active} onCheckedChange={(checked) => form.setData('is_active', checked)} />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Saving…' : category ? 'Save category' : 'Create category'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
