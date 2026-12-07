<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMutation;
use App\Services\FileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Display a listing of products with filtering, searching, sorting, and metrics summary.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()->with(['category', 'categories', 'images', 'vendor', 'variants']);

        // Filter status aktif / inaktif
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        } elseif ($request->has('active') && $request->active !== 'all') {
            $query->where('active', filter_var($request->active, FILTER_VALIDATE_BOOLEAN));
        } elseif (!$request->has('status') && !$request->has('active') && !$request->boolean('include_inactive')) {
            $query->where('active', true)->where('status', 'active');
        }

        // Pencarian kata kunci pada nama, SKU, atau deskripsi
        $search = $request->input('search') ?? $request->input('q') ?? $request->input('searchName');
        if (!empty($search)) {
            $query->search($search);
        }

        // Pencarian spesifik SKU produk atau varian
        $skuSearch = $request->input('sku') ?? $request->input('searchSku');
        if (!empty($skuSearch)) {
            $query->where(function ($q) use ($skuSearch) {
                $q->where('sku', 'like', "%{$skuSearch}%")
                  ->orWhereHas('variants', function ($vq) use ($skuSearch) {
                      $vq->where('sku', 'like', "%{$skuSearch}%");
                  });
            });
        }

        // Filter berdasarkan kategori (mendukung single category_id dan multi-kategori)
        if ($request->filled('category_id') && $request->category_id !== 'all') {
            $query->where(function ($q) use ($request) {
                $q->where('category_id', $request->category_id)
                  ->orWhereHas('categories', function ($sub) use ($request) {
                      $sub->where('categories.id', $request->category_id);
                  });
            });
        } elseif ($request->filled('category') && $request->category !== 'all') {
            $query->byCategory($request->category);
        }

        // Filter status stok (low_stock, out_of_stock, safe)
        $stockCondition = $request->input('stock_status') ?? $request->input('stockCondition');
        if (!empty($stockCondition) && $stockCondition !== 'all') {
            match ($stockCondition) {
                'low', 'low_stock' => $query->lowStock(),
                'out_of_stock', 'empty' => $query->outOfStock(),
                'safe', 'in_stock' => $query->safeStock(),
                default => null,
            };
        }

        // Filter rentang harga
        $minPrice = $request->input('min_price') ?? $request->input('minPrice');
        if ($minPrice !== null && $minPrice !== '') {
            $query->where('price', '>=', (float) $minPrice);
        }
        $maxPrice = $request->input('max_price') ?? $request->input('maxPrice');
        if ($maxPrice !== null && $maxPrice !== '') {
            $query->where('price', '<=', (float) $maxPrice);
        }

        // Sorting urutan data
        $sortBy = $request->get('sort_by', $request->get('sortBy', 'latest'));
        $sortDir = strtolower($request->get('sort_direction', $request->get('sortDirection', $request->get('order', 'desc')))) === 'asc' ? 'asc' : 'desc';

        if (in_array($sortBy, ['price', 'name', 'stock', 'created_at', 'sold_count', 'rating', 'id'])) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            match ($sortBy) {
                'price_asc' => $query->orderBy('price', 'asc'),
                'price_desc' => $query->orderBy('price', 'desc'),
                'name_asc' => $query->orderBy('name', 'asc'),
                'name_desc' => $query->orderBy('name', 'desc'),
                'stock_asc' => $query->orderBy('stock', 'asc'),
                'stock_desc' => $query->orderBy('stock', 'desc'),
                'best_selling', 'popular' => $query->orderBy('sold_count', 'desc'),
                'rating' => $query->orderBy('rating', 'desc'),
                'oldest' => $query->orderBy('created_at', 'asc'),
                default => $query->orderBy('created_at', 'desc'),
            };
        }

        // Pagination
        $perPage = min(max((int) ($request->get('per_page') ?: $request->get('limit') ?: 10), 1), 100);
        $products = $query->paginate($perPage);

        // Ringkasan metrik inventaris produk
        $summary = [
            'total_sku' => Product::count(),
            'total_stock' => (int) Product::sum('stock'),
            'low_stock_count' => Product::lowStock()->count(),
            'active_count' => Product::where('active', true)->where('status', 'active')->count(),
            'total_asset_value' => (float) (Product::selectRaw('SUM(stock * cost_price) as val')->value('val') ?: 0),
        ];

        if (! ProductResource::viewerIsAdmin($request)) {
            unset($summary['total_asset_value']);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar produk berhasil dimuat',
            'data' => ProductResource::collection($products),
            'summary' => $summary,
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ]
        ]);
    }


    /**
     * Display the specified product by ID or slug.
     */
    public function show(string $idOrSlug): JsonResponse
    {
        $product = Product::with(['category.parent', 'categories', 'images', 'variants'])
            ->where(function ($q) use ($idOrSlug) {
                if (is_numeric($idOrSlug)) {
                    $q->where('id', (int) $idOrSlug)->orWhere('slug', $idOrSlug);
                } else {
                    $q->where('slug', $idOrSlug);
                }
            })
            ->first();

        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Produk tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail produk berhasil dimuat',
            'data' => new ProductDetailResource($product)
        ]);
    }

    /**
     * Store a newly created product in database.
     */
    public function store(Request $request): JsonResponse
    {
        // Normalisasi camelCase dari frontend React
        if ($request->has('categoryIds') && !$request->has('category_ids')) {
            $request->merge(['category_ids' => $request->input('categoryIds')]);
        }
        if ($request->has('categoryId') && !$request->has('category_id')) {
            $request->merge(['category_id' => $request->input('categoryId')]);
        }
        if ($request->has('category_ids') && is_array($request->input('category_ids')) && count($request->input('category_ids')) > 0) {
            if (!$request->has('category_id')) {
                $request->merge(['category_id' => $request->input('category_ids')[0]]);
            }
        }
        if ($request->has('originalPrice') && !$request->has('original_price')) {
            $request->merge(['original_price' => $request->input('originalPrice')]);
        }
        if ($request->has('costPrice') && !$request->has('cost_price')) {
            $request->merge(['cost_price' => $request->input('costPrice')]);
        }
        if ($request->has('stockMinimum') && !$request->has('stock_minimum')) {
            $request->merge(['stock_minimum' => $request->input('stockMinimum')]);
        }
        if ($request->has('vendorId') && !$request->has('vendor_id')) {
            $request->merge(['vendor_id' => $request->input('vendorId')]);
        }
        if ($request->has('imageUrl') && !$request->has('image_url')) {
            $request->merge(['image_url' => $request->input('imageUrl')]);
        }
        if ($request->has('gallery') && !$request->has('images')) {
            $request->merge(['images' => $request->input('gallery')]);
        }
        if ($request->has('galleryUrls') && !$request->has('images')) {
            $request->merge(['images' => $request->input('galleryUrls')]);
        }
        if ($request->has('pointType') && !$request->has('point_type')) {
            $request->merge(['point_type' => $request->input('pointType')]);
        }
        if ($request->has('pointValue') && !$request->has('point_value')) {
            $request->merge(['point_value' => $request->input('pointValue')]);
        }
        if ($request->has('specList') && !$request->has('specifications')) {
            $specArray = [];
            foreach ($request->input('specList') as $item) {
                if (is_array($item) && !empty($item['key'])) {
                    $specArray[$item['key']] = $item['value'] ?? '';
                }
            }
            $request->merge(['specifications' => $specArray]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
            'vendor_id' => 'nullable|exists:vendors,id',
            'sku' => 'nullable|string|max:100|unique:products,sku',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'point_type' => 'nullable|string|in:manual,percentage',
            'point_value' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'stock_minimum' => 'nullable|integer|min:0',
            'weight' => 'nullable|integer|min:1',
            'length_cm' => 'nullable|integer|min:1|max:1000',
            'width_cm' => 'nullable|integer|min:1|max:1000',
            'height_cm' => 'nullable|integer|min:1|max:1000',
            'warehouse_bin' => 'nullable|string|max:100',
            'image_url' => 'nullable|string',
            'status' => 'nullable|string|in:active,inactive,draft',
            'active' => 'nullable|boolean',
            'free_shipping' => 'nullable|boolean',
            'specifications' => 'nullable',
            'variants' => 'nullable',
            'images' => 'nullable|array',
            'images.*' => 'string',
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'category_id.required' => 'Kategori produk wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'price.required' => 'Harga produk wajib diisi.',
            'price.min' => 'Harga produk tidak boleh negatif.',
            'sku.unique' => 'SKU produk sudah digunakan.',
        ]);

        // Generate unique slug
        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug ?: 'produk';
        $counter = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-" . $counter++;
        }

        // Generate guaranteed unique SKU if empty
        if (!empty($validated['sku'])) {
            $sku = strtoupper(trim($validated['sku']));
        } else {
            $catPrefix = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $slug), 0, 4)) ?: 'PRD';
            $seq = 1;
            $sku = 'TSK-' . $catPrefix . '-' . str_pad($seq, 3, '0', STR_PAD_LEFT);
            while (Product::where('sku', $sku)->exists()) {
                $seq++;
                $sku = 'TSK-' . $catPrefix . '-' . str_pad($seq, 3, '0', STR_PAD_LEFT);
            }
        }

        $active = $validated['active'] ?? true;
        $status = $validated['status'] ?? ($active ? 'active' : 'inactive');

        // Proses penyimpanan gambar utama ke Storage
        $finalImageUrl = null;
        if ($request->hasFile('image')) {
            $stored = FileStorageService::storeUploadedFile($request->file('image'), 'products');
            $finalImageUrl = $stored['path'];
        } elseif ($request->hasFile('image_file')) {
            $stored = FileStorageService::storeUploadedFile($request->file('image_file'), 'products');
            $finalImageUrl = $stored['path'];
        } elseif ($request->hasFile('file')) {
            $stored = FileStorageService::storeUploadedFile($request->file('file'), 'products');
            $finalImageUrl = $stored['path'];
        } elseif (!empty($validated['image_url'])) {
            $stored = FileStorageService::storeBase64OrUrl($validated['image_url'], 'products');
            $finalImageUrl = $stored['path'] ?: $stored['url'];
        }

        // Kumpulkan galeri gambar produk dan simpan ke Storage
        $galleryImages = [];
        $rawGalleryFiles = $request->file('images') ?: $request->file('gallery_images') ?: [];
        if (is_array($rawGalleryFiles)) {
            foreach ($rawGalleryFiles as $gFile) {
                if ($gFile instanceof UploadedFile) {
                    $res = FileStorageService::storeUploadedFile($gFile, 'products/gallery');
                    $galleryImages[] = $res['path'];
                }
            }
        }
        if (!empty($validated['images']) && is_array($validated['images'])) {
            foreach ($validated['images'] as $imgItem) {
                if (is_string($imgItem) && !empty($imgItem)) {
                    $res = FileStorageService::storeBase64OrUrl($imgItem, 'products/gallery');
                    $galleryImages[] = $res['path'] ?: $res['url'];
                }
            }
        }

        $product = Product::create([
            'category_id' => $validated['category_id'],
            'vendor_id' => $validated['vendor_id'] ?? null,
            'name' => $validated['name'],
            'slug' => $slug,
            'sku' => $sku,
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'original_price' => $validated['original_price'] ?? null,
            'cost_price' => $validated['cost_price'] ?? round($validated['price'] * 0.65),
            'point_type' => $validated['point_type'] ?? 'manual',
            'point_value' => $validated['point_value'] ?? 0.00,
            'stock' => 0,
            'stock_minimum' => $validated['stock_minimum'] ?? 5,
            'min_stock' => $validated['stock_minimum'] ?? 5,
            'weight' => $validated['weight'] ?? 500,
            'length_cm' => $validated['length_cm'] ?? null,
            'width_cm' => $validated['width_cm'] ?? null,
            'height_cm' => $validated['height_cm'] ?? null,
            'warehouse_bin' => $validated['warehouse_bin'] ?? 'Gudang Utama',
            'image_url' => $finalImageUrl,
            'status' => $status,
            'active' => $active,
            'free_shipping' => (bool) ($validated['free_shipping'] ?? false),
            'specifications' => $validated['specifications'] ?? null,
            'variants' => $validated['variants'] ?? null,
            'rating' => 5.00,
            'sold_count' => 0,
            'last_restock_at' => null,
        ]);

        // Sinkronisasi record ProductVariant
        if (!empty($validated['variants']) && is_array($validated['variants'])) {
            foreach ($validated['variants'] as $varItem) {
                if (is_array($varItem)) {
                    $vSku = !empty($varItem['sku']) ? strtoupper(trim($varItem['sku'])) : null;
                    $vName = $varItem['name'] ?? ($varItem['variant_name'] ?? 'Varian');
                    $vPrice = $varItem['price'] ?? $product->price;
                    $vStock = 0; // stok varian hanya bertambah via PO/GRN
                    if ($vSku) {
                        $product->variants()->updateOrCreate(
                            ['sku' => $vSku],
                            [
                                'variant_name' => $vName,
                                'price' => $vPrice,
                                'original_price' => $varItem['original_price'] ?? null,
                                'current_cogs' => $varItem['cost_price'] ?? ($product->cost_price ?? 0),
                                'stock' => $vStock,
                                'is_active' => true,
                            ]
                        );
                    }
                }
            }
            $product->recalculateTotalStockFromVariants();
        }

        // Simpan galeri gambar produk
        if (!empty($galleryImages)) {
            foreach ($galleryImages as $idx => $imgVal) {
                if (!empty($imgVal)) {
                    $product->images()->create([
                        'image_url' => $imgVal,
                        'sort_order' => $idx,
                    ]);
                }
            }
        }

        // Catat mutasi stok masuk awal
        if ($product->stock > 0) {
            StockMutation::create([
                'product_id' => $product->id,
                'type' => 'in',
                'quantity' => $product->stock,
                'stock_before' => 0,
                'stock_after' => $product->stock,
                'reference_type' => 'initial_inventory',
                'reference_id' => $product->sku,
                'notes' => 'Stok awal saat penambahan produk baru',
                'created_by' => $request->user()?->name ?? 'Admin',
            ]);
        }

        // Sinkronisasi kategori multi-choice ke tabel pivot
        $syncCategoryIds = [];
        if (!empty($validated['category_ids']) && is_array($validated['category_ids'])) {
            $syncCategoryIds = $validated['category_ids'];
        } elseif (!empty($validated['category_id'])) {
            $syncCategoryIds = [$validated['category_id']];
        }
        if (!empty($syncCategoryIds)) {
            $product->categories()->sync($syncCategoryIds);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Produk baru berhasil ditambahkan.',
            'data' => new ProductResource($product->load(['category', 'categories', 'images'])),
        ], 201);
    }

    /**
     * Update the specified product in database.
     */
    public function update(Request $request, string $idOrSlug): JsonResponse
    {
        $product = Product::where(function ($q) use ($idOrSlug) {
            if (is_numeric($idOrSlug)) {
                $q->where('id', (int) $idOrSlug)->orWhere('slug', $idOrSlug);
            } else {
                $q->where('slug', $idOrSlug);
            }
        })->first();

        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Produk tidak ditemukan.',
            ], 404);
        }

        // Normalisasi camelCase dari frontend React
        if ($request->has('categoryId') && !$request->has('category_id')) {
            $request->merge(['category_id' => $request->input('categoryId')]);
        }
        if ($request->has('categoryIds') && !$request->has('category_ids')) {
            $request->merge(['category_ids' => $request->input('categoryIds')]);
        }
        if ($request->has('category_ids') && is_array($request->input('category_ids')) && !empty($request->input('category_ids')) && !$request->has('category_id')) {
            $request->merge(['category_id' => $request->input('category_ids')[0]]);
        }
        if ($request->has('originalPrice') && !$request->has('original_price')) {
            $request->merge(['original_price' => $request->input('originalPrice')]);
        }
        if ($request->has('costPrice') && !$request->has('cost_price')) {
            $request->merge(['cost_price' => $request->input('costPrice')]);
        }
        if ($request->has('stockMinimum') && !$request->has('stock_minimum')) {
            $request->merge(['stock_minimum' => $request->input('stockMinimum')]);
        }
        if ($request->has('vendorId') && !$request->has('vendor_id')) {
            $request->merge(['vendor_id' => $request->input('vendorId')]);
        }
        if ($request->has('imageUrl') && !$request->has('image_url')) {
            $request->merge(['image_url' => $request->input('imageUrl')]);
        }
        if ($request->has('gallery') && !$request->has('images')) {
            $request->merge(['images' => $request->input('gallery')]);
        }
        if ($request->has('galleryUrls') && !$request->has('images')) {
            $request->merge(['images' => $request->input('galleryUrls')]);
        }
        if ($request->has('pointType') && !$request->has('point_type')) {
            $request->merge(['point_type' => $request->input('pointType')]);
        }
        if ($request->has('pointValue') && !$request->has('point_value')) {
            $request->merge(['point_value' => $request->input('pointValue')]);
        }
        if ($request->has('specList') && !$request->has('specifications')) {
            $specArray = [];
            foreach ($request->input('specList') as $item) {
                if (is_array($item) && !empty($item['key'])) {
                    $specArray[$item['key']] = $item['value'] ?? '';
                }
            }
            $request->merge(['specifications' => $specArray]);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'category_id' => 'sometimes|required|exists:categories,id',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
            'vendor_id' => 'nullable|exists:vendors,id',
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product->id)],
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'point_type' => 'nullable|string|in:manual,percentage',
            'point_value' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'stock_minimum' => 'nullable|integer|min:0',
            'weight' => 'nullable|integer|min:1',
            'length_cm' => 'nullable|integer|min:1|max:1000',
            'width_cm' => 'nullable|integer|min:1|max:1000',
            'height_cm' => 'nullable|integer|min:1|max:1000',
            'warehouse_bin' => 'nullable|string|max:100',
            'image_url' => 'nullable|string',
            'status' => 'nullable|string|in:active,inactive,draft',
            'active' => 'nullable|boolean',
            'free_shipping' => 'nullable|boolean',
            'specifications' => 'nullable',
            'variants' => 'nullable',
            'images' => 'nullable|array',
            'images.*' => 'string',
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'price.required' => 'Harga produk wajib diisi.',
            'price.min' => 'Harga produk tidak boleh negatif.',
            'sku.unique' => 'SKU produk sudah digunakan oleh produk lain.',
        ]);

        // Perbarui slug jika nama berubah
        if (!empty($validated['name']) && $validated['name'] !== $product->name) {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug ?: 'produk';
            $counter = 1;
            while (Product::where('slug', $slug)->where('id', '!=', $product->id)->exists()) {
                $slug = "{$baseSlug}-" . $counter++;
            }
            $product->slug = $slug;
            $product->name = $validated['name'];
        }

        // Catatan: stok TIDAK diubah dari form produk. Stok hanya bertambah via
        // PO/GRN dan berpindah via transfer antar-gudang (InventoryService).

        if (array_key_exists('vendor_id', $validated)) {
            $product->vendor_id = $validated['vendor_id'];
        }
        if (array_key_exists('category_id', $validated)) {
            $product->category_id = $validated['category_id'];
        }
        if (array_key_exists('sku', $validated)) {
            $product->sku = strtoupper(trim($validated['sku']));
        }
        if (array_key_exists('description', $validated)) {
            $product->description = $validated['description'];
        }
        if (array_key_exists('price', $validated)) {
            $product->price = $validated['price'];
        }
        if (array_key_exists('original_price', $validated)) {
            $product->original_price = $validated['original_price'];
        }
        if (array_key_exists('cost_price', $validated)) {
            $product->cost_price = $validated['cost_price'];
        }
        if (array_key_exists('point_type', $validated)) {
            $product->point_type = $validated['point_type'] ?: 'manual';
        }
        if (array_key_exists('point_value', $validated)) {
            $product->point_value = $validated['point_value'] !== null ? (float) $validated['point_value'] : 0.00;
        }
        if (array_key_exists('stock_minimum', $validated)) {
            $product->stock_minimum = $validated['stock_minimum'];
            $product->min_stock = $validated['stock_minimum'];
        }
        if (array_key_exists('weight', $validated)) {
            $product->weight = $validated['weight'];
        }
        foreach (['length_cm', 'width_cm', 'height_cm'] as $dimension) {
            if (array_key_exists($dimension, $validated)) {
                $product->{$dimension} = $validated[$dimension];
            }
        }
        if (array_key_exists('warehouse_bin', $validated)) {
            $product->warehouse_bin = $validated['warehouse_bin'];
        }
        $oldRawImage = $product->getRawOriginal('image_url');
        $imageChanged = false;

        if ($request->hasFile('image')) {
            $stored = FileStorageService::storeUploadedFile($request->file('image'), 'products');
            $product->image_url = $stored['path'];
            $imageChanged = true;
        } elseif ($request->hasFile('image_file')) {
            $stored = FileStorageService::storeUploadedFile($request->file('image_file'), 'products');
            $product->image_url = $stored['path'];
            $imageChanged = true;
        } elseif ($request->hasFile('file')) {
            $stored = FileStorageService::storeUploadedFile($request->file('file'), 'products');
            $product->image_url = $stored['path'];
            $imageChanged = true;
        } elseif (array_key_exists('image_url', $validated)) {
            $stored = FileStorageService::storeBase64OrUrl($validated['image_url'], 'products');
            $newImageVal = $stored['path'] ?: $stored['url'];
            $imageChanged = ($oldRawImage !== $newImageVal);
            $product->image_url = $newImageVal;
        }

        if ($imageChanged && !empty($oldRawImage)) {
            FileStorageService::delete($oldRawImage);
        }

        if (array_key_exists('status', $validated)) {
            $product->status = $validated['status'];
            $product->active = ($validated['status'] === 'active');
        }
        if (array_key_exists('active', $validated)) {
            $product->active = (bool) $validated['active'];
            if (!$request->has('status')) {
                $product->status = $product->active ? 'active' : 'inactive';
            }
        }
        if (array_key_exists('free_shipping', $validated)) {
            $product->free_shipping = (bool) $validated['free_shipping'];
        }
        if (array_key_exists('specifications', $validated)) {
            $product->specifications = $validated['specifications'];
        }
        if (array_key_exists('variants', $validated)) {
            $product->variants = $validated['variants'];
            if (!empty($validated['variants']) && is_array($validated['variants'])) {
                foreach ($validated['variants'] as $varItem) {
                    if (is_array($varItem)) {
                        $vSku = !empty($varItem['sku']) ? strtoupper(trim($varItem['sku'])) : null;
                        $vName = $varItem['name'] ?? ($varItem['variant_name'] ?? 'Varian');
                        $vPrice = $varItem['price'] ?? $product->price;
                        if ($vSku) {
                            $existingVariant = $product->variants()->where('sku', $vSku)->first();
                            $product->variants()->updateOrCreate(
                                ['sku' => $vSku],
                                [
                                    'variant_name' => $vName,
                                    'price' => $vPrice,
                                    'original_price' => $varItem['original_price'] ?? null,
                                    'current_cogs' => $varItem['cost_price'] ?? ($product->cost_price ?? 0),
                                    'stock' => $existingVariant?->stock ?? 0,
                                    'is_active' => true,
                                ]
                            );
                        }
                    }
                }
                $product->recalculateTotalStockFromVariants();
            }
        }

        $product->save();

        // Sync kategori many-to-many jika dikirim
        if ($request->has('category_ids')) {
            $syncCategoryIds = $request->input('category_ids');
            if (is_array($syncCategoryIds)) {
                $product->categories()->sync($syncCategoryIds);
            }
        } elseif ($request->has('category_id') && !empty($validated['category_id'])) {
            $product->categories()->sync([$validated['category_id']]);
        }

        // Sync gambar galeri jika dikirim
        if ($request->has('images') || $request->has('galleryUrls') || $request->hasFile('images') || $request->hasFile('gallery_images')) {
            $existingGalleryImages = $product->images()->get();

            $galleryImages = [];
            $rawGalleryFiles = $request->file('images') ?: $request->file('gallery_images') ?: [];
            if (is_array($rawGalleryFiles)) {
                foreach ($rawGalleryFiles as $gFile) {
                    if ($gFile instanceof UploadedFile) {
                        $res = FileStorageService::storeUploadedFile($gFile, 'products/gallery');
                        $galleryImages[] = $res['path'];
                    }
                }
            }
            if (!empty($validated['images']) && is_array($validated['images'])) {
                foreach ($validated['images'] as $imgItem) {
                    if (is_string($imgItem) && !empty($imgItem)) {
                        $res = FileStorageService::storeBase64OrUrl($imgItem, 'products/gallery');
                        $galleryImages[] = $res['path'] ?: $res['url'];
                    }
                }
            }

            // Ekstrak path storage dari semua gambar galeri baru/tersisa
            $keptStoragePaths = array_values(array_filter(array_map(function ($val) {
                return FileStorageService::extractStoragePath($val);
            }, $galleryImages)));

            // Hapus berkas fisik foto galeri lama yang tidak lagi dipertahankan
            foreach ($existingGalleryImages as $oldGalleryItem) {
                $oldRaw = $oldGalleryItem->getRawOriginal('image_url');
                $oldPath = FileStorageService::extractStoragePath($oldRaw);
                if ($oldPath && !in_array($oldPath, $keptStoragePaths, true)) {
                    FileStorageService::delete($oldRaw);
                }
            }

            $product->images()->delete();
            foreach ($galleryImages as $idx => $imgVal) {
                if (!empty($imgVal)) {
                    $product->images()->create([
                        'image_url' => $imgVal,
                        'sort_order' => $idx,
                    ]);
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Produk berhasil diperbarui.',
            'data' => new ProductResource($product->fresh(['category', 'categories', 'images'])),
        ]);
    }

    /**
     * Remove the specified product from storage or deactivate it.
     */
    public function destroy(Request $request, string $idOrSlug): JsonResponse
    {
        $product = Product::where(function ($q) use ($idOrSlug) {
            if (is_numeric($idOrSlug)) {
                $q->where('id', (int) $idOrSlug)->orWhere('slug', $idOrSlug);
            } else {
                $q->where('slug', $idOrSlug);
            }
        })->first();

        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Produk tidak ditemukan.',
            ], 404);
        }

        // Jika request meminta nonaktifkan saja tanpa hapus permanen
        if ($request->boolean('deactivate_only') || $request->input('action') === 'deactivate') {
            $product->update([
                'status' => 'inactive',
                'active' => false,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => "Produk '{$product->name}' berhasil dinonaktifkan dari katalog toko.",
                'data' => new ProductResource($product->fresh(['category', 'images'])),
            ]);
        }

        $deletedId = $product->id;
        $deletedName = $product->name;
        $deletedSku = $product->sku;

        // Bersihkan file fisik foto utama dan galeri dari storage
        $rawMainImage = $product->getRawOriginal('image_url');
        if (!empty($rawMainImage)) {
            FileStorageService::delete($rawMainImage);
        }
        foreach ($product->images as $galleryImg) {
            $rawGal = $galleryImg->getRawOriginal('image_url');
            if (!empty($rawGal)) {
                FileStorageService::delete($rawGal);
            }
        }

        $product->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Produk '{$deletedName}' ({$deletedSku}) berhasil dihapus permanen.",
            'deleted_id' => $deletedId,
        ]);
    }

    /**
     * Toggle product active/inactive status quickly.
     */
    public function toggleStatus(Request $request, string $idOrSlug): JsonResponse
    {
        $product = Product::where(function ($q) use ($idOrSlug) {
            if (is_numeric($idOrSlug)) {
                $q->where('id', (int) $idOrSlug)->orWhere('slug', $idOrSlug);
            } else {
                $q->where('slug', $idOrSlug);
            }
        })->first();

        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Produk tidak ditemukan.',
            ], 404);
        }

        $newActive = !$product->active;
        $product->update([
            'active' => $newActive,
            'status' => $newActive ? 'active' : 'inactive',
        ]);

        $statusText = $newActive ? 'diaktifkan' : 'dinonaktifkan';

        return response()->json([
            'status' => 'success',
            'message' => "Status produk '{$product->name}' berhasil {$statusText}.",
            'data' => new ProductResource($product->fresh(['category', 'images'])),
        ]);
    }

    /**
     * Upload an image to storage and return its public storage URL and path.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'nullable|file|image|max:10240',
            'file' => 'nullable|file|image|max:10240',
            'image_base64' => 'nullable|string',
        ]);

        if ($request->filled('image_base64')) {
            $raw = (string) $request->input('image_base64');
            $isHttpUrl = str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://');

            if (!$isHttpUrl) {
                if (!preg_match('/^data:image\/(png|jpe?g|webp|gif|svg\+xml);base64,/i', $raw)) {
                    return response()->json([
                        'message' => 'Format gambar base64 tidak valid.',
                        'errors' => ['image_base64' => ['Gambar harus berupa data image (PNG, JPG, WEBP, GIF, SVG) dalam bentuk base64.']],
                    ], 422);
                }

                if (strlen($raw) > 14000000) {
                    return response()->json([
                        'message' => 'Ukuran gambar base64 terlalu besar.',
                        'errors' => ['image_base64' => ['Ukuran gambar base64 maksimal 10 MB.']],
                    ], 422);
                }
            }
        }

        if ($request->hasFile('image')) {
            $stored = FileStorageService::storeUploadedFile($request->file('image'), 'products');
        } elseif ($request->hasFile('file')) {
            $stored = FileStorageService::storeUploadedFile($request->file('file'), 'products');
        } elseif ($request->filled('image_base64')) {
            $stored = FileStorageService::storeBase64OrUrl($request->input('image_base64'), 'products');
        } else {
            return response()->json([
                'message' => 'Berkas gambar atau data base64 wajib disertakan.',
                'errors' => ['image' => ['Berkas gambar wajib diunggah.']],
            ], 422);
        }

        return response()->json([
            'message' => 'Gambar berhasil diunggah ke storage.',
            'data' => [
                'path' => $stored['path'],
                'url' => $stored['url'],
            ],
        ], 201);
    }

    /**
     * Memperbarui kuota stok yang tersedia untuk dijual (Available Stock for Sale)
     * pada produk atau masing-masing variannya.
     */
    public function updateAvailableStock(Request $request, string $idOrSlug): JsonResponse
    {
        $product = Product::where('id', $idOrSlug)
            ->orWhere('slug', $idOrSlug)
            ->first();

        if (!$product) {
            return response()->json([
                'message' => 'Produk tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'available_for_sale_stock' => 'nullable|integer|min:0',
            'variants' => 'nullable|array',
            'variants.*.id' => 'required_with:variants|integer',
            'variants.*.available_for_sale_stock' => 'required_with:variants|integer|min:0',
        ], [
            'available_for_sale_stock.min' => 'Stok yang dapat dijual tidak boleh negatif.',
            'variants.*.available_for_sale_stock.min' => 'Stok varian yang dapat dijual tidak boleh negatif.',
        ]);

        $hasVariants = $product->variants()->exists();

        if ($hasVariants && !empty($validated['variants'])) {
            $totalAllocated = 0;
            $errors = [];

            foreach ($validated['variants'] as $varInput) {
                /** @var \App\Models\ProductVariant|null $variant */
                $variant = ProductVariant::where('product_id', $product->id)
                    ->where('id', $varInput['id'])
                    ->first();

                if (!$variant) {
                    $errors["variant_{$varInput['id']}"] = ["Varian ID {$varInput['id']} tidak ditemukan pada produk ini."];
                    continue;
                }

                $newAvailable = (int) $varInput['available_for_sale_stock'];
                $physicalStock = (int) $variant->stock;

                // Syarat: suatu product/variant harus memiliki stock terlebih dahulu
                if ($physicalStock <= 0 && $newAvailable > 0) {
                    $errors["variant_{$variant->id}"] = ["Varian {$variant->variant_name} belum memiliki stok fisik. Alokasi stok hanya dapat dilakukan jika stok fisik > 0."];
                    continue;
                }

                if ($newAvailable > $physicalStock) {
                    $errors["variant_{$variant->id}"] = ["Alokasi stok varian {$variant->variant_name} ({$newAvailable}) tidak boleh melebihi stok fisik ({$physicalStock})."];
                    continue;
                }

                $variant->available_for_sale_stock = $newAvailable;
                $variant->save();
                $totalAllocated += $newAvailable;
            }

            if (!empty($errors)) {
                return response()->json([
                    'message' => 'Terdapat kesalahan alokasi stok varian.',
                    'errors' => $errors,
                ], 422);
            }

            $product->available_for_sale_stock = $totalAllocated;
            $product->save();
        } else {
            // Produk tunggal tanpa varian
            $newAvailable = (int) ($validated['available_for_sale_stock'] ?? 0);
            $physicalStock = (int) $product->stock;

            if ($physicalStock <= 0 && $newAvailable > 0) {
                return response()->json([
                    'message' => 'Produk belum memiliki stok fisik. Alokasi stok hanya dapat dilakukan jika stok fisik > 0.',
                    'errors' => ['available_for_sale_stock' => ['Produk belum memiliki stok fisik.']],
                ], 422);
            }

            if ($newAvailable > $physicalStock) {
                return response()->json([
                    'message' => "Alokasi stok ({$newAvailable}) tidak boleh melebihi stok fisik ({$physicalStock}).",
                    'errors' => ['available_for_sale_stock' => ["Alokasi stok tidak boleh melebihi {$physicalStock} unit."]],
                ], 422);
            }

            $product->available_for_sale_stock = $newAvailable;
            $product->save();
        }

        $product->load(['variants', 'categories', 'images']);

        return response()->json([
            'message' => 'Alokasi stok etalase produk berhasil diperbarui.',
            'data' => new ProductResource($product),
        ]);
    }
}




