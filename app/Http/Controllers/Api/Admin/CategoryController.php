<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\Slug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * REST API for categories:
 *   GET    /api/admin/categories          index   (list + search + filter + pagination)
 *   POST   /api/admin/categories          store   (create)
 *   GET    /api/admin/categories/{id}     show    (one)
 *   PUT    /api/admin/categories/{id}     update
 *   DELETE /api/admin/categories/{id}     destroy
 */
class CategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->withCount('products')
            // ?search=fash  -> matches the English or the Arabic name
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q->where('name_en', 'like', $term)->orWhere('name_ar', 'like', $term));
            })
            // ?is_active=1 or ?is_active=0
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->orderBy('sort_order')
            ->orderBy('name_en')
            // ?per_page=20 (max 50, default 10)
            ->paginate(max(1, min($request->integer('per_page', 10), 50)))
            ->withQueryString();

        return CategoryResource::collection($categories);
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['slug'] = Slug::unique($data['name_en'], Category::class);

        $category = Category::create($data);

        // 201 Created
        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category->loadCount('products'));
    }

    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $data = $request->validated();

        if ($data['name_en'] !== $category->name_en) {
            $data['slug'] = Slug::unique($data['name_en'], Category::class, $category->id);
        }

        $category->update($data);

        return new CategoryResource($category->loadCount('products'));
    }

    public function destroy(Category $category): JsonResponse
    {
        // Protect the data: products point to this category (restrictOnDelete in the migration)
        if ($category->products()->exists()) {
            return response()->json([
                'message' => 'This category has products. Deactivate it instead of deleting it.',
            ], 409); // 409 Conflict
        }

        $category->delete();

        return response()->json(['message' => 'Category deleted.']);
    }
}
