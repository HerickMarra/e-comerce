<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminProductResetTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Super Admin');
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Super Admin');

        $this->regularUser = User::factory()->create();
    }

    public function test_guest_or_regular_user_cannot_reset_products()
    {
        $guestResponse = $this->post(route('admin.products.reset'));
        $guestResponse->assertRedirect(route('login'));

        $userResponse = $this->actingAs($this->regularUser)->post(route('admin.products.reset'));
        $userResponse->assertForbidden();
    }

    public function test_reset_fails_with_invalid_password()
    {
        $customProduct = Product::create([
            'name' => 'Produto Protegido',
            'slug' => 'produto-protegido',
            'brand' => 'Marca Teste',
            'model_line' => 'Linha Teste',
            'price' => 199.90,
            'stock' => 10,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.products.reset'), [
            'confirmation_code' => 'ERRADO',
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $response->assertSessionHas('error');

        // Product must still exist
        $this->assertDatabaseHas('products', ['id' => $customProduct->id]);
    }

    public function test_admin_can_reset_product_catalog_with_marra_password()
    {
        // Create custom product before reset
        $customProduct = Product::create([
            'name' => 'Produto Temporário Customizado',
            'slug' => 'produto-temporario-customizado',
            'brand' => 'Marca Teste',
            'model_line' => 'Linha Teste',
            'price' => 199.90,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('products', ['id' => $customProduct->id]);

        $response = $this->actingAs($this->admin)->post(route('admin.products.reset'), [
            'confirmation_code' => 'MARRA',
            'reset_type' => 'default',
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $response->assertSessionHas('success');

        // Old custom product should no longer exist
        $this->assertDatabaseMissing('products', ['slug' => 'produto-temporario-customizado']);

        // Default seeded catalog products should now exist
        $this->assertGreaterThanOrEqual(20, Product::count());
        $this->assertDatabaseHas('products', ['name' => 'Rifle Airsoft AEG M4A1 Carbine Full Metal 6mm']);
    }

    public function test_admin_can_wipe_catalog_to_empty_with_marra_password()
    {
        $customProduct = Product::create([
            'name' => 'Item para Zerar',
            'slug' => 'item-para-zerar',
            'brand' => 'Marca Teste',
            'model_line' => 'Linha Teste',
            'price' => 99.90,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('products', ['id' => $customProduct->id]);

        $response = $this->actingAs($this->admin)->post(route('admin.products.reset'), [
            'confirmation_code' => 'MARRA',
            'reset_type' => 'empty',
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $response->assertSessionHas('success');

        // Catalog must be completely empty (0 products)
        $this->assertEquals(0, Product::count());
    }

    public function test_reset_button_and_modal_are_rendered_in_product_index_view()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.products.index'));

        $response->assertOk();
        $response->assertSee('Resetar Produtos');
        $response->assertDontSee('MARRA');
        $response->assertSee('confirmation_code');
        $response->assertSee('reset_type');
        $response->assertSee('Restaurar Base Padrão');
        $response->assertSee('Zerar Tudo');
        $response->assertSee(route('admin.products.reset'));
    }
}
