@props(['name', 'label', 'options' => [], 'placeholder' => null, 'selected' => null, 'id' => null])
@php
    $id ??= $name;
    $error = isset($errors) ? $errors->first($name) : '';
@endphp
<div>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->class([
            'block min-h-11 w-full rounded-control border bg-surface px-3 text-base',
            $error ? 'border-danger' : 'border-ink-soft/50',
        ]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm text-danger">{{ $error }}</p>
    @endif
</div>
