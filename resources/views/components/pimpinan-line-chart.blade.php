@props(['rows', 'label', 'unit', 'series', 'axis', 'verticalLabels' => false])

@php
    $rows = $rows->values();
    $count = $rows->count();
    $width = max(356, 66 + $count * ($verticalLabels ? 23 : 36));
    $left = 53;
    $right = $width - 38;
    $top = 16;
    $bottom = 179;
    $values = $rows->flatMap(fn ($row) => collect($series)->keys()->map(fn ($key) => (float) $row[$key]));
    $format = fn ($value) => rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    $bandHeight = $verticalLabels ? 8 + 6 * (int) $values->max(fn ($value) => strlen($format($value))) : 15;
    $labelY = $bottom + count($series) * $bandHeight + ($verticalLabels ? 12 : 19);
    $height = $verticalLabels
        ? $labelY + 12 + 8 * (int) $rows->max(fn ($row) => mb_strlen($row['name']))
        : $labelY + 13;

    $minimum = min(0, (float) $values->min());
    $maximum = max(0, (float) $values->max());
    $roughStep = $maximum == $minimum ? 1 : max($unit === 'L' ? 0.01 : 1, ($maximum - $minimum) / 4);
    $magnitude = 10 ** floor(log10($roughStep));
    $step = collect([1, 2, 5, 10])->map(fn ($factor) => $factor * $magnitude)
        ->first(fn ($candidate) => $candidate >= $roughStep);
    $floor = floor($minimum / $step) * $step;
    $ceiling = max($floor + $step, ceil($maximum / $step) * $step);
    $toY = fn ($value) => round($bottom - ($value - $floor) / ($ceiling - $floor) * ($bottom - $top), 2);
    $zeroY = $toY(0);
    $spacing = ($right - $left) / max(1, $count - 1);
    $groupWidth = min(32, $spacing * 0.8);
    $barGap = 2;
    $barWidth = ($groupWidth - $barGap * (count($series) - 1)) / count($series);
    $hitWidth = max(20, $groupWidth);
    $labelStep = $verticalLabels || ($count <= 12 && $rows->every(fn ($row) => isset($row['short'])))
        ? 1
        : max(1, (int) ceil($count / 10));

    $points = $rows->map(fn ($row, $index) => [
        'x' => round($left + ($count === 1 ? 0.5 : $index / ($count - 1)) * ($right - $left), 2),
        'name' => $row['name'],
        'short' => $row['short'] ?? \Illuminate\Support\Str::limit($row['name'], $count > 5 ? 10 : 14, '…'),
        'values' => collect($series)->map(fn ($item, $key) => [
            'y' => $toY($row[$key]),
            'text' => $format($row[$key]),
        ]),
    ]);

    $gradientId = 'bbm-area-' . \Illuminate\Support\Str::uuid();
    $lines = collect($series)->map(function ($item, $key) use ($points, $count, $zeroY) {
        $first = $points->first();
        $last = $points->last();
        $path = "M {$first['x']} {$first['values'][$key]['y']}";

        for ($index = 1; $index < $count; $index++) {
            $previous = $points[$index - 1];
            $point = $points[$index];
            // Horizontal tangents keep each segment within its endpoint values.
            $middle = round(($previous['x'] + $point['x']) / 2, 2);
            $path .= " C $middle {$previous['values'][$key]['y']}, $middle {$point['values'][$key]['y']}, {$point['x']} {$point['values'][$key]['y']}";
        }

        return [
            'stroke' => $path,
            'area' => "$path L {$last['x']} $zeroY L {$first['x']} $zeroY Z",
        ];
    });
@endphp

