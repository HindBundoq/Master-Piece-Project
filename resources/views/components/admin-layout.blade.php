@props(['title' => 'Dashboard', 'subtitle' => null])

@php
    // Sidebar links: [route name, label, Material Symbols icon]
    $links = [
        ['dashboard', 'Overview', 'space_dashboard'],
        ['admin.stores', 'Stores', 'storefront'],
        ['admin.products', 'Products', 'redeem'],
        ['admin.categories', 'Categories', 'category'],
        ['admin.occasions', 'Occasions', 'celebration'],
        ['admin.orders', 'Orders', 'local_shipping'],
        ['admin.users', 'Members', 'group'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }} · ToGift Admin</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=readex-pro:400,500,600,700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-brand-cream font-sans text-brand-ink antialiased" x-data="{ sidebarOpen: false }">

    {{-- Skip link for keyboard users (WCAG 2.4.1) --}}
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Skip to content</a>

    {{-- Mobile overlay --}}
    <div x-cloak x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-30 bg-black/40 lg:hidden" @click="sidebarOpen = false"></div>

    {{-- Sidebar --}}
    <aside
        class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-brand-border bg-white transition-transform lg:translate-x-0"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        aria-label="Main navigation"
    >
        <div class="flex h-16 items-center gap-2 border-b border-brand-border px-5">
            <svg width="32" height="32" viewBox="0 0 100 100" aria-hidden="true">
                <rect x="14" y="42" width="72" height="46" rx="8" fill="#800020" />
                <rect x="8" y="28" width="84" height="20" rx="6" fill="#800020" />
                <rect x="44" y="28" width="12" height="60" fill="#D45060" />
            </svg>
            <div>
                <div class="text-lg font-bold leading-none text-brand">ToGift</div>
                <div class="text-xs text-brand-muted">Admin dashboard</div>
            </div>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto p-3">
            @foreach ($links as [$route, $label, $icon])
                @php $active = request()->routeIs($route); @endphp
                <a href="{{ route($route) }}"
                   @class([
                       'flex min-h-[44px] items-center gap-3 rounded-lg px-3 text-sm font-medium transition',
                       'bg-brand text-white' => $active,
                       'text-brand-muted hover:bg-brand-cream hover:text-brand-ink' => ! $active,
                   ])
                   @if ($active) aria-current="page" @endif>
                    <span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span>
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="border-t border-brand-border p-3">
            <div class="mb-2 px-3 text-sm">
                <div class="font-medium">{{ auth()->user()->name }}</div>
                <div class="truncate text-xs text-brand-muted">{{ auth()->user()->email }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex min-h-[44px] w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-brand-muted hover:bg-brand-cream hover:text-brand-ink">
                    <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                    Log out
                </button>
            </form>
        </div>
    </aside>

    {{-- Main area --}}
    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-brand-border bg-white/90 px-4 backdrop-blur sm:px-6">
            <button type="button" class="btn-icon lg:hidden" @click="sidebarOpen = true" aria-label="Open menu">
                <span class="material-symbols-outlined">menu</span>
            </button>
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-lg font-semibold">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="hidden truncate text-sm text-brand-muted sm:block">{{ $subtitle }}</p>
                @endif
            </div>
            {{ $actions ?? '' }}
        </header>

        <main id="main" class="p-4 sm:p-6">
            {{ $slot }}
        </main>
    </div>

    {{-- Toasts (bottom right), read by screen readers --}}
    <div class="fixed bottom-4 right-4 z-[60] flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2" aria-live="polite" x-data>
        <template x-for="t in $store.toasts.items" :key="t.id">
            <div x-transition
                 class="flex items-start gap-3 rounded-lg px-4 py-3 text-sm text-white shadow-lg"
                 :class="t.type === 'error' ? 'bg-brand-error' : 'bg-brand-success'">
                <span class="material-symbols-outlined" x-text="t.type === 'error' ? 'error' : 'check_circle'" aria-hidden="true"></span>
                <span class="flex-1" x-text="t.message"></span>
                <button type="button" class="opacity-80 hover:opacity-100" @click="$store.toasts.remove(t.id)" aria-label="Dismiss">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
        </template>
    </div>

    {{-- Confirm dialog --}}
    <div x-data x-cloak x-show="$store.confirm.open" class="fixed inset-0 z-[70] flex items-center justify-center bg-black/40 p-4"
         @keydown.escape.window="$store.confirm.open && $store.confirm.answer(false)">
        <div class="card w-full max-w-sm p-6" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" @click.outside="$store.confirm.answer(false)">
            <h2 id="confirm-title" class="text-lg font-semibold" x-text="$store.confirm.title"></h2>
            <p class="mt-2 text-sm text-brand-muted" x-text="$store.confirm.message"></p>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" class="btn-secondary" @click="$store.confirm.answer(false)">Cancel</button>
                <button type="button" class="btn-danger" @click="$store.confirm.answer(true)" x-text="$store.confirm.confirmLabel"></button>
            </div>
        </div>
    </div>
</body>
</html>
