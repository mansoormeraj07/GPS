{{-- Super Admin: Settings → Branding. Portal name, logo, favicon, main colour, login text and support contact. --}}
@extends('layouts.app')

@section('title', 'Branding')

@section('content')
<div class="mb-6">
    <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Super Admin · Settings</p>
    <h1 class="mt-1 text-2xl font-bold tracking-tight">Branding</h1>
    <p class="mt-1 text-sm text-slate-500">Your name, logo and colour. Used on every page, the login page, emails and PDF / Excel reports.</p>
</div>

<form method="POST" action="{{ route('admin.branding.update') }}" enctype="multipart/form-data" novalidate
      x-data="{ color: @js(old('color', $values['color'])), name: @js(old('name', $values['name'])) }"
      class="grid gap-6 xl:grid-cols-5">
    @csrf
    @method('PUT')

    <div class="space-y-6 xl:col-span-3">
        {{-- Name and text --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <h2 class="flex items-center gap-2 font-semibold text-slate-900"><i data-lucide="type" class="size-4 text-brand-600"></i> Name and text</h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="form-label">Portal name *</label>
                    <input id="name" name="name" x-model="name" required maxlength="40" class="form-input" placeholder="{{ $defaults['name'] }}"
                           @error('name') aria-invalid="true" @enderror>
                    <p class="form-hint">Shown in the menu, the browser tab, emails and reports. The last word is shown in your colour, e.g. "Heptix <span class="font-semibold text-brand-600">GPS</span>".</p>
                    @error('name') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="tagline" class="form-label">Login page headline</label>
                    <input id="tagline" name="tagline" value="{{ old('tagline', $values['tagline']) }}" maxlength="140" class="form-input" placeholder="{{ $defaults['tagline'] }}">
                    <p class="form-hint">The big sentence on the left of the login page. Empty = the default text.</p>
                    @error('tagline') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="support_email" class="form-label">Support email</label>
                    <input id="support_email" name="support_email" type="email" value="{{ old('support_email', $values['support_email']) }}" maxlength="120" class="form-input" placeholder="support@example.com">
                    @error('support_email') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="support_phone" class="form-label">Support phone</label>
                    <input id="support_phone" name="support_phone" value="{{ old('support_phone', $values['support_phone']) }}" maxlength="30" class="form-input" placeholder="+971 50 123 4567">
                    @error('support_phone') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <p class="form-hint -mt-2 sm:col-span-2">Support email and phone are shown under the login form ("Need help?"). Leave empty to hide them.</p>
            </div>
        </section>

        {{-- Colour --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <h2 class="flex items-center gap-2 font-semibold text-slate-900"><i data-lucide="palette" class="size-4 text-brand-600"></i> Main colour</h2>
            <div class="mt-5 flex flex-wrap items-end gap-4">
                <div>
                    <label for="color_picker" class="form-label">Pick</label>
                    <input id="color_picker" type="color" x-model="color" class="h-10 w-16 cursor-pointer rounded-lg border border-slate-300 bg-white p-1">
                </div>
                <div>
                    <label for="color" class="form-label">Colour code *</label>
                    <input id="color" name="color" x-model="color" required maxlength="7" class="form-input w-32 font-mono" placeholder="#2f7bff"
                           @error('color') aria-invalid="true" @enderror>
                </div>
                <button type="button" class="btn-secondary" @click="color = @js($defaults['color'])"><i data-lucide="rotate-ccw" class="size-4"></i> Default blue</button>
            </div>
            @error('color') <p class="form-error">{{ $message }}</p> @enderror
            <p class="form-hint mt-3">Buttons, the active menu item, links and badges use this colour. Lighter and darker shades are made automatically. Choose a fairly strong colour so white text on it stays readable.</p>
        </section>

        {{-- Images --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <h2 class="flex items-center gap-2 font-semibold text-slate-900"><i data-lucide="image" class="size-4 text-brand-600"></i> Logo and favicon</h2>

            <div class="mt-5 grid gap-6 sm:grid-cols-2">
                <div>
                    <div class="form-label">Logo</div>
                    <div class="flex h-20 items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Current logo" class="max-h-14 w-auto max-w-full object-contain">
                        @else
                            <span class="text-xs text-slate-400">No logo – the name is shown instead</span>
                        @endif
                    </div>
                    <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"
                           class="mt-3 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                    <p class="form-hint">PNG, JPG or WEBP, at most 1 MB. A wide logo (about 3 × as wide as high) on a transparent or white background works best.</p>
                    @error('logo') <p class="form-error">{{ $message }}</p> @enderror
                    @if ($logoUrl)
                        <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remove_logo" value="1" class="size-4 rounded border-slate-300 text-red-600"> Remove the logo
                        </label>
                    @endif
                </div>

                <div>
                    <div class="form-label">Favicon (browser tab icon)</div>
                    <div class="flex h-20 items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3">
                        <img src="{{ $faviconUrl }}" alt="Current favicon" class="size-10 object-contain">
                    </div>
                    <input id="favicon" name="favicon" type="file" accept="image/png"
                           class="mt-3 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                    <p class="form-hint">Square PNG, e.g. 64 × 64 or 128 × 128 pixels, at most 256 KB.</p>
                    @error('favicon') <p class="form-error">{{ $message }}</p> @enderror
                    @if ($faviconCustom)
                        <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remove_favicon" value="1" class="size-4 rounded border-slate-300 text-red-600"> Back to the default icon
                        </label>
                    @endif
                </div>
            </div>
            <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500"><i data-lucide="shield-check" class="mr-1 inline size-3.5"></i> SVG files are not accepted: an SVG can contain hidden code. Uploaded images are stored privately and get a random file name.</p>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary"><i data-lucide="save" class="size-4"></i> Save branding</button>
        </div>
    </div>

    {{-- Live preview (changes as you type; saved only with the button) --}}
    <aside class="xl:col-span-2">
        <div class="sticky top-0 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <h2 class="font-semibold text-slate-900">Preview</h2>
            <p class="mt-1 text-xs text-slate-500">Name and colour change here as you type. Press "Save branding" to use them.</p>

            <div class="mt-5 overflow-hidden rounded-xl border border-slate-200">
                <div class="flex items-center gap-3 bg-navy-900 px-4 py-3">
                    @if ($logoUrl)
                        <div class="flex h-9 items-center rounded-lg bg-white px-2"><img src="{{ $logoUrl }}" alt="" class="h-6 w-auto max-w-[130px] object-contain"></div>
                    @else
                        <div class="flex size-8 items-center justify-center rounded-lg" :style="{ background: color }"><i data-lucide="map-pin" class="size-4 text-white"></i></div>
                        <div class="text-sm font-bold text-white">
                            <span x-text="name.includes(' ') ? name.slice(0, name.lastIndexOf(' ')) : name"></span>
                            <span :style="{ color: color }" x-text="name.includes(' ') ? name.slice(name.lastIndexOf(' ') + 1) : ''"></span>
                        </div>
                    @endif
                </div>
                <div class="bg-navy-900 px-3 pb-3">
                    <div class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-white" :style="{ background: color }"><i data-lucide="layout-dashboard" class="size-4"></i> Dashboard</div>
                    <div class="flex items-center gap-2 px-3 py-2 text-xs text-blue-100/75"><i data-lucide="truck" class="size-4"></i> Vehicles</div>
                </div>
                <div class="space-y-3 bg-slate-50 p-4">
                    <button type="button" class="inline-flex h-9 items-center rounded-lg px-4 text-sm font-semibold text-white" :style="{ background: color }">Button</button>
                    <div class="text-sm">A <span class="font-semibold" :style="{ color: color }">link in your colour</span></div>
                </div>
            </div>
        </div>
    </aside>
</form>
@endsection
