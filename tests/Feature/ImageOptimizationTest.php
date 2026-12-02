<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ImageOptimizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ImageOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Super Admin');

        $this->admin = User::factory()->create([
            'email' => 'admin_img_opt@test.com',
        ]);
        $this->admin->assignRole('Super Admin');

        $this->category = Category::create([
            'name' => 'Categoria Otimizada',
            'slug' => 'categoria-otimizada',
            'is_active' => true,
        ]);
    }

    /**
     * Helper to generate a realistic heavy image (>1MB) using GD.
     */
    protected function createHeavyUploadedImage(string $filename = 'heavy-photo.png', int $width = 2400, int $height = 3000): UploadedFile
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'imgopt_') . '.png';
        $im = imagecreatetruecolor($width, $height);

        // Paint varied gradient bands & rectangles to create realistic file entropy (> 1 MB PNG)
        for ($y = 0; $y < $height; $y += 4) {
            $r = (int) (($y / $height) * 255);
            $g = (int) ((($y * 3) % 255));
            $b = (int) (255 - (($y / $height) * 255));
            $color = imagecolorallocate($im, $r, $g, $b);
            imagefilledrectangle($im, 0, $y, $width, $y + 3, $color);
        }
        // Add fine noise stripes so PNG cannot collapse into a tiny solid image
        for ($i = 0; $i < 4000; $i++) {
            $c = imagecolorallocate($im, ($i * 37) % 256, ($i * 73) % 256, ($i * 19) % 256);
            imagesetpixel($im, ($i * 593) % $width, ($i * 997) % $height, $c);
        }

        // Compression level 0 (uncompressed PNG, like raw high-res exports)
        imagepng($im, $tmpPath, 0);
        imagedestroy($im);

        return new UploadedFile($tmpPath, $filename, 'image/png', null, true);
    }

    public function test_service_resizes_and_dramatically_reduces_heavy_image_size()
    {
        Storage::fake('public');

        $heavyFile = $this->createHeavyUploadedImage('camera-raw.png', 2400, 3000);
        $originalBytes = $heavyFile->getSize();
        $this->assertGreaterThan(1024 * 1024, $originalBytes, 'Fixture image should be > 1MB');

        $service = app(ImageOptimizationService::class);
        $storedPath = $service->storeOptimized($heavyFile, 'products', 1400, 1750, 82);

        Storage::disk('public')->assertExists($storedPath);
        $this->assertStringEndsWith('.webp', $storedPath);

        $optimizedBytes = Storage::disk('public')->size($storedPath);
        $this->assertLessThan($originalBytes * 0.15, $optimizedBytes, 'Optimized WebP should be dramatically smaller than original');

        // Verify resized dimensions respect max bounds (1400x1750) while keeping 4:5 ratio
        $fullPath = Storage::disk('public')->path($storedPath);
        [$newW, $newH] = getimagesize($fullPath);
        $this->assertLessThanOrEqual(1400, $newW);
        $this->assertLessThanOrEqual(1750, $newH);
        $this->assertEquals(1400, $newW);
        $this->assertEquals(1750, $newH);

        @unlink($heavyFile->getRealPath());
    }

    public function test_service_never_upscales_small_images()
    {
        Storage::fake('public');

        $smallFile = UploadedFile::fake()->image('small.jpg', 400, 500);
        $service = app(ImageOptimizationService::class);

        $storedPath = $service->storeOptimized($smallFile, 'products', 1400, 1750, 82);
        Storage::disk('public')->assertExists($storedPath);

        $fullPath = Storage::disk('public')->path($storedPath);
        [$w, $h] = getimagesize($fullPath);
        $this->assertEquals(400, $w);
        $this->assertEquals(500, $h);
    }

    public function test_product_store_automatically_optimizes_uploaded_images()
    {
        Storage::fake('public');

        $heavyFile = $this->createHeavyUploadedImage('tenis-ultra-hd.png', 2000, 2500);
        $originalBytes = $heavyFile->getSize();

        $response = $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Produto Foto Otimizada',
            'price' => 399.90,
            'stock' => 5,
            'categories' => [$this->category->id],
            'sizes' => ['Único'],
            'colors' => [['hex' => '#000000', 'name' => 'Preto']],
            'matrix' => [0 => ['Único' => 5]],
            'images' => [$heavyFile],
            'image_order' => ['file_1' => '0'],
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.products.index'));

        $product = Product::with('images')->where('name', 'Produto Foto Otimizada')->first();
        $this->assertNotNull($product);
        $this->assertCount(1, $product->images);

        $storedPath = $product->images->first()->path;
        Storage::disk('public')->assertExists($storedPath);
        $this->assertStringEndsWith('.webp', $storedPath);

        $storedSize = Storage::disk('public')->size($storedPath);
        $this->assertLessThan($originalBytes * 0.2, $storedSize);

        @unlink($heavyFile->getRealPath());
    }
}
