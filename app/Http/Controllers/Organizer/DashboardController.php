<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $organizerProfile = $request->user()->organizerProfile;

        if ($organizerProfile === null) {
            return to_route('organizer.onboarding');
        }

        return Inertia::render('organizer/Dashboard', [
            'profile' => [
                'id' => $organizerProfile->id,
                'display_name' => $organizerProfile->display_name,
                'description' => $organizerProfile->description,
            ],
            'events' => [
                'total' => $organizerProfile->events()->count(),
                'published' => $organizerProfile->events()
                    ->where('status', EventStatus::Published)
                    ->count(),
            ],
        ]);
    }
}
