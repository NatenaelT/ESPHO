<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\MemberProfile;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\Services\SessionTracker;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public static function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:30'],
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'region' => ['nullable', Rule::in(config('society.regions'))],
            'city' => ['nullable', 'string', 'max:80'],
            'institution' => ['nullable', 'string', 'max:190'],
            'profession' => ['nullable', 'string', 'max:120'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'license_number' => ['nullable', 'string', 'max:80'],
            'directory_opt_in' => ['boolean'],
            'communications_opt_in' => ['boolean'],
            'organization_name' => ['nullable', 'string', 'max:190'],
            'organization_type' => ['nullable', Rule::in(array_keys(config('society.organization_types')))],
            'organization_registration_no' => ['nullable', 'string', 'max:80'],
            'organization_website' => ['nullable', 'url:https,http', 'max:190'],
            'contact_role' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function edit(Request $request)
    {
        return view('member.profile', ['user' => $request->user(), 'profile' => $request->user()->profile ?? new MemberProfile]);
    }

    public function update(Request $request)
    {
        $request->merge(['directory_opt_in' => $request->boolean('directory_opt_in'), 'communications_opt_in' => $request->boolean('communications_opt_in')]);
        $data = $request->validate(self::rules());
        $user = $request->user();
        $profile = $user->profile ?? $user->profile()->make();
        $profile->fill($data);
        $dirty = AuditLogger::diff($profile);
        $sensitive = array_intersect(array_keys($dirty), MemberProfile::SENSITIVE);
        $profile->user_id = $user->id;
        $profile->save();
        $user->update(['name' => trim($profile->first_name.' '.$profile->last_name)]);

        if ($dirty) {
            AuditLogger::record('profile.updated', $profile, $dirty);
        }
        if ($sensitive && $user->membership && $user->membership->status === 'active') {
            Notifier::staff(['membership_officer'], 'staff_profile_verification', ['member' => $profile->full_name, 'fields' => implode(', ', $sensitive)], route('admin.members.show', $user));

            return back()->with('success', 'Profile saved. Changes to professional credentials will be verified by the membership officer.');
        }

        return back()->with('success', 'Profile saved.');
    }

    public function password(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'confirmed', Password::defaults()]]);
        $request->user()->update(['password' => $request->password]);
        // Changing the password signs out every other device.
        SessionTracker::endAllFor($request->user(), null, SessionTracker::current($request)?->id);
        AuditLogger::record('user.password_changed', $request->user());

        return back()->with('success', 'Password updated. Your other devices have been signed out.');
    }
}
