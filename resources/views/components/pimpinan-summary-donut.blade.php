@props(['items', 'unit', 'compact' => false, 'inlineLegend' => false])

@php
    $total = $items->sum('value');
    $positiveTotal = $items->sum(fn ($item) => max(0, $item['value']));
    $percentage = fn ($value) => $positiveTotal > 0 ? max(0, $value) / $positiveTotal * 100 : 0;
    $shares = $items->filter(fn ($item) => $unit === 'L' || $item['value'] > 0);
    $showLargestShare = $compact && $unit === 'unit';
    if ($showLargestShare) {
        $shares = $shares->sortByDesc('value')->take(1);
    }
    $offset = 0;
    $segments = $items->filter(fn ($item) => $item['value'] > 0)->map(function ($item, $key) use ($percentage, &$offset) {
        $start = round($offset, 6);
        $offset += $percentage($item['value']);
        $end = round($offset, 6);

        return "var(--pimpinan-donut-$key) {$start}% {$end}%";
    });
    $background = match ($segments->count()) {
        0 => 'var(--pimpinan-donut-empty)',
        1 => "var(--pimpinan-donut-{$segments->keys()->first()})",
        default => 'conic-gradient(' . $segments->implode(', ') . ')',
    };
    $format = fn ($value) => rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
@endphp

<span {{ $attributes->class([
    'min-w-0 items-center',
    'grid w-full grid-cols-[minmax(0,1fr)_auto] gap-x-1.5 gap-y-1.5 sm:gap-x-2 sm:gap-y-2.5' => $compact,
    'flex flex-wrap justify-center gap-4 rounded-xl border border-slate-300 dark:border-slate-700/70 bg-[var(--pimpinan-plot)] p-4 sm:gap-8 sm:p-6' => !$compact,
]) }}>
    @if ($compact)
        <span class="min-w-0 break-words text-2xl font-bold tabular-nums text-slate-950 dark:text-white sm:text-3xl">
            {{ $format($total) }} <span class="text-xs font-medium text-slate-600 dark:text-slate-400">{{ $unit }}</span>
        </span>
    @endif
    <span @class([
        'grid shrink-0 place-items-center rounded-full',
        'size-14 sm:size-[4.25rem] xl:size-20' => $compact,
        'size-28 sm:size-40' => !$compact,
    ]) data-summary-donut style="background: {{ $background }}">
        <span @class([
            'grid place-content-center justify-items-center rounded-full text-center tabular-nums',
            'size-11 sm:size-14 xl:size-16' => $compact,
            'bg-[var(--pimpinan-card-base)]' => $compact,
            'size-[5.5rem] bg-[var(--pimpinan-plot)] sm:size-32' => !$compact,
        ])>
            @unless ($compact)
                <span class="text-xs text-slate-600 dark:text-slate-400">Total</span>
                <span class="mb-0.5 text-xs font-bold text-slate-900 sm:text-lg dark:text-slate-100">{{ $format($total) }} {{ $unit }}</span>
            @endunless
            @forelse ($shares as $key => $item)
                @if ($showLargestShare)
                    <span class="max-w-[2.25rem] truncate text-[9px] font-semibold leading-tight text-slate-600 sm:max-w-12 sm:text-xs dark:text-slate-400"
                        title="{{ $item['name'] }}">{{ $item['short'] ?? $item['name'] }}</span>
                @endif
                <span data-donut-percent="{{ $key }}" @class([
                    'inline-flex items-center gap-0.5 whitespace-nowrap text-[10px] font-semibold leading-[11px] text-slate-900 dark:text-slate-100',
                    'xl:text-xs xl:leading-4' => $compact,
                    'sm:text-xs sm:leading-4' => !$compact,
                ])>
                    @unless ($showLargestShare)
                        <span class="size-1.5 shrink-0 rounded-full" style="background-color: var(--pimpinan-donut-{{ $key }})" aria-hidden="true"></span>
                        <span class="sr-only">{{ $item['name'] }}</span>
                    @endunless
                    {{ $format(round($percentage($item['value']), 1)) }}%
                </span>
            @empty
                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">0%</span>
            @endforelse
        </span>
    </span>
    <span @class([
        'min-w-0',
        'col-span-2 border-t border-slate-300 pt-1.5 sm:pt-2 dark:border-slate-700/70' => $compact,
        'flex flex-wrap gap-x-2 gap-y-1 sm:gap-x-3 sm:gap-y-1.5' => $inlineLegend,
        'grid grid-cols-2 gap-x-1.5 gap-y-1 sm:gap-2' => $compact && !$inlineLegend,
        'grid gap-3' => !$compact && !$inlineLegend,
    ])>
        @foreach ($items as $key => $item)
            @if ($inlineLegend)
                <span data-donut-category="{{ $key }}" class="inline-flex items-center gap-1 whitespace-nowrap text-[10px] leading-snug text-slate-700 sm:text-xs dark:text-slate-300">
                    <span class="size-1.5 shrink-0 rounded-full" style="background-color: var(--pimpinan-donut-{{ $key }})" aria-hidden="true"></span>
                    {{ $item['short'] ?? $item['name'] }}
                    <span class="font-semibold tabular-nums text-slate-900 dark:text-slate-100">{{ $format($item['value']) }} {{ $unit }}</span>
                </span>
            @else
                <span data-donut-category="{{ $key }}" class="min-w-0">
                    <span @class(['flex items-start gap-1 leading-snug text-slate-700 sm:gap-1.5 dark:text-slate-300', 'text-[10px] sm:text-xs' => $compact, 'text-xs' => !$compact])>
                        <span class="mt-1 size-1.5 shrink-0 rounded-full sm:size-2" style="background-color: var(--pimpinan-donut-{{ $key }})" aria-hidden="true"></span>
                        @if ($compact && $key === 'dex')
                            <span class="sm:hidden" aria-hidden="true">Dex</span>
                            <span class="sr-only sm:not-sr-only">{{ $item['name'] }}</span>
                        @else
                            {{ $item['name'] }}
                        @endif
                    </span>
                    <span class="mt-0.5 block text-xs font-semibold tabular-nums text-slate-900 sm:whitespace-nowrap sm:text-sm dark:text-slate-100">{{ $format($item['value']) }} {{ $unit }}</span>
                </span>
            @endif
        @endforeach
        @if ($items->contains(fn ($item) => $item['value'] < 0))
            <span class="{{ $compact ? 'col-span-full ' : '' }}text-xs text-slate-600 dark:text-slate-400">Persentase berdasarkan volume positif.</span>
        @endif
    </span>
</span>
