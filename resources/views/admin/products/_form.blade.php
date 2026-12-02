@php
    $isEdit = ($mode ?? 'create') === 'edit' && isset($product);
    $alpineFn = $isEdit ? 'productEditForm' : 'productForm';
    $formAction = $isEdit ? route('admin.products.update', $product) : route('admin.products.store');

    $selectedCategoryIds = array_map(
        'strval',
        old('categories', $isEdit ? $product->categories->pluck('id')->all() : [])
    );

    $initialName = old('name', $isEdit ? $product->name : '');
    $initialBrand = old('brand', $isEdit ? ($product->brand ?? '') : '');
    $initialModelLine = old('model_line', $isEdit ? ($product->model_line ?? '') : '');
    $initialGender = old('gender', $isEdit ? ($product->gender ?? 'Unissex') : 'Unissex') ?: 'Unissex';
    $initialDescription = old('description', $isEdit ? ($product->description ?? '') : '');
    $initialMaterial = old('material', $isEdit ? ($product->material ?? '') : '');
    $initialSoleMaterial = old('sole_material', $isEdit ? ($product->sole_material ?? '') : '');
    $initialTechSpecs = old('technical_specifications', $isEdit ? ($product->technical_specifications ?? '') : '');

    $rawOldPrice = old('price');
    if (session()->hasOldInput()) {
        $initialPrice = ($rawOldPrice !== null && $rawOldPrice !== '') ? (float) $rawOldPrice : '';
    } else {
        $initialPrice = $isEdit ? (float) $product->price : '';
    }

    $rawOldCompare = old('compare_price');
    if (session()->hasOldInput()) {
        $initialComparePrice = ($rawOldCompare !== null && $rawOldCompare !== '') ? (float) $rawOldCompare : '';
    } else {
        $initialComparePrice = ($isEdit && $product->compare_price !== null && (float) $product->compare_price > 0)
            ? (float) $product->compare_price
            : '';
    }

    $initialIsActive = (bool) old('is_active', $isEdit ? $product->is_active : true);

    $rawOldSizes = old('sizes');
    if (is_array($rawOldSizes) && count($rawOldSizes) > 0) {
        $initialSizes = array_values($rawOldSizes);
    } elseif ($isEdit && is_array($product->sizes) && count($product->sizes) > 0) {
        $initialSizes = array_values($product->sizes);
    } else {
        $initialSizes = ['Único'];
    }

    $rawOldColors = old('colors');
    if (is_array($rawOldColors) && count($rawOldColors) > 0) {
        $initialColors = array_values(array_map(fn($c) => [
            'hex' => $c['hex'] ?? '#000000',
            'name' => $c['name'] ?? '',
        ], $rawOldColors));
    } elseif ($isEdit && $product->colors->count() > 0) {
        $initialColors = $product->colors->map(fn($c) => [
            'hex' => $c->hex_code,
            'name' => $c->color_name,
        ])->values()->all();
    } else {
        $initialColors = [['hex' => '#000000', 'name' => 'Preto']];
    }

    $defaultMatrix = [0 => ['Único' => 5]];
    $colorIdToIndex = [];
    if ($isEdit) {
        $defaultMatrix = [];
        $savedColorsList = $product->colors->values();
        foreach ($savedColorsList as $cIdx => $cModel) {
            $colorIdToIndex[$cModel->id] = (string) $cIdx;
            $defaultMatrix[$cIdx] = [];
            foreach ($product->variants as $var) {
                if (
                    $var->product_color_id == $cModel->id ||
                    $var->color_name == $cModel->color_name ||
                    $var->color_hex == $cModel->hex_code
                ) {
                    $defaultMatrix[$cIdx][$var->size] = (int) $var->stock;
                }
            }
        }
    }
    $rawOldMatrix = old('matrix');
    $initialMatrix = (is_array($rawOldMatrix) && count($rawOldMatrix) > 0) ? $rawOldMatrix : $defaultMatrix;

    $rawOldImageColors = old('image_colors', []);
    $initialImages = $isEdit
        ? $product->images->sortBy('position')->values()->map(function ($img) use ($colorIdToIndex, $rawOldImageColors) {
            $idStr = (string) $img->id;
            $mappedColorIdx = array_key_exists($idStr, $rawOldImageColors)
                ? (string) ($rawOldImageColors[$idStr] ?? '')
                : ($img->product_color_id && isset($colorIdToIndex[$img->product_color_id]) ? $colorIdToIndex[$img->product_color_id] : '');

            return [
                'id' => $idStr,
                'preview' => str_starts_with($img->path, 'http') ? $img->path : asset('storage/' . $img->path),
                'type' => 'existing',
                'colorIndex' => $mappedColorIdx,
            ];
        })->all()
        : [];

    $initialWeight = old('weight') !== null && old('weight') !== ''
        ? (float) old('weight')
        : (float) ($isEdit && $product->weight ? $product->weight : 0.5);
    $initialHeight = old('height') !== null && old('height') !== ''
        ? (float) old('height')
        : (float) ($isEdit && $product->height ? $product->height : 12);
    $initialWidth = old('width') !== null && old('width') !== ''
        ? (float) old('width')
        : (float) ($isEdit && $product->width ? $product->width : 20);
    $initialLength = old('length') !== null && old('length') !== ''
        ? (float) old('length')
        : (float) ($isEdit && $product->length ? $product->length : 25);
@endphp

