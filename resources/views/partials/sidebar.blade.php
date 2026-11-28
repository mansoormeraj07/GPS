{{--
    Dark navy sidebar.
    Desktop (large screens): can be collapsed to icons only (button at the bottom).
    Phone / tablet: hidden, slides in when the ☰ button in the top bar is pressed.
--}}
@php
    $menu = config($area === 'admin' ? 'trackpro.admin_menu' : 'trackpro.client_menu');
    $areaLabel = $area === 'admin' ? 'Super Admin' : (auth()->user()?->company?->name ?? 'Client Portal');
@endphp

{{-- Dark overlay behind the mobile menu --}}
<div x-cloak x-show="mobileOpen" x-transition.opacity @click="mobileOpen = false"
     class="fixed inset-0 z-40 bg-navy-950/60 lg:hidden"></div>

<aside
    class="fixed inset-y-0 left-0 z-50 flex w-[272px] -translate-x-full flex-col bg-navy-900 transition-[width,transform] duration-200 lg:static lg:w-[264px] lg:translate-x-0"
    :class="{ 'translate-x-0!': mobileOpen, 'lg:w-[80px]!': collapsed }"
>
    {{-- Logo: the company's own logo (company users), else the portal logo, else icon + name (Settings → Branding) --}}
    @php $sideLogo = $brand['companyLogoUrl'] ?? $brand['logoUrl']; @endphp
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5" :class="collapsed && 'lg:justify-center lg:px-0'">
        @if ($sideLogo)
            <div class="flex h-10 shrink-0 items-center justify-center rounded-lg bg-white px-2 shadow-sm" :class="collapsed && 'lg:size-10 lg:px-1'">
                <img src="{{ $sideLogo }}" alt="{{ $brand['companyLogoUrl'] ? $brand['companyName'] : $brand['name'] }}"
                     class="h-7 w-auto max-w-[150px] object-contain" :class="collapsed && 'lg:max-w-[32px]'">
            </div>
            <div class="min-w-0 leading-tight" :class="collapsed && 'lg:hidden'">
                <div class="truncate text-[11px] font-medium text-blue-200/60">{{ $areaLabel }}</div>
            </div>
        @else
            <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-500 shadow-lg shadow-brand-500/40">
                <i data-lucide="map-pin" class="size-5 text-white"></i>
            </div>
            <div class="min-w-0 leading-tight" :class="collapsed && 'lg:hidden'">
                <div class="truncate text-[15px] font-bold tracking-tight text-white">{{ $brand['first'] }} @if ($brand['last'] !== '')<span class="text-brand-500">{{ $brand['last'] }}</span>@endif</div>
                <div class="truncate text-[11px] font-medium text-blue-200/60">{{ $areaLabel }}</div>
            </div>
        @endif
        <button type="button" @click="mobileOpen = false" class="ml-auto rounded-md p-1.5 text-blue-100/70 hover:bg-white/10 lg:hidden" aria-label="Close menu">
            <i data-lucide="x" class="size-5"></i>
        </button>
    </div>

    {{-- Menu --}}
    <nav class="thin-scroll flex-1 space-y-6 overflow-y-auto px-3 py-5">
        @foreach ($menu as $section => $items)
            <div>
                <div class="mb-2 px-3 text-[10.5px] font-semibold tracking-[0.12em] text-blue-200/45 uppercase" :class="collapsed && 'lg:hidden'">
                    {{ $section }}
                </div>
                <div class="mx-auto mb-2 hidden h-px w-8 bg-white/10" :class="collapsed && 'lg:block'"></div>
                <ul class="space-y-1">
                    @foreach ($items as $item)
                        @php
                            // Hide items this role may not use (e.g. Users is for Company Admins only)
                            if (isset($item['roles']) && ! in_array(auth()->user()?->role?->value, $item['roles'], true)) {
                                continue;
                            }
                            $base = str_replace('.index', '', $item['route']);
                            $active = request()->routeIs($base, $base.'.*');
                        @endphp
                        <li>
                            <a href="{{ route($item['route']) }}"
                               title="{{ $item['label'] }}"
                               class="group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-[13.5px] font-medium transition-colors
                                      {{ $active ? 'bg-brand-500 text-white shadow-md shadow-brand-500/30' : 'text-blue-100/75 hover:bg-white/[0.07] hover:text-white' }}"
                               :class="collapsed && 'lg:justify-center lg:px-0'"
                               @if ($active) aria-current="page" @endif>
                                <i data-lucide="{{ $item['icon'] }}" class="size-[18px] shrink-0"></i>
                                <span class="flex-1 truncate" :class="collapsed && 'lg:hidden'">{{ $item['label'] }}</span>
                                @if ($item['phase'] > config('trackpro.current_phase'))
                                    <span class="rounded bg-white/[0.07] px-1.5 py-0.5 text-[9.5px] font-semibold text-blue-200/55" :class="collapsed && 'lg:hidden'">Soon</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    @if ($brand['companyLogoUrl'])
        {{-- Company users with their own logo still see whose platform this is --}}
        <div class="px-5 pb-2 text-[10.5px] text-blue-200/45" :class="collapsed && 'lg:hidden'">Powered by {{ $brand['name'] }}</div>
    @endif

    {{-- Collapse button (desktop only) --}}
    <div class="hidden border-t border-white/10 p-3 lg:block">
        <button type="button" @click="collapsed = !collapsed"
                class="flex w-full items-center justify-center gap-2 rounded-lg py-2 text-xs font-medium text-blue-200/70 hover:bg-white/[0.07] hover:text-white">
            <span x-show="!collapsed" class="flex items-center gap-2"><i data-lucide="chevrons-left" class="size-4"></i> Collapse menu</span>
            <span x-cloak x-show="collapsed"><i data-lucide="chevrons-right" class="size-4"></i></span>
        </button>
    </div>
</aside>
