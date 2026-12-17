<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Categories\CreateCategory;
use App\Actions\Categories\UpdateCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    /**
     * List categories with event counts and recent category administration activity.
     */
    public function index(): Response
    {
        $categories = Category::query()
            ->withCount('events')
            ->orderBy('name')
            ->paginate(20)
            ->through(fn (Category $category): array => $this->categoryData($category));

        $activity = ActivityLog::query()
            ->with('actor:id,name')
            ->where('subject_type', Category::class)
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (ActivityLog $log): array => $this->activityData($log));

        return Inertia::render('admin/categories/Index', [
            'categories' => $categories,
            'activity' => $activity,
            'timezone' => config('app.timezone'),
        ]);
    }

    /**
     * Show the category creation form.
     */
    public function create(): Response
    {
        return Inertia::render('admin/categories/Create');
    }

    /**
     * Create a category and record the administrative action.
     */
    public function store(StoreCategoryRequest $request, CreateCategory $createCategory): RedirectResponse
    {
        $createCategory->handle($request->user(), $request->validated());

        return to_route('admin.categories.index')
            ->with('success', 'Category created.');
    }

    /**
     * Show the category editor.
     */
    public function edit(Category $category): Response
    {
        $category->loadCount('events');

        return Inertia::render('admin/categories/Edit', [
            'category' => $this->categoryData($category),
        ]);
    }

    /**
     * Update a category and record the administrative action.
     */
    public function update(UpdateCategoryRequest $request, Category $category, UpdateCategory $updateCategory): RedirectResponse
    {
        $updateCategory->handle($request->user(), $category, $request->validated());

        return to_route('admin.categories.index')
            ->with('success', 'Category updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function categoryData(Category $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'is_active' => $category->is_active,
            'events_count' => (int) $category->events_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function activityData(ActivityLog $log): array
    {
        $metadata = $log->metadata ?? [];

        return [
            'id' => $log->id,
            'actor_name' => $log->actor?->name ?? 'Deleted user',
            'action' => $log->action,
            'action_label' => match ($log->action) {
                'category.created' => 'Created',
                'category.updated' => 'Updated',
                default => $log->action,
            },
            'subject_label' => $metadata['after']['name'] ?? $metadata['name'] ?? 'Category',
            'created_at_display' => $log->created_at?->copy()
                ->setTimezone(config('app.timezone'))
                ->format('M j, Y g:i A'),
        ];
    }
}
