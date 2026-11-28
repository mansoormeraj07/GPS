<?php

namespace App\Http\Controllers\Client;

use App\Branding\Branding;
use App\Enums\Role;
use App\Http\Controllers\BrandingAssetController;
use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyBrandingRequest;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Company branding: the company's own logo.
 *  - Company Admins upload or remove it.
 *  - It is shown ONLY to users of the same company (sidebar and reports).
 *  - The logo address has no company ID in it: /app/branding/logo always sends the logo of the
 *    company of the logged-in user, so one company can never load another company's logo.
 */
class BrandingController extends Controller
{
    public function edit(Request $request, Branding $branding): View
    {
        abort_unless($request->user()->hasRole(Role::CompanyAdmin), 403);
        $company = $request->user()->company;

        return view('client.branding.edit', [
            'area' => 'client',
            'company' => $company,
            'logoUrl' => $branding->companyLogoUrl($company),
            'platformName' => $branding->name(),
        ]);
    }

    public function update(CompanyBrandingRequest $request, Branding $branding): RedirectResponse
    {
        $company = $request->user()->company;
        $old = $company->logo_path;

        if ($request->hasFile('logo')) {
            $company->logo_path = $branding->storeUpload($request->file('logo'), 'company');
        } elseif ($request->boolean('remove_logo')) {
            $company->logo_path = null;
        } else {
            return redirect()->route('client.branding')->with('success', 'Nothing changed.');
        }

        $company->save();
        if ($old && $old !== $company->logo_path) {
            $branding->deleteFile($old);
        }
        Audit::log($company->logo_path ? 'company.logo_updated' : 'company.logo_removed', $company);

        return redirect()->route('client.branding')->with('success', $company->logo_path ? 'Logo saved. Your users now see it in the menu and on reports.' : 'Logo removed.');
    }

    /** The logo of the logged-in user's own company. */
    public function logo(Request $request, Branding $branding): BinaryFileResponse
    {
        $abs = $branding->absolutePath($request->user()->company?->logo_path);
        abort_unless($abs, 404);

        return response()->file($abs, BrandingAssetController::headers($abs, 'private, max-age=86400'));
    }
}
