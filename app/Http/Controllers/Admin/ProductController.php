<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\WishlistItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $this->perPage($request);

        $query = Product::with(['category', 'brand', 'primaryImage']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where(function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId)
                  ->orWhere('sub_category_id', $categoryId);
            });
        }

        if ($brandId = $request->input('brand_id')) {
            $query->where('brand_id', $brandId);
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($request->input('in_stock') !== null && $request->input('in_stock') !== '') {
            $query->where('in_stock', filter_var($request->input('in_stock'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->input('is_active') !== null && $request->input('is_active') !== '') {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        // Stock level, as the storefront labels it: low (under catalog.low_stock_threshold) or out of stock.
        match ($request->input('stock')) {
            'low'   => $query->lowStock(),
            'in'    => $query->where('in_stock', true),
            'out'   => $query->where('in_stock', false),
            default => null,
        };

        $products = $query->latest()->paginate($perPage)->withQueryString();

        $categories = Category::orderBy('name')->get(['id', 'name']);
        $brands = Brand::orderBy('name')->get(['id', 'name']);

        return Inertia::render('admin/products/index', [
            'products'   => $this->paginatedData($products),
            'categories' => $categories,
            'brands'     => $brands,
            'filters'    => $request->only(['search', 'category_id', 'brand_id', 'type', 'in_stock', 'stock', 'is_active', 'per_page']),
            'lowStockThreshold' => (int) config('catalog.low_stock_threshold', 100),
        ]);
    }

    public function show(Product $product)
    {
        $product->load([
            'category',
            'subCategory',
            'brand',
            'parent',
            'children' => fn ($q) => $q->with('primaryImage'),
            'media',
        ]);

        $wishlistCount = WishlistItem::where('product_id', $product->id)->count();

        return Inertia::render('admin/products/show', [
            'product'       => $product,
            'wishlistCount' => $wishlistCount,
        ]);
    }

    /** Card label shown on the storefront ("Best Seller", "New", "-15% OFF"); empty removes it. */
    public function updateBadge(Request $request, Product $product, \App\Services\CacheService $cache)
    {
        $data = $request->validate(['badge' => ['nullable', 'string', 'max:40']]);

        $product->update(['badge' => filled($data['badge'] ?? null) ? trim($data['badge']) : null]);
        $cache->invalidateProduct($product->id);
        $cache->invalidateProductLists();

        return back()->with('success', 'Badge saved.');
    }
}
