{{-- Favicon and brand colour (Settings → Branding). Included in the <head> of every page. --}}
<link rel="icon" href="{{ $brand['faviconUrl'] }}" type="{{ $brand['faviconType'] }}">
@if ($brand['css'] !== '')
    {{-- The chosen main colour replaces the default blue (only colour codes, checked when saved) --}}
    <style>{!! $brand['css'] !!}</style>
@endif
