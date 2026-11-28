<?php

/*
|--------------------------------------------------------------------------
| ToGift admin API check  (manual test script)
|--------------------------------------------------------------------------
| Run:  php artisan tinker scripts/api-check.php
|
| Sends real requests through routes -> middleware -> validation -> controllers,
| prints PASS / FAIL for each check, then ROLLS BACK every change,
| so your demo data stays exactly as it was.
*/

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

Sanctum::actingAs(User::where('role', 'admin')->firstOrFail());

$results = [];
$createdFiles = [];

$call = function (string $method, string $uri, array $data = [], array $files = []) {
    $response = app()->handle(Request::create('/api/admin'.$uri, $method, $data, [], $files, ['HTTP_ACCEPT' => 'application/json']));

    return [$response->getStatusCode(), json_decode($response->getContent(), true)];
};

$check = function (string $name, $expected, $actual) use (&$results) {
    $results[] = [$name, $expected, $actual, $expected === $actual ? 'PASS' : 'FAIL'];
};

// A real 1x1 PNG image for the upload tests (no GD extension needed)
$tmp = storage_path('app/api-check.png');
file_put_contents($tmp, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
$image = fn () => new UploadedFile($tmp, 'api-check.png', 'image/png', null, true);

DB::beginTransaction();

try {
    // ---------- Stats ----------
    [$s, $b] = $call('GET', '/stats');
    $check('stats: status', 200, $s);
    $check('stats: members count', User::where('role', 'user')->count(), $b['counts']['members'] ?? null);

    // ---------- Categories (defaults fix) ----------
    [$s, $b] = $call('POST', '/categories', ['name_en' => 'Check Cat', 'name_ar' => 'Check Cat AR']);
    $check('category: create 201', 201, $s);
    $check('category: is_active default true', true, $b['data']['is_active'] ?? null);
    $check('category: sort_order default 0', 0, $b['data']['sort_order'] ?? null);

    // ---------- Products: list, filters, sort ----------
    [$s, $b] = $call('GET', '/products');
    $check('products: list 200', 200, $s);
    $check('products: total', Product::count(), $b['meta']['total'] ?? null);

    [$s, $b] = $call('GET', '/products?featured=1');
    $check('products: featured filter', Product::featured()->count(), $b['meta']['total'] ?? null);

    $birthday = DB::table('occasions')->where('slug', 'birthday')->value('id');
    [$s, $b] = $call('GET', '/products?occasion_id='.$birthday);
    $check('products: occasion filter (pivot)', DB::table('occasion_product')->where('occasion_id', $birthday)->count(), $b['meta']['total'] ?? null);

    [$s, $b] = $call('GET', '/products?sort=price_desc&per_page=1');
    $check('products: sort price_desc', Product::orderByDesc('price')->value('id'), $b['data'][0]['id'] ?? null);

    // ---------- Products: validation ----------
    $activeStore = Store::where('status', 'active')->value('id');
    $rejectedStore = Store::where('status', 'rejected')->value('id');
    $category = DB::table('categories')->value('id');
    $occasions = DB::table('occasions')->orderBy('id')->limit(2)->pluck('id')->all();

    [$s, $b] = $call('POST', '/products', ['store_id' => $activeStore, 'category_id' => $category, 'name' => 'No image', 'price' => 10]);
    $check('product: create without image 422', 422, $s);

    [$s, $b] = $call('POST', '/products', ['store_id' => $rejectedStore, 'category_id' => $category, 'name' => 'Rejected store', 'price' => 10], ['image' => $image()]);
    $check('product: rejected store 422', 422, $s);
    $check('product: rejected store error on store_id', true, isset($b['errors']['store_id']));

    // ---------- Products: create with image + occasions ----------
    [$s, $b] = $call('POST', '/products', [
        'store_id' => $activeStore,
        'category_id' => $category,
        'name' => 'API Check Product',
        'price' => '12.345',
        'stock_quantity' => 5,
        'occasion_ids' => $occasions,
    ], ['image' => $image()]);
    $check('product: create 201', 201, $s);
    $check('product: price keeps 3 decimals', '12.345', $b['data']['price'] ?? null);
    $check('product: occasions synced', count($occasions), count($b['data']['occasion_ids'] ?? []));
    $check('product: image saved on disk', true, isset($b['data']['image']) && Storage::disk('public')->exists($b['data']['image']));
    $newProductId = $b['data']['id'] ?? 0;
    $createdFiles[] = $b['data']['image'] ?? null;

    // ---------- Products: update with method spoofing ----------
    [$s, $b] = $call('POST', '/products/'.$newProductId, [
        '_method' => 'PUT',
        'store_id' => $activeStore,
        'category_id' => $category,
        'name' => 'API Check Product Updated',
        'price' => '15.500',
        'occasion_ids' => [$occasions[0]],
    ], ['image' => $image()]);
    $check('product: update 200 (_method=PUT)', 200, $s);
    $check('product: occasions re-synced to 1', 1, count($b['data']['occasion_ids'] ?? []));
    $check('product: slug updated', 'api-check-product-updated', $b['data']['slug'] ?? null);
    $createdFiles[] = $b['data']['image'] ?? null;

    // ---------- Products: delete protection ----------
    $orderedProduct = Order::value('product_id');
    [$s] = $call('DELETE', '/products/'.$orderedProduct);
    $check('product: delete with orders 409', 409, $s);

    [$s] = $call('DELETE', '/products/'.$newProductId);
    $check('product: delete new product 200', 200, $s);

    // ---------- Orders ----------
    [$s, $b] = $call('GET', '/orders');
    $check('orders: list 200', 200, $s);
    $check('orders: total', Order::count(), $b['meta']['total'] ?? null);
    $check('orders: status_counts present', true, isset($b['status_counts']));

    $paidOrder = Order::where('status', 'paid')->value('id');
    [$s] = $call('PATCH', '/orders/'.$paidOrder.'/status', ['status' => 'delivered']);
    $check('order: paid -> delivered refused 409', 409, $s);

    [$s, $b] = $call('PATCH', '/orders/'.$paidOrder.'/status', ['status' => 'preparing']);
    $check('order: paid -> preparing 200', 200, $s);
    $check('order: preparing_at filled', true, ! empty($b['data']['timeline']['preparing_at']));

    [$s] = $call('PATCH', '/orders/'.$paidOrder.'/status', ['status' => 'cancelled']);
    $check('order: cancel without reason 422', 422, $s);

    [$s, $b] = $call('PATCH', '/orders/'.$paidOrder.'/status', ['status' => 'cancelled', 'cancel_reason' => 'Customer request']);
    $check('order: cancel with reason 200', 200, $s);
    $check('order: status cancelled', 'cancelled', $b['data']['status'] ?? null);

    // ---------- Users ----------
    [$s, $b] = $call('GET', '/users?role=user');
    $check('users: list members', User::where('role', 'user')->count(), $b['meta']['total'] ?? null);

    [$s, $b] = $call('GET', '/users/'.User::where('role', 'user')->value('id'));
    $check('users: show 200', 200, $s);
    $check('users: password never sent', false, array_key_exists('password', $b['data'] ?? []));

    // ---------- Security: not found ----------
    [$s] = $call('GET', '/products/999999');
    $check('not found returns 404 JSON', 404, $s);
} finally {
    // Undo every change in the database and remove uploaded test files
    DB::rollBack();
    foreach (array_filter($createdFiles) as $file) {
        Storage::disk('public')->delete($file);
    }
    @unlink($tmp);
}

// ---------- Report ----------
$passed = collect($results)->where(3, 'PASS')->count();
echo PHP_EOL.str_pad('CHECK', 45).str_pad('EXPECTED', 30).str_pad('ACTUAL', 30).'RESULT'.PHP_EOL;
echo str_repeat('-', 112).PHP_EOL;
foreach ($results as [$name, $expected, $actual, $result]) {
    echo str_pad($name, 45)
        .str_pad(mb_strimwidth(var_export($expected, true), 0, 28, '...'), 30)
        .str_pad(mb_strimwidth(var_export($actual, true), 0, 28, '...'), 30)
        .$result.PHP_EOL;
}
echo str_repeat('-', 112).PHP_EOL;
echo "{$passed} / ".count($results).' passed. All changes were rolled back.'.PHP_EOL.PHP_EOL;
