<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     *
     * Metrics are scoped to events owned by the organizer's profile. Capacity
     * utilization only counts confirmed registrations for non-cancelled events
     * that define a capacity.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $organizerProfile = $request->user()->organizerProfile;

        if ($organizerProfile === null) {
            return to_route('organizer.onboarding');
        }

        $capacityTotal = (int) $organizerProfile->events()
            ->whereNotNull('capacity')
            ->where('status', '!=', EventStatus::Cancelled)
            ->sum('capacity');

        $capacityUsed = Registration::query()
            ->whereHas('event', fn (Builder $query): Builder => $query
                ->where('organizer_profile_id', $organizerProfile->id)
                ->whereNotNull('capacity')
                ->where('status', '!=', EventStatus::Cancelled))
            ->where('status', RegistrationStatus::Confirmed)
            ->count();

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
            'registrations' => [
                'confirmed' => Registration::query()
                    ->whereHas('event', fn (Builder $query): Builder => $query
                        ->where('organizer_profile_id', $organizerProfile->id))
                    ->where('status', RegistrationStatus::Confirmed)
                    ->count(),
            ],
            'check_ins' => [
                'total' => CheckIn::query()
                    ->whereHas('event', fn (Builder $query): Builder => $query
                        ->where('organizer_profile_id', $organizerProfile->id))
                    ->count(),
            ],
            'capacity' => [
                'total' => $capacityTotal,
                'used' => $capacityUsed,
                'utilization_percent' => $capacityTotal > 0
                    ? (int) round($capacityUsed / $capacityTotal * 100)
                    : null,
            ],
        ]);
    }
}
