@props(['name', 'title'])
<x-ui.modal :name="$name" :title="$title" panel="mr-0 ml-auto my-0 h-dvh max-h-dvh w-[min(24rem,100%)] max-w-none" {{ $attributes }}>
    {{ $slot }}
</x-ui.modal>
