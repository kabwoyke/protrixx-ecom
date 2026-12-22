<div class="mx-auto max-w-sm space-y-6">
    <h1 class="text-2xl font-semibold">Create an account</h1>

    <form wire:submit="register" class="space-y-4" novalidate>
        <x-ui.input name="name" label="Full name" autocomplete="name" wire:model="name" />
        <x-ui.input name="email" label="Email" type="email" autocomplete="email" wire:model="email" />
        <x-ui.input name="phone" label="Phone (optional)" type="tel" autocomplete="tel" wire:model="phone" />
        <x-ui.input name="password" label="Password" type="password" autocomplete="new-password" hint="At least 8 characters" wire:model="password" />
        <x-ui.button type="submit" loading="register" class="w-full">Create account</x-ui.button>
    </form>

    <p class="text-sm">Already have one? <a href="{{ route('login') }}" wire:navigate class="underline">Sign in</a></p>
</div>
