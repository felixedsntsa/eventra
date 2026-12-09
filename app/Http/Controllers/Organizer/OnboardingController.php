<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizerProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    /**
     * Show the organizer onboarding form.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user()->organizerProfile()->exists()) {
            return to_route('organizer.dashboard');
        }

        return Inertia::render('organizer/Onboarding');
    }

    /**
     * Create the authenticated user's organizer profile.
     */
    public function store(StoreOrganizerProfileRequest $request): RedirectResponse
    {
        $request->user()->organizerProfile()->firstOrCreate([], $request->validated());

        return to_route('organizer.dashboard')
            ->with('success', 'Organizer profile created.');
    }
}
