<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\CacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CategoryController extends Controller
{
    public function __construct(protected CacheService $cache) {}

    public function index(Request $request)
    {
        $perPage = min((int) $request->input('per_page', 15), 100);

        $query = Category::withCount(['products', 'children'])->with('parent');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($parentId = $request->input('parent_id')) {
            if ($parentId === 'root') {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $parentId);
            }
        }

        if ($request->input('is_active') !== null && $request->input('is_active') !== '') {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $categories = $query->orderBy('sort_order')->orderBy('name')->paginate($perPage)->withQueryString();

        $parentCategories = Category::whereNull('parent_id')->orderBy('name')->get(['id', 'name']);

        return Inertia::render('admin/categories/index', [
            'categories'       => $this->paginatedData($categories),
            'parentCategories' => $parentCategories,
            'filters'          => $request->only(['search', 'parent_id', 'is_active', 'per_page']),
        ]);
    }

    /** New category. A parent makes it a sub-category (the storefront menu is two levels deep). */
    public function store(Request $request): RedirectResponse
    {
        $category = Category::create($this->validated($request));
        $this->forgetCaches($category);

        return back()->with('success', "Category \"{$category->name}\" created.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validated($request, $category);
        if (!empty($data['parent_id']) && $category->children()->exists()) {
            throw ValidationException::withMessages(['parent_id' => 'This category has sub-categories, so it must stay top-level.']);
        }
        $oldParent = $category->parent_id;
        $category->update($data);
        $this->forgetCaches($category, $oldParent);

        return back()->with('success', "Category \"{$category->name}\" saved.");
    }

    /** Only an empty category can be deleted: no sub-categories and no products (deactivate it otherwise). */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->children()->exists()) {
            return back()->with('error', 'Delete or move its sub-categories first, or deactivate the category instead.');
        }
        $inUse = Product::where('category_id', $category->id)->orWhere('sub_category_id', $category->id)->count();
        if ($inUse > 0) {
            return back()->with('error', "{$inUse} products are in this category. Deactivate it instead, or move the products first.");
        }
        $name = $category->name;
        $parent = $category->parent_id;
        $category->delete();
        $this->cache->invalidateCategory($category->id);
        if ($parent) {
            $this->cache->invalidateCategory($parent);
        }
        $this->cache->invalidateProductLists();

        return back()->with('success', "Category \"{$name}\" deleted.");
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'parent_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                Rule::notIn(array_filter([$category?->id])),
            ],
            'description' => 'nullable|string|max:2000',
            'icon' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9 -]+$/'],
            'sort_order' => 'nullable|integer|min:0|max:65535',
            'is_active' => 'boolean',
        ], [
            'parent_id.exists' => 'The parent must be a top-level category.',
            'parent_id.not_in' => 'A category cannot be its own parent.',
            'icon.regex' => 'Use a Font Awesome class such as "fa-solid fa-bolt".',
        ]);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    private function forgetCaches(Category $category, ?int $oldParent = null): void
    {
        foreach (array_filter([$category->id, $category->parent_id, $oldParent]) as $id) {
            $this->cache->invalidateCategory($id);
        }
        $this->cache->invalidateProductLists();
    }

    public function show(Category $category)
    {
        $category->loadCount('products');
        $category->load(['parent', 'children', 'primaryImage']);

        return Inertia::render('admin/categories/show', [
            'category' => $category,
        ]);
    }
}
