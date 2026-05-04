<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteProPackageRequest;
use App\Models\InviteProPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InviteProPackageController extends Controller
{
    public function index(): View
    {
        $packages = InviteProPackage::orderBy('price')->paginate(30);
        return view('invitepro.packages.index', compact('packages'));
    }

    public function create(): View
    {
        return view('invitepro.packages.form', [
            'package' => new InviteProPackage([
                'guest_limit'          => 100,
                'whatsapp_included'    => 100,
                'sms_included'         => 0,
                'card_design_included' => true,
                'qr_scanning'          => true,
                'phone_followup'       => false,
                'map_sharing'          => true,
                'price'                => 0,
                'extra_guest_price'    => 0,
                'is_active'            => true,
            ]),
        ]);
    }

    public function store(InviteProPackageRequest $request): RedirectResponse
    {
        $package = InviteProPackage::create($request->validated());
        return redirect()
            ->route('invitepro.packages.index')
            ->with('success', "Package {$package->name} created.");
    }

    public function edit(InviteProPackage $package): View
    {
        return view('invitepro.packages.form', compact('package'));
    }

    public function update(InviteProPackageRequest $request, InviteProPackage $package): RedirectResponse
    {
        $package->update($request->validated());
        return redirect()
            ->route('invitepro.packages.index')
            ->with('success', "Package {$package->name} updated.");
    }

    public function destroy(InviteProPackage $package): RedirectResponse
    {
        $name = $package->name;
        $package->delete();
        return redirect()
            ->route('invitepro.packages.index')
            ->with('success', "Package {$name} deleted.");
    }
}
