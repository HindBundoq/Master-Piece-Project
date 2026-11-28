<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OccasionRequest;
use App\Http\Resources\OccasionResource;
use App\Models\Occasion;
use App\Support\Slug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * REST API for occasions (same structure as CategoryController).
 */
class OccasionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $occasions = Occasion::query()
            ->withCount('products')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q->where('name_en', 'like', $term)->orWhere('name_ar', 'like', $term));
            })
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->paginate(max(1, min($request->integer('per_page', 10), 50)))
            ->withQueryString();

        return OccasionResource::collection($occasions);
    }

    public function store(OccasionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['slug'] = Slug::unique($data['name_en'], Occasion::class);

        $occasion = Occasion::create($data);

        return (new OccasionResource($occasion))->response()->setStatusCode(201);
    }

    public function show(Occasion $occasion): OccasionResource
    {
        return new OccasionResource($occasion->loadCount('products'));
    }

    public function update(OccasionRequest $request, Occasion $occasion): OccasionResource
    {
        $data = $request->validated();

        if ($data['name_en'] !== $occasion->name_en) {
            $data['slug'] = Slug::unique($data['name_en'], Occasion::class, $occasion->id);
        }

        $occasion->update($data);

        return new OccasionResource($occasion->loadCount('products'));
    }

    public function destroy(Occasion $occasion): JsonResponse
    {
        // user_occasions point to this occasion (restrictOnDelete)
        if ($occasion->userOccasions()->exists()) {
            return response()->json([
                'message' => 'Users have events with this occasion. Deactivate it instead of deleting it.',
            ], 409);
        }

        // Links in occasion_product are removed automatically (cascadeOnDelete)
        $occasion->delete();

        return response()->json(['message' => 'Occasion deleted.']);
    }
}
