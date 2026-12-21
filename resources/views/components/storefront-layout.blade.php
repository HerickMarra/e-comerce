@props([
    'seo' => [],
    'title' => null,
])

@php
    if ($title && empty($seo['title'])) {
        $seo['title'] = $title;
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    {{-- SEO & Open Graph Meta Tags --}}
    <x-seo-meta :seo="$seo" />

    <!-- Fonts & Resource Hints -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.tailwindcss.com">
    <link rel="dns-prefetch" href="https://unpkg.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />

    <!-- Scripts -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script defer src="https://unpkg.com/@alpinejs/mask@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://unpkg.com/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "{{ $appSettings['primary_color'] ?? '#10b981' }}",
                        "background-light": "#fcfcfc",
                        "background-dark": "{{ $appSettings['secondary_color'] ?? '#101622' }}",
                    },
                    fontFamily: {
                        "display": ["Inter", "sans-serif"]
                    },
                    borderRadius: {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "2xl": "1rem",
                        "3xl": "1.5rem",
                        "full": "9999px"
                    },
                },
            },
        }
    </script>
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
    <style type="text/tailwindcss">
        [x-cloak] {
            display: none !important;
        }
        @layer base {
            body { font-family: 'Inter', sans-serif; }
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        @layer utilities {
            .hover-primary:hover {
                background-color: theme('colors.primary');
                filter: brightness(0.9);
            }
            .bg-primary {
                transition: all 0.2s;
            }
            .bg-primary:hover {
                filter: brightness(0.9);
            }
        }
    </style>
</head>

<body x-data="{ mobileMenuOpen: false }" :class="{ 'overflow-hidden': mobileMenuOpen }"
    class="bg-background-light dark:bg-background-dark text-slate-900 dark:text-slate-100 font-display antialiased">
    @php
        $hdrBg = $appSettings['header_bg_color'] ?? '#ffffff';
        $hdrText = $appSettings['header_text_color'] ?? '#0f172a';
        $ftrBg = $appSettings['footer_bg_color'] ?? '#ffffff';
        $ftrText = $appSettings['footer_text_color'] ?? '#0f172a';
    @endphp
    <header
        class="sticky top-0 z-50 w-full backdrop-blur-md border-b transition-colors"
        style="background-color: {{ $hdrBg }} !important; color: {{ $hdrText }}; border-color: {{ strtolower($hdrBg) === '#ffffff' ? 'rgba(241, 245, 249, 1)' : 'rgba(255, 255, 255, 0.12)' }};">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20 gap-8">
                <div class="flex items-center gap-1 md:gap-2">
                    <button @click="mobileMenuOpen = true"
                        class="md:hidden p-1.5 hover:opacity-80 rounded-full transition-colors"
                        style="color: {{ $hdrText }};"
                        aria-label="Abrir menu">
                        <span class="material-symbols-outlined text-2xl">menu</span>
                    </button>
                    <!-- Logo -->
                    <a href="/" class="flex items-center gap-2 shrink-0 group">
                        @if($appSettings['store_logo'])
                            <img src="{{ asset('storage/' . $appSettings['store_logo']) }}" class="w-auto object-contain"
                                style="height: {{ ($appSettings['store_logo_size'] ?? 100) * 0.4 }}px; max-height: 128px;"
                                alt="{{ $appSettings['store_name'] }}">
                        @else
                            <div
                                class="w-8 h-8 md:w-10 md:h-10 bg-primary rounded-xl flex items-center justify-center text-white group-hover:rotate-6 transition-transform">
                                <span
                                    class="material-symbols-outlined text-xl md:text-2xl">{{ $appSettings['store_icon'] ?? 'chair' }}</span>
                            </div>
                            <span
                                class="text-xl md:text-2xl font-bold tracking-tight uppercase"
                                style="color: {{ $hdrText }};">
                                {{ $appSettings['store_name'] ?? config('app.name') }}
                            </span>
                        @endif
                    </a>
                </div>

                <!-- Navigation -->
                <nav class="hidden md:flex items-center gap-6 lg:gap-8">
                    <a class="text-sm font-semibold hover:text-primary transition-colors flex items-center gap-1.5 {{ request()->routeIs('explore') ? 'text-primary font-bold' : '' }}"
                        style="{{ request()->routeIs('explore') ? '' : 'color: ' . $hdrText . ';' }}"
                        href="{{ route('explore') }}">
                        <span class="material-symbols-outlined text-base">explore</span>
                        Explorar
                    </a>
                    @foreach(collect($navCategories ?? [])->take(3) as $navCat)
                        <a class="text-sm font-semibold hover:text-primary transition-colors"
                            style="color: {{ $hdrText }};"
                            href="{{ route('search', ['categories' => [$navCat->id]]) }}">{{ $navCat->name }}</a>
                    @endforeach
                    <a class="text-sm font-semibold hover:text-primary transition-colors"
                        style="color: {{ $hdrText }};"
                        href="{{ route('categories.index') }}">Categorias</a>
                    <a class="text-sm font-semibold hover:text-primary transition-colors"
                        style="color: {{ $hdrText }};"
                        href="{{ route('customer.orders') }}">Meus Pedidos</a>
                </nav>

                <!-- Search (oculto na Home para evitar busca duplicada com a barra do banner) -->
                <div class="flex-1 max-w-sm {{ request()->is('/') ? 'hidden' : 'hidden lg:block' }}">
                    <form action="{{ route('search') }}" method="GET" class="relative">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xl">search</span>
                        <input name="q" value="{{ request('q') }}"
                            class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-full py-2 pl-10 pr-4 text-sm focus:ring-2 focus:ring-primary/50 focus:border-primary outline-none transition-all"
                            placeholder="Buscar coleções exclusivas..." type="text" />
                    </form>
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-1 md:gap-3">
                    @auth
                        @if(auth()->user()->hasRole('Super Admin') || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Manager'))
                            <a href="{{ route('admin.dashboard') }}"
                                class="p-2 hover:opacity-80 rounded-full transition-colors"
                                style="color: {{ $hdrText }};"
                                title="Painel Admin">
                                <span class="material-symbols-outlined text-2xl">admin_panel_settings</span>
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}"
                            class="text-sm font-bold hover:text-primary transition-colors px-2"
                            style="color: {{ $hdrText }};">Entrar</a>
                    @endauth

                    <a href="{{ route('cart.index') }}"
                        class="p-2 hover:opacity-80 rounded-full transition-colors relative"
                        style="color: {{ $hdrText }};">
                        <span class="material-symbols-outlined text-2xl">shopping_cart</span>
                        @if(count(session()->get('cart', [])) > 0)
                            <span id="cart-count-badge"
                                class="absolute top-1 right-1 w-4 h-4 bg-primary text-[10px] font-bold text-white rounded-full flex items-center justify-center">
                                {{ count(session()->get('cart', [])) }}
                            </span>
                        @endif
                    </a>

                    @auth
                        <a href="{{ route('customer.dashboard') }}"
                            class="h-9 w-9 md:h-10 md:w-10 rounded-full overflow-hidden border-2 border-slate-100 dark:border-slate-700 ml-1 shadow-sm group">
                            <div
                                class="w-full h-full bg-primary/10 flex items-center justify-center text-primary font-bold group-hover:bg-primary group-hover:text-white transition-colors">
                                {{ substr(Auth::user()->name, 0, 1) }}
                            </div>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile Menu Overlay -->
    <template x-teleport="body">
        <div x-show="mobileMenuOpen" x-cloak class="fixed inset-0 z-[100] md:hidden" role="dialog" aria-modal="true">

            <!-- Backdrop -->
            <div x-show="mobileMenuOpen" x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"
                @click="mobileMenuOpen = false"></div>

            <!-- Menu Content -->
            <div x-show="mobileMenuOpen" x-transition:enter="transition ease-out duration-300 transform"
                x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-200 transform" x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="relative w-4/5 max-w-sm h-full bg-white dark:bg-slate-900 shadow-2xl flex flex-col overflow-hidden">

                <div class="p-6 flex items-center justify-between border-b border-slate-100 dark:border-slate-800">
                    <a href="/" class="flex items-center gap-2" @click="mobileMenuOpen = false">
                        @if($appSettings['store_logo'])
                            <img src="{{ asset('storage/' . $appSettings['store_logo']) }}"
                                class="h-8 w-auto object-contain" alt="{{ $appSettings['store_name'] }}">
                        @else
                            <div class="w-8 h-8 bg-primary rounded-lg flex items-center justify-center text-white">
                                <span
                                    class="material-symbols-outlined text-xl">{{ $appSettings['store_icon'] ?? 'chair' }}</span>
                            </div>
                            <span class="text-lg font-bold tracking-tight text-slate-900 dark:text-white uppercase">
                                {{ $appSettings['store_name'] ?? config('app.name') }}
                            </span>
                        @endif
                    </a>
                    <button @click="mobileMenuOpen = false"
                        class="p-2 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-full transition-colors text-slate-500">
                        <span class="material-symbols-outlined text-2xl">close</span>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto py-8 px-6">
                    <!-- Search inside mobile menu -->
                    <div class="mb-10">
                        <form action="{{ route('search') }}" method="GET" class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xl">search</span>
                            <input name="q" value="{{ request('q') }}"
                                class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-800 rounded-xl py-3 pl-10 pr-4 text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition-all"
                                placeholder="Buscar produtos..." type="text" />
                        </form>
                    </div>

                    <nav class="space-y-1">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em] mb-4">Navegação</p>
                        <a href="/"
                            class="flex items-center gap-3 px-4 py-3 text-slate-700 dark:text-slate-200 font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-primary transition-all group {{ request()->is('/') ? 'bg-primary/10 text-primary font-bold' : '' }}"
                            @click="mobileMenuOpen = false">
                            <span
                                class="material-symbols-outlined text-xl text-slate-400 group-hover:text-primary {{ request()->is('/') ? 'text-primary' : '' }}">home</span>
                            Início
                        </a>
                        <a href="{{ route('explore') }}"
                            class="flex items-center gap-3 px-4 py-3 text-slate-700 dark:text-slate-200 font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-primary transition-all group {{ request()->routeIs('explore') ? 'bg-primary/10 text-primary font-bold' : '' }}"
                            @click="mobileMenuOpen = false">
                            <span
                                class="material-symbols-outlined text-xl text-slate-400 group-hover:text-primary {{ request()->routeIs('explore') ? 'text-primary' : '' }}">explore</span>
                            Explorar
                        </a>
                        <a href="{{ route('categories.index') }}"
                            class="flex items-center gap-3 px-4 py-3 text-slate-700 dark:text-slate-200 font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-primary transition-all group"
                            @click="mobileMenuOpen = false">
                            <span
                                class="material-symbols-outlined text-xl text-slate-400 group-hover:text-primary">category</span>
                            Categorias
                        </a>
                        <a href="{{ route('home.family') }}"
                            class="flex items-center gap-3 px-4 py-3 text-slate-700 dark:text-slate-200 font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-primary transition-all group"
                            @click="mobileMenuOpen = false">
                            <span
                                class="material-symbols-outlined text-xl text-slate-400 group-hover:text-primary">history</span>
                            Nossa História
                        </a>
                        <a href="{{ route('customer.orders') }}"
                            class="flex items-center gap-3 px-4 py-3 text-slate-700 dark:text-slate-200 font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-primary transition-all group"
                            @click="mobileMenuOpen = false">
                            <span
                                class="material-symbols-outlined text-xl text-slate-400 group-hover:text-primary">package_2</span>
                            Meus Pedidos
                        </a>

                        <div class="h-px bg-slate-100 dark:bg-slate-800 my-6"></div>

                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em] mb-4">Marcas de tênis
                        </p>
                        @foreach($navCategories ?? [] as $navCat)
                            <a href="{{ route('search', ['categories' => [$navCat->id]]) }}"
                                class="flex items-center justify-between px-4 py-3 text-slate-600 dark:text-slate-300 font-medium rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-primary transition-all"
                                @click="mobileMenuOpen = false">
                                {{ $navCat->name }}
                                <span
                                    class="material-symbols-outlined text-sm opacity-0 group-hover:opacity-100 transition-opacity">chevron_right</span>
                            </a>
                        @endforeach
                    </nav>
                </div>

                <!-- Footer elements inside menu -->
                <div class="p-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50">
                    @auth
                        <div class="flex items-center gap-3 mb-6">
                            <div
                                class="w-10 h-10 rounded-full bg-primary flex items-center justify-center text-white font-bold">
                                {{ substr(Auth::user()->name, 0, 1) }}
                            </div>
                            <div>
                                <p class="text-sm font-bold text-slate-900 dark:text-white">{{ Auth::user()->name }}</p>
                                <a href="{{ route('customer.dashboard') }}"
                                    class="text-xs text-primary font-semibold hover:underline"
                                    @click="mobileMenuOpen = false">Ver perfil</a>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}"
                            class="flex items-center justify-center gap-2 w-full bg-primary text-white font-bold py-3 rounded-xl shadow-lg shadow-primary/20 mb-4"
                            @click="mobileMenuOpen = false">
                            <span class="material-symbols-outlined text-xl">login</span>
                            Entrar na Conta
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </template>

    <main>
        {{ $slot }}
    </main>

    <footer class="border-t" style="background-color: {{ $ftrBg }}; color: {{ $ftrText }}; border-color: {{ strtolower($ftrBg) === '#ffffff' ? 'rgba(226, 232, 240, 0.8)' : 'rgba(255, 255, 255, 0.1)' }};">
        @php
            $footerPhone = trim((string) ($appSettings['store_whatsapp'] ?? $appSettings['store_phone'] ?? ''));
            $footerPhoneDigits = preg_replace('/\\D/', '', $footerPhone);
            if ($footerPhoneDigits && !str_starts_with($footerPhoneDigits, '55')) {
                $footerPhoneDigits = '55' . $footerPhoneDigits;
            }
            $footerWhatsUrl = $footerPhoneDigits
                ? 'https://wa.me/' . $footerPhoneDigits . '?' . http_build_query(['text' => $appSettings['store_whatsapp_message'] ?? 'Olá! Gostaria de informações sobre os tênis.'])
                : null;

            $footerInstagram = trim((string) ($appSettings['store_instagram'] ?? ''));
            $footerInstagramUrl = $footerInstagram
                ? (preg_match('#^https?://#i', $footerInstagram) ? $footerInstagram : 'https://instagram.com/' . ltrim($footerInstagram, '@'))
                : null;

            $footerSocials = array_filter([
                ['label' => 'Instagram', 'url' => $footerInstagramUrl],
                ['label' => 'Facebook', 'url' => $appSettings['store_facebook'] ?? null],
                ['label' => 'TikTok', 'url' => $appSettings['store_tiktok'] ?? null],
                ['label' => 'YouTube', 'url' => $appSettings['store_youtube'] ?? null],
            ], fn ($social) => !empty($social['url']));
        @endphp

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-9 sm:py-11">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-12">
                <div class="sm:col-span-2 lg:col-span-2 space-y-4">
                    <a href="/" class="inline-flex items-center gap-3" aria-label="{{ $appSettings['store_name'] ?? config('app.name') }}">
                        @if(!empty($appSettings['store_logo']))
                            <img src="{{ str_starts_with($appSettings['store_logo'], 'http') ? $appSettings['store_logo'] : asset('storage/' . $appSettings['store_logo']) }}"
                                class="w-auto object-contain"
                                style="height: {{ min(48, ($appSettings['store_logo_size'] ?? 100) * 0.4) }}px; max-height: 48px;"
                                alt="{{ $appSettings['store_name'] ?? config('app.name') }}">
                        @else
                            <span class="size-9 rounded-xl bg-primary flex items-center justify-center text-white">
                                <span class="material-symbols-outlined">{{ $appSettings['store_icon'] ?? 'steps' }}</span>
                            </span>
                            <span class="text-lg font-black tracking-tight uppercase">{{ $appSettings['store_name'] ?? config('app.name') }}</span>
                        @endif
                    </a>

                    <p class="max-w-sm text-sm leading-relaxed opacity-75">
                        Tênis para corrida, treino e dia a dia.
                    </p>

                    @if($footerSocials)
                        <div class="flex flex-wrap gap-x-4 gap-y-2 text-xs font-semibold">
                            @foreach($footerSocials as $social)
                                <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" class="opacity-70 hover:opacity-100 hover:text-primary transition-colors">
                                    {{ $social['label'] }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <nav aria-label="Links do rodapé" class="space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider opacity-60">Loja</h2>
                    <ul class="space-y-2.5 text-sm">
                        <li><a class="opacity-75 hover:opacity-100 hover:text-primary transition-colors" href="{{ route('explore') }}">Explorar tênis</a></li>
                        <li><a class="opacity-75 hover:opacity-100 hover:text-primary transition-colors" href="{{ route('categories.index') }}">Marcas e categorias</a></li>
                        <li><a class="opacity-75 hover:opacity-100 hover:text-primary transition-colors" href="{{ route('customer.orders') }}">Meus pedidos</a></li>
                        <li><a class="opacity-75 hover:opacity-100 hover:text-primary transition-colors" href="{{ route('customer.dashboard') }}">Minha conta</a></li>
                    </ul>
                </nav>

                <div class="space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider opacity-60">Atendimento</h2>
                    <ul class="space-y-2.5 text-sm">
                        @if($footerWhatsUrl)
                            <li><a class="opacity-75 hover:opacity-100 hover:text-primary transition-colors" href="{{ $footerWhatsUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp · {{ $footerPhone }}</a></li>
                        @endif
                        @if(!empty($appSettings['store_email']))
                            <li><a class="opacity-75 hover:opacity-100 hover:text-primary transition-colors" href="mailto:{{ $appSettings['store_email'] }}">{{ $appSettings['store_email'] }}</a></li>
                        @endif
                        @if(!empty($appSettings['store_opening_hours']))
                            <li class="text-xs leading-relaxed opacity-60">{{ $appSettings['store_opening_hours'] }}</li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="mt-8 pt-5 border-t flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs opacity-60"
                style="border-color: {{ strtolower($ftrBg) === '#ffffff' ? 'rgba(226, 232, 240, 0.8)' : 'rgba(255, 255, 255, 0.1)' }};">
                <p>
                    © {{ date('Y') }} {{ $appSettings['store_name'] ?? 'Denner Tênis' }}.
                    @if(!empty($appSettings['store_document']))
                        CNPJ {{ $appSettings['store_document'] }}.
                    @endif
                    Todos os direitos reservados.
                </p>
                @if(!empty($appSettings['store_city']))
                    <p>{{ $appSettings['store_city'] }}{{ !empty($appSettings['store_state']) ? '/' . $appSettings['store_state'] : '' }}</p>
                @endif
            </div>
        </div>
    </footer>

    {{-- Botão Flutuante do WhatsApp --}}
    @php
        $rawFloatingPhone = $appSettings['store_whatsapp'] ?? $appSettings['store_phone'] ?? '5561985220100';
        $cleanFloatingPhone = preg_replace('/\D/', '', $rawFloatingPhone);
        if ($cleanFloatingPhone && !str_starts_with($cleanFloatingPhone, '55')) {
            $cleanFloatingPhone = '55' . $cleanFloatingPhone;
        }
        $floatingMsg = $appSettings['store_whatsapp_message'] ?? 'Olá! Gostaria de mais informações.';
        $whatsUrl = 'https://wa.me/' . ($cleanFloatingPhone ?: '5561985220100') . '?text=' . urlencode($floatingMsg);
    @endphp
    <a href="{{ $whatsUrl }}" target="_blank" rel="noopener noreferrer"
        aria-label="Fale conosco no WhatsApp"
        class="fixed bottom-24 right-4 sm:bottom-6 sm:right-6 z-50 flex items-center justify-center w-14 h-14 sm:w-16 sm:h-16 bg-[#25D366] hover:bg-[#20bd5a] text-white rounded-full shadow-2xl shadow-emerald-600/40 hover:scale-110 active:scale-95 transition-all duration-300 group">
        <span class="absolute -top-1 -right-1 flex size-3.5">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-300 opacity-75"></span>
            <span class="relative inline-flex rounded-full size-3.5 bg-emerald-400"></span>
        </span>
        <svg class="w-8 h-8 fill-current transition-transform group-hover:rotate-6" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L0 24l6.335-1.662c1.72 1.144 3.763 1.748 5.8 1.748h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
        </svg>
    </a>

    @stack('scripts')
</body>

</html>
