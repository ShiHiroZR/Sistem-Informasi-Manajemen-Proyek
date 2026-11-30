@props([
    'value' => 0,
    'label' => 'Progres Pengerjaan',
    'showLabel' => true,
    'height' => 'h-2',
])

@php
    $percent = max(0, min(100, (int) $value));
    if ($percent >= 75) {
        $barClass = 'bg-emerald-500';
        $textClass = 'text-emerald-700';
    } elseif ($percent >= 35) {
        $barClass = 'bg-accent';
        $textClass = 'text-accent';
    } else {
        $barClass = 'bg-amber-500';
        $textClass = 'text-amber-700';
    }
@endphp

<div {{ $attributes }}>
    @if($showLabel)
        <div class="flex justify-between text-xs font-semibold mb-1">
            <span class="text-slate-500">{{ $label }}</span>
            <span class="{{ $textClass }} font-extrabold">{{ $percent }}%</span>
        </div>
    @endif
    <div class="w-full bg-slate-200/80 rounded-full {{ $height }} overflow-hidden">
        <div class="{{ $barClass }} {{ $height }} rounded-full transition-all duration-500" style="width: {{ $percent }}%"></div>
    </div>
</div>
