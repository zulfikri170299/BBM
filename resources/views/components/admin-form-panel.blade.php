@props(['title'])

<section {{ $attributes->class('mx-auto px-3 py-4 sm:px-6 sm:py-8') }} aria-labelledby="admin-form-title">
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900">
        <div class="rounded-t-2xl border-b border-slate-200 bg-gradient-to-r from-indigo-50 to-slate-50 px-4 py-4 sm:px-6 dark:border-white/10 dark:from-indigo-500/10 dark:to-slate-800/40">
            <h1 id="admin-form-title" class="text-lg font-bold tracking-tight text-slate-900 sm:text-xl dark:text-white">{{ $title }}</h1>
        </div>
        <div class="p-4 sm:p-6">
            {{ $slot }}
        </div>
    </div>
</section>
