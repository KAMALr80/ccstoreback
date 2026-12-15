<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function __construct(protected CacheService $cache) {}

    /**
     * Active brands. With category_id (a category or sub-category), sub_category_id or on_sale, only the brands that
     * have an active product there, for a listing's brand filter; the full list (cached) otherwise.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'category_id' => 'nullable|integer',
            'sub_category_id' => 'nullable|integer',
        ]);

        if ($request->filled('category_id') || $request->filled('sub_category_id') || $request->boolean('on_sale')) {
            return response()->json(['data' => $this->filteredBrands($request)]);
        }

        $cached = $this->cache->getBrands();

        if ($cached) {
            return response()->json($cached);
        }

        $brands = Brand::with('primaryImage')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn($b) => [
                'id'    => $b->id,
                'name'  => $b->name,
                'slug'  => $b->slug,
                'image' => $b->primaryImage?->public_url,
            ])->values()->all();

        $data = ['data' => $brands];

        $this->cache->putBrands($data);

        return response()->json($data);
    }

    public function show(int $id): JsonResponse
    {
        $cached = $this->cache->getBrand($id);

        if ($cached) {
            return response()->json($cached);
        }

        $brand = Brand::with(['primaryImage', 'media'])
            ->where('is_active', true)
            ->findOrFail($id);

        $data = [
            'id'          => $brand->id,
            'name'        => $brand->name,
            'slug'        => $brand->slug,
            'description' => $brand->description,
            'image'       => $brand->primaryImage?->public_url,
        ];

        $this->cache->putBrand($id, $data);

        return response()->json($data);
    }

    /** Brands with at least one active product in the requested category / sub-category / sale listing. */
    private function filteredBrands(Request $request): array
    {
        return Brand::with('primaryImage')
            ->where('is_active', true)
            ->whereHas('products', function ($q) use ($request) {
                $q->where('is_active', true);
                if ($request->filled('category_id')) {
                    $id = (int) $request->category_id;
                    $q->where(fn ($w) => $w->where('category_id', $id)->orWhere('sub_category_id', $id));
                }
                if ($request->filled('sub_category_id')) {
                    $q->where('sub_category_id', (int) $request->sub_category_id);
                }
                if ($request->boolean('on_sale')) {
                    $q->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'regular_price');
                }
            })
            ->orderBy('name')
            ->get()
            ->map(fn ($b) => [
                'id'    => $b->id,
                'name'  => $b->name,
                'slug'  => $b->slug,
                'image' => $b->primaryImage?->public_url,
            ])->values()->all();
    }
}
