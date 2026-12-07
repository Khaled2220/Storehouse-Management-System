<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockMovementService;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StorehouseRequirementsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'user_type' => UserType::ADMIN->value,
        ]);
    }

    private function user(): User
    {
        return User::factory()->create([
            'user_type' => UserType::USER->value,
        ]);
    }

    private function supplier(): Supplier
    {
        return Supplier::create([
            'name' => 'Supplier '.uniqid(),
        ]);
    }

    private function product(int $quantity = 5): Product
    {
        return Product::forceCreate([
            'name' => 'Product '.uniqid(),
            'quantity' => $quantity,
            'price' => 10,
            'supplier_id' => $this->supplier()->id,
        ]);
    }

    public function test_admin_and_regular_user_can_view_suppliers_and_stock_movements_pages(): void
    {
        foreach ([$this->admin(), $this->user()] as $user) {
            $this->actingAs($user);

            $this->get('/suppliers')->assertOk();
            $this->get('/stock-movements')->assertOk();
        }
    }

    public function test_admin_and_regular_user_can_view_suppliers_and_stock_movements_api(): void
    {
        foreach ([$this->admin(), $this->user()] as $user) {
            Sanctum::actingAs($user);

            $this->getJson('/api/suppliers')->assertOk();
            $this->getJson('/api/stock-movements')->assertOk();
        }
    }

    public function test_regular_user_cannot_create_suppliers_or_stock_movements(): void
    {
        $user = $this->user();

        $this->actingAs($user);

        $this->post('/suppliers', [])->assertForbidden();
        $this->post('/stock-movements', [])->assertForbidden();
    }

    public function test_regular_user_cannot_create_suppliers_or_stock_movements_through_api(): void
    {
        Sanctum::actingAs($this->user());

        $this->postJson('/api/suppliers', [])->assertForbidden();
        $this->postJson('/api/stock-movements', [])->assertForbidden();
    }

    public function test_stock_movement_has_no_edit_update_or_delete_routes(): void
    {
        $this->assertFalse(Route::has('stock-movements.edit'));
        $this->assertFalse(Route::has('stock-movements.update'));
        $this->assertFalse(Route::has('stock-movements.destroy'));

        $this->assertFalse(
            collect(Route::getRoutes())->contains(
                fn ($route) =>
                    str_contains($route->uri(), 'stock-movements/{') &&
                    (
                        in_array('PUT', $route->methods()) ||
                        in_array('PATCH', $route->methods()) ||
                        in_array('DELETE', $route->methods())
                    )
            )
        );
    }

    public function test_stock_out_cannot_reduce_product_quantity_below_zero(): void
    {
        $user = $this->admin();
        $product = $this->product(5);

        try {
            app(StockMovementService::class)->recordMovement([
                'product_id' => $product->id,
                'type' => 'out',
                'quantity' => 6,
                'movement_date' => now()->toDateString(),
            ], $user);

            $this->fail('Stock out should not allow negative quantity.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'quantity' => 5,
        ]);

        $this->assertDatabaseMissing('stock_movements', [
            'product_id' => $product->id,
        ]);
    }

    public function test_product_names_must_be_unique(): void
    {
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin)
            ->post('/products', [
                'name' => $product->name,
                'price' => 10,
                'status' => 'active',
                'supplier_id' => $product->supplier_id,
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_category_names_must_be_unique(): void
    {
        $admin = $this->admin();

        $category = Category::create([
            'name' => 'Category '.uniqid(),
        ]);

        $this->actingAs($admin)
            ->post('/categories', [
                'name' => $category->name,
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_user_with_stock_movements_cannot_be_deleted(): void
    {
        $user = $this->user();
        $product = $this->product();

        StockMovement::create([
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 1,
            'movement_date' => now()->toDateString(),
            'created_by' => $user->id,
        ]);

        try {
            app(UserService::class)->deleteUser($user);

            $this->fail('User with stock movements should not be deleted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('user', $exception->errors());
        }

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
        ]);
    }
}
