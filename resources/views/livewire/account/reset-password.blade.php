<div class="mx-auto max-w-sm space-y-6">
    <h1 class="text-2xl font-semibold">Choose a new password</h1>

    <form wire:submit="save" class="space-y-4" novalidate>
        <x-ui.input name="email" label="Email" type="email" autocomplete="email" wire:model="email" />
        <x-ui.input name="password" label="New password" type="password" autocomplete="new-password" hint="At least 8 characters" wire:model="password" />
        <x-ui.button type="submit" loading="save" class="w-full">Save password</x-ui.button>
    </form>
</div>
