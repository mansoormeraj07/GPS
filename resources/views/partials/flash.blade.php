{{-- Green "saved" message and red error summary, shown at the top of every page. --}}
@if (session('success'))
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
        <i data-lucide="circle-check" class="mt-0.5 size-4 shrink-0"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if (session('warning'))
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
        <i data-lucide="triangle-alert" class="mt-0.5 size-4 shrink-0"></i>
        <span>{{ session('warning') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
        <i data-lucide="circle-x" class="mt-0.5 size-4 shrink-0"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
        <i data-lucide="triangle-alert" class="mt-0.5 size-4 shrink-0"></i>
        <div>
            <div class="font-semibold">Please check the form.</div>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
