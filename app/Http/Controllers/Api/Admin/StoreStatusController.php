<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveStoreRequest;
use App\Http\Requests\Admin\RejectStoreRequest;
use App\Http\Resources\StoreResource;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Store status workflow (a small "state machine"):
 *
 *   pending --approve--> active --pause--> paused --activate--> active
 *   pending --reject---> rejected
 *
 * Any other move is refused with 409 Conflict.
 */
class StoreStatusController extends Controller
{
    /** POST /stores/{store}/approve  { plan, commission_rate } */
    public function approve(ApproveStoreRequest $request, Store $store): StoreResource|JsonResponse
    {
        if ($error = $this->refuseUnless($store, 'pending', 'approved')) {
            return $error;
        }

        $store->forceFill([
            'status' => 'active',
            'plan' => $request->validated('plan'),
            'commission_rate' => $request->validated('commission_rate'),
            'subscription_free_until' => now()->addMonths(config('togift.free_months_for_new_stores')),
            'rejection_reason' => null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        return $this->respond($store);
    }

    /** POST /stores/{store}/reject  { rejection_reason } */
    public function reject(RejectStoreRequest $request, Store $store): StoreResource|JsonResponse
    {
        if ($error = $this->refuseUnless($store, 'pending', 'rejected')) {
            return $error;
        }

        $store->forceFill([
            'status' => 'rejected',
            'rejection_reason' => $request->validated('rejection_reason'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        return $this->respond($store);
    }

    /** POST /stores/{store}/pause */
    public function pause(Request $request, Store $store): StoreResource|JsonResponse
    {
        if ($error = $this->refuseUnless($store, 'active', 'paused')) {
            return $error;
        }

        $store->forceFill(['status' => 'paused'])->save();

        return $this->respond($store);
    }

    /** POST /stores/{store}/activate */
    public function activate(Request $request, Store $store): StoreResource|JsonResponse
    {
        if ($error = $this->refuseUnless($store, 'paused', 'activated')) {
            return $error;
        }

        $store->forceFill(['status' => 'active'])->save();

        return $this->respond($store);
    }

    /**
     * Returns a 409 response when the store is not in the expected status, otherwise null.
     */
    private function refuseUnless(Store $store, string $expectedStatus, string $action): ?JsonResponse
    {
        if ($store->status !== $expectedStatus) {
            return response()->json([
                'message' => "Only {$expectedStatus} stores can be {$action}. This store is {$store->status}.",
            ], 409);
        }

        return null;
    }

    private function respond(Store $store): StoreResource
    {
        return new StoreResource($store->load(['owner', 'reviewer'])->loadCount(['products', 'orders']));
    }
}
