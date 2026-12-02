@props(['image' => null])

@if (! $image)
    <span {{ $attributes->merge(['class' => 'thumb empty-thumb', 'aria-hidden' => 'true']) }}></span>
@elseif (isset($image['preview']) || ! isset($image['slot']))
    <img {{ $attributes->merge(['class' => 'thumb']) }}
         src="{{ asset($image['preview'] ?? $image['path']) }}"
         alt=""
         loading="lazy"
         decoding="async">
@else
    @php
        $x = ((int) $image['slot'] % 4) * 100 / 3;
        $y = intdiv((int) $image['slot'], 4) * 100 / max(1, (int) $image['rows'] - 1);
        $height = (int) $image['rows'] * 100;
        $style = "background-image:url('".asset($image['path'])."');background-size:400% {$height}%;background-position:{$x}% {$y}%;";
    @endphp

    <span {{ $attributes->merge(['class' => 'thumb sprite', 'aria-hidden' => 'true', 'style' => $style]) }}></span>
@endif
