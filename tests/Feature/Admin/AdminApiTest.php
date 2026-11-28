<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Occasion;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Automated tests for the admin REST API.
 * Runs on an in-memory SQLite database (phpunit.xml), filled by DatabaseSeeder,
 * so your real MySQL data is never touched.
 */
class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    /** Run DatabaseSeeder before each test (same demo data as the dashboard) */
    protected $seed = true;

    private function actingAsAdmin(): User
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        Sanctum::actingAs($admin);

        return $admin;
    }

    // ---------- Security ----------

    public function test_guests_get_401(): void
    {
        $this->getJson('/api/admin/stats')->assertUnauthorized();
    }

    public function test_store_owners_get_403(): void
    {
        Sanctum::actingAs(User::where('role', 'store_owner')->firstOrFail());

        $this->getJson('/api/admin/stats')->assertForbidden();
    }

    // ---------- Stats ----------

    public function test_admin_can_read_the_stats(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/stats')
            ->assertOk()
            ->assertJsonPath('counts.members', User::where('role', 'user')->count())
            ->assertJsonStructure(['counts', 'money' => ['sales_total', 'commission_total'], 'recent']);
    }

    // ---------- Categories ----------

    public function test_admin_can_create_a_category_with_defaults(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/categories', ['name_en' => 'Kids', 'name_ar' => 'أطفال'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'kids')
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('categories', ['name_en' => 'Kids']);
    }

    public function test_category_validation_errors_are_returned(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/categories', ['name_en' => 'Fashion'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name_en', 'name_ar']);
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $category = Category::has('products')->firstOrFail();

        $this->deleteJson("/api/admin/categories/{$category->id}")->assertStatus(409);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    // ---------- Stores ----------

    public function test_admin_can_approve_a_pending_store_only_once(): void
    {
        $this->actingAsAdmin();
        $store = Store::where('status', 'pending')->firstOrFail();

        $this->postJson("/api/admin/stores/{$store->id}/approve", ['plan' => 'basic', 'commission_rate' => 10])
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->postJson("/api/admin/stores/{$store->id}/approve", ['plan' => 'basic', 'commission_rate' => 10])
            ->assertStatus(409);
    }

    public function test_rejecting_a_store_needs_a_reason(): void
    {
        $this->actingAsAdmin();
        $store = Store::where('status', 'pending')->firstOrFail();

        $this->postJson("/api/admin/stores/{$store->id}/reject")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rejection_reason');
    }

    public function test_admin_can_create_a_store_and_the_phone_is_normalized(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/stores', [
            'name' => 'Test Gifts',
            'email' => 'hello@testgifts.test',
            'phone' => '079-111-2233',
            'plan' => 'premium',
            'commission_rate' => 8,
            'owner_first_name' => 'Sami',
            'owner_last_name' => 'Test',
            'owner_email' => 'sami@testgifts.test',
            'owner_password' => 'password123',
        ])
            ->assertCreated()
            ->assertJsonPath('data.phone', '+962791112233')
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('users', ['email' => 'sami@testgifts.test', 'role' => 'store_owner']);
    }

    // ---------- Products ----------

    public function test_admin_can_create_a_product_with_image_and_occasions(): void
    {
        $this->actingAsAdmin();
        Storage::fake('public'); // files go to a fake disk, not to your real storage

        $store = Store::where('status', 'active')->firstOrFail();
        $occasionIds = Occasion::take(2)->pluck('id')->all();

        $response = $this->post('/api/admin/products', [
            'store_id' => $store->id,
            'category_id' => Category::value('id'),
            'name' => 'Test Gift Box',
            'price' => '12.345',
            'occasion_ids' => $occasionIds,
            'image' => UploadedFile::fake()->create('box.png', 100, 'image/png'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.price', '12.345')
            ->assertJsonCount(2, 'data.occasion_ids');

        Storage::disk('public')->assertExists($response->json('data.image'));
    }

    public function test_a_product_needs_an_image(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/products', [
            'store_id' => Store::where('status', 'active')->value('id'),
            'category_id' => Category::value('id'),
            'name' => 'No photo',
            'price' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors('image');
    }

    public function test_products_can_be_filtered_by_occasion(): void
    {
        $this->actingAsAdmin();
        $occasion = Occasion::where('slug', 'birthday')->firstOrFail();

        $this->getJson("/api/admin/products?occasion_id={$occasion->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', $occasion->products()->count());
    }

    public function test_a_product_with_orders_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $product = Product::has('orders')->firstOrFail();

        $this->deleteJson("/api/admin/products/{$product->id}")->assertStatus(409);
    }

    // ---------- Orders ----------

    public function test_order_status_follows_the_allowed_steps(): void
    {
        $this->actingAsAdmin();
        $order = Order::where('status', 'paid')->firstOrFail();

        // A paid order cannot jump to delivered
        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'delivered'])->assertStatus(409);

        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'preparing'])
            ->assertOk()
            ->assertJsonPath('data.status', 'preparing');

        $this->assertNotNull($order->fresh()->preparing_at);
    }

    public function test_cancelling_an_order_needs_a_reason(): void
    {
        $this->actingAsAdmin();
        $order = Order::where('status', 'paid')->firstOrFail();

        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cancel_reason');
    }

    // ---------- Users ----------

    public function test_user_api_never_sends_passwords(): void
    {
        $this->actingAsAdmin();

        $response = $this->getJson('/api/admin/users')->assertOk();

        $this->assertArrayNotHasKey('password', $response->json('data.0'));
    }
}
