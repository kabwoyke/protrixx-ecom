<div class="mx-auto max-w-sm space-y-6">
    <h1 class="text-2xl font-semibold">Sign in</h1>

    @if (session('status'))
        <p role="status" class="rounded-control bg-success/10 p-3 text-sm text-success">{{ session('status') }}</p>
    @endif

    <form wire:submit="login" class="space-y-4" novalidate>
        <x-ui.input name="email" label="Email" type="email" autocomplete="email" wire:model="email" />
        <x-ui.input name="password" label="Password" type="password" autocomplete="current-password" wire:model="password" />
        <label class="flex min-h-11 items-center gap-3 text-sm"><input type="checkbox" wire:model="remember" class="size-5 accent-brand"> Keep me signed in</label>
        <x-ui.button type="submit" loading="login" class="w-full">Sign in</x-ui.button>
    </form>

    <p class="text-sm"><a href="{{ route('password.request') }}" wire:navigate class="underline">Forgot your password?</a></p>
    <p class="text-sm">New here? <a href="{{ route('register') }}" wire:navigate class="underline">Create an account</a></p>
</div>
