<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminProductCreateTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Super Admin');

        $this->admin = User::factory()->create([
            'email' => 'admin_create_prod@test.com',
        ]);
        $this->admin->assignRole('Super Admin');

        $this->category = Category::create([
            'name' => 'Airsoft',
            'slug' => 'airsoft',
            'is_active' => true,
        ]);
    }

    public function test_create_view_has_balanced_form_and_alpine_scope()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.products.create'));
        $response->assertStatus(200);

        $html = $response->getContent();

        // Ensure the form contains stock, price, categories and submit button inside <form>
        $this->assertMatchesRegularExpression('/<form[^>]*id="productFormTag"[^>]*>.*name="price".*name="stock".*name="categories\[\]".*<\/form>/s', $html);

        // Ensure broken stray closing tags are gone
        $this->assertStringNotContainsString("</div>\n                        </div>\n                                </button>", $html);

        // Parse DOM with libxml to confirm stock input is actually inside x-data="productForm()" and <form>
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        $xpath = new \DOMXPath($dom);

        $stockInsideAlpineAndForm = $xpath->query('//*[@x-data="productForm()"]//form[@id="productFormTag"]//input[@name="stock"]');
        $this->assertEquals(1, $stockInsideAlpineAndForm->length, 'Input stock must remain inside x-data="productForm()" and <form id="productFormTag">');

        $submitInsideAlpineAndForm = $xpath->query('//*[@x-data="productForm()"]//form[@id="productFormTag"]//button[@type="submit"]');
        $this->assertEquals(1, $submitInsideAlpineAndForm->length, 'Submit button must remain inside x-data="productForm()" and <form id="productFormTag">');
    }

    public function test_admin_can_create_product_even_with_empty_optional_fields_and_uploaded_image()
    {
        Storage::fake('public');

        $image = UploadedFile::fake()->image('rifle.jpg', 600, 600);

        $response = $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Rifle M4A1 Teste',
            'brand' => 'Cyma',
            'gender' => 'Unissex',
            'price' => '1299.90',
            'compare_price' => '',
            'stock' => '', // even if empty, matrix calculates total stock
            'categories' => [$this->category->id],
            'sizes' => ['Único'],
            'colors' => [
                ['hex' => '#000000', 'name' => 'Preto'],
            ],
            'matrix' => [
                0 => ['Único' => 7],
            ],
            'images' => [$image],
            'image_order' => ['file_1' => '0'],
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $response->assertSessionHas('success');

        $product = Product::where('name', 'Rifle M4A1 Teste')->first();
        $this->assertNotNull($product);
        $this->assertEquals(7, $product->stock);
        $this->assertNull($product->compare_price);
        $this->assertEquals(1, $product->images()->count());
        $this->assertTrue($product->is_active);
    }

    public function test_validation_errors_are_displayed_in_portuguese_and_js_remains_valid_on_redirect()
    {
        $postResponse = $this->actingAs($this->admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => '',
                'price' => '',
                'compare_price' => '',
                'weight' => '',
                'height' => '',
                'width' => '',
                'length' => '',
                'categories' => [],
            ]);

        $postResponse->assertRedirect(route('admin.products.create'));
        $postResponse->assertSessionHasErrors(['name', 'price', 'categories']);

        // Follow redirect to create view with flashed old input & errors
        $getResponse = $this->actingAs($this->admin)->get(route('admin.products.create'));
        $getResponse->assertStatus(200);

        $html = $getResponse->getContent();

        // Prominent server error alert in Portuguese is shown
        $this->assertStringContainsString('id="serverErrorAlert"', $html);
        $this->assertStringContainsString('O nome do produto é obrigatório.', $html);
        $this->assertStringContainsString('O preço de venda é obrigatório.', $html);
        $this->assertStringContainsString('Selecione pelo menos uma categoria ou departamento.', $html);

        // No broken JS literals like "comparePrice: ," or "price: ," or "boxWeight: ,"
        $this->assertDoesNotMatchRegularExpression('/(price|comparePrice|boxWeight|boxHeight|boxWidth|boxLength):\s*,/', $html);
    }

    public function test_edit_view_displays_errors_and_valid_js_on_validation_failure()
    {
        $product = Product::create([
            'name' => 'Barraca Teste',
            'slug' => 'barraca-teste',
            'price' => 450.00,
            'stock' => 3,
            'category_id' => $this->category->id,
            'sizes' => ['Único'],
            'is_active' => true,
        ]);
        $product->categories()->attach($this->category->id);

        $putResponse = $this->actingAs($this->admin)
            ->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), [
                'name' => '',
                'price' => '450.00',
                'compare_price' => '',
                'weight' => '',
                'categories' => [],
            ]);

        $putResponse->assertRedirect(route('admin.products.edit', $product));
        $putResponse->assertSessionHasErrors(['name', 'categories']);

        $getResponse = $this->actingAs($this->admin)->get(route('admin.products.edit', $product));
        $getResponse->assertStatus(200);

        $html = $getResponse->getContent();
        $this->assertStringContainsString('id="serverErrorAlert"', $html);
        $this->assertStringContainsString('O nome do produto é obrigatório.', $html);
        $this->assertDoesNotMatchRegularExpression('/(price|comparePrice|boxWeight|boxHeight|boxWidth|boxLength):\s*,/', $html);
    }
}
