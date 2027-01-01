<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Tool;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    /**
     * List the comments on a tool, newest first.
     */
    public function index(Tool $tool): AnonymousResourceCollection
    {
        Gate::authorize('view', $tool);

        return CommentResource::collection(
            $tool->comments()->with('user')->latest()->orderByDesc('id')->paginate(20)
        );
    }

    /**
     * Comment on a tool.
     */
    public function store(CommentRequest $request, Tool $tool): CommentResource
    {
        $comment = $tool->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return new CommentResource($comment->load('user'));
    }

    /**
     * Delete a comment.
     */
    public function destroy(Tool $tool, Comment $comment): Response
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return response()->noContent();
    }
}
