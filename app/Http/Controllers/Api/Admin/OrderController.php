<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Orders are created by the checkout (not by the admin), so the admin API is:
 *   GET   /orders               list + search + filters
 *   GET   /orders/{order}       details + timeline
 *   PATCH /orders/{order}/status  move the status forward or cancel
 */
class OrderController extends Controller
{
    /** Allowed moves: current status => next statuses */
    private const TRANSITIONS = [
        'paid' => ['preparing', 'cancelled'],
        'preparing' => ['handed_to_delivery', 'cancelled'],
        'handed_to_delivery' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    /** Which timestamp column is filled for each status */
    private const STATUS_COLUMNS = [
        'preparing' => 'preparing_at',
        'handed_to_delivery' => 'handed_at',
        'delivered' => 'delivered_at',
        'cancelled' => 'cancelled_at',
    ];

    /**
     * GET /orders?search=TG-2026&status=paid&type=group_gift&store_id=1&from=2026-11-01&to=2026-11-30
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->with(['store', 'buyer'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q
                    ->where('order_number', 'like', $term)
                    ->orWhere('recipient_name', 'like', $term)
                    ->orWhere('product_name', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('store_id'), fn ($q) => $q->where('store_id', $request->integer('store_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            ->latest()
            ->paginate(max(1, min($request->integer('per_page', 10), 50)))
            ->withQueryString();

        $statusCounts = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return OrderResource::collection($orders)->additional([
            'status_counts' => $statusCounts,
        ]);
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load(['store', 'buyer']));
    }

    /**
     * PATCH /orders/{order}/status  { status: "delivered" }  or  { status: "cancelled", cancel_reason: "..." }
     */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): OrderResource|JsonResponse
    {
        $next = $request->validated('status');
        $allowed = self::TRANSITIONS[$order->status] ?? [];

        if (! in_array($next, $allowed, true)) {
            return response()->json([
                'message' => "An order that is {$order->status} cannot be changed to {$next}.",
                'allowed' => $allowed,
            ], 409);
        }

        $order->forceFill([
            'status' => $next,
            self::STATUS_COLUMNS[$next] => now(),
            'cancel_reason' => $next === 'cancelled' ? $request->validated('cancel_reason') : $order->cancel_reason,
        ])->save();

        return new OrderResource($order->load(['store', 'buyer']));
    }
}
