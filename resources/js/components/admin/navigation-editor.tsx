import { ChevronDown, ChevronUp, Plus, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

export interface NavLink {
    label: string;
    url: string;
}

export interface MenuLink extends NavLink {
    icon?: string;
    category_id?: number | null;
}

export interface NavPromo {
    icon?: string;
    label?: string;
    highlight?: string;
}

export interface NavigationValue {
    all_categories_label?: string;
    all_categories?: MenuLink[];
    nav_links?: NavLink[];
    nav_promo?: NavPromo | null;
}

/** Storefront pages a menu link can open, besides category pages and custom URLs. */
const PAGES: { url: string; label: string }[] = [
    { url: '/', label: 'Home' },
    { url: '/shop', label: 'Shop (all products)' },
    { url: '/sale', label: 'Sale / Deals' },
    { url: '/new', label: 'New arrivals' },
    { url: '/featured', label: 'Featured' },
    { url: '/best-sellers', label: 'Best sellers' },
    { url: '/brands', label: 'Brands' },
    { url: '/about', label: 'About' },
    { url: '/contact', label: 'Contact' },
];

type LinkKind = 'category' | 'page' | 'custom';

function kindOf(url: string): LinkKind {
    if (/^\/category\/\d+$/.test(url)) {
        return 'category';
    }

    return PAGES.some((page) => page.url === url) ? 'page' : 'custom';
}

/** One menu link: a label and where it goes — a category page, a storefront page or any URL. */
function LinkRow({
    link,
    categories,
    onChange,
    onMove,
    onRemove,
    first,
    last,
    withIcon = false,
}: {
    link: MenuLink;
    categories: { id: number; name: string }[];
    onChange: (link: MenuLink) => void;
    onMove: (offset: -1 | 1) => void;
    onRemove: () => void;
    first: boolean;
    last: boolean;
    withIcon?: boolean;
}) {
    const kind = kindOf(link.url);
    const categoryId = kind === 'category' ? link.url.split('/').pop() : '';

    function setKind(next: LinkKind) {
        if (next === 'category') {
            const firstCategory = categories[0];
            onChange({ ...link, url: firstCategory ? `/category/${firstCategory.id}` : '' , label: link.label || firstCategory?.name || '' });
        } else if (next === 'page') {
            onChange({ ...link, url: '/' });
        } else {
            onChange({ ...link, url: link.url && kind === 'custom' ? link.url : 'https://' });
        }
    }

    return (
        <div className="grid gap-2 rounded-lg border bg-muted/30 p-3 md:grid-cols-[1fr_9rem_1.4fr_auto] md:items-center">
            <Input aria-label="Link text" placeholder="Link text" value={link.label} onChange={(e) => onChange({ ...link, label: e.target.value })} />
            <Select value={kind} onValueChange={(value) => setKind(value as LinkKind)}>
                <SelectTrigger aria-label="Link type">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="category">Category</SelectItem>
                    <SelectItem value="page">Page</SelectItem>
                    <SelectItem value="custom">Custom URL</SelectItem>
                </SelectContent>
            </Select>
            {kind === 'category' && (
                <Select
                    value={categoryId || undefined}
                    onValueChange={(id) => {
                        const previous = categories.find((c) => String(c.id) === categoryId)?.name;
                        const name = categories.find((c) => String(c.id) === id)?.name ?? '';
                        // Follow the category's name unless the link text was customised.
                        onChange({ ...link, url: `/category/${id}`, label: !link.label || link.label === previous ? name : link.label });
                    }}
                >
                    <SelectTrigger aria-label="Category">
                        <SelectValue placeholder="Choose a category" />
                    </SelectTrigger>
                    <SelectContent>
                        {categories.map((category) => (
                            <SelectItem key={category.id} value={String(category.id)}>
                                {category.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}
            {kind === 'page' && (
                <Select value={link.url} onValueChange={(url) => onChange({ ...link, url })}>
                    <SelectTrigger aria-label="Page">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {PAGES.map((page) => (
                            <SelectItem key={page.url} value={page.url}>
                                {page.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}
            {kind === 'custom' && (
                <Input aria-label="URL" placeholder="https://… or /path or #section" value={link.url} onChange={(e) => onChange({ ...link, url: e.target.value })} />
            )}
            <div className="flex items-center justify-end gap-1">
                {withIcon && (
                    <div className="flex items-center gap-1">
                        <span className="flex h-9 w-9 items-center justify-center rounded-md border bg-background">
                            <i className={link.icon || 'fa-solid fa-link'} />
                        </span>
                        <Input
                            aria-label="Icon"
                            className="w-40"
                            placeholder="fa-solid fa-star"
                            value={link.icon ?? ''}
                            onChange={(e) => onChange({ ...link, icon: e.target.value })}
                        />
                    </div>
                )}
                <Button type="button" variant="ghost" size="icon" disabled={first} onClick={() => onMove(-1)} aria-label="Move up">
                    <ChevronUp className="h-4 w-4" />
                </Button>
                <Button type="button" variant="ghost" size="icon" disabled={last} onClick={() => onMove(1)} aria-label="Move down">
                    <ChevronDown className="h-4 w-4" />
                </Button>
                <Button type="button" variant="ghost" size="icon" onClick={onRemove} aria-label="Remove link" className="text-destructive hover:text-destructive">
                    <Trash2 className="h-4 w-4" />
                </Button>
            </div>
        </div>
    );
}

function LinkList<T extends MenuLink>({
    links,
    categories,
    onChange,
    withIcon,
    addLabel,
    empty,
}: {
    links: T[];
    categories: { id: number; name: string }[];
    onChange: (links: T[]) => void;
    withIcon?: boolean;
    addLabel: string;
    empty: string;
}) {
    function move(index: number, offset: -1 | 1) {
        const next = [...links];
        [next[index], next[index + offset]] = [next[index + offset], next[index]];
        onChange(next);
    }

    return (
        <div className="grid gap-2">
            {links.length === 0 && <p className="rounded-lg border border-dashed p-3 text-sm text-muted-foreground">{empty}</p>}
            {links.map((link, index) => (
                <LinkRow
                    key={index}
                    link={link}
                    categories={categories}
                    withIcon={withIcon}
                    first={index === 0}
                    last={index === links.length - 1}
                    onChange={(updated) => onChange(links.map((item, i) => (i === index ? (updated as T) : item)))}
                    onMove={(offset) => move(index, offset)}
                    onRemove={() => onChange(links.filter((_, i) => i !== index))}
                />
            ))}
            <div>
                <Button type="button" variant="outline" size="sm" onClick={() => onChange([...links, { label: '', url: '/' } as T])}>
                    <Plus className="mr-2 h-4 w-4" /> {addLabel}
                </Button>
            </div>
        </div>
    );
}

/**
 * The storefront navigation bar: the main menu links, the All Categories button (its menu lists the live category
 * tree — categories are managed under Admin → Categories, with their icons) plus optional extra links, and the promo.
 */
export function NavigationEditor({
    value,
    categories,
    onChange,
}: {
    value: NavigationValue;
    categories: { id: number; name: string }[];
    onChange: (value: Partial<NavigationValue>) => void;
}) {
    const promo = value.nav_promo ?? {};
    // Per-category icon overrides (entries with a category_id) are kept as they are and not listed here.
    const overrides = (value.all_categories ?? []).filter((link) => link.category_id);
    const extras = (value.all_categories ?? []).filter((link) => !link.category_id);

    return (
        <div className="space-y-6">
            <div className="grid gap-2">
                <Label>Main menu links</Label>
                <p className="text-xs text-muted-foreground">
                    Shown in the bar next to the All Categories button, in this order. A category link opens that category’s product listing with its filters.
                </p>
                <LinkList
                    links={value.nav_links ?? []}
                    categories={categories}
                    onChange={(links) => onChange({ nav_links: links.map(({ label, url }) => ({ label, url })) })}
                    addLabel="Add menu link"
                    empty="No menu links yet."
                />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="nav-all-categories-label">All Categories button text</Label>
                <Input
                    id="nav-all-categories-label"
                    value={value.all_categories_label ?? ''}
                    onChange={(e) => onChange({ all_categories_label: e.target.value })}
                />
                <p className="text-xs text-muted-foreground">
                    The menu under this button lists every active category with its sub-categories. Add, rename, reorder, hide or change the icon of a category under
                    <a href="/admin/categories" className="ml-1 font-medium underline">
                        Admin → Categories
                    </a>
                    .
                </p>
            </div>

            <div className="grid gap-2">
                <Label>Extra links in the All Categories menu</Label>
                <p className="text-xs text-muted-foreground">Optional links shown under the category list (for example a clearance page).</p>
                <LinkList
                    links={extras}
                    categories={categories}
                    withIcon
                    onChange={(links) => onChange({ all_categories: [...overrides, ...links.map(({ label, url, icon }) => ({ label, url, icon }))] })}
                    addLabel="Add extra link"
                    empty="No extra links."
                />
            </div>

            <div className="grid gap-2">
                <Label>Promo text (right side of the bar)</Label>
                <div className="grid gap-2 md:grid-cols-[12rem_1fr_1fr]">
                    <div className="flex items-center gap-2">
                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border">
                            <i className={promo.icon || 'fa-solid fa-tag'} />
                        </span>
                        <Input aria-label="Promo icon" placeholder="fa-solid fa-tag" value={promo.icon ?? ''} onChange={(e) => onChange({ nav_promo: { ...promo, icon: e.target.value } })} />
                    </div>
                    <Input aria-label="Promo text" placeholder="Weekly Wholesale Special:" value={promo.label ?? ''} onChange={(e) => onChange({ nav_promo: { ...promo, label: e.target.value } })} />
                    <Input
                        aria-label="Promo highlight"
                        placeholder="Free Delivery on Orders $500+"
                        value={promo.highlight ?? ''}
                        onChange={(e) => onChange({ nav_promo: { ...promo, highlight: e.target.value } })}
                    />
                </div>
                <p className="text-xs text-muted-foreground">The highlight is shown in red. Leave both texts empty to hide the promo.</p>
            </div>
        </div>
    );
}
