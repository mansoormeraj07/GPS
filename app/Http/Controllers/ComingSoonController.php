<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Shows a friendly "coming soon" page for menu items that are built in later phases.
 */
class ComingSoonController extends Controller
{
    public function __invoke(Request $request, string $area): View
    {
        $menu = config($area === 'admin' ? 'trackpro.admin_menu' : 'trackpro.client_menu');
        $current = $request->route()->getName();

        // Find this page in the menu to show its name, icon and planned phase
        $item = ['label' => 'Page', 'icon' => 'construction', 'phase' => 3];
        foreach ($menu as $items) {
            foreach ($items as $menuItem) {
                if ($menuItem['route'] === $current) {
                    $item = $menuItem;
                }
            }
        }

        return view('pages.coming-soon', [
            'area' => $area,
            'item' => $item,
        ]);
    }
}
