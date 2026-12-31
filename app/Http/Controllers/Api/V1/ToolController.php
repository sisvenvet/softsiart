<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ToolIndexRequest;
use App\Http\Requests\Api\V1\ToolRequest;
use App\Http\Resources\ToolResource;
use App\Models\Tool;
use App\Models\User;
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
    /**
     * List tools, optionally searched, filtered and sorted.
     */
    public function index(ToolIndexRequest $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $tools = Tool::query()
            ->with($this->relationsFor($user))
            ->withCount($this->countsFor($user))
            ->filter($request->validated());

        match ($request->validated('sort')) {
            'name' => $tools->orderBy('name'),
            'recommended' => $tools->mostRecommended($request->enum('recommended_for', UserRole::class)),
            default => $tools->latest(),
        };

        $tools = $tools
            ->orderByDesc('id')
            ->paginate($request->integer('per_page') ?: 12)
            ->withQueryString();

        return ToolResource::collection($tools);
    }

    /**
     * Share a new tool.
     */
    public function store(ToolRequest $request): ToolResource
    {
        $tool = DB::transaction(function () use ($request): Tool {
            $tool = $request->user()->tools()->create($request->safe()->except(['category_ids', 'role_ids', 'tags']));
            $tool->categories()->sync($request->validated('category_ids'));
            $tool->roles()->sync($request->validated('role_ids', []));
            $tool->syncTags($request->validated('tags', []));

            return $tool;
        });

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
     * Update a tool.
     */
    public function update(ToolRequest $request, Tool $tool): ToolResource
    {
        DB::transaction(function () use ($request, $tool): void {
            $tool->update($request->safe()->except(['category_ids', 'role_ids', 'tags']));

            if ($request->has('category_ids')) {
                $tool->categories()->sync($request->validated('category_ids'));
            }

            if ($request->has('role_ids')) {
                $tool->roles()->sync($request->validated('role_ids'));
            }

            if ($request->has('tags')) {
                $tool->syncTags($request->validated('tags'));
            }
        });

        return $this->toolResource($tool, $request->user());
    }

    /**
     * Delete a tool.
     */
    public function destroy(Tool $tool): Response
    {
        Gate::authorize('delete', $tool);

        $tool->delete();
        Storage::deleteDirectory($tool->imageDirectory());

        return response()->noContent();
    }

    private function toolResource(Tool $tool, User $user): ToolResource
    {
        return new ToolResource(
            $tool->load($this->relationsFor($user))->loadCount($this->countsFor($user))
        );
    }

    /**
     * Only the user's own recommendation is loaded; the full list has its own endpoint.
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
        ];
    }

    /**
     * @return array<int|string, string|Closure>
     */
    private function countsFor(User $user): array
    {
        return [
            'recommendations',
            'recommendations as recommended_for_my_role_count' => fn (Builder $query) => $query->forRole($user->role),
        ];
    }
}
