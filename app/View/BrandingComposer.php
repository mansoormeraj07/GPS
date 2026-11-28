<?php

namespace App\View;

use App\Branding\Branding;
use Illuminate\View\View;

/**
 * Gives every page layout, the login page and the sidebar a $brand array:
 * name, logo, favicon, colours, login text, support contact and – for company users – their
 * company's own logo.
 */
class BrandingComposer
{
    public function __construct(private Branding $branding) {}

    public function compose(View $view): void
    {
        $b = $this->branding;
        [$first, $last] = $b->nameParts();
        $user = auth()->user();
        $company = $user && ! $user->isSuperAdmin() ? $user->company : null;

        $view->with('brand', [
            'name' => $b->name(),
            'first' => $first,
            'last' => $last,
            'tagline' => (string) $b->get('tagline'),
            'logoUrl' => $b->logoUrl(),
            'faviconUrl' => $b->faviconUrl(),
            'faviconType' => $b->faviconType(),
            'css' => $b->cssVariables(),
            'themeColor' => $b->isDefaultColor() ? '#1d63f0' : Branding::shades((string) $b->get('color'))[600],
            'supportEmail' => $b->get('support_email'),
            'supportPhone' => $b->get('support_phone'),
            'companyLogoUrl' => $b->companyLogoUrl($company),
            'companyName' => $company?->name,
        ]);
    }
}
