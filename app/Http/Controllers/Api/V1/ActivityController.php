<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ActivityIndexRequest;
use App\Http\Resources\ActivityResource;
use App\Models\Activity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActivityController extends Controller
{
    /**
     * List who did what, newest first, optionally only one kind of action.
     */
    public function index(ActivityIndexRequest $request): AnonymousResourceCollection
    {
        return ActivityResource::collection(
            Activity::with('user')
                ->when($request->validated('action'), fn (Builder $query, string $action) => $query->where('action', $action))
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString()
        );
    }
}
