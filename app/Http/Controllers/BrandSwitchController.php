<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Scopes\BrandScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BrandSwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $id = $request->input('brand_id');

        if ($id === null || $id === '' || $id === 'all') {
            $request->session()->forget('active_brand_id');
            return back()->with('success', 'Switched to all brands.');
        }

        $id    = (int) $id;
        $brand = Brand::find($id);
        if (! $brand) {
            return back()->with('error', 'Unknown brand.');
        }

        $allowed = BrandScope::userAllowedBrandIds($request->user());
        // Super-roles return [] (means "all"); anyone else must own the brand.
        if ($allowed !== null && ! in_array($id, $allowed, true)) {
            return back()->with('error', 'You do not have access to that brand.');
        }

        $request->session()->put('active_brand_id', $id);
        return back()->with('success', "Active brand set to {$brand->name}.");
    }
}
