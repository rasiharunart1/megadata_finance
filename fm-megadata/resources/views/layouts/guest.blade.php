<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow, noarchive">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} · {{ config('brand.name') }}</title>

        @include('layouts.head')
    </head>
    <body class="font-sans antialiased bg-background text-foreground">
        <!-- Toggle tema -->
        <button type="button" onclick="toggleTheme()" class="icon-btn fixed right-4 top-4 z-50" aria-label="Ganti tema gelap/terang" title="Ganti tema">
            <x-icon name="moon" class="h-[18px] w-[18px] dark:hidden" />
            <x-icon name="sun" class="hidden h-[18px] w-[18px] dark:block" />
        </button>

        <div class="flex min-h-screen flex-col items-center justify-center p-4">
            <div class="mb-6 flex flex-col items-center text-center">
                <img src="{{ asset('images/logo.svg') }}" alt="{{ config('brand.name') }}" class="mb-3 h-12 w-auto select-none object-contain dark:hidden" draggable="false">
                <img src="{{ asset('images/logo-light.svg') }}" alt="{{ config('brand.name') }}" class="mb-3 hidden h-12 w-auto select-none object-contain dark:block" draggable="false">
                <p class="text-sm text-muted-foreground">{{ config('brand.tagline') }}</p>
            </div>

            <div class="w-full {{ $width === 'lg' ? 'max-w-2xl' : 'max-w-sm' }}">
                {{ $slot }}
            </div>

            <p class="mt-8 text-xs text-muted-foreground">&copy; {{ now()->format('Y') }} {{ config('brand.name') }}</p>
        </div>

        <x-toaster />
    </body>
</html>
