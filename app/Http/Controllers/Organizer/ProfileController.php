<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrganizerProfileRequest;
use App\Models\OrganizerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the organizer profile editor.
     */
    public function edit(OrganizerProfile $organizerProfile): Response
    {
        Gate::authorize('view', $organizerProfile);

        return Inertia::render('organizer/Profile', [
            'profile' => [
                'id' => $organizerProfile->id,
                'display_name' => $organizerProfile->display_name,
                'description' => $organizerProfile->description,
            ],
        ]);
    }

    /**
     * Update the organizer profile.
     */
    public function update(UpdateOrganizerProfileRequest $request, OrganizerProfile $organizerProfile): RedirectResponse
    {
        $organizerProfile->update($request->validated());

        return to_route('organizer.profile.edit', $organizerProfile)
            ->with('success', 'Organizer profile updated.');
    }
}
