<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\Slug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * REST API for products.
 * Note: HTML forms with files can only be sent with POST, so the update is
 * POST /products/{id} with a field _method=PUT (Laravel "method spoofing").
 */
class ProductController extends Controller
{
    /**
     * GET /products?search=&store_id=&category_id=&occasion_id=&is_active=&featured=1&min_price=&max_price=&sort=price_asc
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $sorts = [
            'newest' => ['created_at', 'desc'],
            'oldest' => ['created_at', 'asc'],
            'price_asc' => ['price', 'asc'],
            'price_desc' => ['price', 'desc'],
            'name' => ['name', 'asc'],
        ];
        [$sortColumn, $sortDirection] = $sorts[$request->input('sort')] ?? $sorts['newest'];

        $products = Product::query()
            ->with(['store', 'category', 'occasions'])
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search')->trim().'%'))
            ->when($request->filled('store_id'), fn ($q) => $q->where('store_id', $request->integer('store_id')))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            // Filter through the pivot table: products that have this occasion
            ->when($request->filled('occasion_id'), fn ($q) => $q->whereHas('occasions', fn ($o) => $o->where('occasions.id', $request->integer('occasion_id'))))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->boolean('featured'), fn ($q) => $q->featured())
            ->when($request->filled('min_price'), fn ($q) => $q->where('price', '>=', $request->input('min_price')))
            ->when($request->filled('max_price'), fn ($q) => $q->where('price', '<=', $request->input('max_price')))
            ->orderBy($sortColumn, $sortDirection)
            ->paginate(max(1, min($request->integer('per_page', 10), 50)))
            ->withQueryString();

        return ProductResource::collection($products);
    }

    /**
     * POST /products  (multipart/form-data with "image")
     */
    public function store(ProductRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Saves the file in storage/app/public/products with a unique random name
        $data['image'] = $request->file('image')->store('products', 'public');
        $data['slug'] = Slug::unique($data['name'], Product::class);

        $product = DB::transaction(function () use ($data) {
            $product = Product::create(collect($data)->except(['occasion_ids', 'featured_until'])->all());

            if (array_key_exists('featured_until', $data)) {
                $product->forceFill(['featured_until' => $data['featured_until']])->save();
            }

            // Fill the pivot table occasion_product
            $product->occasions()->sync($data['occasion_ids'] ?? []);

            return $product;
        });

        return (new ProductResource($product->load(['store', 'category', 'occasions'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /products/{product}
     */
    public function show(Product $product): ProductResource
    {
        return new ProductResource(
            $product->load(['store', 'category', 'occasions'])->loadCount(['wishlistItems', 'orders'])
        );
    }

    /**
     * PUT /products/{product}  (or POST + _method=PUT when sending a new image)
     */
    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $data = $request->validated();
        $oldImage = null;

        if ($request->hasFile('image')) {
            $oldImage = $product->image;
            $data['image'] = $request->file('image')->store('products', 'public');
        } else {
            unset($data['image']); // keep the current image
        }

        if ($data['name'] !== $product->name) {
            $data['slug'] = Slug::unique($data['name'], Product::class, $product->id);
        }

        DB::transaction(function () use ($product, $data) {
            $product->update(collect($data)->except(['occasion_ids', 'featured_until'])->all());

            if (array_key_exists('featured_until', $data)) {
                $product->forceFill(['featured_until' => $data['featured_until']])->save();
            }

            // sync() = make the pivot match exactly this list (adds new, removes missing)
            if (array_key_exists('occasion_ids', $data)) {
                $product->occasions()->sync($data['occasion_ids']);
            }
        });

        // Delete the old file only after the database was updated successfully
        if ($oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return new ProductResource(
            $product->load(['store', 'category', 'occasions'])->loadCount(['wishlistItems', 'orders'])
        );
    }

    /**
     * DELETE /products/{product}
     */
    public function destroy(Product $product): JsonResponse
    {
        if ($product->orders()->exists() || $product->wishlistItems()->exists()) {
            return response()->json([
                'message' => 'This product is in orders or wishlists. Deactivate it instead of deleting it.',
            ], 409);
        }

        $image = $product->image;
        $product->delete(); // rows in occasion_product are removed too (cascadeOnDelete)
        Storage::disk('public')->delete($image);

        return response()->json(['message' => 'Product deleted.']);
    }
}