<figure {{ $attributes->class('min-w-0') }}
    x-data="{ chartType: 'garis', point: null, showPoint(event) {
        const target = event.target.closest('[data-chart-point]');
        if (!target) return;
        if (event.type === 'keydown') event.preventDefault();
        this.point = { name: target.dataset.name, value: target.dataset.value };
    } }"
    @focusin="showPoint($event)" @pointerover="showPoint($event)" @click="showPoint($event)"
    @keydown.enter="showPoint($event)" @keydown.space="showPoint($event)">
    <div class="pimpinan-chart-panel relative rounded-xl border border-slate-300 dark:border-slate-700/70">
        <div class="flex min-h-10 items-center justify-between gap-2 border-b border-slate-200 dark:border-slate-800 px-3 py-2 text-xs">
            <span class="shrink-0 text-slate-700 dark:text-slate-300">{{ $axis }} <span class="text-slate-500">·</span> {{ $unit }}</span>
            <span class="min-w-0 text-right font-semibold text-slate-900 dark:text-slate-100" aria-live="polite"
                x-text="point ? point.name + ' · ' + point.value : ''"></span>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 px-3 pt-2">
            <ul class="flex flex-wrap gap-1.5 text-xs text-slate-700 dark:text-slate-300" aria-label="Jenis BBM">
                @foreach ($series as $item)
                    <li class="pimpinan-chart-legend inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 font-semibold"
                        style="--legend-color: {{ $item['color'] }}">
                        <span class="size-2 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
                        {{ $item['label'] }}
                    </li>
                @endforeach
            </ul>
            <div class="inline-flex gap-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-950/50 p-0.5" role="group" aria-label="Jenis diagram">
                @foreach (['garis' => 'Garis', 'batang' => 'Batang'] as $type => $name)
                    <button type="button" @click="chartType = @js($type)" :aria-pressed="chartType === @js($type)"
                        :class="chartType === @js($type) ? 'bg-blue-700 text-white dark:bg-blue-600' : 'text-slate-700 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800'"
                        class="min-h-10 rounded-md px-3 text-xs font-semibold focus-visible:ring-2 focus-visible:ring-sky-400">{{ $name }}</button>
                @endforeach
            </div>
        </div>
        <div class="overflow-x-auto overscroll-x-contain px-1.5 pt-2 sm:px-3">
            <svg viewBox="0 0 {{ $width }} {{ $height }}" role="group" aria-label="{{ $label }}"
                class="block h-auto w-full" style="min-width: {{ $width }}px">
                <defs>
                    @foreach ($series as $key => $item)
                        <linearGradient id="{{ $gradientId }}-{{ $key }}" gradientUnits="userSpaceOnUse" x1="0" x2="0" y1="{{ $top }}" y2="{{ $bottom }}">
                            <stop offset="0%" stop-color="{{ $item['color'] }}" stop-opacity=".27" />
                            <stop offset="100%" stop-color="{{ $item['color'] }}" stop-opacity=".025" />
                        </linearGradient>
                    @endforeach
                </defs>
                @for ($tick = $floor; $tick <= $ceiling; $tick += $step)
                    <line x1="{{ $left }}" x2="{{ $right }}" y1="{{ $toY($tick) }}" y2="{{ $toY($tick) }}"
                        class="{{ $tick == 0 ? 'stroke-slate-400 dark:stroke-slate-600' : 'stroke-slate-300 dark:stroke-slate-800' }}"
                        stroke-dasharray="4 4" stroke-width="1" aria-hidden="true" />
                    <text x="{{ $left - 7 }}" y="{{ $toY($tick) + 3 }}" text-anchor="end"
                        class="fill-slate-600 dark:fill-slate-400" font-size="10">{{ $format($tick) }}</text>
                @endfor
                @if ($count > 1)
                    <g x-show="chartType === 'garis'" aria-hidden="true">
                        @foreach ($lines as $key => $line)
                            <path d="{{ $line['area'] }}" fill="url(#{{ $gradientId }}-{{ $key }})" />
                        @endforeach
                    </g>
                @endif
                @foreach ($series as $key => $item)
                    @php
                        $bandY = $bottom + 5 + $loop->index * $bandHeight;
                        $barOffset = $loop->index * ($barWidth + $barGap) - $groupWidth / 2;
                    @endphp
                    <g x-show="chartType === 'garis'" aria-hidden="true">
                        @if ($count > 1)
                            <path d="{{ $lines[$key]['stroke'] }}" fill="none" stroke="{{ $item['color'] }}" stroke-width="2.6"
                                vector-effect="non-scaling-stroke" data-chart-line
                                stroke-linejoin="round" stroke-linecap="round" />
                        @endif
                        @foreach ($points as $point)
                            <circle cx="{{ $point['x'] }}" cy="{{ $point['values'][$key]['y'] }}" r="3.3" fill="{{ $item['color'] }}"
                                stroke="var(--pimpinan-plot)" stroke-width="1.5" />
                        @endforeach
                    </g>
                    <g x-cloak x-show="chartType === 'batang'" aria-hidden="true">
                        @foreach ($points as $point)
                            <rect x="{{ round($point['x'] + $barOffset, 2) }}" y="{{ min($zeroY, $point['values'][$key]['y']) }}"
                                width="{{ round($barWidth, 2) }}" height="{{ abs($point['values'][$key]['y'] - $zeroY) }}"
                                rx="1" fill="{{ $item['color'] }}" data-chart-bar />
                        @endforeach
                    </g>
                    <text x="{{ $left - 24 }}" y="{{ $bandY + ($verticalLabels ? $bandHeight / 2 : 8) }}"
                        text-anchor="end" fill="{{ $item['color'] }}" font-size="9" aria-hidden="true">{{ $item['short'] }}</text>
                    @foreach ($points as $point)
                        @if ($verticalLabels)
                            <text x="{{ $point['x'] }}" y="{{ $bandY }}" text-anchor="end" dominant-baseline="middle"
                                transform="rotate(-90 {{ $point['x'] }} {{ $bandY }})"
                                fill="{{ $item['color'] }}" font-size="10" data-chart-value>{{ $point['values'][$key]['text'] }}</text>
                        @else
                            <text x="{{ $point['x'] }}" y="{{ $bandY + 9 }}" text-anchor="middle"
                                fill="{{ $item['color'] }}" font-size="10" data-chart-value>{{ $point['values'][$key]['text'] }}</text>
                        @endif
                    @endforeach
                @endforeach
                @foreach ($points as $index => $point)
                    @if (($index % $labelStep === 0 && $index < $count - $labelStep) || $loop->last)
                        @if ($verticalLabels)
                            <text x="{{ $point['x'] }}" y="{{ $labelY }}" text-anchor="end" dominant-baseline="middle"
                                transform="rotate(-90 {{ $point['x'] }} {{ $labelY }})"
                                class="fill-slate-600 dark:fill-slate-400" font-size="10" aria-hidden="true">{{ $point['name'] }}</text>
                        @else
                            <text x="{{ $point['x'] }}" y="{{ $labelY }}" text-anchor="middle"
                                class="fill-slate-600 dark:fill-slate-400" font-size="10" aria-hidden="true">{{ $point['short'] }}</text>
                        @endif
                    @endif
                    @php
                        $pointText = collect($series)->map(fn ($item, $key) => $item['label'] . ' ' . $point['values'][$key]['text'] . ' ' . $unit)->implode(' · ');
                    @endphp
                    <g role="button" tabindex="0" aria-label="{{ $point['name'] }}: {{ $pointText }}"
                        data-chart-point data-name="{{ $point['name'] }}" data-value="{{ $pointText }}" class="group cursor-pointer">
                        <rect x="{{ $point['x'] - $hitWidth / 2 }}" y="{{ $top }}" width="{{ $hitWidth }}" height="{{ $bottom - $top }}"
                            class="fill-transparent group-hover:fill-slate-900/5 dark:group-hover:fill-white/5 group-focus:fill-slate-900/5 dark:group-focus:fill-white/5" />
                    </g>
                @endforeach
            </svg>
        </div>
    </div>
    <figcaption class="mt-2 text-xs text-slate-600 dark:text-slate-400"><span class="sm:hidden">Geser grafik jika perlu. </span>Angka tiap kategori mengikuti warna jenis BBM.</figcaption>
</figure>
