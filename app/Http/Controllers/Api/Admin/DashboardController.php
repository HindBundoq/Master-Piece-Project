<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StoreResource;
use App\Models\Category;
use App\Models\Contribution;
use App\Models\Occasion;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * GET /stats  -> numbers + recent activity for the dashboard Overview page.
 */
class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $validOrders = Order::where('status', '!=', 'cancelled');

        return response()->json([
            'counts' => [
                'members' => User::where('role', 'user')->count(),
                'stores' => Store::count(),
                'pending_stores' => Store::where('status', 'pending')->count(),
                'active_stores' => Store::where('status', 'active')->count(),
                'products' => Product::count(),
                'active_products' => Product::where('is_active', true)->count(),
                'categories' => Category::count(),
                'occasions' => Occasion::count(),
                'orders' => Order::count(),
                'open_orders' => Order::whereIn('status', ['paid', 'preparing', 'handed_to_delivery'])->count(),
            ],

            'money' => [
                // Gross merchandise value: everything paid through ToGift (JOD)
                'sales_total' => round((float) (clone $validOrders)->sum('total'), 3),
                // ToGift income: commission of each store on the product price
                'commission_total' => round((float) Order::query()
                    ->join('stores', 'stores.id', '=', 'orders.store_id')
                    ->where('orders.status', '!=', 'cancelled')
                    ->selectRaw('COALESCE(SUM(orders.subtotal * stores.commission_rate / 100), 0) as commission')
                    ->value('commission'), 3),
                // Money collected by group gifting ("nuqoot")
                'group_gifting_total' => round((float) Contribution::where('status', 'paid')->sum('amount'), 3),
            ],

            'orders_by_status' => Order::query()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),

            'recent' => [
                'store_applications' => StoreResource::collection(
                    Store::with('owner')->where('status', 'pending')->latest()->take(5)->get()
                ),
                'products' => ProductResource::collection(
                    Product::with(['store', 'category'])->latest()->take(5)->get()
                ),
                'orders' => OrderResource::collection(
                    Order::with(['store', 'buyer'])->latest()->take(5)->get()
                ),
            ],
        ]);
    }
}
