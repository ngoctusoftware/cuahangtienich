<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Language;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminListSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_data_lists_render_the_shared_search_controls(): void
    {
        $admin = $this->createSuperAdmin();
        $routes = [
            'admin.banners.index',
            'admin.categories.index',
            'admin.contents.index',
            'admin.customer-groups.index',
            'admin.customers.index',
            'admin.header-menu.index',
            'admin.languages.index',
            'admin.orders.index',
            'admin.partner-groups.index',
            'admin.partners.index',
            'admin.payments.index',
            'admin.products.index',
            'admin.roles.index',
            'admin.store-benefits.index',
            'admin.testimonials.index',
            'admin.users.index',
        ];

        foreach ($routes as $route) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk()
                ->assertSee('Tìm kiếm');
        }
    }

    public function test_products_can_be_searched_by_translation_and_filtered_by_category_and_status(): void
    {
        $admin = $this->createSuperAdmin();
        $language = Language::create([
            'code' => 'vi',
            'name' => 'Tiếng Việt',
            'locale' => 'vi',
            'is_default' => true,
            'is_active' => true,
        ]);
        $category = Category::create(['is_active' => true]);
        $otherCategory = Category::create(['is_active' => true]);
        CategoryTranslation::create([
            'category_id' => $category->id,
            'language_id' => $language->id,
            'name' => 'Đồ leo núi',
            'slug' => 'do-leo-nui',
        ]);
        CategoryTranslation::create([
            'category_id' => $otherCategory->id,
            'language_id' => $language->id,
            'name' => 'Đèn',
            'slug' => 'den',
        ]);

        $matchingProduct = $this->createProduct($category, $language, 'Túi leo núi');
        $this->createProduct($category, $language, 'Lều leo núi', false);
        $this->createProduct($otherCategory, $language, 'Đèn leo núi');

        $this->actingAs($admin)
            ->get(route('admin.products.index', [
                'search' => 'leo núi',
                'category_id' => $category->id,
                'is_active' => '1',
            ]))
            ->assertOk()
            ->assertViewHas('products', function ($products) use ($matchingProduct): bool {
                return $products->count() === 1 && $products->first()->is($matchingProduct);
            });

    }

    public function test_customers_search_across_fields_without_bypassing_group_and_status_filters(): void
    {
        $admin = $this->createSuperAdmin();
        $selectedGroup = CustomerGroup::create(['name' => 'Nhóm phù hợp']);
        $otherGroup = CustomerGroup::create(['name' => 'Nhóm khác']);
        $matchingCustomer = $this->createCustomer('Tìm kiếm hợp lệ', $selectedGroup, true);
        $this->createCustomer('Tìm kiếm sai nhóm', $otherGroup, true);
        $this->createCustomer('Tìm kiếm đã khóa', $selectedGroup, false);

        $this->actingAs($admin)
            ->get(route('admin.customers.index', [
                'search' => 'Tìm kiếm',
                'customer_group_id' => $selectedGroup->id,
                'is_active' => '1',
            ]))
            ->assertOk()
            ->assertViewHas('customers', function ($customers) use ($matchingCustomer): bool {
                return $customers->count() === 1 && $customers->first()->is($matchingCustomer);
            });
    }

    public function test_orders_can_be_searched_and_filtered_by_status_and_date_range(): void
    {
        $admin = $this->createSuperAdmin();
        $matchingOrder = $this->createOrder('ORDER-SEARCH-1', '0900000000', 'pending');
        $this->createOrder('ORDER-SEARCH-2', '0900000000', 'confirmed');
        $this->createOrder('ORDER-OTHER', '0900000001', 'pending');
        $today = now()->toDateString();

        $this->actingAs($admin)
            ->get(route('admin.orders.index', [
                'search' => '0900000000',
                'status' => 'pending',
                'date_from' => $today,
                'date_to' => $today,
            ]))
            ->assertOk()
            ->assertViewHas('orders', function ($orders) use ($matchingOrder): bool {
                return $orders->count() === 1 && $orders->first()->is($matchingOrder);
            });
    }

    private function createProduct(Category $category, Language $language, string $name, bool $isActive = true): Product
    {
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => strtoupper(str_replace(' ', '-', $name)),
            'price' => 100,
            'is_active' => $isActive,
        ]);
        ProductTranslation::create([
            'product_id' => $product->id,
            'language_id' => $language->id,
            'name' => $name,
            'slug' => 'product-'.$product->id,
        ]);

        return $product;
    }

    private function createCustomer(string $name, CustomerGroup $group, bool $isActive): Customer
    {
        return Customer::create([
            'customer_group_id' => $group->id,
            'name' => $name,
            'email' => str_replace(' ', '.', strtolower($name)).'@example.com',
            'phone' => '0900000000',
            'password' => 'password',
            'is_active' => $isActive,
        ]);
    }

    private function createOrder(string $orderCode, string $receiverPhone, string $status): Order
    {
        return Order::create([
            'order_code' => $orderCode,
            'receiver_name' => 'Nguyễn Văn A',
            'receiver_phone' => $receiverPhone,
            'receiver_address' => 'Hà Nội',
            'payment_method' => 'cod',
            'status' => $status,
            'total' => 100000,
        ]);
    }

    private function createSuperAdmin(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin']);
        $user->roles()->attach($role);

        return $user;
    }
}
