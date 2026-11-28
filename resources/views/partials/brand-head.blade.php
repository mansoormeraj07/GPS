{{-- Favicon and brand colour (Settings → Branding). Included in the <head> of every page. --}}
<link rel="icon" href="{{ $brand['faviconUrl'] }}" type="{{ $brand['faviconType'] }}">
@if ($brand['css'] !== '')
    {{-- The chosen main colour replaces the default blue (only colour codes, checked when saved) --}}
    <style>{!! $brand['css'] !!}</style>
@endif

{{-- Installable app (PWA): manifest, phone status-bar colour, home-screen icon --}}
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="{{ $brand['themeColor'] }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="{{ $brand['name'] }}">
<link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
