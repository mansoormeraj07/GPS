<?php

namespace App\Http\Controllers\Admin;

use App\Branding\Branding;
use App\Http\Controllers\Controller;
use App\Http\Requests\BrandingRequest;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Super Admin: Settings → Branding (portal name, logo, favicon, colour, login text, support contact). */
class BrandingController extends Controller
{
    public function edit(Branding $branding): View
    {
        return view('admin.branding.edit', [
            'area' => 'admin',
            'values' => $branding->all(),
            'defaults' => Branding::DEFAULTS,
            'logoUrl' => $branding->logoUrl(),
            'faviconCustom' => (bool) $branding->get('favicon'),
            'faviconUrl' => $branding->faviconUrl(),
        ]);
    }

    public function update(BrandingRequest $request, Branding $branding): RedirectResponse
    {
        $data = $request->validated();
        $old = $branding->all();
        $values = [
            'name' => $data['name'],
            'tagline' => $data['tagline'] ?? null,
            'color' => $data['color'],
            'support_email' => $data['support_email'] ?? null,
            'support_phone' => $data['support_phone'] ?? null,
        ];

        // Images: a new upload replaces the old file; "remove" goes back to the default
        foreach (['logo', 'favicon'] as $image) {
            if ($request->hasFile($image)) {
                $values[$image] = $branding->storeUpload($request->file($image), $image);
                $branding->deleteFile($old[$image]);
            } elseif ($request->boolean('remove_'.$image)) {
                $values[$image] = null;
                $branding->deleteFile($old[$image]);
            }
        }

        $branding->save($values);

        $changed = array_keys(array_filter($values, fn ($v, $k) => ($old[$k] ?? null) !== ($v ?? Branding::DEFAULTS[$k]), ARRAY_FILTER_USE_BOTH));
        Audit::log('branding.updated', null, ['fields' => array_values($changed)]);

        return redirect()->route('admin.branding')->with('success', 'Branding saved. It is now used on every page, the login page, emails and reports.');
    }
}
