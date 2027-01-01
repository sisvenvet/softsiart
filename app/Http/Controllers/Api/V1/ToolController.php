<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityAction;
use App\Enums\ToolStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ToolIndexRequest;
use App\Http\Requests\Api\V1\ToolRequest;
use App\Http\Resources\ToolResource;
use App\Models\Activity;
use App\Models\Tool;
use App\Models\User;
use App\Services\CatalogCache;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ToolController extends Controller
{
    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * List tools, optionally searched, filtered and sorted.
     */
    public function index(ToolIndexRequest $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $tools = Tool::query()
            ->with($this->relationsFor($user))
            ->withCount($this->countsFor($user))
            ->withAvg('ratings', 'score')
            ->listedFor($user)
            ->filter($request->validated());

        match ($request->validated('sort')) {
            'name' => $tools->orderBy('name'),
            'recommended' => $tools->mostRecommended($request->enum('recommended_for', UserRole::class)),
            'rating' => $tools->highestRated(),
            default => $tools->latest(),
        };

        $tools = $tools
            ->orderByDesc('id')
            ->paginate($request->integer('per_page') ?: 12)
            ->withQueryString();

        return ToolResource::collection($tools);
    }

    /**
     * Share a new tool. Other people see it once an owner approves it.
     */
    public function store(ToolRequest $request): ToolResource
    {
        $tool = DB::transaction(function () use ($request): Tool {
            $user = $request->user();
            $tool = $user->tools()->make($request->safe()->except(['category_ids', 'role_ids', 'tags']));
            $tool->status = $user->isOwner() ? ToolStatus::Approved : ToolStatus::Pending;
            $tool->save();
            $tool->categories()->sync($request->validated('category_ids'));
            $tool->roles()->sync($request->validated('role_ids', []));
            $tool->syncTags($request->validated('tags', []));
            Activity::record($user, ActivityAction::ToolCreated, $tool->name, $tool);

            return $tool;
        });
        $this->catalogCache->forget();

        return $this->toolResource($tool, $request->user());
    }

    /**
     * Show a single tool.
     */
    public function show(Request $request, Tool $tool): ToolResource
    {
        Gate::authorize('view', $tool);

        return $this->toolResource($tool, $request->user());
    }

    /**
     * Update a tool. When its creator changes a rejected tool, it is reviewed again.
     */
    public function update(ToolRequest $request, Tool $tool): ToolResource
    {
        DB::transaction(function () use ($request, $tool): void {
            $tool->fill($request->safe()->except(['category_ids', 'role_ids', 'tags']));

            if ($tool->status === ToolStatus::Rejected && ! $request->user()->isOwner()) {
                $tool->status = ToolStatus::Pending;
            }

            $tool->save();

            if ($request->has('category_ids')) {
                $tool->categories()->sync($request->validated('category_ids'));
            }

            if ($request->has('role_ids')) {
                $tool->roles()->sync($request->validated('role_ids'));
            }

            if ($request->has('tags')) {
                $tool->syncTags($request->validated('tags'));
            }

            Activity::record($request->user(), ActivityAction::ToolUpdated, $tool->name, $tool);
        });
        $this->catalogCache->forget();

        return $this->toolResource($tool, $request->user());
    }

    /**
     * Delete a tool.
     */
    public function destroy(Request $request, Tool $tool): Response
    {
        Gate::authorize('delete', $tool);

        DB::transaction(function () use ($request, $tool): void {
            $tool->delete();
            Activity::record($request->user(), ActivityAction::ToolDeleted, $tool->name);
        });
        $this->catalogCache->forget();
        Storage::deleteDirectory($tool->imageDirectory());

        return response()->noContent();
    }

    private function toolResource(Tool $tool, User $user): ToolResource
    {
        return new ToolResource(
            $tool->load($this->relationsFor($user))->loadCount($this->countsFor($user))->loadAvg('ratings', 'score')
        );
    }

    /**
     * Only the user's own recommendation and rating are loaded. The full list of recommendations has its own endpoint.
     *
     * @return array<int|string, string|Closure>
     */
    private function relationsFor(User $user): array
    {
        return [
            'categories',
            'roles',
            'tags',
            'images',
            'creator',
            'recommendations' => fn (Relation $query) => $query->whereBelongsTo($user),
            'ratings' => fn (Relation $query) => $query->whereBelongsTo($user),
        ];
    }

    /**
     * @return array<int|string, string|Closure>
     */
    private function countsFor(User $user): array
    {
        return [
            'recommendations',
            'ratings',
            'recommendations as recommended_for_my_role_count' => fn (Builder $query) => $query->forRole($user->role),
        ];
    }
}
