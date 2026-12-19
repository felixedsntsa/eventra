<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\ReinstateUser;
use App\Actions\Users\SuspendUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchAdminUsersRequest;
use App\Http\Requests\SuspendUserRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserModerationController extends Controller
{
    /**
     * List users for platform administration with search, status filtering, and recent activity.
     */
    public function index(SearchAdminUsersRequest $request): Response
    {
        $filters = $request->validated();
        $search = trim((string) ($filters['q'] ?? ''));
        $status = $filters['status'] ?? null;
        $admin = $request->user();

        $users = User::query()
            ->with('organizerProfile:id,user_id,display_name')
            ->when($search !== '', fn (Builder $query): Builder => $this->applySearch($query, $search))
            ->when($status === 'active', fn (Builder $query): Builder => $query->whereNull('suspended_at'))
            ->when($status === 'suspended', fn (Builder $query): Builder => $query->whereNotNull('suspended_at'))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user): array => $this->userData($admin, $user));

        $activityLogs = ActivityLog::query()
            ->with('actor:id,name')
            ->where('subject_type', User::class)
            ->whereIn('action', ['user.suspended', 'user.reinstated'])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $subjectNames = User::query()
            ->whereIn('id', $activityLogs->pluck('subject_id')->filter()->all())
            ->pluck('name', 'id');

        $activity = $activityLogs
            ->map(fn (ActivityLog $log): array => $this->activityData($log, $subjectNames->all()));

        return Inertia::render('admin/users/Index', [
            'users' => $users,
            'filters' => [
                'q' => $search,
                'status' => $status,
            ],
            'activity' => $activity,
            'timezone' => config('app.timezone'),
        ]);
    }

    /**
     * Suspend a non-administrator account with a recorded reason.
     */
    public function suspend(SuspendUserRequest $request, User $user, SuspendUser $suspendUser): RedirectResponse
    {
        $suspendUser->handle($request->user(), $user, $request->validated('reason'));

        return to_route('admin.users.index')
            ->with('success', 'User suspended.');
    }

    /**
     * Reinstate a suspended account.
     */
    public function reinstate(Request $request, User $user, ReinstateUser $reinstateUser): RedirectResponse
    {
        Gate::authorize('reinstate', $user);

        $reinstateUser->handle($request->user(), $user);

        return to_route('admin.users.index')
            ->with('success', 'User reinstated.');
    }

    private function applySearch(Builder $query, string $search): Builder
    {
        $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

        return $query->where(function (Builder $query) use ($term): void {
            $query->whereLike('name', $term, false)
                ->orWhereLike('email', $term, false);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function userData(User $admin, User $user): array
    {
        $timezone = config('app.timezone');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->hasVerifiedEmail(),
            'is_platform_admin' => $user->isPlatformAdmin(),
            'has_organizer_profile' => $user->organizerProfile !== null,
            'is_suspended' => $user->isSuspended(),
            'suspended_at_display' => $user->suspended_at
                ?->copy()
                ->setTimezone($timezone)
                ->format('M j, Y g:i A'),
            'suspension_reason' => $user->suspension_reason,
            'created_at_display' => $user->created_at
                ?->copy()
                ->setTimezone($timezone)
                ->format('M j, Y g:i A'),
            'can_moderate' => $admin->can('suspend', $user),
            'is_self' => $admin->is($user),
        ];
    }

    /**
     * @param  array<int|string, string>  $subjectNames
     * @return array<string, mixed>
     */
    private function activityData(ActivityLog $log, array $subjectNames): array
    {
        $metadata = $log->metadata ?? [];

        return [
            'id' => $log->id,
            'actor_name' => $log->actor?->name ?? 'Deleted user',
            'action' => $log->action,
            'action_label' => match ($log->action) {
                'user.suspended' => 'Suspended',
                'user.reinstated' => 'Reinstated',
                default => $log->action,
            },
            'subject_label' => $subjectNames[$log->subject_id] ?? 'Deleted user',
            'detail' => $metadata['reason'] ?? $metadata['previous_reason'] ?? null,
            'created_at_display' => $log->created_at?->copy()
                ->setTimezone(config('app.timezone'))
                ->format('M j, Y g:i A'),
        ];
    }
}
