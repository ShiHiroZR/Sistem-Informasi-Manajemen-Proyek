@props([
    'size' => 'w-10 h-10',
    'rounded' => 'rounded-lg',
    'bg' => 'bg-primary',
    'textSize' => 'text-xl',
    'padding' => 'p-1',
])

@php
    $logoCandidates = [
        'images/logo-disva.png',
        'images/logo-disva.svg',
        'images/logo-disva.webp',
        'images/logo-disva.jpg',
    ];
    $logoPath = collect($logoCandidates)->first(fn ($path) => file_exists(public_path($path)));
@endphp

<div {{ $attributes->merge([
    'class' => trim("{$size} {$rounded} overflow-hidden flex items-center justify-center shrink-0 " . ($logoPath ? "bg-white {$padding} shadow-sm" : "{$bg} text-white font-extrabold {$textSize} shadow-sm"))
]) }}>
    @if($logoPath)
        <img src="{{ asset($logoPath) }}" alt="Logo DISVA" class="w-full h-full object-contain">
    @else
        {{-- Container Logo DISVA: letakkan gambar manual di public/images/logo-disva.png (.svg/.webp/.jpg)
             atau ganti langsung elemen di dalam container ini dengan tag <img> Anda --}}
        {{-- <img src="{{ asset('images/logo-disva.png') }}" alt="Logo DISVA" class="w-full h-full object-contain"> --}}
        <span>D</span>
    @endif
</div>
