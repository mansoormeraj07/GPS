{{--
    Opening part of a white panel with a title. Close it with  @include('partials.card-end').
    Use:  @include('partials.card', ['title' => 'Recent alerts', 'subtitle' => 'Latest events', 'link' => ['label' => 'View all', 'url' => '#']])
--}}
<section class="flex min-w-0 flex-col rounded-2xl border border-slate-200/80 bg-white shadow-sm {{ $class ?? '' }}">
    <header class="flex flex-wrap items-start justify-between gap-3 px-5 pt-5 pb-3">
        <div>
            <h2 class="text-[15px] font-semibold text-slate-900">{{ $title }}</h2>
            @isset($subtitle)
                <p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }}</p>
            @endisset
        </div>
        @isset($link)
            <a href="{{ $link['url'] }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700">
                {{ $link['label'] }} <i data-lucide="arrow-up-right" class="size-3.5"></i>
            </a>
        @endisset
    </header>
    <div class="flex-1 px-5 pb-5 {{ $bodyClass ?? '' }}">
