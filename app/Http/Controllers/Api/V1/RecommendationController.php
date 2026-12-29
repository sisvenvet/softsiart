<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RecommendationRequest;
use App\Http\Resources\RecommendationResource;
use App\Models\Tool;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class RecommendationController extends Controller
{
    /**
     * List who recommends a tool, for which roles and why.
     */
    public function index(Tool $tool): AnonymousResourceCollection
    {
        Gate::authorize('view', $tool);

        return RecommendationResource::collection(
            $tool->recommendations()->with('user')->latest('updated_at')->orderByDesc('id')->paginate(20)
        );
    }

    /**
     * Create or replace the signed-in user's recommendation.
     */
    public function update(RecommendationRequest $request, Tool $tool): RecommendationResource
    {
        $recommendation = $tool->recommendations()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['roles' => $request->validated('roles'), 'note' => $request->validated('note')],
        );

        return new RecommendationResource($recommendation->load('user'));
    }

    /**
     * Withdraw the signed-in user's recommendation.
     */
    public function destroy(Request $request, Tool $tool): Response
    {
        Gate::authorize('recommend', $tool);

        $tool->recommendations()->whereBelongsTo($request->user())->delete();

        return response()->noContent();
    }
}
