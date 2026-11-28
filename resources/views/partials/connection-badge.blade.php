{{-- Device connection status badge. Use: @include('partials.connection-badge', ['device' => $device]) --}}
@if ($device)
    @php $conn = $device->connectionStatus(); @endphp
    <span class="badge {{ $conn->badgeClasses() }}" title="{{ $conn->description() }}{{ $device->last_seen_at ? ' · last data '.$device->last_seen_at->diffForHumans() : '' }}">
        <span class="size-1.5 rounded-full {{ $conn->dotClass() }}"></span>{{ $conn->label() }}
    </span>
@else
    <span class="text-xs text-slate-400">No device</span>
@endif
