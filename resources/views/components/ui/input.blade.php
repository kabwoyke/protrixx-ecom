@props(['name', 'label', 'type' => 'text', 'hint' => null, 'id' => null])
@php
    $id ??= $name;
    $error = isset($errors) ? $errors->first($name) : '';
    $describedBy = $error ? "{$id}-error" : ($hint ? "{$id}-hint" : null);
@endphp
<div>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->class([
            'block min-h-11 w-full rounded-control border bg-surface px-3.5 text-base',
            $error ? 'border-danger' : 'border-ink-soft/50',
        ]) }}
    >
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm text-danger">{{ $error }}</p>
    @elseif ($hint)
        <p id="{{ $id }}-hint" class="mt-1.5 text-sm text-ink-soft">{{ $hint }}</p>
    @endif
</div>
