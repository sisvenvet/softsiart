<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityResource;
use App\Models\Activity;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ActivityController extends Controller
{
    /**
     * List who did what, newest first.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Activity::class);

        return ActivityResource::collection(Activity::with('user')->orderByDesc('id')->paginate(25));
    }
}
