<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Features;

class AdminSettingController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage-settings');
    }

    public function index()
    {
        return Inertia::render('Admin/IndexSettingPage');
    }

    public function show()
    {
        $systemSettings = Setting::first() ?? new Setting;

        return Inertia::render('Admin/IndexManageSettingPage', [
            'systemSettings' => $systemSettings,
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'canRegister' => Features::enabled(Features::registration()),
            'twoFactorEnabled' => Features::enabled(Features::twoFactorAuthentication()),
        ]);
    }

    public function update(Request $request)
    {
        $validatedData = $request->validate([
            'password_expiry' => ['sometimes', 'boolean'],
            'passwordless_login' => ['sometimes', 'boolean'],
            'two_factor_authentication' => ['sometimes', 'boolean'],
            'rtlh_baseline_offset' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'rtlh_baseline_label' => ['sometimes', 'nullable', 'string', 'max:150'],
        ]);

        if (array_key_exists('two_factor_authentication', $validatedData) && ! config('guacpanel.mfa_enabled')) {
            $validatedData['two_factor_authentication'] = false;
        }

        if (array_key_exists('rtlh_baseline_label', $validatedData)) {
            $label = trim((string) ($validatedData['rtlh_baseline_label'] ?? ''));
            $validatedData['rtlh_baseline_label'] = $label !== '' ? $label : null;
        }

        $setting = Setting::first();
        if ($setting) {
            $setting->update($validatedData);
        } else {
            Setting::create($validatedData);
        }

        return redirect()->back()->with('success', __('notifications.admin.settings_updated_successfully'));
    }
}
