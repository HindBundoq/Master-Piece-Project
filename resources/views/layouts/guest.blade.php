<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Log in · ToGift Admin</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=readex-pro:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-brand-ink antialiased">
        <div class="flex min-h-screen flex-col items-center bg-brand-cream px-4 pt-10 sm:justify-center sm:pt-0">
            <a href="/" class="flex items-center gap-2" aria-label="ToGift admin">
                <svg width="44" height="44" viewBox="0 0 100 100" aria-hidden="true">
                    <rect x="14" y="42" width="72" height="46" rx="8" fill="#800020" />
                    <rect x="8" y="28" width="84" height="20" rx="6" fill="#800020" />
                    <rect x="44" y="28" width="12" height="60" fill="#D45060" />
                </svg>
                <div>
                    <div class="text-2xl font-bold leading-none text-brand">ToGift</div>
                    <div class="text-sm text-brand-muted">Admin dashboard</div>
                </div>
            </a>

            <div class="card mt-6 w-full overflow-hidden px-6 py-5 sm:max-w-md">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