<div class="max-w-7xl mx-auto pb-24 lg:pb-12 space-y-6" x-data="{{ $alpineFn }}()">

    {{-- TOP HEADER BAR --}}
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-4 sm:p-6 border border-slate-200/80 dark:border-slate-800 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                <a href="{{ route('admin.products.index') }}"
                    class="size-11 rounded-2xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center transition-all shrink-0"
                    title="Voltar para lista de produtos">
                    <span class="material-symbols-outlined">arrow_back</span>
                </a>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-primary/10 text-primary text-[10px] font-black uppercase tracking-wider">
                            <span class="material-symbols-outlined text-xs">{{ $isEdit ? 'edit_square' : 'add_box' }}</span>
                            {{ $isEdit ? 'Produto #' . $product->id : 'Novo Cadastro' }}
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                            :class="isReadyToSave ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300'">
                            <span class="size-1.5 rounded-full" :class="isReadyToSave ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                            <span x-text="isReadyToSave ? 'Pronto para salvar' : `${completedChecklistCount}/${checklistItems.length} itens essenciais`"></span>
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight truncate">
                        {{ $isEdit ? 'Editar Produto' : 'Cadastrar Novo Produto' }}
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5">
                        {{ $isEdit ? 'Atualize fotos, preço, variações de estoque e especificações técnicas.' : 'Preencha os campos essenciais abaixo e acompanhe a pré-visualização ao lado.' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                @if($isEdit)
                    <a href="{{ route('product.show', $product->slug) }}" target="_blank"
                        class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-bold transition-all flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base">open_in_new</span>
                        <span class="hidden sm:inline">Ver na Loja</span>
                    </a>
                @endif
                <a href="{{ route('admin.products.index') }}"
                    class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 text-xs font-bold transition-all">
                    Cancelar
                </a>
                <button type="button" @click="validateAndSubmit()" :disabled="submitting"
                    :class="submitting ? 'opacity-70 cursor-wait' : 'hover:opacity-95 active:scale-[0.98]'"
                    class="px-5 py-2.5 rounded-xl bg-primary text-white text-xs sm:text-sm font-black shadow-lg shadow-primary/25 transition-all flex items-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-lg" :class="submitting ? 'animate-spin' : ''" x-text="submitting ? 'sync' : 'check_circle'"></span>
                    <span x-text="submitting ? 'Salvando...' : '{{ $isEdit ? 'Salvar Alterações' : 'Publicar Produto' }}'"></span>
                </button>
            </div>
        </div>

        {{-- QUICK SECTION JUMP BAR --}}
        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center gap-2 overflow-x-auto custom-scrollbar pb-0.5">
            <button type="button" @click="scrollToSection('sec-info')"
                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/80 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200/70 dark:border-slate-700/70 cursor-pointer">
                <span class="material-symbols-outlined text-sm" :class="name.trim() ? 'text-emerald-500' : 'text-slate-400'" x-text="name.trim() ? 'check_circle' : 'edit_note'"></span>
                <span>1. Informações</span>
            </button>
            <button type="button" @click="scrollToSection('sec-media')"
                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/80 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200/70 dark:border-slate-700/70 cursor-pointer">
                <span class="material-symbols-outlined text-sm" :class="images.length > 0 ? 'text-emerald-500' : 'text-slate-400'" x-text="images.length > 0 ? 'check_circle' : 'photo_library'"></span>
                <span>2. Fotos</span>
                <span class="px-1.5 py-0.5 rounded-md bg-slate-200/70 dark:bg-slate-700 text-[10px] font-black" x-text="images.length"></span>
            </button>
            <button type="button" @click="scrollToSection('sec-variants')"
                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/80 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200/70 dark:border-slate-700/70 cursor-pointer">
                <span class="material-symbols-outlined text-sm" :class="(selectedSizes.length > 0 && colors.length > 0) ? 'text-emerald-500' : 'text-slate-400'" x-text="(selectedSizes.length > 0 && colors.length > 0) ? 'check_circle' : 'grid_view'"></span>
                <span>3. Variações & Estoque</span>
                <span class="px-1.5 py-0.5 rounded-md bg-primary/10 text-primary text-[10px] font-black" x-text="totalMatrixStock + ' un.'"></span>
            </button>
            <button type="button" @click="scrollToSection('sec-specs')"
                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/80 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200/70 dark:border-slate-700/70 cursor-pointer">
                <span class="material-symbols-outlined text-sm text-slate-400">tune</span>
                <span>4. Ficha Técnica</span>
            </button>
            <button type="button" @click="scrollToSection('sec-pricing')"
                class="lg:hidden shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/80 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200/70 dark:border-slate-700/70 cursor-pointer">
                <span class="material-symbols-outlined text-sm" :class="hasValidPrice ? 'text-emerald-500' : 'text-slate-400'" x-text="hasValidPrice ? 'check_circle' : 'payments'"></span>
                <span>5. Preço & Categorias</span>
            </button>
        </div>
    </div>

    {{-- SERVER VALIDATION ALERTS --}}
    @if ($errors->any())
        <div id="serverErrorAlert" class="p-4 sm:p-5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border-2 border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="size-9 rounded-xl bg-rose-100 dark:bg-rose-900/50 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl">error</span>
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-sm font-black uppercase tracking-wider text-rose-800 dark:text-rose-200">
                        Não foi possível {{ $isEdit ? 'atualizar' : 'cadastrar' }} o produto. Corrija os itens abaixo:
                    </h3>
                    <ul class="list-disc list-inside text-xs font-bold space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 sm:p-5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border-2 border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 shadow-sm flex items-center gap-3">
            <span class="material-symbols-outlined text-rose-600 dark:text-rose-400 text-2xl shrink-0">error</span>
            <p class="text-xs sm:text-sm font-bold">{{ session('error') }}</p>
        </div>
    @endif

    {{-- CLIENT VALIDATION ALERT --}}
    <div x-ref="clientErrorAlert" x-show="clientErrors.length > 0" x-cloak x-transition
        class="p-4 sm:p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border-2 border-amber-300 dark:border-amber-700/60 text-amber-900 dark:text-amber-200 shadow-sm">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="size-9 rounded-xl bg-amber-100 dark:bg-amber-900/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl">warning</span>
                </div>
                <div class="space-y-1.5">
                    <h3 class="text-sm font-black uppercase tracking-wider text-amber-900 dark:text-amber-100">
                        Faltam alguns itens obrigatórios para salvar:
                    </h3>
                    <ul class="space-y-1.5 text-xs font-bold">
                        <template x-for="(err, idx) in clientErrors" :key="idx">
                            <li class="flex items-center gap-2">
                                <span class="size-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                <span x-text="typeof err === 'string' ? err : err.message"></span>
                                <template x-if="typeof err === 'object' && err.target">
                                    <button type="button" @click="scrollToSection(err.target, err.focus)"
                                        class="underline text-amber-800 dark:text-amber-300 hover:text-amber-950 font-black ml-1 cursor-pointer">
                                        Ir para campo →
                                    </button>
                                </template>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
            <button type="button" @click="clientErrors = []" class="text-amber-600 hover:text-amber-800 p-1 rounded-lg cursor-pointer">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>
    </div>

    <form id="productFormTag" x-ref="productFormRef" action="{{ $formAction }}" method="POST" enctype="multipart/form-data" class="space-y-6" novalidate @submit.prevent="validateAndSubmit($event)">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- ====================================================== --}}
            {{-- LEFT / MAIN COLUMN (8/12)                              --}}
            {{-- ====================================================== --}}
            <div class="lg:col-span-8 space-y-6">

                {{-- SECTION 1: INFORMAÇÕES BÁSICAS --}}
                <section id="sec-info" class="scroll-mt-24 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-5 sm:px-7 py-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/60 dark:bg-slate-800/30">
                        <div class="flex items-center gap-3">
                            <div class="size-10 rounded-2xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-xl">inventory_2</span>
                            </div>
                            <div>
                                <h2 class="text-base font-black text-slate-900 dark:text-white leading-tight">Informações Básicas</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Título chamativo, marca e descrição que convencem o cliente.</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider"
                            :class="name.trim() ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'">
                            <span x-text="name.trim() ? 'OK' : 'Obrigatório'"></span>
                        </span>
                    </div>

                    <div class="p-5 sm:p-7 space-y-5">
                        {{-- Nome do Produto --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="input-product-name" class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                    Nome do Produto <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[11px] font-mono text-slate-400" x-text="`${name.length}/255`"></span>
                            </div>
                            <input id="input-product-name" type="text" name="name" x-model="name" value="{{ $initialName }}" maxlength="255" required
                                class="w-full bg-slate-50/80 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 rounded-2xl focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all font-bold py-3.5 px-4 border-2 text-base text-slate-900 dark:text-white placeholder:font-normal placeholder:text-slate-400"
                                placeholder="Ex: Rifle Airsoft M4A1 Full Metal, Barraca Indy 4P, Camiseta Dry Fit...">
                            @error('name') <p class="mt-1.5 text-xs text-rose-500 font-bold flex items-center gap-1"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p> @enderror
                        </div>

                        {{-- Marca + Linha/Coleção --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="input-product-brand" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                                    Marca / Fabricante
                                </label>
                                <input id="input-product-brand" type="text" name="brand" x-model="brand" list="brands-list"
                                    class="w-full bg-slate-50/80 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 rounded-2xl focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all font-semibold py-3 px-4 border-2 text-sm text-slate-900 dark:text-white placeholder:font-normal placeholder:text-slate-400"
                                    placeholder="Ex: Cyma, Rossi, Nautika, Shimano, Nike...">
                                <datalist id="brands-list">
                                    <option value="Cyma">
                                    <option value="Rossi">
                                    <option value="Nautika">
                                    <option value="Shimano">
                                    <option value="Invictus">
                                    <option value="Coleman">
                                    <option value="Guepardo">
                                    <option value="Marine Sports">
                                    <option value="Daiwa">
                                    <option value="Taurus">
                                    <option value="Nike">
                                    <option value="Adidas">
                                    <option value="Asics">
                                    <option value="Olympikus">
                                </datalist>
                            </div>

                            <div>
                                <label for="input-product-model" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                                    Linha / Coleção / Modelo
                                </label>
                                <input id="input-product-model" type="text" name="model_line" value="{{ $initialModelLine }}"
                                    class="w-full bg-slate-50/80 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 rounded-2xl focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all font-semibold py-3 px-4 border-2 text-sm text-slate-900 dark:text-white placeholder:font-normal placeholder:text-slate-400"
                                    placeholder="Ex: Tático, Aventura, Pro Series...">
                            </div>
                        </div>

                        {{-- Gênero / Público-Alvo --}}
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-2">
                                Público-Alvo / Gênero
                            </label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                @foreach([
                                    ['value' => 'Unissex', 'icon' => 'groups'],
                                    ['value' => 'Masculino', 'icon' => 'man'],
                                    ['value' => 'Feminino', 'icon' => 'woman'],
                                    ['value' => 'Infantil', 'icon' => 'child_care'],
                                ] as $gOpt)
                                    <label class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl border-2 cursor-pointer transition-all text-xs font-bold select-none"
                                        :class="gender === '{{ $gOpt['value'] }}'
                                            ? 'border-primary bg-primary/10 text-primary shadow-sm'
                                            : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:border-slate-300 dark:hover:border-slate-600 bg-slate-50/50 dark:bg-slate-800/50'">
                                        <input type="radio" name="gender" value="{{ $gOpt['value'] }}" class="hidden" x-model="gender">
                                        <span class="material-symbols-outlined text-base">{{ $gOpt['icon'] }}</span>
                                        <span>{{ $gOpt['value'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        {{-- Descrição --}}
                        <div>
                            <label for="input-product-description" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                                Descrição Completa
                            </label>
                            <textarea id="input-product-description" name="description" rows="4"
                                class="w-full bg-slate-50/80 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 rounded-2xl focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all font-medium p-4 border-2 text-sm text-slate-900 dark:text-white placeholder:text-slate-400 leading-relaxed"
                                placeholder="Conte os benefícios, diferenciais, itens inclusos na embalagem e recomendações de uso...">{{ $initialDescription }}</textarea>
                        </div>
                    </div>
                </section>

                {{-- SECTION 2: GALERIA DE FOTOS --}}
                <section id="sec-media" class="scroll-mt-24 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-5 sm:px-7 py-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/60 dark:bg-slate-800/30">
                        <div class="flex items-center gap-3">
                            <div class="size-10 rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-xl">photo_library</span>
                            </div>
                            <div>
                                <h2 class="text-base font-black text-slate-900 dark:text-white leading-tight">
                                    Fotos do Produto <span class="text-rose-500">*</span>
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">A 1ª foto será a capa principal na vitrine. Arraste ou clique para escolher a capa.</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-black"
                            :class="images.length > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300'">
                            <span x-text="images.length"></span> <span x-text="images.length === 1 ? 'foto' : 'fotos'"></span>
                        </span>
                    </div>

                    <div class="p-5 sm:p-7 space-y-5">
                        {{-- Seletor Rápido: Vincular Próximas Fotos a uma Cor --}}
                        <div x-show="colors.length > 0" class="p-4 rounded-2xl bg-slate-50/90 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/70 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[11px] font-black uppercase tracking-wider text-slate-600 dark:text-slate-300 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-sm text-purple-600">palette</span>
                                    Vincular próximas fotos à cor:
                                </span>
                                <span class="text-[10px] font-medium text-slate-400">
                                    Opcional — cores sem foto própria mantêm a galeria atual na loja
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="uploadColorIndex = ''"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border-2 transition-all cursor-pointer"
                                    :class="uploadColorIndex === ''
                                        ? 'border-primary bg-primary/10 text-primary shadow-sm'
                                        : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:border-slate-300'">
                                    <span class="material-symbols-outlined text-sm">collections</span>
                                    <span>Todas as cores (Geral)</span>
                                    <span class="px-1.5 py-0.5 rounded-md bg-slate-200/70 dark:bg-slate-800 text-[10px] font-black" x-text="countImagesForColor('')"></span>
                                </button>

                                <template x-for="(cObj, cIdx) in colors" :key="'upload_col_' + cIdx">
                                    <button type="button" @click="uploadColorIndex = String(cIdx)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border-2 transition-all cursor-pointer"
                                        :class="uploadColorIndex === String(cIdx)
                                            ? 'border-primary bg-primary/10 text-primary shadow-sm'
                                            : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:border-slate-300'">
                                        <span class="size-3.5 rounded-full border border-slate-300 dark:border-slate-600 shadow-inner shrink-0"
                                            :style="`background-color: ${cObj.hex}`"></span>
                                        <span x-text="cObj.name || ('Cor ' + (cIdx + 1))"></span>
                                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black"
                                            :class="countImagesForColor(String(cIdx)) > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-200/70 dark:bg-slate-800 text-slate-500'"
                                            x-text="countImagesForColor(String(cIdx))"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Drag & Drop Upload Zone --}}
                        <div class="group border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-primary hover:bg-primary/[0.03] rounded-2xl p-6 sm:p-8 text-center cursor-pointer transition-all relative"
                            @dragover.prevent="$el.classList.add('border-primary', 'bg-primary/5', 'scale-[1.01]')"
                            @dragleave.prevent="$el.classList.remove('border-primary', 'bg-primary/5', 'scale-[1.01]')"
                            @drop.prevent="$el.classList.remove('border-primary', 'bg-primary/5', 'scale-[1.01]'); handleFileUpload($event)">
                            <input type="file" multiple accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                @change="handleFileUpload($event)">
                            <div class="size-14 rounded-2xl bg-slate-100 dark:bg-slate-800 group-hover:bg-primary/10 group-hover:text-primary text-slate-400 flex items-center justify-center mx-auto mb-3 transition-colors">
                                <span class="material-symbols-outlined text-3xl">cloud_upload</span>
                            </div>
                            <p class="text-sm font-black text-slate-800 dark:text-slate-200">
                                <span x-show="uploadColorIndex === ''">Clique para selecionar ou arraste suas fotos aqui</span>
                                <span x-show="uploadColorIndex !== ''" x-cloak>
                                    Enviar fotos para a cor: <span class="text-primary" x-text="getColorLabel(uploadColorIndex)"></span>
                                </span>
                            </p>
                            <p class="text-xs text-slate-400 mt-1">
                                Compressão automática para WebP (reduz o tamanho em MB) • Ideal 4:5 • Até 25MB por foto
                            </p>
                            <div x-show="compressingCount > 0" x-cloak class="mt-3 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 text-primary text-xs font-bold">
                                <span class="material-symbols-outlined text-sm animate-spin">sync</span>
                                <span>Otimizando <span x-text="compressingCount"></span> foto(s)...</span>
                            </div>
                        </div>

                        {{-- Adicionar por Link Externo --}}
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <div class="relative flex-1">
                                <span class="material-symbols-outlined text-slate-400 text-lg absolute left-3.5 top-1/2 -translate-y-1/2">link</span>
                                <input type="text" x-model="externalUrl" @keydown.enter.prevent="addExternalImage()"
                                    placeholder="Ou cole o link de uma imagem da internet (https://...)"
                                    class="w-full bg-slate-50/80 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 rounded-xl pl-10 pr-4 py-2.5 text-xs font-mono focus:ring-2 focus:ring-primary/30 focus:border-primary border text-slate-900 dark:text-white placeholder:font-sans placeholder:text-slate-400">
                            </div>
                            <button type="button" @click="addExternalImage()"
                                class="px-4 py-2.5 bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-colors flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                                <span class="material-symbols-outlined text-base">add_link</span>
                                <span>Adicionar URL</span>
                            </button>
                        </div>

                        @if ($errors->has('images') || $errors->has('images.*') || $errors->has('image_urls.*'))
                            <div class="p-3.5 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 rounded-xl text-xs text-rose-600 dark:text-rose-400 font-bold space-y-1">
                                @foreach ($errors->get('images') as $msg) <p>{{ $msg }}</p> @endforeach
                                @foreach ($errors->get('images.*') as $msgs) @foreach ((array) $msgs as $msg) <p>{{ $msg }}</p> @endforeach @endforeach
                                @foreach ($errors->get('image_urls.*') as $msgs) @foreach ((array) $msgs as $msg) <p>{{ $msg }}</p> @endforeach @endforeach
                            </div>
                        @endif

                        {{-- Grid de Previews Reordenável --}}
                        <div x-show="images.length > 0" class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                                <span class="flex items-center gap-1.5 font-semibold">
                                    <span class="material-symbols-outlined text-sm text-primary">drag_indicator</span>
                                    Arraste para reordenar ou escolha a cor de cada foto abaixo da miniatura
                                </span>
                            </div>

                            <div x-ref="sortableContainer" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5">
                                <template x-for="(img, index) in images" :key="img.id">
                                    <div class="rounded-2xl overflow-hidden border-2 group shadow-sm bg-white dark:bg-slate-800 transition-all flex flex-col"
                                        :class="index === 0 ? 'border-primary ring-2 ring-primary/20' : 'border-slate-200 dark:border-slate-700 hover:border-slate-300'">
                                        {{-- Image Container (4:5) --}}
                                        <div class="relative aspect-[4/5] w-full overflow-hidden bg-slate-100 dark:bg-slate-800 cursor-move">
                                            <img :src="img.preview" class="w-full h-full object-cover object-center" alt="Preview do produto">

                                            {{-- Top Left Badge --}}
                                            <div x-show="index === 0" class="absolute top-2 left-2 px-2 py-0.5 bg-primary text-white text-[10px] font-black uppercase rounded-lg shadow-md flex items-center gap-1">
                                                <span class="material-symbols-outlined text-xs">star</span>
                                                Capa
                                            </div>
                                            <div x-show="index > 0" class="absolute top-2 left-2 px-2 py-0.5 bg-slate-900/75 text-white text-[10px] font-bold rounded-lg backdrop-blur-sm">
                                                #<span x-text="index + 1"></span>
                                            </div>

                                            {{-- Delete Button --}}
                                            <button type="button" @click.stop="removeImage(index)"
                                                class="absolute top-2 right-2 size-7 bg-rose-500/90 hover:bg-rose-600 text-white rounded-lg flex items-center justify-center sm:opacity-0 sm:group-hover:opacity-100 transition-all shadow-md cursor-pointer"
                                                title="Remover foto">
                                                <span class="material-symbols-outlined text-sm">delete</span>
                                            </button>

                                            {{-- Make Cover Quick Button --}}
                                            <button type="button" x-show="index > 0" @click.stop="makeCoverImage(index)"
                                                class="absolute bottom-2 inset-x-2 py-1 px-2 bg-slate-900/80 hover:bg-primary text-white text-[10px] font-bold rounded-lg backdrop-blur-sm sm:opacity-0 sm:group-hover:opacity-100 transition-all text-center cursor-pointer">
                                                Definir como Capa
                                            </button>

                                            {{-- Size Reduction Pill (for freshly uploaded compressed images) --}}
                                            <div x-show="img.sizeInfo" x-cloak
                                                class="absolute bottom-2 left-2 right-2 pointer-events-none sm:group-hover:opacity-0 transition-opacity flex justify-start">
                                                <span class="px-1.5 py-0.5 rounded-md bg-emerald-600/90 text-white text-[9px] font-bold backdrop-blur-sm shadow-sm truncate" x-text="img.sizeInfo"></span>
                                            </div>
                                        </div>

                                        {{-- Per-Photo Color Selector --}}
                                        <div class="p-2 bg-slate-50 dark:bg-slate-900/80 border-t border-slate-100 dark:border-slate-700/80 flex items-center gap-1.5">
                                            <span class="size-3.5 rounded-full border border-slate-300 dark:border-slate-600 shrink-0"
                                                :style="getColorHex(img.colorIndex) ? `background-color: ${getColorHex(img.colorIndex)}` : 'background: conic-gradient(#ef4444, #f59e0b, #10b981, #3b82f6, #8b5cf6, #ef4444)'"
                                                :title="getColorLabel(img.colorIndex)"></span>
                                            <select
                                                :value="String(img.colorIndex ?? '')"
                                                @change="img.colorIndex = $event.target.value"
                                                @mousedown.stop
                                                class="flex-1 min-w-0 bg-transparent border-none py-0.5 pl-0 pr-5 text-[11px] font-bold text-slate-700 dark:text-slate-200 focus:ring-0 truncate cursor-pointer">
                                                <option value="" :selected="String(img.colorIndex ?? '') === ''">Todas as cores</option>
                                                <template x-for="(cObj, cIdx) in colors" :key="'img_col_' + img.id + '_' + cIdx">
                                                    <option :value="String(cIdx)" :selected="String(img.colorIndex ?? '') === String(cIdx)" x-text="cObj.name || ('Cor ' + (cIdx + 1))"></option>
                                                </template>
                                            </select>
                                        </div>

                                        <input type="hidden" :name="`image_order[${img.id}]`" :value="index">
                                        <input type="hidden" :name="`image_colors[${img.id}]`" :value="img.colorIndex ?? ''">
                                        <template x-if="img.type === 'url'">
                                            <input type="hidden" name="image_urls[]" :value="img.preview">
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Hidden file inputs container --}}
                        <div x-ref="fileInputs" class="hidden"></div>
                    </div>
                </section>

                {{-- SECTION 3: VARIAÇÕES (TAMANHOS + CORES + MATRIZ DE ESTOQUE) --}}
                <section id="sec-variants" class="scroll-mt-24 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-5 sm:px-7 py-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/60 dark:bg-slate-800/30">
                        <div class="flex items-center gap-3">
                            <div class="size-10 rounded-2xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-xl">grid_view</span>
                            </div>
                            <div>
                                <h2 class="text-base font-black text-slate-900 dark:text-white leading-tight">Grade de Tamanhos, Cores & Controle de Estoque por Variação</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Escolha as opções disponíveis e defina quantas unidades existem de cada combinação.</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-3 py-1 rounded-full bg-primary/10 text-primary text-xs font-black flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm">inventory_2</span>
                                <span x-text="totalMatrixStock"></span> unidades
                            </span>
                        </div>
                    </div>

                    <div class="p-5 sm:p-7 space-y-7">

                        {{-- SUB-BLOCO 3A: GRADE DE TAMANHOS / VARIAÇÕES --}}
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-2">
                                    <span class="size-5 rounded-md bg-amber-500/15 text-amber-600 flex items-center justify-center text-[11px] font-black">A</span>
                                    Grade de Tamanhos / Variações
                                </h3>
                                <span class="text-[11px] font-bold text-slate-400">
                                    <span x-text="selectedSizes.length"></span> selecionada(s)
                                </span>
                            </div>

                            {{-- Modelos Rápidos --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="setSizes(['Único'])"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800/60 text-xs font-bold transition-all cursor-pointer">
                                    📦 Tamanho Único
                                </button>
                                <button type="button" @click="setSizes(['P','M','G','GG'])"
                                    class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200/70 dark:border-blue-800/60 text-xs font-bold transition-all cursor-pointer">
                                    👕 Roupas (P–GG)
                                </button>
                                <button type="button" @click="setSizes(['38','39','40','41','42','43'])"
                                    class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200/70 dark:border-amber-800/60 text-xs font-bold transition-all cursor-pointer">
                                    👟 Calçados (38–43)
                                </button>
                                <button type="button" @click="setSizes(['0.20g','0.25g','0.28g','6mm'])"
                                    class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-bold transition-all cursor-pointer">
                                    🎯 Airsoft
                                </button>
                                <button type="button" @click="setSizes(['Manivela Direita','Manivela Esquerda'])"
                                    class="px-3 py-1.5 rounded-xl bg-cyan-50 hover:bg-cyan-100 dark:bg-cyan-950/40 text-cyan-800 dark:text-cyan-300 border border-cyan-200/70 dark:border-cyan-800/60 text-xs font-bold transition-all cursor-pointer">
                                    🎣 Pesca
                                </button>
                                <button type="button" @click="showAllSizePresets = !showAllSizePresets"
                                    class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 hover:bg-slate-50 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-bold transition-all inline-flex items-center gap-1 cursor-pointer">
                                    <span class="material-symbols-outlined text-sm" x-text="showAllSizePresets ? 'expand_less' : 'tune'"></span>
                                    <span x-text="showAllSizePresets ? 'Ocultar grade' : 'Mais tamanhos'"></span>
                                </button>
                            </div>

                            {{-- Chips das Variações Ativas + Input Personalizado --}}
                            <div class="p-4 rounded-2xl bg-slate-50/80 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/70 space-y-3">
                                <div class="flex flex-wrap items-center gap-2" x-show="selectedSizes.length > 0">
                                    <template x-for="size in selectedSizes" :key="'badge_' + size">
                                        <span class="inline-flex items-center gap-1.5 pl-3 pr-2 py-1.5 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-bold text-xs shadow-sm">
                                            <span x-text="size"></span>
                                            <button type="button" @click="toggleSize(size)" class="size-4 rounded-md hover:bg-rose-500 hover:text-white flex items-center justify-center transition-colors cursor-pointer" title="Remover">
                                                <span class="material-symbols-outlined text-xs">close</span>
                                            </button>
                                        </span>
                                    </template>
                                    <button type="button" @click="selectedSizes = []" x-show="selectedSizes.length > 1"
                                        class="text-[11px] font-bold text-rose-500 hover:text-rose-600 px-2 py-1 cursor-pointer">
                                        Limpar todas
                                    </button>
                                </div>

                                <p x-show="selectedSizes.length === 0" class="text-xs font-bold text-amber-600 dark:text-amber-400">
                                    Nenhuma variação ativa. Escolha um modelo acima ou digite uma opção abaixo.
                                </p>

                                {{-- Grade completa expansível --}}
                                <div x-show="showAllSizePresets" x-transition x-cloak class="pt-2 border-t border-slate-200/70 dark:border-slate-700/70">
                                    <div class="grid grid-cols-4 sm:grid-cols-6 md:grid-cols-8 gap-1.5">
                                        <template x-for="size in allSizes" :key="size">
                                            <button type="button" @click="toggleSize(size)"
                                                :class="selectedSizes.includes(size)
                                                    ? 'bg-primary text-white border-primary shadow-sm'
                                                    : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:border-primary/60'"
                                                class="py-1.5 px-1 rounded-lg text-center font-bold text-xs border transition-all cursor-pointer truncate">
                                                <span x-text="size"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                {{-- Adicionar variação personalizada --}}
                                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-1">
                                    <input type="text" x-model="customSizeInput" @keydown.enter.prevent="addCustomSize()"
                                        placeholder="Adicionar tamanho/opção personalizada (ex: GG, 44, 6mm, 4 Pessoas)..."
                                        class="flex-1 bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 rounded-xl px-3.5 py-2 text-xs font-semibold focus:ring-2 focus:ring-primary/30 focus:border-primary border text-slate-900 dark:text-white">
                                    <button type="button" @click="addCustomSize()"
                                        class="px-4 py-2 bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-colors flex items-center justify-center gap-1 shrink-0 cursor-pointer">
                                        <span class="material-symbols-outlined text-base">add</span>
                                        <span>Adicionar</span>
                                    </button>
                                </div>
                            </div>

                            {{-- Hidden inputs for sizes --}}
                            <template x-for="size in selectedSizes" :key="'hidden_' + size">
                                <input type="hidden" name="sizes[]" :value="size">
                            </template>
                        </div>

                        <hr class="border-slate-100 dark:border-slate-800">

                        {{-- SUB-BLOCO 3B: CORES & PADRÕES --}}
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-2">
                                    <span class="size-5 rounded-md bg-purple-500/15 text-purple-600 flex items-center justify-center text-[11px] font-black">B</span>
                                    Cores & Padrões Visuais
                                </h3>
                                <button type="button" @click="addColor()"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-purple-50 hover:bg-purple-100 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 text-xs font-bold transition-colors cursor-pointer">
                                    <span class="material-symbols-outlined text-sm">add</span>
                                    <span>Cor Personalizada</span>
                                </button>
                            </div>

                            {{-- Paleta Rápida (Swatches) --}}
                            <div class="flex flex-wrap items-center gap-2">
                                @foreach([
                                    ['hex' => '#000000', 'name' => 'Preto', 'label' => 'Preto'],
                                    ['hex' => '#FFFFFF', 'name' => 'Branco', 'label' => 'Branco'],
                                    ['hex' => '#C2A676', 'name' => 'Tan / Coyote', 'label' => 'Tan / Coyote'],
                                    ['hex' => '#556B2F', 'name' => 'Verde Oliva', 'label' => 'Verde Oliva'],
                                    ['hex' => '#6B705C', 'name' => 'Multicam', 'label' => 'Multicam'],
                                    ['hex' => '#64748B', 'name' => 'Cinza', 'label' => 'Cinza'],
                                    ['hex' => '#1E3A8A', 'name' => 'Azul Marinho', 'label' => 'Azul Marinho'],
                                    ['hex' => '#DC2626', 'name' => 'Vermelho', 'label' => 'Vermelho'],
                                    ['hex' => '#EA580C', 'name' => 'Laranja', 'label' => 'Laranja'],
                                    ['hex' => '#F5F5DC', 'name' => 'Off-White', 'label' => 'Off-White'],
                                ] as $swatch)
                                    <button type="button" @click="addPresetColor('{{ $swatch['hex'] }}', '{{ $swatch['name'] }}')"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-300 transition-all hover:scale-[1.03] active:scale-95 cursor-pointer">
                                        <span class="size-3.5 rounded-full border border-slate-300 dark:border-slate-600 shadow-inner shrink-0" style="background-color: {{ $swatch['hex'] }};"></span>
                                        <span>{{ $swatch['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>

                            {{-- Cores Ativas --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                <template x-for="(colorObj, index) in colors" :key="index">
                                    <div class="flex items-center gap-2.5 p-2.5 bg-slate-50 dark:bg-slate-800/80 rounded-2xl border border-slate-200 dark:border-slate-700">
                                        <div class="relative size-9 rounded-xl overflow-hidden shadow-inner border border-slate-300 dark:border-slate-600 shrink-0">
                                            <input type="color" x-model="colors[index].hex"
                                                class="absolute inset-[-50%] w-[200%] h-[200%] cursor-pointer">
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <input type="text" x-model="colors[index].name" :name="`colors[${index}][name]`"
                                                class="w-full bg-transparent border-none p-0 focus:ring-0 font-bold text-xs text-slate-800 dark:text-slate-200 placeholder:text-slate-400"
                                                placeholder="Nome da cor">
                                            <input type="text" x-model="colors[index].hex" :name="`colors[${index}][hex]`" maxlength="7"
                                                class="w-full bg-transparent border-none p-0 focus:ring-0 font-mono text-[10px] uppercase text-slate-400">
                                        </div>
                                        <button type="button" @click="removeColor(index)"
                                            class="p-1.5 text-slate-400 hover:text-rose-500 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer"
                                            title="Remover cor">
                                            <span class="material-symbols-outlined text-base">close</span>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <hr class="border-slate-100 dark:border-slate-800">

                        {{-- SUB-BLOCO 3C: MATRIZ DE ESTOQUE POR VARIAÇÃO --}}
                        <div class="space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-2">
                                        <span class="size-5 rounded-md bg-blue-500/15 text-blue-600 flex items-center justify-center text-[11px] font-black">C</span>
                                        Controle de Estoque por Variação
                                    </h3>
                                </div>

                                {{-- Preenchimento Rápido Inline (sem window.prompt!) --}}
                                <div class="flex flex-wrap items-center gap-2">
                                    <div class="inline-flex items-center bg-slate-100 dark:bg-slate-800 rounded-xl p-1 border border-slate-200/80 dark:border-slate-700">
                                        <input type="number" min="0" step="1" x-model.number="bulkQty"
                                            class="w-14 text-center bg-white dark:bg-slate-900 border-none rounded-lg py-1 px-1.5 text-xs font-black text-slate-900 dark:text-white focus:ring-1 focus:ring-primary">
                                        <button type="button" @click="applyBulkMatrixStock()"
                                            class="px-2.5 py-1 text-[11px] font-bold text-slate-700 dark:text-slate-200 hover:text-primary transition-colors cursor-pointer">
                                            Aplicar a todos
                                        </button>
                                    </div>
                                    <button type="button" @click="clearAllMatrixStock()"
                                        class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/30 text-rose-600 dark:text-rose-400 text-[11px] font-bold transition-colors cursor-pointer">
                                        Zerar
                                    </button>
                                </div>
                            </div>

                            {{-- Alerta Matriz Vazia --}}
                            <template x-if="selectedSizes.length === 0 || colors.length === 0">
                                <div class="text-center py-8 px-4 border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-2xl">
                                    <span class="material-symbols-outlined text-3xl text-slate-300 mb-1.5 block">grid_off</span>
                                    <p class="text-xs font-bold text-slate-600 dark:text-slate-400">
                                        Adicione pelo menos 1 variação e 1 cor acima para preencher o estoque.
                                    </p>
                                </div>
                            </template>

                            {{-- Tabela da Matriz --}}
                            <div x-show="selectedSizes.length > 0 && colors.length > 0" class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-700/80">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-700">
                                            <th class="py-3 px-4 font-black uppercase tracking-wider text-[10px] min-w-[160px]">Cor / Padrão</th>
                                            <template x-for="size in selectedSizes" :key="'col_size_' + size">
                                                <th class="py-3 px-2 font-black text-center text-slate-900 dark:text-white min-w-[78px]">
                                                    <span class="px-2 py-0.5 rounded-md bg-slate-200/70 dark:bg-slate-700 text-xs" x-text="size"></span>
                                                </th>
                                            </template>
                                            <th class="py-3 px-4 font-black text-right uppercase tracking-wider text-[10px] min-w-[75px]">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                                        <template x-for="(colorObj, cIndex) in colors" :key="'row_color_' + cIndex">
                                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition-colors">
                                                <td class="py-3 px-4 font-bold text-slate-800 dark:text-slate-200">
                                                    <div class="flex items-center gap-2.5">
                                                        <span class="size-5 rounded-lg border border-slate-300 dark:border-slate-600 shadow-inner shrink-0"
                                                            :style="`background-color: ${colorObj.hex}`"></span>
                                                        <span class="font-bold text-xs truncate max-w-[150px]" x-text="colorObj.name || ('Cor ' + (cIndex + 1))"></span>
                                                    </div>
                                                </td>

                                                <template x-for="size in selectedSizes" :key="'cell_' + cIndex + '_' + size">
                                                    <td class="py-2.5 px-1.5 text-center">
                                                        <input type="number" min="0" step="1"
                                                            :name="`matrix[${cIndex}][${size}]`"
                                                            :value="getMatrixStock(cIndex, size)"
                                                            @input="setMatrixStock(cIndex, size, $event.target.value)"
                                                            class="w-16 text-center font-black py-1.5 px-1 rounded-xl text-xs border transition-all focus:ring-2 focus:ring-primary/30 focus:border-primary tabular-nums"
                                                            :class="{
                                                                'bg-rose-50/70 dark:bg-rose-950/30 border-rose-300 dark:border-rose-800 text-rose-600 dark:text-rose-400': isOutOfStock(cIndex, size),
                                                                'bg-amber-50/70 dark:bg-amber-950/30 border-amber-300 dark:border-amber-800 text-amber-700 dark:text-amber-400': hasLowStock(cIndex, size),
                                                                'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white': !isOutOfStock(cIndex, size) && !hasLowStock(cIndex, size)
                                                            }">
                                                    </td>
                                                </template>

                                                <td class="py-3 px-4 font-black text-right text-xs text-slate-900 dark:text-white tabular-nums">
                                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800" x-text="getColorTotalStock(cIndex)"></span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            {{-- Legenda Compacta --}}
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
                                <div class="flex items-center gap-3">
                                    <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-rose-500"></span> 0 = Esgotado</span>
                                    <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-amber-500"></span> 1–3 = Baixo</span>
                                    <span class="flex items-center gap-1"><span class="size-2 rounded-full bg-emerald-500"></span> 4+ = Normal</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <template x-if="totalOutOfStock > 0">
                                        <span class="px-2 py-0.5 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 font-bold">
                                            <span x-text="totalOutOfStock"></span> esgotada(s)
                                        </span>
                                    </template>
                                    <template x-if="totalLowStock > 0">
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 font-bold">
                                            <span x-text="totalLowStock"></span> estoque baixo
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- SECTION 4: FICHA TÉCNICA & ESPECIFICAÇÕES (OPCIONAL) --}}
                <section id="sec-specs" class="scroll-mt-24 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-5 sm:px-7 py-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/60 dark:bg-slate-800/30">
                        <div class="flex items-center gap-3">
                            <div class="size-10 rounded-2xl bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-xl">tune</span>
                            </div>
                            <div>
                                <h2 class="text-base font-black text-slate-900 dark:text-white leading-tight">Ficha Técnica & Especificações</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Informações técnicas extras exibidas na página do produto.</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[10px] font-bold uppercase tracking-wider">
                            Opcional
                        </span>
                    </div>

                    <div class="p-5 sm:p-7 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                                    Material Principal / Composição
                                </label>
                                <input type="text" name="material" value="{{ $initialMaterial }}"
                                    class="w-full bg-slate-50/80 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 rounded-2xl focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all font-semibold py-3 px-4 border-2 text-sm text-slate-900 dark:text-white placeholder:font-normal placeholder:text-slate-400"
                                    placeholder="Ex: RipStop, Polímero, Alumínio CNC, Poliéster 190T...">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                                    Especificação Secundária / Mecanismo
                                </label>
                                <input type="text" name="sole_material" value="{{ $initialSoleMaterial }}"
                                    class="w-full bg-slate-50/80 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 rounded-2xl focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all font-semibold py-3 px-4 border-2 text-sm text-slate-900 dark:text-white placeholder:font-normal placeholder:text-slate-400"
                                    placeholder="Ex: Gearbox V2, Drag 8kg, Coluna d'água 3000mm...">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                                Outras Especificações (uma por linha)
                            </label>
                            <textarea name="technical_specifications" rows="3"
                                class="w-full bg-slate-50/80 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 rounded-2xl focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all font-medium p-4 border-2 text-sm text-slate-900 dark:text-white placeholder:text-slate-400 leading-relaxed"
                                placeholder="Velocidade/FPS: 380 FPS&#10;Capacidade: 4 pessoas&#10;Garantia: 90 dias">{{ $initialTechSpecs }}</textarea>
                        </div>
                    </div>
                </section>
            </div>

            {{-- ====================================================== --}}
            {{-- RIGHT / SIDEBAR COLUMN (4/12)                          --}}
            {{-- ====================================================== --}}
            <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">

                {{-- LIVE STOREFRONT PREVIEW CARD --}}
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/60 dark:bg-slate-800/30">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm text-primary">visibility</span>
                            Prévia na Loja
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                            :class="isActive ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-400'"
                            x-text="isActive ? 'Ativo' : 'Oculto'"></span>
                    </div>

                    <div class="p-4">
                        <div class="flex gap-3.5 items-center">
                            {{-- Cover Thumbnail (4:5) --}}
                            <div class="relative w-20 aspect-[4/5] rounded-2xl bg-slate-100 dark:bg-slate-800 overflow-hidden shrink-0 border border-slate-200/70 dark:border-slate-700 flex items-center justify-center">
                                <template x-if="previewCoverUrl">
                                    <img :src="previewCoverUrl" class="w-full h-full object-cover object-center" alt="Capa">
                                </template>
                                <template x-if="!previewCoverUrl">
                                    <div class="text-center text-slate-300 dark:text-slate-600">
                                        <span class="material-symbols-outlined text-3xl">image</span>
                                    </div>
                                </template>
                                <template x-if="discountPercent > 0">
                                    <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded-md bg-emerald-500 text-white text-[9px] font-black shadow-sm"
                                        x-text="`-${discountPercent}%`"></span>
                                </template>
                            </div>

                            {{-- Card Details --}}
                            <div class="min-w-0 flex-1 space-y-1">
                                <p class="text-[10px] font-black uppercase tracking-wider text-primary truncate"
                                    x-text="brand.trim() || 'Sua Loja'"></p>
                                <h3 class="text-sm font-black text-slate-900 dark:text-white leading-snug line-clamp-2"
                                    x-text="name.trim() || 'Nome do seu produto aparecerá aqui'"></h3>
                                <div class="flex items-baseline gap-2 pt-0.5">
                                    <span class="text-base font-black text-slate-900 dark:text-white tabular-nums"
                                        x-text="formatMoney(price)"></span>
                                    <template x-if="discountPercent > 0">
                                        <span class="text-[11px] font-semibold text-slate-400 line-through tabular-nums"
                                            x-text="formatMoney(comparePrice)"></span>
                                    </template>
                                </div>
                                <div class="flex items-center justify-between pt-1">
                                    <div class="flex items-center gap-1.5">
                                        <template x-for="(c, i) in colors.slice(0, 6)" :key="'prev_c_' + i">
                                            <button type="button" @click="selectPreviewColor(String(i))"
                                                :title="(c.name || ('Cor ' + (i + 1))) + ' (clique para testar foto)'"
                                                class="size-4 rounded-full border border-slate-300 dark:border-slate-600 transition-transform cursor-pointer"
                                                :class="previewColorIndex === String(i) ? 'ring-2 ring-primary ring-offset-1 scale-110' : 'hover:scale-110'"
                                                :style="`background-color: ${c.hex}`"></button>
                                        </template>
                                        <span x-show="colors.length > 6" class="text-[10px] font-bold text-slate-400" x-text="`+${colors.length - 6}`"></span>
                                    </div>
                                    <span class="text-[10px] font-bold"
                                        :class="totalMatrixStock > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500'"
                                        x-text="totalMatrixStock > 0 ? `${totalMatrixStock} em estoque` : 'Sem estoque'"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Progress Bar + Interactive Checklist --}}
                        <div class="mt-4 pt-3.5 border-t border-slate-100 dark:border-slate-800 space-y-2.5">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold text-slate-500 dark:text-slate-400">Progresso do cadastro</span>
                                <span class="font-black tabular-nums" :class="isReadyToSave ? 'text-emerald-600' : 'text-slate-700 dark:text-slate-300'"
                                    x-text="`${Math.round((completedChecklistCount / checklistItems.length) * 100)}%`"></span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-300"
                                    :class="isReadyToSave ? 'bg-emerald-500' : 'bg-primary'"
                                    :style="`width: ${(completedChecklistCount / checklistItems.length) * 100}%`"></div>
                            </div>
                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                <template x-for="item in checklistItems" :key="item.key">
                                    <button type="button" @click="scrollToSection(item.target, item.focus)"
                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[10px] font-bold transition-all cursor-pointer"
                                        :class="item.done
                                            ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300'
                                            : 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 hover:bg-amber-100'">
                                        <span class="material-symbols-outlined text-xs" x-text="item.done ? 'check_circle' : 'radio_button_unchecked'"></span>
                                        <span x-text="item.label"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- CARD: PREÇO, ESTOQUE & STATUS --}}
                <section id="sec-pricing" class="scroll-mt-24 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center gap-2.5 bg-slate-50/60 dark:bg-slate-800/30">
                        <div class="size-8 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">payments</span>
                        </div>
                        <h2 class="text-sm font-black text-slate-900 dark:text-white">Preço, Estoque & Visibilidade</h2>
                    </div>

                    <div class="p-5 space-y-4">
                        <div>
                            <label for="input-product-price" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                                Preço de Venda (R$) <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 font-black text-slate-400 text-sm">R$</span>
                                <input id="input-product-price" type="number" step="0.01" min="0" name="price" x-model="price" required
                                    class="w-full bg-slate-50/80 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition-all font-black py-3 pl-11 pr-4 border-2 text-lg text-slate-900 dark:text-white tabular-nums"
                                    placeholder="0,00">
                            </div>
                            @error('price') <p class="mt-1 text-xs text-rose-500 font-bold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="input-product-compare-price" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5">
                                Preço "De" Riscado <span class="text-slate-400 font-normal normal-case">(opcional)</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-slate-400 text-xs">R$</span>
                                <input id="input-product-compare-price" type="number" step="0.01" min="0" name="compare_price" x-model="comparePrice"
                                    class="w-full bg-slate-50/80 dark:bg-slate-800/80 border-slate-200 dark:border-slate-700 rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition-all font-bold py-2.5 pl-11 pr-4 border-2 text-sm text-slate-900 dark:text-white tabular-nums"
                                    placeholder="Ex: 599,90">
                            </div>
                            <template x-if="discountPercent > 0">
                                <p class="mt-1.5 text-xs text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">local_offer</span>
                                    <span>Desconto exibido: <strong x-text="`${discountPercent}% OFF`"></strong> (economia de <span x-text="formatMoney(Number(comparePrice) - Number(price))"></span>)</span>
                                </p>
                            </template>
                            @error('compare_price') <p class="mt-1 text-xs text-rose-500 font-bold">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400 mb-1.5 flex items-center justify-between">
                                <span>Estoque Total</span>
                                <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-0.5 normal-case">
                                    <span class="material-symbols-outlined text-xs">sync</span> somado da matriz
                                </span>
                            </label>
                            <input type="number" name="stock" :value="totalMatrixStock" readonly min="0"
                                class="w-full bg-slate-100 dark:bg-slate-800/70 border-slate-200 dark:border-slate-700 rounded-2xl font-black py-2.5 px-4 border-2 text-base text-slate-900 dark:text-white cursor-not-allowed tabular-nums">
                            @error('stock') <p class="mt-1 text-xs text-rose-500 font-bold">{{ $message }}</p> @enderror
                        </div>

                        {{-- Toggle Moderno de Visibilidade --}}
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800">
                            <label class="flex items-center justify-between gap-3 cursor-pointer select-none">
                                <div>
                                    <span class="text-xs font-black text-slate-900 dark:text-white block">Produto Ativo na Loja</span>
                                    <span class="text-[11px] text-slate-400" x-text="isActive ? 'Visível na vitrine e buscas' : 'Oculto (rascunho interno)'"></span>
                                </div>
                                <div class="relative inline-flex items-center">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" x-model="isActive" {{ $initialIsActive ? 'checked' : '' }} class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary shadow-inner"></div>
                                </div>
                            </label>
                        </div>
                    </div>
                </section>

                {{-- CARD: CATEGORIAS / DEPARTAMENTOS --}}
                <section id="sec-categories" class="scroll-mt-24 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2 bg-slate-50/60 dark:bg-slate-800/30">
                        <div class="flex items-center gap-2.5">
                            <div class="size-8 rounded-xl bg-blue-500/10 text-blue-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-lg">category</span>
                            </div>
                            <h2 class="text-sm font-black text-slate-900 dark:text-white">
                                Categorias <span class="text-rose-500">*</span>
                            </h2>
                        </div>
                        <span class="text-[10px] font-black px-2 py-0.5 rounded-full"
                            :class="selectedCategories.length > 0 ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300'"
                            x-text="`${selectedCategories.length} selecionada(s)`"></span>
                    </div>

                    <div class="p-5 space-y-3">
                        @if($categories->count() > 5)
                            <div class="relative">
                                <span class="material-symbols-outlined text-slate-400 text-base absolute left-3 top-1/2 -translate-y-1/2">search</span>
                                <input type="text" x-model="categoryFilter" placeholder="Filtrar categorias..."
                                    class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl pl-9 pr-3 py-2 text-xs font-medium text-slate-800 dark:text-slate-200 focus:ring-2 focus:ring-primary/30 focus:border-primary">
                            </div>
                        @endif

                        <div class="space-y-1.5 max-h-56 overflow-y-auto custom-scrollbar pr-1">
                            @forelse($categories as $category)
                                <label data-cat-name="{{ mb_strtolower($category->name) }}"
                                    x-show="!categoryFilter || ($el.dataset.catName || '').includes(categoryFilter.toLowerCase())"
                                    class="flex items-center gap-3 p-2.5 rounded-xl border-2 cursor-pointer transition-all select-none"
                                    :class="selectedCategories.includes('{{ $category->id }}')
                                        ? 'border-primary bg-primary/5 dark:bg-primary/10'
                                        : 'border-slate-100 dark:border-slate-800 hover:border-slate-200 dark:hover:border-slate-700'">
                                    <input type="checkbox" name="categories[]" value="{{ $category->id }}"
                                        x-model="selectedCategories"
                                        {{ in_array((string) $category->id, $selectedCategoryIds, true) ? 'checked' : '' }}
                                        class="rounded border-slate-300 text-primary focus:ring-primary size-4">
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200 flex-1">{{ $category->name }}</span>
                                    <span x-show="selectedCategories.includes('{{ $category->id }}')" class="material-symbols-outlined text-primary text-base">check</span>
                                </label>
                            @empty
                                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-300 space-y-2">
                                    <p class="font-bold">Nenhuma categoria cadastrada.</p>
                                    <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-1 underline font-black">
                                        Cadastrar categoria agora →
                                    </a>
                                </div>
                            @endforelse
                        </div>
                        @error('categories') <p class="text-xs text-rose-500 font-bold">{{ $message }}</p> @enderror
                    </div>
                </section>

                {{-- CARD: EMBALAGEM & FRETE (MELHOR ENVIO) --}}
                <section id="sec-shipping" class="scroll-mt-24 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2 bg-slate-50/60 dark:bg-slate-800/30">
                        <div class="flex items-center gap-2.5">
                            <div class="size-8 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-lg">local_shipping</span>
                            </div>
                            <div>
                                <h2 class="text-sm font-black text-slate-900 dark:text-white leading-tight">Pacote & Frete</h2>
                                <p class="text-[10px] text-slate-400">Medidas para o Melhor Envio</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-5 space-y-4">
                        <div class="grid grid-cols-2 gap-1.5">
                            <button type="button" @click="setPackageDimensions(0.3, 5, 20, 25)"
                                class="px-2.5 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200/70 dark:border-slate-700 text-[11px] font-bold text-slate-600 dark:text-slate-300 transition-colors cursor-pointer text-left">
                                👕 Roupa (300g)
                            </button>
                            <button type="button" @click="setPackageDimensions(0.8, 12, 22, 34)"
                                class="px-2.5 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200/70 dark:border-slate-700 text-[11px] font-bold text-slate-600 dark:text-slate-300 transition-colors cursor-pointer text-left">
                                👟 Calçado (800g)
                            </button>
                            <button type="button" @click="setPackageDimensions(1.5, 15, 25, 35)"
                                class="px-2.5 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200/70 dark:border-slate-700 text-[11px] font-bold text-slate-600 dark:text-slate-300 transition-colors cursor-pointer text-left">
                                📦 Médio (1.5kg)
                            </button>
                            <button type="button" @click="setPackageDimensions(4.0, 20, 25, 75)"
                                class="px-2.5 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200/70 dark:border-slate-700 text-[11px] font-bold text-slate-600 dark:text-slate-300 transition-colors cursor-pointer text-left">
                                ⛺ Grande (4kg)
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Peso (kg)</label>
                                <input type="number" step="0.001" min="0" name="weight" x-model="boxWeight"
                                    class="w-full bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 rounded-xl py-2 px-3 text-xs font-bold border text-slate-900 dark:text-white tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Altura (cm)</label>
                                <input type="number" step="0.1" min="0" name="height" x-model="boxHeight"
                                    class="w-full bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 rounded-xl py-2 px-3 text-xs font-bold border text-slate-900 dark:text-white tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Largura (cm)</label>
                                <input type="number" step="0.1" min="0" name="width" x-model="boxWidth"
                                    class="w-full bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 rounded-xl py-2 px-3 text-xs font-bold border text-slate-900 dark:text-white tabular-nums">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Comprimento (cm)</label>
                                <input type="number" step="0.1" min="0" name="length" x-model="boxLength"
                                    class="w-full bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 rounded-xl py-2 px-3 text-xs font-bold border text-slate-900 dark:text-white tabular-nums">
                            </div>
                        </div>
                    </div>
                </section>

                {{-- PRIMARY SUBMIT ACTIONS --}}
                <div class="flex flex-col gap-2.5">
                    <button type="submit" :disabled="submitting"
                        :class="submitting ? 'opacity-70 cursor-wait' : 'hover:opacity-95 active:scale-[0.99]'"
                        class="w-full py-4 bg-primary text-white font-black text-base rounded-2xl transition-all shadow-xl shadow-primary/25 flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined" :class="submitting ? 'animate-spin' : ''" x-text="submitting ? 'sync' : 'save'"></span>
                        <span x-text="submitting ? '{{ $isEdit ? 'Atualizando Produto...' : 'Salvando Produto...' }}' : '{{ $isEdit ? 'Atualizar Produto' : 'Salvar Produto' }}'"></span>
                    </button>
                    <a href="{{ route('admin.products.index') }}"
                        class="w-full py-3 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 font-bold rounded-2xl transition-all text-center text-xs">
                        {{ $isEdit ? 'Voltar para a Lista' : 'Descartar' }}
                    </a>
                </div>
            </div>
        </div>
    </form>

    {{-- MOBILE STICKY BOTTOM SAVE BAR --}}
    <div class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-t border-slate-200 dark:border-slate-800 px-4 py-3 flex items-center justify-between gap-3 shadow-2xl">
        <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                <span x-text="`${completedChecklistCount}/${checklistItems.length} itens`"></span> • <span x-text="`${totalMatrixStock} un.`"></span>
            </p>
            <p class="text-sm font-black text-slate-900 dark:text-white truncate tabular-nums" x-text="formatMoney(price)"></p>
        </div>
        <button type="button" @click="validateAndSubmit()" :disabled="submitting"
            class="px-5 py-3 bg-primary text-white font-black text-xs rounded-xl shadow-lg shadow-primary/25 flex items-center gap-1.5 shrink-0 cursor-pointer">
            <span class="material-symbols-outlined text-base" :class="submitting ? 'animate-spin' : ''" x-text="submitting ? 'sync' : 'save'"></span>
            <span x-text="submitting ? 'Salvando...' : '{{ $isEdit ? 'Atualizar' : 'Salvar Produto' }}'"></span>
        </button>
    </div>
</div>

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script>
        function {{ $alpineFn }}() {
            return {
                // Core product fields
                name: @json($initialName),
                brand: @json($initialBrand),
                gender: @json($initialGender),
                price: @json($initialPrice),
                comparePrice: @json($initialComparePrice),
                isActive: @json($initialIsActive),

                // Categories
                selectedCategories: @json($selectedCategoryIds),
                categoryFilter: '',

                // Universal variation presets & active sizes
                allSizes: (function() {
                    const defaultCommon = ['PP', 'P', 'M', 'G', 'GG', 'XG', 'XXG', 'Único', '35', '36', '37', '38', '39', '40', '41', '42', '43', '44', '45', '0.20g', '0.25g', '0.28g', '6mm', 'Manivela Direita', 'Manivela Esquerda'];
                    const current = @json($initialSizes);
                    return Array.from(new Set([...current, ...defaultCommon]));
                })(),
                selectedSizes: @json($initialSizes),
                customSizeInput: '',
                showAllSizePresets: false,

                // Colors
                colors: @json($initialColors),

                // Variation Inventory Matrix
                matrixStock: @json((object) $initialMatrix),
                bulkQty: 5,

                // Box dimensions for Melhor Envio
                boxWeight: @json($initialWeight),
                boxHeight: @json($initialHeight),
                boxWidth: @json($initialWidth),
                boxLength: @json($initialLength),

                // Images
                images: @json($initialImages),
                uploadColorIndex: '',
                previewColorIndex: '',
                previewOverrideUrl: '',
                externalUrl: '',
                fileCount: 0,
                compressingCount: 0,

                // UI feedback states
                clientErrors: [],
                submitting: false,

                // Computed Helpers
                get previewCoverUrl() {
                    if (this.previewOverrideUrl) {
                        const stillExists = this.images.some(img => img.preview === this.previewOverrideUrl);
                        if (stillExists) return this.previewOverrideUrl;
                    }
                    return this.images.length > 0 ? this.images[0].preview : '';
                },

                selectPreviewColor(colorIdx) {
                    this.previewColorIndex = colorIdx;
                    const match = this.images.find(img => String(img.colorIndex ?? '') === String(colorIdx));
                    if (match) {
                        this.previewOverrideUrl = match.preview;
                    }
                    // If this color has no photo assigned, keep current preview photo unchanged
                },

                countImagesForColor(colorIdx) {
                    const target = String(colorIdx ?? '');
                    return this.images.filter(img => String(img.colorIndex ?? '') === target).length;
                },

                getColorLabel(colorIdx) {
                    const idx = String(colorIdx ?? '');
                    if (idx === '') return 'Todas as cores';
                    const num = parseInt(idx, 10);
                    if (!isNaN(num) && this.colors[num]) {
                        return this.colors[num].name || ('Cor ' + (num + 1));
                    }
                    return 'Todas as cores';
                },

                getColorHex(colorIdx) {
                    const idx = String(colorIdx ?? '');
                    if (idx === '') return '';
                    const num = parseInt(idx, 10);
                    if (!isNaN(num) && this.colors[num]) {
                        return this.colors[num].hex || '#000000';
                    }
                    return '';
                },

                get hasValidPrice() {
                    return this.price !== '' && this.price !== null && !isNaN(Number(this.price)) && Number(this.price) >= 0;
                },

                get discountPercent() {
                    const p = Number(this.price);
                    const c = Number(this.comparePrice);
                    if (p > 0 && c > p) {
                        return Math.round(((c - p) / c) * 100);
                    }
                    return 0;
                },

                get checklistItems() {
                    return [
                        { key: 'name', label: 'Nome', done: this.name.trim().length > 0, target: 'sec-info', focus: 'input-product-name' },
                        { key: 'media', label: 'Foto', done: this.images.length > 0, target: 'sec-media', focus: null },
                        { key: 'price', label: 'Preço', done: this.hasValidPrice, target: 'sec-pricing', focus: 'input-product-price' },
                        { key: 'categories', label: 'Categoria', done: this.selectedCategories.length > 0, target: 'sec-categories', focus: null },
                        { key: 'variants', label: 'Variações', done: this.selectedSizes.length > 0 && this.colors.length > 0, target: 'sec-variants', focus: null },
                    ];
                },

                get completedChecklistCount() {
                    return this.checklistItems.filter(i => i.done).length;
                },

                get isReadyToSave() {
                    return this.completedChecklistCount === this.checklistItems.length;
                },

                formatMoney(val) {
                    const num = Number(val);
                    if (val === '' || val === null || isNaN(num)) {
                        return 'R$ 0,00';
                    }
                    return num.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
                },

                scrollToSection(sectionId, focusId = null) {
                    const el = document.getElementById(sectionId);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                    if (focusId) {
                        setTimeout(() => {
                            const input = document.getElementById(focusId);
                            if (input) input.focus();
                        }, 300);
                    }
                },

                setPackageDimensions(w, h, wi, l) {
                    this.boxWeight = w;
                    this.boxHeight = h;
                    this.boxWidth = wi;
                    this.boxLength = l;
                },

                resetShoeBoxDimensions() {
                    this.setPackageDimensions(0.8, 12, 22, 34);
                },

                // Size Methods
                toggleSize(size) {
                    const index = this.selectedSizes.indexOf(size);
                    if (index > -1) {
                        const sizeStock = this.getSizeTotalStock(size);
                        if (sizeStock > 0) {
                            if (!confirm(`A opção "${size}" possui ${sizeStock} unidades cadastradas em estoque. Deseja realmente desativar esta variação?`)) {
                                return;
                            }
                        }
                        this.selectedSizes.splice(index, 1);
                    } else {
                        this.selectedSizes.push(size);
                        this.sortSizes();
                    }
                },

                setSizes(sizesArray) {
                    this.selectedSizes = [...sizesArray];
                    this.selectedSizes.forEach(s => {
                        if (!this.allSizes.includes(s)) this.allSizes.push(s);
                    });
                },

                selectAllSizes() {
                    this.selectedSizes = [...this.allSizes];
                },

                sortSizes() {
                    this.selectedSizes.sort((a, b) => {
                        const numA = parseFloat(a);
                        const numB = parseFloat(b);
                        if (!isNaN(numA) && !isNaN(numB)) return numA - numB;
                        return a.localeCompare(b);
                    });
                },

                addCustomSize() {
                    const val = this.customSizeInput.trim();
                    if (val && !this.selectedSizes.includes(val)) {
                        this.selectedSizes.push(val);
                        if (!this.allSizes.includes(val)) {
                            this.allSizes.push(val);
                        }
                        this.sortSizes();
                        this.customSizeInput = '';
                    }
                },

                // Color Methods
                addColor() {
                    this.colors.push({ hex: '#000000', name: '' });
                },

                addPresetColor(hex, name) {
                    const exists = this.colors.some(c => (c.hex || '').toLowerCase() === hex.toLowerCase() && (c.name || '').toLowerCase() === name.toLowerCase());
                    if (!exists) {
                        this.colors.push({ hex: hex, name: name });
                    }
                },

                removeColor(index) {
                    const colorStock = this.getColorTotalStock(index);
                    const colorName = this.colors[index]?.name || this.colors[index]?.hex || `Cor ${index + 1}`;
                    if (colorStock > 0) {
                        if (!confirm(`A cor "${colorName}" possui ${colorStock} unidades cadastradas em estoque na matriz. Deseja realmente remover esta cor?`)) {
                            return;
                        }
                    }
                    this.colors.splice(index, 1);
                    const updatedMatrix = {};
                    Object.keys(this.matrixStock).forEach((k) => {
                        const numKey = parseInt(k, 10);
                        if (isNaN(numKey)) {
                            updatedMatrix[k] = this.matrixStock[k];
                        } else if (numKey < index) {
                            updatedMatrix[numKey] = this.matrixStock[k];
                        } else if (numKey > index) {
                            updatedMatrix[numKey - 1] = this.matrixStock[k];
                        }
                    });
                    this.matrixStock = updatedMatrix;

                    // Keep photo-to-color assignments aligned after color removal
                    this.images.forEach((img) => {
                        const ci = String(img.colorIndex ?? '');
                        if (ci === '') return;
                        const num = parseInt(ci, 10);
                        if (num === index) {
                            img.colorIndex = '';
                        } else if (num > index) {
                            img.colorIndex = String(num - 1);
                        }
                    });
                    if (this.uploadColorIndex !== '') {
                        const uNum = parseInt(this.uploadColorIndex, 10);
                        if (uNum === index) this.uploadColorIndex = '';
                        else if (uNum > index) this.uploadColorIndex = String(uNum - 1);
                    }
                    if (this.previewColorIndex !== '') {
                        const pNum = parseInt(this.previewColorIndex, 10);
                        if (pNum === index) this.previewColorIndex = '';
                        else if (pNum > index) this.previewColorIndex = String(pNum - 1);
                    }
                },

                // Matrix Methods
                getMatrixStock(cIndex, size) {
                    if (!this.matrixStock[cIndex]) return 0;
                    const val = this.matrixStock[cIndex][size];
                    return (typeof val !== 'undefined' && val !== null) ? (parseInt(val, 10) || 0) : 0;
                },

                setMatrixStock(cIndex, size, val) {
                    if (!this.matrixStock[cIndex]) {
                        this.matrixStock[cIndex] = {};
                    }
                    this.matrixStock[cIndex][size] = Math.max(0, parseInt(val, 10) || 0);
                },

                getColorTotalStock(cIndex) {
                    let sum = 0;
                    for (const size of this.selectedSizes) {
                        sum += this.getMatrixStock(cIndex, size);
                    }
                    return sum;
                },

                getSizeTotalStock(size) {
                    let sum = 0;
                    for (let i = 0; i < this.colors.length; i++) {
                        sum += this.getMatrixStock(i, size);
                    }
                    return sum;
                },

                get totalMatrixStock() {
                    let total = 0;
                    for (let i = 0; i < this.colors.length; i++) {
                        for (const size of this.selectedSizes) {
                            total += this.getMatrixStock(i, size);
                        }
                    }
                    return total;
                },

                isOutOfStock(cIndex, size) {
                    return this.getMatrixStock(cIndex, size) === 0;
                },

                hasLowStock(cIndex, size) {
                    const s = this.getMatrixStock(cIndex, size);
                    return s > 0 && s <= 3;
                },

                get totalOutOfStock() {
                    let count = 0;
                    for (let i = 0; i < this.colors.length; i++) {
                        for (const size of this.selectedSizes) {
                            if (this.isOutOfStock(i, size)) count++;
                        }
                    }
                    return count;
                },

                get totalLowStock() {
                    let count = 0;
                    for (let i = 0; i < this.colors.length; i++) {
                        for (const size of this.selectedSizes) {
                            if (this.hasLowStock(i, size)) count++;
                        }
                    }
                    return count;
                },

                applyBulkMatrixStock() {
                    const qty = Math.max(0, parseInt(this.bulkQty, 10) || 0);
                    for (let i = 0; i < this.colors.length; i++) {
                        for (const size of this.selectedSizes) {
                            this.setMatrixStock(i, size, qty);
                        }
                    }
                },

                bulkFillMatrixPrompt() {
                    this.applyBulkMatrixStock();
                },

                clearAllMatrixStock() {
                    if (this.totalMatrixStock > 0 && !confirm('Deseja realmente zerar o estoque de todas as combinações da matriz?')) {
                        return;
                    }
                    for (let i = 0; i < this.colors.length; i++) {
                        for (const size of this.selectedSizes) {
                            this.setMatrixStock(i, size, 0);
                        }
                    }
                },

                // Media Methods
                init() {
                    this.selectedSizes.forEach(s => {
                        if (!this.allSizes.includes(s)) {
                            this.allSizes.push(s);
                        }
                    });
                    this.sortSizes();

                    this.$nextTick(() => {
                        if (this.$refs.sortableContainer) {
                            new Sortable(this.$refs.sortableContainer, {
                                animation: 150,
                                onEnd: (evt) => {
                                    const movedItem = this.images.splice(evt.oldIndex, 1)[0];
                                    this.images.splice(evt.newIndex, 0, movedItem);
                                    this.syncFileInputOrder();
                                }
                            });
                        }

                        const serverErr = document.getElementById('serverErrorAlert');
                        if (serverErr) {
                            serverErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    });
                },

                syncFileInputOrder() {
                    if (!this.$refs.fileInputs) return;
                    this.images.forEach(img => {
                        if (img.type === 'file') {
                            const input = document.getElementById('input_' + img.id);
                            if (input) {
                                this.$refs.fileInputs.appendChild(input);
                            }
                        }
                    });
                },

                formatFileSize(bytes) {
                    if (!bytes || bytes < 1024) return `${bytes || 0} B`;
                    if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
                    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
                },

                async compressImageFile(file, maxWidth = 1400, maxHeight = 1750, quality = 0.82) {
                    // Skip SVGs, GIFs (may be animated), or already lightweight files (<= 120 KB)
                    const mime = (file.type || '').toLowerCase();
                    if (!mime.startsWith('image/') || mime === 'image/svg+xml' || mime === 'image/gif' || file.size <= 120 * 1024) {
                        return file;
                    }

                    try {
                        let source = null;
                        let width = 0;
                        let height = 0;
                        let objectUrl = null;

                        if (typeof createImageBitmap === 'function') {
                            source = await createImageBitmap(file);
                            width = source.width;
                            height = source.height;
                        } else {
                            objectUrl = URL.createObjectURL(file);
                            source = await new Promise((resolve, reject) => {
                                const imgEl = new Image();
                                imgEl.onload = () => resolve(imgEl);
                                imgEl.onerror = reject;
                                imgEl.src = objectUrl;
                            });
                            width = source.naturalWidth || source.width;
                            height = source.naturalHeight || source.height;
                        }

                        const ratio = Math.min(maxWidth / width, maxHeight / height, 1);
                        const targetW = Math.max(1, Math.round(width * ratio));
                        const targetH = Math.max(1, Math.round(height * ratio));

                        const canvas = document.createElement('canvas');
                        canvas.width = targetW;
                        canvas.height = targetH;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(source, 0, 0, targetW, targetH);

                        if (source && typeof source.close === 'function') source.close();
                        if (objectUrl) URL.revokeObjectURL(objectUrl);

                        const toBlob = (type, q) => new Promise(resolve => canvas.toBlob(resolve, type, q));

                        let blob = await toBlob('image/webp', quality);
                        let targetExt = 'webp';
                        let targetMime = 'image/webp';

                        // Safari/older fallback if WebP blob not supported
                        if (!blob || blob.type !== 'image/webp') {
                            blob = await toBlob('image/jpeg', quality);
                            targetExt = 'jpg';
                            targetMime = 'image/jpeg';
                        }

                        // Adaptive second pass if still > 450 KB
                        if (blob && blob.size > 450 * 1024) {
                            const smaller = await toBlob(targetMime, 0.72);
                            if (smaller && smaller.size < blob.size) blob = smaller;
                        }

                        if (!blob || blob.size >= file.size) {
                            return file;
                        }

                        const baseName = (file.name || 'image').replace(/\.[^.]+$/, '');
                        return new File([blob], `${baseName}.${targetExt}`, {
                            type: targetMime,
                            lastModified: Date.now()
                        });
                    } catch (err) {
                        return file;
                    }
                },

                async handleFileUpload(event) {
                    const files = Array.from(event.target.files || (event.dataTransfer && event.dataTransfer.files) || []);
                    if (event.target) event.target.value = '';
                    if (files.length === 0) return;

                    const assignedColor = String(this.uploadColorIndex ?? '');

                    for (const rawFile of files) {
                        if (rawFile.size > 25 * 1024 * 1024) {
                            this.clientErrors = [{ message: `A imagem "${rawFile.name}" excede o limite de 25MB.`, target: 'sec-media' }];
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                            continue;
                        }

                        this.compressingCount++;
                        try {
                            const origSize = rawFile.size;
                            const processedFile = await this.compressImageFile(rawFile);
                            const id = 'file_' + (++this.fileCount);

                            const sizeInfo = processedFile.size < origSize
                                ? `${this.formatFileSize(origSize)} → ${this.formatFileSize(processedFile.size)}`
                                : this.formatFileSize(processedFile.size);

                            const previewUrl = await new Promise((resolve) => {
                                const reader = new FileReader();
                                reader.onload = (e) => resolve(e.target.result);
                                reader.readAsDataURL(processedFile);
                            });

                            this.images.push({
                                id: id,
                                preview: previewUrl,
                                type: 'file',
                                colorIndex: assignedColor,
                                sizeInfo: sizeInfo
                            });
                            this.addFileInput(id, processedFile);
                        } finally {
                            this.compressingCount = Math.max(0, this.compressingCount - 1);
                        }
                    }
                },

                addFileInput(id, file) {
                    const input = document.createElement('input');
                    input.type = 'file';
                    input.name = 'images[]';
                    input.id = 'input_' + id;

                    const container = new DataTransfer();
                    container.items.add(file);
                    input.files = container.files;

                    this.$refs.fileInputs.appendChild(input);
                },

                addExternalImage() {
                    const url = (this.externalUrl || '').trim();
                    if (!url) return;
                    if (!/^https?:\/\/.+/i.test(url)) {
                        this.clientErrors = [{ message: 'Informe uma URL de imagem válida iniciando com http:// ou https://', target: 'sec-media' }];
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }
                    this.images.push({
                        id: 'ext_' + Date.now(),
                        preview: url,
                        type: 'url',
                        colorIndex: String(this.uploadColorIndex ?? '')
                    });
                    this.externalUrl = '';
                },

                makeCoverImage(index) {
                    if (index > 0 && index < this.images.length) {
                        const [chosen] = this.images.splice(index, 1);
                        this.images.unshift(chosen);
                        this.syncFileInputOrder();
                    }
                },

                removeImage(index) {
                    const img = this.images[index];
                    if (img.type === 'file') {
                        const input = document.getElementById('input_' + img.id);
                        if (input) input.remove();
                    }
                    this.images.splice(index, 1);
                },

                validateAndSubmit(event) {
                    const form = (event && event.target && event.target.tagName === 'FORM')
                        ? event.target
                        : (this.$refs.productFormRef || document.getElementById('productFormTag'));

                    if (!form || this.submitting) return;

                    if (this.compressingCount > 0) {
                        this.clientErrors = [{ message: 'Aguarde um instante: suas imagens ainda estão sendo otimizadas.', target: 'sec-media' }];
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        return;
                    }

                    const formData = new FormData(form);
                    let errors = [];

                    const nameVal = (formData.get('name') || '').toString().trim();
                    const priceVal = (formData.get('price') || '').toString().trim();

                    if (!nameVal) errors.push({ message: 'O nome do produto é obrigatório.', target: 'sec-info', focus: 'input-product-name' });
                    if (priceVal === '' || isNaN(Number(priceVal)) || Number(priceVal) < 0) errors.push({ message: 'Informe um preço de venda válido.', target: 'sec-pricing', focus: 'input-product-price' });
                    if (formData.getAll('categories[]').length === 0) errors.push({ message: 'Selecione pelo menos uma categoria.', target: 'sec-categories' });
                    if (this.selectedSizes.length === 0) errors.push({ message: 'Adicione pelo menos uma variação ou tamanho (ex: Único).', target: 'sec-variants' });
                    if (this.colors.length === 0) errors.push({ message: 'Adicione pelo menos uma cor para o produto.', target: 'sec-variants' });
                    if (this.images.length === 0) errors.push({ message: 'Adicione pelo menos uma foto do produto.', target: 'sec-media' });

                    this.colors.forEach((c) => {
                        if (!c.hex || !c.hex.trim()) {
                            c.hex = '#000000';
                        } else if (c.hex.trim().length > 7) {
                            c.hex = c.hex.trim().slice(0, 7);
                        }
                    });

                    if (errors.length > 0) {
                        this.clientErrors = errors;
                        this.$nextTick(() => {
                            if (this.$refs.clientErrorAlert) {
                                this.$refs.clientErrorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            } else {
                                window.scrollTo({ top: 0, behavior: 'smooth' });
                            }
                        });
                        return;
                    }

                    this.clientErrors = [];
                    this.submitting = true;
                    form.submit();
                }
            };
        }

        window.{{ $alpineFn }} = {{ $alpineFn }};
        @if($isEdit)
            window.sneakerEditForm = {{ $alpineFn }};
        @else
            window.sneakerForm = {{ $alpineFn }};
        @endif
    </script>
@endpush
