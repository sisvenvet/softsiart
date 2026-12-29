<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ToolIndexRequest;
use App\Http\Requests\Api\V1\ToolRequest;
use App\Http\Resources\ToolResource;
use App\Models\Tool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ToolController extends Controller
{
    /**
     * List tools, optionally searched, filtered and sorted.
     */
    public function index(ToolIndexRequest $request): AnonymousResourceCollection
    {
        $tools = Tool::query()
            ->with(['categories', 'creator'])
            ->filter($request->validated())
            ->when(
                $request->validated('sort') === 'name',
                fn (Builder $query) => $query->orderBy('name'),
                fn (Builder $query) => $query->latest(),
            )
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
            $tool = $request->user()->tools()->create($request->safe()->except('category_ids'));
            $tool->categories()->sync($request->validated('category_ids'));

            return $tool;
        });

        return new ToolResource($tool->load(['categories', 'creator']));
    }

    /**
     * Show a single tool.
     */
    public function show(Tool $tool): ToolResource
    {
        Gate::authorize('view', $tool);

        return new ToolResource($tool->load(['categories', 'creator']));
    }

    /**
     * Update a tool.
     */
    public function update(ToolRequest $request, Tool $tool): ToolResource
    {
        DB::transaction(function () use ($request, $tool): void {
            $tool->update($request->safe()->except('category_ids'));

            if ($request->has('category_ids')) {
                $tool->categories()->sync($request->validated('category_ids'));
            }
        });

        return new ToolResource($tool->load(['categories', 'creator']));
    }

    /**
     * Delete a tool.
     */
    public function destroy(Tool $tool): Response
    {
        Gate::authorize('delete', $tool);

        $tool->delete();

        return response()->noContent();
    }
}
