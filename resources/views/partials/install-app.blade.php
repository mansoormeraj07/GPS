{{--
  "Install app" popup (PWA). Hidden by default; resources/js/pwa.js shows it when
  - Chrome / Edge / Android offer installation (Install button), or
  - an iPhone / iPad Safari user has not added the app yet (short instructions).
  "Not now" hides it for 14 days. Never shown inside the installed app.
--}}
<div id="install-app" hidden
     class="fixed inset-x-3 bottom-3 z-50 mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl sm:right-5 sm:bottom-5 sm:left-auto"
     role="dialog" aria-labelledby="install-app-title">
    <div class="flex items-start gap-3">
        <img src="{{ asset('pwa/icon-192.png') }}" alt="" class="size-12 shrink-0 rounded-xl">
        <div class="min-w-0 flex-1">
            <div id="install-app-title" class="font-semibold text-slate-900">Install {{ $brand['name'] }}</div>
            <p data-install-text class="mt-0.5 text-sm text-slate-500">Open it from your home screen like a normal app, full screen and faster.</p>
            <p data-install-ios hidden class="mt-0.5 text-sm text-slate-500">
                Tap <i data-lucide="share" class="inline size-4 align-text-bottom text-brand-600"></i> <b>Share</b>, then <b>Add to Home Screen</b>.
            </p>
        </div>
    </div>
    <div class="mt-3 flex justify-end gap-2">
        <button type="button" data-install-dismiss class="btn-secondary h-9 px-3 text-sm">Not now</button>
        <button type="button" data-install-accept class="btn-primary h-9 px-4 text-sm"><i data-lucide="download" class="size-4"></i> Install</button>
    </div>
</div>
