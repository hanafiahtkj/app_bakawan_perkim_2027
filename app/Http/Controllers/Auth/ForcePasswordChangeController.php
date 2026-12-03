<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller as ParentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class ForcePasswordChangeController extends ParentController
{
    public function edit(Request $request)
    {
        if ($request->user()->mustChangePassword()) {
            return Inertia::render('Auth/ChangePassword', [
                'user' => $request->user(),
            ]);
        }

        return redirect()->route('home');
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $key = 'user.password.change.update:'.$user->id;
        $maxAttempts = 3;
        $decaySeconds = 120;

        if (RateLimiter::tooManyAttempts($key, $maxAttempts, $decaySeconds)) {
            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors([
                'password' => 'Too many attempts. Please try again in '.ceil($seconds / 60).' minutes.',
            ]);
        }

        RateLimiter::hit($key, $decaySeconds);

        $validatedData = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($user->password && Hash::check($validatedData['password'], $user->password)) {
            return back()->withErrors([
                'password' => 'Your new password cannot be the same as your current password.',
            ]);
        }

        $now = now();
        $user
            ->forceFill([
                'password' => Hash::make($validatedData['password']),
                'force_password_change' => false,
                'password_changed_at' => $now,
                'password_expiry_at' => $now->copy()->addMonths(3),
                'remember_token' => Str::random(60),
            ])
            ->save();

        $request->session()->regenerate();

        RateLimiter::clear($key);
        session()->flash('success', 'Password berhasil diperbarui.');

        return redirect()->route('home');
    }
}
