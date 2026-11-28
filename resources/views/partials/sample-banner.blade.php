{{-- Shown on pages whose numbers are still sample data (controllers pass 'sample' => true). --}}
@if (! empty($sample))
    <div class="flex items-center justify-center gap-2 border-b border-amber-200 bg-amber-50 px-4 py-2 text-center text-xs font-medium text-amber-900">
        <i data-lucide="flask-conical" class="size-4 shrink-0"></i>
        <span><strong>Sample data:</strong> the figures on this dashboard are made up. Live Tracking, Reports and Alerts use your stored GPS data; the dashboards switch to it in a later phase.</span>
    </div>
@endif
