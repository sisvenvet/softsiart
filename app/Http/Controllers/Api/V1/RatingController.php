<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RatingRequest;
use App\Models\Tool;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class RatingController extends Controller
{
    /**
     * Create or replace the signed-in user's rating. The tool itself shows the average.
     */
    public function update(RatingRequest $request, Tool $tool): Response
    {
        $tool->ratings()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['score' => $request->validated('score')],
        );

        return response()->noContent();
    }

    /**
     * Remove the signed-in user's rating.
     */
    public function destroy(Request $request, Tool $tool): Response
    {
        Gate::authorize('rate', $tool);

        $tool->ratings()->whereBelongsTo($request->user())->delete();

        return response()->noContent();
    }
}
