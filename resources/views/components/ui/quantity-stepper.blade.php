@props(['value' => 1, 'min' => 1, 'max' => 99, 'label' => 'Quantity'])
{{-- Works with wire:model or x-model through x-modelable. The server still validates stock. --}}
<div
    x-data="{
        quantity: {{ (int) $value }},
        set(next) { this.quantity = Math.min({{ (int) $max }}, Math.max({{ (int) $min }}, parseInt(next) || {{ (int) $min }})) },
    }"
    x-modelable="quantity"
    {{ $attributes->class('inline-flex w-fit items-center rounded-control border border-line') }}
    role="group"
    aria-label="{{ $label }}"
>
    <button type="button" class="size-11 text-lg disabled:opacity-40" x-on:click="set(quantity - 1)" x-bind:disabled="quantity <= {{ (int) $min }}" aria-label="Decrease quantity">&minus;</button>
    <input type="text" inputmode="numeric" class="h-11 w-12 bg-transparent text-center" x-bind:value="quantity" x-on:change="set($event.target.value); $event.target.value = quantity" aria-label="{{ $label }}">
    <button type="button" class="size-11 text-lg disabled:opacity-40" x-on:click="set(quantity + 1)" x-bind:disabled="quantity >= {{ (int) $max }}" aria-label="Increase quantity">+</button>
</div>
