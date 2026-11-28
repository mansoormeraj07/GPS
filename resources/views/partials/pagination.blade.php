{{-- Simple "Previous / Next" paging. Use: @include('partials.pagination', ['paginator' => $companies]) --}}
@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-3 text-sm" aria-label="Pages">
        <span class="text-slate-500">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </span>
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn-secondary btn-sm pointer-events-none opacity-50">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn-secondary btn-sm">Previous</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn-secondary btn-sm">Next</a>
            @else
                <span class="btn-secondary btn-sm pointer-events-none opacity-50">Next</span>
            @endif
        </div>
    </nav>
@endif
