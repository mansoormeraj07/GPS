{{-- Company users: "your subscription ends soon / has expired". Data from App\View\TopbarComposer. --}}
@if (! empty($subscriptionNotice))
    @php
        $tone = [
            'red' => 'border-red-200 bg-red-50 text-red-800',
            'amber' => 'border-amber-200 bg-amber-50 text-amber-900',
            'blue' => 'border-brand-100 bg-brand-50 text-brand-800',
        ][$subscriptionNotice['tone']] ?? 'border-slate-200 bg-slate-50 text-slate-700';
    @endphp
    <div class="flex items-center gap-3 border-b px-4 py-2.5 text-sm sm:px-8 {{ $tone }}" role="status" data-subscription-notice>
        <i data-lucide="calendar-clock" class="size-4 shrink-0"></i>
        <span class="flex-1">{{ $subscriptionNotice['text'] }}</span>
        <a href="{{ route('client.subscription') }}" class="shrink-0 font-semibold underline underline-offset-2">Details</a>
    </div>
@endif
