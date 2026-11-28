{{-- Top bar: menu button (phones), search, notifications, logged-in user with logout. --}}
@php
    $user = auth()->user();
    $subtitle = $user->isSuperAdmin() ? 'Super Admin' : $user->role->label().' · '.$user->company?->name;
@endphp

<header class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
    <button type="button" @click="mobileOpen = true" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Open menu">
        <i data-lucide="menu" class="size-5"></i>
    </button>

    <label class="relative hidden w-full max-w-sm md:block">
        <span class="sr-only">Search</span>
        <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"></i>
        <input type="search" placeholder="{{ $area === 'admin' ? 'Search companies, IMEI, users…' : 'Search vehicles or drivers…' }}"
               class="h-10 w-full rounded-lg border border-slate-200 bg-slate-50 pr-3 pl-9 text-sm outline-none placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/15">
    </label>

    <div class="ml-auto flex items-center gap-2 sm:gap-3">
        {{-- Notification bell (Phase 6). Data from App\View\TopbarComposer, behaviour in resources/js/alerts-bell.js --}}
        @if ($bell)
            <div class="relative" x-data="alertsBell(@js($bell))" @click.outside="open = false" @keydown.escape.window="open = false">
                <button type="button" @click="toggle()" class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                        :aria-expanded="open" aria-label="Notifications" data-bell>
                    <i data-lucide="bell" class="size-5"></i>
                    <span x-cloak x-show="unread > 0" x-text="unread > 99 ? '99+' : unread" data-bell-count
                          class="absolute -top-0.5 -right-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white ring-2 ring-white">{{ $bell['unread'] ?: '' }}</span>
                </button>

                <div x-cloak x-show="open" x-transition.origin.top.right data-bell-panel
                     class="absolute right-0 z-30 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
                    @if ($bell['mode'] === 'company')
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                            <div class="text-sm font-semibold">Alerts <span class="font-normal text-slate-500" x-show="unread > 0" x-text="'· ' + unread + ' unread'"></span></div>
                            <button type="button" class="text-xs font-semibold text-brand-600 hover:text-brand-700" x-show="unread > 0" @click="readAll()">Mark all read</button>
                        </div>
                        <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                            <li x-show="loading" class="px-4 py-6 text-center text-sm text-slate-500">Loading…</li>
                            <li x-show="failed" class="px-4 py-6 text-center text-sm text-red-600">Could not load alerts. Try again later.</li>
                            <li x-show="!loading && !failed && items.length === 0" class="px-4 py-6 text-center text-sm text-slate-500">No alerts yet.</li>
                            <template x-for="item in items" :key="item.id">
                                <li class="flex gap-3 px-4 py-3" :class="item.read ? '' : 'bg-brand-50/40'">
                                    <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="dotClass(item)"></span>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[13px] leading-snug" :class="item.read ? 'text-slate-600' : 'font-semibold text-slate-900'" x-text="item.title"></div>
                                        <div class="mt-0.5 flex items-center gap-2 text-[11px] text-slate-500">
                                            <span x-text="item.time"></span>
                                            <span x-show="item.simulated" class="rounded bg-amber-50 px-1.5 py-px font-semibold text-amber-800 ring-1 ring-amber-600/25">Simulated</span>
                                        </div>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    @else
                        <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold">Subscriptions ending within 14 days</div>
                        <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                            @forelse ($bell['items'] as $item)
                                <li>
                                    <a href="{{ $item['url'] }}" class="flex gap-3 px-4 py-3 hover:bg-slate-50">
                                        <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $item['urgent'] ? 'bg-red-500' : 'bg-amber-500' }}"></span>
                                        <span class="min-w-0">
                                            <span class="block truncate text-[13px] font-semibold">{{ $item['title'] }}</span>
                                            <span class="block text-[11px] text-slate-500">{{ $item['text'] }}</span>
                                        </span>
                                    </a>
                                </li>
                            @empty
                                <li class="px-4 py-6 text-center text-sm text-slate-500">Nothing ends soon.</li>
                            @endforelse
                        </ul>
                    @endif
                    <a href="{{ $bell['allUrl'] }}" class="block border-t border-slate-100 px-4 py-2.5 text-center text-xs font-semibold text-brand-600 hover:bg-slate-50">
                        {{ $bell['mode'] === 'company' ? 'See all alerts' : 'See all subscriptions' }} →
                    </a>
                </div>
            </div>
        @endif

        {{-- User menu --}}
        <div class="relative border-l border-slate-200 pl-3" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" @click="open = !open" class="flex items-center gap-3 rounded-lg py-1 pr-1 text-left hover:bg-slate-50" :aria-expanded="open">
                <span class="flex size-9 items-center justify-center rounded-full bg-navy-900 text-xs font-bold text-white">{{ $user->initials() }}</span>
                <span class="hidden leading-tight lg:block">
                    <span class="block text-sm font-semibold">{{ $user->name }}</span>
                    <span class="block text-[11px] text-slate-500">{{ $subtitle }}</span>
                </span>
                <i data-lucide="chevron-down" class="hidden size-4 text-slate-400 lg:block"></i>
            </button>

            <div x-cloak x-show="open" x-transition.origin.top.right
                 class="absolute right-0 z-30 mt-2 w-64 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
                <div class="border-b border-slate-100 px-4 py-3">
                    <div class="truncate text-sm font-semibold">{{ $user->name }}</div>
                    <div class="truncate text-xs text-slate-500">{{ $user->email }}</div>
                    <div class="mt-1 text-[11px] font-medium text-brand-600">{{ $subtitle }}</div>
                </div>
                <a href="#" data-install-trigger hidden class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <i data-lucide="smartphone" class="size-4"></i> Install app
                </a>
                <a href="{{ route('account.password') }}" class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <i data-lucide="key-round" class="size-4"></i> Change password
                </a>
                <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm font-medium text-red-600 hover:bg-red-50">
                        <i data-lucide="log-out" class="size-4"></i> Log out
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
