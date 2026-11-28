<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRequest;
use App\Http\Requests\Admin\UpdateStoreRequest;
use App\Http\Resources\StoreResource;
use App\Models\Store;
use App\Models\User;
use App\Support\Slug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * REST API for stores (CRUD).
 * Status changes live in StoreStatusController (approve / reject / pause / activate).
 */
class StoreController extends Controller
{
    /**
     * GET /stores?search=bright&status=pending&plan=basic&per_page=10
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $stores = Store::query()
            ->with('owner')                         // eager loading: 1 extra query instead of 1 per store
            ->withCount(['products', 'orders'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('commercial_register_no', 'like', $term)
                        ->orWhereHas('owner', fn ($o) => $o
                            ->where('first_name', 'like', $term)
                            ->orWhere('last_name', 'like', $term)
                            ->orWhere('email', 'like', $term));
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('plan'), fn ($query) => $query->where('plan', $request->input('plan')))
            ->latest()
            ->paginate(max(1, min($request->integer('per_page', 10), 50)))
            ->withQueryString();

        // Numbers for the status tabs in the dashboard: { pending: 2, active: 3, ... }
        $statusCounts = Store::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return StoreResource::collection($stores)->additional([
            'status_counts' => $statusCounts,
        ]);
    }

    /**
     * POST /stores  -> creates the owner account + an approved store, in one transaction.
     */
    public function store(StoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Transaction: both rows are saved, or none of them (no owner without a store).
        $store = DB::transaction(function () use ($data, $request) {
            $owner = (new User)->forceFill([
                'first_name' => $data['owner_first_name'],
                'last_name' => $data['owner_last_name'],
                'username' => Slug::unique($data['name'], User::class, null, 'username'),
                'email' => $data['owner_email'],
                'phone' => $data['phone'],
                'password' => $data['owner_password'],  // hashed by the model cast
                'role' => 'store_owner',
            ]);
            $owner->save();

            $store = Store::create([
                'owner_id' => $owner->id,
                'name' => $data['name'],
                'slug' => Slug::unique($data['name'], Store::class),
                'email' => $data['email'],
                'phone' => $data['phone'],
                'commercial_register_no' => $data['commercial_register_no'] ?? null,
                'description' => $data['description'] ?? null,
            ]);

            // Admin-only fields
            $store->forceFill([
                'status' => 'active',
                'plan' => $data['plan'],
                'commission_rate' => $data['commission_rate'],
                'subscription_free_until' => now()->addMonths(config('togift.free_months_for_new_stores')),
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            return $store;
        });

        return (new StoreResource($store->load(['owner', 'reviewer'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /stores/{store}
     */
    public function show(Store $store): StoreResource
    {
        return new StoreResource(
            $store->load(['owner', 'reviewer'])->loadCount(['products', 'orders'])
        );
    }

    /**
     * PUT /stores/{store}  -> profile + plan/commission (no status changes here)
     */
    public function update(UpdateStoreRequest $request, Store $store): StoreResource
    {
        $data = $request->validated();

        if ($data['name'] !== $store->name) {
            $data['slug'] = Slug::unique($data['name'], Store::class, $store->id);
        }

        $store->fill(collect($data)->except(['plan', 'commission_rate'])->all());

        // plan / commission only make sense for an approved store
        if (in_array($store->status, ['active', 'paused'], true)) {
            $store->forceFill(collect($data)->only(['plan', 'commission_rate'])->filter(fn ($v) => $v !== null)->all());
        }

        $store->save();

        return new StoreResource($store->load(['owner', 'reviewer'])->loadCount(['products', 'orders']));
    }

    /**
     * DELETE /stores/{store}  -> only when nothing depends on it (no orders, no wishlist items)
     */
    public function destroy(Store $store): JsonResponse
    {
        if ($store->orders()->exists()) {
            return response()->json([
                'message' => 'This store has orders and cannot be deleted. Pause it instead.',
            ], 409);
        }

        if ($store->products()->whereHas('wishlistItems')->exists()) {
            return response()->json([
                'message' => 'Some products of this store are in users\' wishlists. Pause the store instead.',
            ], 409);
        }

        DB::transaction(function () use ($store) {
            $owner = $store->owner;
            $store->delete();   // its products are deleted too (cascadeOnDelete)
            $owner?->delete();  // the owner account exists only for this store
        });

        return response()->json(['message' => 'Store deleted.']);
    }
}
