<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityAction;
use App\Enums\ToolStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AdminToolIndexRequest;
use App\Http\Requests\Api\V1\ToolStatusRequest;
use App\Http\Resources\ToolResource;
use App\Models\Activity;
use App\Models\Tool;
use App\Services\CatalogCache;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AdminToolController extends Controller
{
    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * List tools with any status, together with how many there are of each.
     */
    public function index(AdminToolIndexRequest $request): AnonymousResourceCollection
    {
        $tools = Tool::query()
            ->with(['categories', 'roles', 'creator'])
            ->filter($request->validated())
            ->latest()
            ->orderByDesc('id')
            ->paginate($request->integer('per_page') ?: 20)
            ->withQueryString();

        return ToolResource::collection($tools)->additional(['counts' => $this->catalogCache->toolCounts()]);
    }

    /**
     * Approve or reject a tool.
     */
    public function update(ToolStatusRequest $request, Tool $tool): ToolResource
    {
        $status = $request->enum('status', ToolStatus::class);

        if ($tool->status !== $status) {
            DB::transaction(function () use ($request, $tool, $status): void {
                $tool->forceFill(['status' => $status])->save();

                Activity::record(
                    $request->user(),
                    $status === ToolStatus::Approved ? ActivityAction::ToolApproved : ActivityAction::ToolRejected,
                    $tool->name,
                    $tool,
                );
            });
            $this->catalogCache->forget();
        }

        return new ToolResource($tool->load(['categories', 'roles', 'creator']));
    }
}
