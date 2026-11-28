{{--
    One KPI card.
    Use:  @include('partials.stat-card', ['label' => 'Total Vehicles', 'value' => '1,286', 'icon' => 'truck', 'tone' => 'blue', 'note' => '+64 this month'])
    Optional: 'unit' => 'km', 'accent' => true (filled electric-blue card)
--}}
@php
    $tones = [
        'blue' => 'bg-brand-50 text-brand-600',
        'navy' => 'bg-indigo-50 text-navy-800',
        'green' => 'bg-green-50 text-green-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'slate' => 'bg-slate-100 text-slate-600',
        'red' => 'bg-red-50 text-red-600',
        'violet' => 'bg-violet-50 text-violet-700',
        'cyan' => 'bg-cyan-50 text-cyan-700',
    ];
    $accent = $accent ?? false;
@endphp

<div class="relative overflow-hidden rounded-2xl border p-5 shadow-sm {{ $accent ? 'border-brand-600 bg-brand-600 text-white shadow-brand-600/25' : 'border-slate-200/80 bg-white' }}">
    @if ($accent)
        <div class="pointer-events-none absolute -top-10 -right-10 size-32 rounded-full bg-white/10"></div>
    @endif
    <div class="relative flex items-start justify-between gap-3">
        <span class="text-[13px] font-medium {{ $accent ? 'text-blue-100' : 'text-slate-500' }}">{{ $label }}</span>
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $accent ? 'bg-white/15 text-white' : $tones[$tone ?? 'blue'] }}">
            <i data-lucide="{{ $icon }}" class="size-5"></i>
        </span>
    </div>
    <div class="relative mt-1 flex items-baseline gap-1.5">
        <span class="text-[28px] leading-none font-bold tracking-tight">{{ $value }}</span>
        @isset($unit)
            <span class="text-sm font-medium {{ $accent ? 'text-blue-100' : 'text-slate-500' }}">{{ $unit }}</span>
        @endisset
    </div>
    @isset($note)
        <div class="relative mt-3 text-xs {{ $accent ? 'text-blue-100' : 'text-slate-500' }}">{!! $note !!}</div>
    @endisset
</div>
