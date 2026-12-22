@props(['title' => null, 'noindex' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? "{$title} · " : '' }}{{ config('app.name') }}</title>
    @if ($noindex)
        {{-- Private pages: keep them out of search engines and referrer headers. --}}
        <meta name="robots" content="noindex">
        <meta name="referrer" content="same-origin">
    @endif
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-dvh flex-col bg-surface font-sans text-ink antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:m-2 focus:rounded-control focus:bg-surface focus:px-4 focus:py-2">Skip to content</a>

    <header class="border-b border-line">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-3 px-4 py-2 sm:gap-x-6 sm:px-6">
            <a href="{{ route('home') }}" wire:navigate class="mr-auto flex min-h-11 items-center text-lg font-semibold sm:mr-0">{{ config('app.name') }}</a>
            <form action="{{ route('shop') }}" method="get" role="search" class="order-last w-full sm:order-none sm:ml-auto sm:w-72">
                <label for="site-search" class="sr-only">Search products</label>
                <input id="site-search" type="search" name="q" maxlength="100" placeholder="Search" class="min-h-11 w-full rounded-control border border-ink-soft/50 px-3.5">
            </form>
            <a href="{{ auth()->check() ? route('account') : route('login') }}" wire:navigate class="flex min-h-11 items-center rounded-control px-2 text-sm font-semibold hover:bg-muted">{{ auth()->check() ? 'Account' : 'Sign in' }}</a>
            <livewire:cart-drawer />
            <nav aria-label="Categories" class="w-full overflow-x-auto">
                <ul class="flex gap-5 text-sm font-medium whitespace-nowrap">
                    <li><a href="{{ route('shop') }}" wire:navigate class="flex min-h-11 items-center hover:text-brand">All products</a></li>
                    @foreach ($navCategories as $item)
                        <li><a href="{{ route('category', $item) }}" wire:navigate class="flex min-h-11 items-center hover:text-brand">{{ $item->name }}</a></li>
                    @endforeach
                </ul>
            </nav>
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
