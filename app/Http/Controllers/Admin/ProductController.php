<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductColor;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\ImageOptimizationService;
use Database\Seeders\AirsoftPescaCatalogSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Product::with(['categories', 'images', 'colors', 'variants']);

        // Search by name, brand, model_line, sku
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('model_line', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Filter by Category
        if ($request->filled('category')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('categories.id', $request->category);
            });
        }

        // Filter by Status (active / inactive)
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Filter by Stock status
        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'in_stock') {
                $query->where('stock', '>', 3);
            } elseif ($request->stock_status === 'low_stock') {
                $query->whereBetween('stock', [1, 3]);
            } elseif ($request->stock_status === 'out_of_stock') {
                $query->where('stock', '<=', 0);
            }
        }

        // Sorting
        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'price_asc':
                $query->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;
            case 'stock_asc':
                $query->orderBy('stock', 'asc');
                break;
            case 'stock_desc':
                $query->orderBy('stock', 'desc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            default:
                $query->latest('id');
                break;
        }

        $products = $query->paginate(15)->withQueryString();

        // Metrics for summary KPI cards
        $metrics = [
            'total' => Product::count(),
            'active' => Product::where('is_active', true)->count(),
            'total_stock' => (int) Product::sum('stock'),
            'low_stock' => Product::whereBetween('stock', [1, 3])->count(),
            'out_of_stock' => Product::where('stock', '<=', 0)->count(),
        ];

        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories', 'metrics'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = Category::all();
        return view('admin.products.create', compact('categories'));
    }

    /**
     * Validation rules & Portuguese messages shared by store and update.
     */
    protected function validationRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:100',
            'model_line' => 'nullable|string|max:100',
            'gender' => 'nullable|string|in:Masculino,Feminino,Unissex,Infantil',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'compare_price' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'sizes' => 'nullable|array',
            'material' => 'nullable|string|max:255',
            'sole_material' => 'nullable|string|max:255',
            'weight' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'categories' => 'required|array|min:1',
            'categories.*' => 'exists:categories,id',
            'technical_specifications' => 'nullable|string',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp,avif,gif|max:25600',
            'image_urls' => 'nullable|array',
            'image_urls.*' => 'url',
            'image_order' => 'nullable|array',
            'image_colors' => 'nullable|array',
            'colors' => 'nullable|array',
            'colors.*.hex' => 'required|string|max:7',
            'colors.*.name' => 'nullable|string|max:255',
            'matrix' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'name.required' => 'O nome do produto é obrigatório.',
            'name.max' => 'O nome do produto deve ter no máximo 255 caracteres.',
            'price.required' => 'O preço de venda é obrigatório.',
            'price.numeric' => 'Informe um preço de venda numérico válido.',
            'price.min' => 'O preço de venda não pode ser negativo.',
            'compare_price.numeric' => 'O preço "De" riscado deve ser um número válido.',
            'compare_price.min' => 'O preço "De" riscado não pode ser negativo.',
            'stock.integer' => 'O estoque deve ser um número inteiro.',
            'stock.min' => 'O estoque não pode ser negativo.',
            'gender.in' => 'Selecione um gênero válido (Unissex, Masculino, Feminino ou Infantil).',
            'categories.required' => 'Selecione pelo menos uma categoria ou departamento.',
            'categories.min' => 'Selecione pelo menos uma categoria ou departamento.',
            'categories.*.exists' => 'Uma das categorias selecionadas é inválida.',
            'images.*.image' => 'Um dos arquivos enviados não é uma imagem válida.',
            'images.*.mimes' => 'As fotos devem estar nos formatos JPG, PNG, WEBP, AVIF ou GIF.',
            'images.*.max' => 'Cada foto pode ter no máximo 25MB.',
            'image_urls.*.url' => 'Uma das URLs de imagem externa informadas não é um endereço válido (ex: https://...).',
            'colors.*.hex.required' => 'Informe o código de cor (hex) para todas as cores adicionadas.',
            'colors.*.hex.max' => 'O código de cor (hex) deve ter no máximo 7 caracteres (ex: #000000).',
            'weight.numeric' => 'O peso deve ser um valor numérico válido.',
            'height.numeric' => 'A altura deve ser um valor numérico válido.',
            'width.numeric' => 'A largura deve ser um valor numérico válido.',
            'length.numeric' => 'O comprimento deve ser um valor numérico válido.',
        ];
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->validationRules(), $this->validationMessages());

        // Default box dimensions if not provided (0.8kg, 34cm x 22cm x 12cm)
        $weight = !empty($validated['weight']) ? (float) $validated['weight'] : 0.8;
        $height = !empty($validated['height']) ? (float) $validated['height'] : 12.0;
        $width = !empty($validated['width']) ? (float) $validated['width'] : 22.0;
        $length = !empty($validated['length']) ? (float) $validated['length'] : 34.0;
        $stock = (int) ($validated['stock'] ?? 0);
        $comparePrice = (!empty($validated['compare_price']) && (float) $validated['compare_price'] > 0)
            ? $validated['compare_price']
            : null;

        // Process sizes array
        $sizes = $request->input('sizes', []);
        if (is_array($sizes)) {
            // Sort sizes numerically if possible
            usort($sizes, fn($a, $b) => is_numeric($a) && is_numeric($b) ? ($a <=> $b) : strcmp($a, $b));
        }

        $product = Product::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . rand(1000, 9999),
            'brand' => $validated['brand'] ?? null,
            'model_line' => $validated['model_line'] ?? null,
            'gender' => $validated['gender'] ?? 'Unissex',
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'compare_price' => $comparePrice,
            'stock' => $stock,
            'sizes' => $sizes,
            'material' => $validated['material'] ?? null,
            'sole_material' => $validated['sole_material'] ?? null,
            'weight' => $weight,
            'height' => $height,
            'width' => $width,
            'length' => $length,
            'technical_specifications' => $validated['technical_specifications'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $product->categories()->attach($request->categories);

        // Sync colors & variation inventory matrix FIRST so newly created colors have IDs
        $savedColors = $this->syncVariants($product, $sizes, $request->input('colors', []), $request->input('matrix', []), $stock);

        // Map images (including optional color assignment + automatic size optimization)
        $imageOptimizer = app(ImageOptimizationService::class);
        $imageOrder = $request->input('image_order', []);
        $imageColors = $request->input('image_colors', []);
        $files = $request->file('images', []);
        $urls = $request->input('image_urls', []);

        $resolveColorId = function (string $imgId) use ($imageColors, $savedColors): ?int {
            $rawIdx = $imageColors[$imgId] ?? null;
            if ($rawIdx === null || $rawIdx === '') {
                return null;
            }
            $idx = is_numeric($rawIdx) ? (int) $rawIdx : $rawIdx;
            return isset($savedColors[$idx]) ? $savedColors[$idx]->id : null;
        };

        if (!empty($imageOrder)) {
            $fileCounter = 0;
            $urlCounter = 0;

            foreach ($imageOrder as $id => $position) {
                $path = null;

                if (str_starts_with($id, 'file_')) {
                    if (isset($files[$fileCounter])) {
                        $path = $imageOptimizer->storeOptimized($files[$fileCounter], 'products', 1400, 1750, 82);
                        $fileCounter++;
                    }
                } elseif (str_starts_with($id, 'ext_')) {
                    if (isset($urls[$urlCounter])) {
                        $path = $urls[$urlCounter];
                        $urlCounter++;
                    }
                }

                if ($path) {
                    $product->images()->create([
                        'product_color_id' => $resolveColorId((string) $id),
                        'path' => $path,
                        'position' => (int) $position,
                        'is_main' => (int) $position === 0,
                    ]);
                }
            }
        } else {
            // Fallback when files or URLs are submitted without explicit image_order
            $pos = 0;
            foreach ($files as $file) {
                $path = $imageOptimizer->storeOptimized($file, 'products', 1400, 1750, 82);
                $product->images()->create([
                    'path' => $path,
                    'position' => $pos,
                    'is_main' => $pos === 0,
                ]);
                $pos++;
            }
            foreach ($urls as $url) {
                $product->images()->create([
                    'path' => $url,
                    'position' => $pos,
                    'is_main' => $pos === 0,
                ]);
                $pos++;
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'Produto cadastrado com sucesso!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product)
    {
        $product->load(['categories', 'images', 'colors', 'variants']);
        $categories = Category::all();
        return view('admin.products.edit', compact('product', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate($this->validationRules(), $this->validationMessages());

        $weight = !empty($validated['weight']) ? (float) $validated['weight'] : ($product->weight ?: 0.8);
        $height = !empty($validated['height']) ? (float) $validated['height'] : ($product->height ?: 12.0);
        $width = !empty($validated['width']) ? (float) $validated['width'] : ($product->width ?: 22.0);
        $length = !empty($validated['length']) ? (float) $validated['length'] : ($product->length ?: 34.0);
        $stock = (int) ($validated['stock'] ?? $product->stock ?? 0);
        $comparePrice = (!empty($validated['compare_price']) && (float) $validated['compare_price'] > 0)
            ? $validated['compare_price']
            : null;

        $sizes = $request->input('sizes', []);
        if (is_array($sizes)) {
            usort($sizes, fn($a, $b) => is_numeric($a) && is_numeric($b) ? ($a <=> $b) : strcmp($a, $b));
        }

        $product->update([
            'name' => $validated['name'],
            'brand' => $validated['brand'] ?? null,
            'model_line' => $validated['model_line'] ?? null,
            'gender' => $validated['gender'] ?? 'Unissex',
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'compare_price' => $comparePrice,
            'stock' => $stock,
            'sizes' => $sizes,
            'material' => $validated['material'] ?? null,
            'sole_material' => $validated['sole_material'] ?? null,
            'weight' => $weight,
            'height' => $height,
            'width' => $width,
            'length' => $length,
            'technical_specifications' => $validated['technical_specifications'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $product->categories()->sync($request->categories);

        // Sync colors & variation inventory matrix FIRST so newly added colors have IDs for images
        $savedColors = $this->syncVariants($product, $sizes, $request->input('colors', []), $request->input('matrix', []), $stock);

        // Sync images (including optional color assignment + automatic size optimization)
        $imageOptimizer = app(ImageOptimizationService::class);
        $imageOrder = $request->input('image_order', []);
        $imageColors = $request->input('image_colors', []);
        $files = $request->file('images', []);
        $urls = $request->input('image_urls', []);

        $resolveColorId = function (string $imgId) use ($imageColors, $savedColors): ?int {
            $rawIdx = $imageColors[$imgId] ?? null;
            if ($rawIdx === null || $rawIdx === '') {
                return null;
            }
            $idx = is_numeric($rawIdx) ? (int) $rawIdx : $rawIdx;
            return isset($savedColors[$idx]) ? $savedColors[$idx]->id : null;
        };

        $currentImages = $product->images()->get();
        $orderIds = array_map('strval', array_keys($imageOrder));

        foreach ($currentImages as $existingImage) {
            if (!in_array((string) $existingImage->id, $orderIds, true)) {
                $existingImage->delete();
            }
        }

        $fileCounter = 0;
        $urlCounter = 0;

        foreach ($imageOrder as $id => $position) {
            $colorId = $resolveColorId((string) $id);

            if (str_starts_with($id, 'file_')) {
                if (isset($files[$fileCounter])) {
                    $path = $imageOptimizer->storeOptimized($files[$fileCounter], 'products', 1400, 1750, 82);
                    $product->images()->create([
                        'product_color_id' => $colorId,
                        'path' => $path,
                        'position' => (int) $position,
                        'is_main' => (int) $position === 0,
                    ]);
                    $fileCounter++;
                }
            } elseif (str_starts_with($id, 'ext_')) {
                if (isset($urls[$urlCounter])) {
                    $product->images()->create([
                        'product_color_id' => $colorId,
                        'path' => $urls[$urlCounter],
                        'position' => (int) $position,
                        'is_main' => (int) $position === 0,
                    ]);
                    $urlCounter++;
                }
            } else {
                $img = $product->images()->find($id);
                if ($img) {
                    $img->update([
                        'product_color_id' => $colorId,
                        'position' => (int) $position,
                        'is_main' => (int) $position === 0,
                    ]);
                }
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'Produto atualizado com sucesso!');
    }

    /**
     * Synchronize product colors and variation inventory matrix.
     *
     * @return array<int|string, \App\Models\ProductColor>
     */
    protected function syncVariants(Product $product, array $sizes, array $submittedColors, array $matrixData, int $fallbackStock = 0): array
    {
        $existingColors = $product->colors()->get();
        $savedColors = [];
        $keepColorIds = [];

        // 1. Process and synchronize colors without blind deletion to maintain referential integrity
        foreach ($submittedColors as $index => $colorData) {
            if (empty($colorData['hex'])) {
                continue;
            }

            $name = trim($colorData['name'] ?? '') ?: 'Cor ' . ($index + 1);
            $hex = $colorData['hex'];

            $colorModel = $existingColors->whereNotIn('id', $keepColorIds)->first(function ($c) use ($name, $hex) {
                return $c->color_name === $name || $c->hex_code === $hex;
            });

            if ($colorModel) {
                $colorModel->update(['color_name' => $name, 'hex_code' => $hex]);
            } else {
                $colorModel = $product->colors()->create(['color_name' => $name, 'hex_code' => $hex]);
            }

            $keepColorIds[] = $colorModel->id;
            $savedColors[$index] = $colorModel;
        }

        // Delete colors removed by admin
        $product->colors()->whereNotIn('id', $keepColorIds)->delete();

        // 2. Synchronize variations matrix
        $validVariantIds = [];
        $totalStock = 0;

        if (empty($savedColors)) {
            $defaultColor = $product->colors()->create([
                'hex_code' => '#000000',
                'color_name' => 'Padrão',
            ]);
            $savedColors[0] = $defaultColor;
        }

        if (empty($sizes)) {
            $sizes = ['Único'];
        }

        foreach ($savedColors as $colorIndex => $colorModel) {
            foreach ($sizes as $size) {
                $size = (string) $size;
                $colorName = $colorModel->color_name ?: $colorModel->hex_code;

                $hasSubmittedQty = isset($matrixData[$colorIndex][$size]) || isset($matrixData[$colorName][$size]);
                $qty = null;
                if (isset($matrixData[$colorIndex][$size])) {
                    $qty = max(0, (int) $matrixData[$colorIndex][$size]);
                } elseif (isset($matrixData[$colorName][$size])) {
                    $qty = max(0, (int) $matrixData[$colorName][$size]);
                }

                $variant = $product->variants()
                    ->where('size', $size)
                    ->where(function ($q) use ($colorModel, $colorName) {
                        $q->where('product_color_id', $colorModel->id)
                          ->orWhere('color_name', $colorName);
                    })
                    ->first();

                if ($variant) {
                    $targetQty = $hasSubmittedQty ? $qty : (int) $variant->stock;
                    if ($hasSubmittedQty && (int) $variant->stock !== $targetQty) {
                        $variant->setStock($targetQty, 'Ajuste manual via painel administrativo', auth()->id());
                    }
                    $variant->update([
                        'product_color_id' => $colorModel->id,
                        'color_name' => $colorName,
                        'color_hex' => $colorModel->hex_code,
                    ]);
                } else {
                    $initialStock = $hasSubmittedQty ? $qty : 0;
                    $variant = $product->variants()->create([
                        'product_color_id' => $colorModel->id,
                        'color_name' => $colorName,
                        'color_hex' => $colorModel->hex_code,
                        'size' => $size,
                        'stock' => 0,
                        'sku' => ($product->sku ? "{$product->sku}-{$size}-" . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $colorName), 0, 3)) : null),
                    ]);

                    if ($initialStock > 0) {
                        $variant->recordMovement('initial_entry', $initialStock, 'Estoque inicial da variação cadastrado no painel', null, auth()->id());
                    }
                }

                $totalStock += (int) $variant->stock;
                $validVariantIds[] = $variant->id;
            }
        }

        // Clean up or zero out variants no longer in active sizes/colors
        $orphanedVariants = $product->variants()->whereNotIn('id', $validVariantIds)->get();
        foreach ($orphanedVariants as $orphan) {
            $hasOrders = \App\Models\OrderItem::where('product_variant_id', $orphan->id)->exists();
            if ($hasOrders) {
                if ($orphan->stock > 0) {
                    $orphan->setStock(0, 'Variação desativada do produto pelo administrador', auth()->id());
                }
            } else {
                $orphan->delete();
            }
        }

        // 3. Keep total product stock aligned
        $product->update(['stock' => $totalStock]);

        return $savedColors;
    }

    /**
     * Reset the catalog: either restores default seed catalog or wipes all products to 0.
     */
    public function resetCatalog(Request $request)
    {
        $code = trim((string) $request->input('confirmation_code', ''));
        if ($code !== 'MARRA') {
            return redirect()->route('admin.products.index')
                ->with('error', 'Senha de segurança incorreta! Reset do catálogo não autorizado.');
        }

        $resetType = $request->input('reset_type', 'default'); // 'default' ou 'empty'

        try {
            Schema::disableForeignKeyConstraints();
            DB::table('order_items')->delete();
            DB::table('stock_movements')->delete();
            DB::table('product_images')->delete();
            DB::table('product_variants')->delete();
            DB::table('product_colors')->delete();
            DB::table('category_product')->delete();
            DB::table('products')->delete();
            Schema::enableForeignKeyConstraints();

            if ($resetType === 'empty') {
                return redirect()->route('admin.products.index')
                    ->with('success', 'Catálogo de produtos zerado com sucesso! Todos os produtos foram removidos.');
            }

            $seeder = new AirsoftPescaCatalogSeeder();
            $seeder->run();

            return redirect()->route('admin.products.index')
                ->with('success', 'Catálogo padrão restaurado com sucesso! Os 24 itens de demonstração foram recarregados.');
        } catch (\Throwable $e) {
            Schema::enableForeignKeyConstraints();
            \Illuminate\Support\Facades\Log::error('Erro ao resetar catálogo de produtos: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return redirect()->route('admin.products.index')
                ->with('error', 'Falha ao processar reset do catálogo: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('admin.products.index')->with('success', 'Produto removido com sucesso!');
    }
}
