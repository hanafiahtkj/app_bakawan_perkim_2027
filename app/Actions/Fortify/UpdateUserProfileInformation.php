<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    public function update(User $user, array $input): void
    {
        if (array_key_exists('email', $input) && trim((string) $input['email']) === '') {
            $input['email'] = null;
        }

        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'alpha_dash',
                Rule::unique('users')->ignore($user->id),
            ],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'id_kecamatan' => ['nullable', 'string', 'max:10', Rule::exists('indonesia_districts', 'id')],
            'id_kelurahan' => ['nullable', 'string', 'max:10', Rule::exists('indonesia_villages', 'id')],
            'no_wa' => ['nullable', 'string', 'max:30'],
            'pekerjaan' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:255'],
            'image_type' => ['nullable', 'string', Rule::in(['avatar', 'gravatar', 'foto'])],
        ])->validateWithBag('updateProfileInformation');

        $user
            ->forceFill([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'id_kecamatan' => $validated['id_kecamatan'] ?? null,
                'id_kelurahan' => $validated['id_kelurahan'] ?? null,
                'no_wa' => $validated['no_wa'] ?? null,
                'pekerjaan' => $validated['pekerjaan'] ?? null,
                'location' => $validated['location'] ?? null,
                'profile_image_type' => $validated['image_type'] ?? $user->profile_image_type ?? 'avatar',
            ])
            ->save();

        session()->flash('success', 'Profil berhasil diperbarui.');
    }
}
