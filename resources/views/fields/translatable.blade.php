@props([
    'content' => '',
])
<div {{ $attributes->only(['class'])->merge(['class' => 'translatable-field']) }}
     data-show-when-field="{{ $attributes->get('name') }}"
>
    {!! $content !!}
</div>
