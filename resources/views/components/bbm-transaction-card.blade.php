@props(['historyUrl', 'transactionCount', 'volume', 'debt'])

<x-dashboard-summary-card
    label="Total Transaksi BBM"
    :value="number_format($transactionCount, 0, ',', '.')"
    unit="Log"
    :href="$historyUrl"
    action="Riwayat"
    icon-path="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"
    theme="red"
>
    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
        <span>Vol: <strong class="text-white">{{ $volume }} L</strong></span>
        <span>Bon: <strong class="whitespace-nowrap rounded-full border border-white/20 bg-white/15 px-2 py-0.5 text-amber-200">{{ $debt }} L</strong></span>
    </div>
</x-dashboard-summary-card>
