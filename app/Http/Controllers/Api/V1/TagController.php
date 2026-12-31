<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ToolStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TagController extends Controller
{
    /**
     * List the tags that are in use.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Tag::class);

        return TagResource::collection(Tag::whereRelation('tools', 'status', ToolStatus::Approved)->orderBy('name')->get());
    }
}
