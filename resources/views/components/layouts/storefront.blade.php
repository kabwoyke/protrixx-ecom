@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? "{$title} · " : '' }}{{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-dvh flex-col bg-surface font-sans text-ink antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:m-2 focus:rounded-control focus:bg-surface focus:px-4 focus:py-2">Skip to content</a>

    <header class="border-b border-line">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}" wire:navigate class="text-lg font-semibold">{{ config('app.name') }}</a>
        </div>
    </header>

    <main id="main" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-10">
        {{ $slot }}
    </main>

    <footer class="border-t border-line bg-muted">
        <div class="mx-auto max-w-7xl px-4 py-8 text-sm text-ink-soft sm:px-6">
            &copy; {{ date('Y') }} {{ config('app.name') }}
        </div>
    </footer>

    <x-ui.toast />
    @livewireScripts
</body>
</html>
