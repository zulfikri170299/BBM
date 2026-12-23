@props(['label', 'value', 'unit', 'href', 'action', 'iconPath', 'theme'])

@php
    [$palette, $accent, $caption] = match ($theme) {
        'blue' => ['from-blue-600 via-blue-700 to-indigo-900 border-blue-400/30 shadow-blue-500/20 hover:shadow-blue-500/30', 'bg-sky-400/20', 'text-blue-100'],
        'teal' => ['from-cyan-600 via-teal-600 to-blue-800 border-cyan-400/30 shadow-cyan-500/20 hover:shadow-cyan-500/30', 'bg-teal-300/20', 'text-cyan-100'],
        'orange' => ['from-amber-500 via-orange-600 to-rose-700 border-orange-400/30 shadow-orange-500/20 hover:shadow-orange-500/30', 'bg-yellow-300/20', 'text-amber-100'],
        'red' => ['from-rose-600 via-rose-700 to-red-900 border-rose-400/30 shadow-rose-500/20 hover:shadow-rose-500/30', 'bg-amber-400/20', 'text-rose-100'],
    };
@endphp

<div {{ $attributes->class(['relative overflow-hidden rounded-xl sm:rounded-2xl bg-gradient-to-br text-white p-3 sm:p-5 shadow-md sm:shadow-lg border hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 group flex flex-col justify-between', $palette]) }}>
    <div class="absolute -top-10 -right-10 w-32 h-32 {{ $accent }} rounded-full blur-2xl group-hover:scale-125 transition-transform duration-500 pointer-events-none"></div>
    <div class="relative z-10">
        <div class="flex items-center justify-between gap-1">
            <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-lg sm:rounded-2xl bg-white/20 backdrop-blur-md border border-white/30 flex items-center justify-center shrink-0 shadow-inner">
                <svg class="w-4 h-4 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconPath }}" />
                </svg>
            </div>
            <a href="{{ $href }}" class="relative z-20 inline-flex items-center gap-1 text-[9px] sm:text-[11px] font-extrabold {{ $caption }} hover:text-white bg-white/15 hover:bg-white/25 border border-white/20 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-lg backdrop-blur-sm transition-all uppercase tracking-wider">
                {{ $action }}
                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" /></svg>
            </a>
        </div>
        <div class="mt-2.5 sm:mt-4">
            <h2 class="text-[9px] sm:text-[11px] font-bold {{ $caption }} uppercase tracking-wider">{{ $label }}</h2>
            <div class="mt-0.5 sm:mt-1 flex flex-wrap items-baseline gap-x-1 sm:gap-x-2">
                <span class="text-xl sm:text-4xl font-black tabular-nums">{{ $value }}</span>
                <span class="text-[10px] sm:text-xs font-extrabold {{ $caption }}">{{ $unit }}</span>
            </div>
        </div>
    </div>

    <div class="relative z-10 mt-3 sm:mt-5 pt-2 sm:pt-3.5 border-t border-white/20 text-[10px] sm:text-xs {{ $caption }}">
        {{ $slot }}
    </div>
</div>
