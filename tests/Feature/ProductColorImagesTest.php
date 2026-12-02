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

class ProductColorImagesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Super Admin');

        $this->admin = User::factory()->create([
            'email' => 'admin_color_img@test.com',
        ]);
        $this->admin->assignRole('Super Admin');

        $this->category = Category::create([
            'name' => 'Tênis Corrida',
            'slug' => 'tenis-corrida',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_create_product_with_photos_linked_to_colors()
    {
        Storage::fake('public');

        $imgBlack = UploadedFile::fake()->image('black.jpg', 400, 500);
        $imgWhite = UploadedFile::fake()->image('white.jpg', 400, 500);

        $response = $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Adidas Evo SL Color Test',
            'price' => 899.90,
            'stock' => 15,
            'categories' => [$this->category->id],
            'sizes' => ['40', '41'],
            'colors' => [
                ['hex' => '#000000', 'name' => 'Preto'],
                ['hex' => '#FFFFFF', 'name' => 'Branco'],
                ['hex' => '#DC2626', 'name' => 'Vermelho'], // no photos assigned
            ],
            'matrix' => [
                0 => ['40' => 5, '41' => 0],
                1 => ['40' => 5, '41' => 0],
                2 => ['40' => 5, '41' => 0],
            ],
            'images' => [$imgBlack, $imgWhite],
            'image_urls' => ['https://example.com/general.jpg'],
            'image_order' => [
                'file_1' => '0',
                'file_2' => '1',
                'ext_1' => '2',
            ],
            'image_colors' => [
                'file_1' => '0', // Preto
                'file_2' => '1', // Branco
                'ext_1' => '',   // Todas as cores (Geral)
            ],
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.products.index'));

        $product = Product::with(['colors', 'images'])->where('name', 'Adidas Evo SL Color Test')->first();
        $this->assertNotNull($product);

        $blackColor = $product->colors->firstWhere('color_name', 'Preto');
        $whiteColor = $product->colors->firstWhere('color_name', 'Branco');
        $redColor = $product->colors->firstWhere('color_name', 'Vermelho');

        $this->assertNotNull($blackColor);
        $this->assertNotNull($whiteColor);
        $this->assertNotNull($redColor);

        $orderedImages = $product->images->sortBy('position')->values();
        $this->assertCount(3, $orderedImages);
        $this->assertEquals($blackColor->id, $orderedImages[0]->product_color_id);
        $this->assertEquals($whiteColor->id, $orderedImages[1]->product_color_id);
        $this->assertNull($orderedImages[2]->product_color_id);
        $this->assertCount(0, $redColor->images);
    }

    public function test_admin_can_update_image_color_assignments()
    {
        $product = Product::create([
            'name' => 'Tênis Update Cor',
            'slug' => 'tenis-update-cor',
            'price' => 499.90,
            'stock' => 10,
            'category_id' => $this->category->id,
            'sizes' => ['40'],
            'is_active' => true,
        ]);
        $product->categories()->attach($this->category->id);

        $black = $product->colors()->create(['hex_code' => '#000000', 'color_name' => 'Preto']);
        $blue = $product->colors()->create(['hex_code' => '#1E3A8A', 'color_name' => 'Azul']);

        $img1 = $product->images()->create([
            'product_color_id' => $black->id,
            'path' => 'https://example.com/1.jpg',
            'position' => 0,
            'is_main' => true,
        ]);
        $img2 = $product->images()->create([
            'product_color_id' => null,
            'path' => 'https://example.com/2.jpg',
            'position' => 1,
            'is_main' => false,
        ]);

        // Verify edit page loads existing color assignments cleanly
        $editRes = $this->actingAs($this->admin)->get(route('admin.products.edit', $product));
        $editRes->assertStatus(200);
        $editRes->assertSee('Vincular próximas fotos à cor');

        // Reassign img1 -> general (''), img2 -> Azul ('1')
        $putRes = $this->actingAs($this->admin)->put(route('admin.products.update', $product), [
            'name' => 'Tênis Update Cor',
            'price' => 499.90,
            'stock' => 10,
            'categories' => [$this->category->id],
            'sizes' => ['40'],
            'colors' => [
                ['hex' => '#000000', 'name' => 'Preto'],
                ['hex' => '#1E3A8A', 'name' => 'Azul'],
            ],
            'matrix' => [
                0 => ['40' => 5],
                1 => ['40' => 5],
            ],
            'image_order' => [
                (string) $img1->id => '0',
                (string) $img2->id => '1',
            ],
            'image_colors' => [
                (string) $img1->id => '',
                (string) $img2->id => '1',
            ],
            'is_active' => '1',
        ]);

        $putRes->assertRedirect(route('admin.products.index'));

        $this->assertNull($img1->fresh()->product_color_id);
        $this->assertEquals($blue->id, $img2->fresh()->product_color_id);
    }

    public function test_storefront_product_page_exposes_color_images_and_cart_uses_color_photo()
    {
        $product = Product::create([
            'name' => 'Adidas Evo SL Laceless',
            'slug' => 'adidas-evo-sl-laceless-test',
            'price' => 999.90,
            'stock' => 10,
            'category_id' => $this->category->id,
            'sizes' => ['41'],
            'is_active' => true,
        ]);
        $product->categories()->attach($this->category->id);

        $black = $product->colors()->create(['hex_code' => '#000000', 'color_name' => 'Preto']);
        $white = $product->colors()->create(['hex_code' => '#FFFFFF', 'color_name' => 'Branco']);
        $green = $product->colors()->create(['hex_code' => '#10B981', 'color_name' => 'Verde']);

        $product->variants()->create([
            'product_color_id' => $black->id,
            'color_name' => 'Preto',
            'color_hex' => '#000000',
            'size' => '41',
            'stock' => 5,
        ]);
        $product->variants()->create([
            'product_color_id' => $white->id,
            'color_name' => 'Branco',
            'color_hex' => '#FFFFFF',
            'size' => '41',
            'stock' => 5,
        ]);
        $product->variants()->create([
            'product_color_id' => $green->id,
            'color_name' => 'Verde',
            'color_hex' => '#10B981',
            'size' => '41',
            'stock' => 5,
        ]);

        $product->images()->create([
            'product_color_id' => $black->id,
            'path' => 'https://example.com/preto-1.jpg',
            'position' => 0,
            'is_main' => true,
        ]);
        $product->images()->create([
            'product_color_id' => $white->id,
            'path' => 'https://example.com/branco-1.jpg',
            'position' => 1,
            'is_main' => false,
        ]);

        // Storefront renders color_id in allImages JSON and selectColor handler
        $res = $this->get(route('product.show', $product->slug));
        $res->assertStatus(200);
        $res->assertSee('selectColor(' . $black->id, false);
        $res->assertSee('selectColor(' . $white->id, false);
        $res->assertSee('selectColor(' . $green->id, false);
        $res->assertSee('"color_id":' . $black->id, false);
        $res->assertSee('"color_id":' . $white->id, false);

        // Adding Branco to cart uses Branco's photo
        $this->post(route('cart.add', $product), [
            'quantity' => 1,
            'color' => '#FFFFFF',
            'color_name' => 'Branco',
            'size' => '41',
        ])->assertRedirect(route('cart.index'));

        $cart = session('cart');
        $whiteItem = collect($cart)->firstWhere('color_name', 'Branco');
        $this->assertNotNull($whiteItem);
        $this->assertEquals('https://example.com/branco-1.jpg', $whiteItem['image']);

        // Adding Verde (no photo assigned) falls back cleanly to main image
        $this->post(route('cart.add', $product), [
            'quantity' => 1,
            'color' => '#10B981',
            'color_name' => 'Verde',
            'size' => '41',
        ])->assertRedirect(route('cart.index'));

        $cart = session('cart');
        $greenItem = collect($cart)->firstWhere('color_name', 'Verde');
        $this->assertNotNull($greenItem);
        $this->assertEquals('https://example.com/preto-1.jpg', $greenItem['image']);
    }
}
