<div class="mx-auto max-w-sm space-y-6">
    <h1 class="text-2xl font-semibold">Reset your password</h1>

    @if ($sent)
        <p role="status" class="rounded-control bg-success/10 p-3 text-sm text-success">If that email has an account, a reset link is on its way.</p>
    @else
        <form wire:submit="send" class="space-y-4" novalidate>
            <x-ui.input name="email" label="Email" type="email" autocomplete="email" wire:model="email" />
            <x-ui.button type="submit" loading="send" class="w-full">Send reset link</x-ui.button>
        </form>
    @endif
</div>
