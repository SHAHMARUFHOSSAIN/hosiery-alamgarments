<?php

namespace Tests\Feature;

use App\Http\Controllers\ProductController;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CategoryQuickAddTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function nonAdminUser(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    private function jsonRequest(array $payload): Request
    {
        $request = Request::create('/products/categories', 'POST', $payload);
        $request->headers->set('Accept', 'application/json');

        return $request;
    }

    private function runStore(Request $request, string $type = 'category'): JsonResponse
    {
        $this->app->instance('request', $request);

        $controller = new ProductController;

        return $type === 'category'
            ? $controller->storeCategory($request)
            : $controller->storeSubCategory($request);
    }

    public function test_it_adds_a_new_category(): void
    {
        $this->actingAs($this->adminUser());

        $response = $this->runStore($this->jsonRequest(['name' => 'Socks']));

        $this->assertSame('socks', $response->getData(true)['key']);
        $this->assertSame('Socks', $response->getData(true)['label']);

        $this->assertDatabaseHas('product_groups', [
            'type' => 'category',
            'key' => 'socks',
            'label' => 'Socks',
        ]);
    }

    public function test_it_adds_a_new_sub_category(): void
    {
        $this->actingAs($this->adminUser());

        $response = $this->runStore($this->jsonRequest(['name' => 'Baby Boy']), 'subcategory');

        $this->assertSame('baby-boy', $response->getData(true)['key']);

        $this->assertDatabaseHas('product_groups', [
            'type' => 'subcategory',
            'key' => 'baby-boy',
            'label' => 'Baby Boy',
        ]);
    }

    public function test_existing_config_values_are_migrated_into_the_table(): void
    {
        // The migration seeds from config/product.php so nothing is lost.
        $this->assertDatabaseHas('product_groups', ['type' => 'category', 'key' => 'garments']);
        $this->assertDatabaseHas('product_groups', ['type' => 'subcategory', 'key' => 'boys']);

        $this->assertSame('Garments', Product::categoryLabel('garments'));
        $this->assertSame('Boys', Product::subCategoryLabel('boys'));
    }

    public function test_it_slugifies_multi_word_labels(): void
    {
        $this->actingAs($this->adminUser());

        $response = $this->runStore($this->jsonRequest(['name' => 'T Shirt Set 2']));

        $this->assertSame('t-shirt-set-2', $response->getData(true)['key']);
    }

    public function test_it_reuses_the_key_when_only_casing_differs(): void
    {
        $this->actingAs($this->adminUser());

        $before = ProductGroup::query()->where('type', 'category')->count();

        $response = $this->runStore($this->jsonRequest(['name' => 'GARMENTS']));

        $this->assertSame('garments', $response->getData(true)['key']);

        $this->assertSame($before, ProductGroup::query()->where('type', 'category')->count());
        $this->assertDatabaseHas('product_groups', ['key' => 'garments', 'label' => 'Garments']);
    }

    public function test_it_reports_a_name_that_collides_with_an_existing_key(): void
    {
        $this->actingAs($this->adminUser());

        // The stored label is "T-Shirt Set"; this differently punctuated name
        // slugs onto the same key but is not the same label, so it must be
        // refused rather than silently dropped.
        $response = $this->runStore($this->jsonRequest(['name' => 'T Shirt Set']));

        $this->assertSame(422, $response->getStatusCode());
        $this->assertFalse($response->getData(true)['success']);
        $this->assertDatabaseMissing('product_groups', ['key' => 't-shirt-set', 'label' => 'T Shirt Set']);
    }

    public function test_it_keeps_bangla_names_readable_instead_of_hashing_them(): void
    {
        $this->actingAs($this->adminUser());

        $response = $this->runStore($this->jsonRequest(['name' => 'জুতা']));

        $this->assertSame('জুতা', $response->getData(true)['key']);
        $this->assertDatabaseHas('product_groups', ['key' => 'জুতা', 'label' => 'জুতা']);
    }

    public function test_it_refuses_a_non_admin_user(): void
    {
        $this->actingAs($this->nonAdminUser());

        try {
            $this->runStore($this->jsonRequest(['name' => 'Socks']));
            $this->fail('Expected a 403 for a non-admin user.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->assertDatabaseMissing('product_groups', ['key' => 'socks']);
    }

    public function test_the_name_field_is_required(): void
    {
        $validator = Validator::make(
            ['name' => '   '],
            ['name' => 'required|string|max:100']
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function test_the_key_helper_builds_a_readable_slug(): void
    {
        $controller = new ProductController;
        $method = new \ReflectionMethod($controller, 'configKey');
        $method->setAccessible(true);

        $this->assertSame('t-shirt-set', $method->invoke($controller, 'T Shirt Set', 'category'));
        $this->assertSame('baby-boy', $method->invoke($controller, 'Baby Boy', 'subcategory'));
        $this->assertSame('জুতা', $method->invoke($controller, 'জুতা', 'category'));
        $this->assertStringStartsWith('category-', $method->invoke($controller, '৳৳৳', 'category'));
    }

    public function test_the_product_model_reads_a_newly_added_category(): void
    {
        $this->actingAs($this->adminUser());

        $this->runStore($this->jsonRequest(['name' => 'Socks']));

        $this->assertArrayHasKey('socks', Product::categories());
        $this->assertSame('Socks', Product::categoryLabel('socks'));
    }
}