<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ToolImageRequest;
use App\Http\Resources\ToolImageResource;
use App\Models\Tool;
use App\Models\ToolImage;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ToolImageController extends Controller
{
    /**
     * Add an image to a tool.
     */
    public function store(ToolImageRequest $request, Tool $tool): ToolImageResource
    {
        $file = $request->file('image');

        return new ToolImageResource($tool->images()->create([
            'path' => $file->store($tool->imageDirectory()),
            'name' => Str::limit($file->getClientOriginalName(), 200),
        ]));
    }

    /**
     * Show the image itself. Images are private, so only people who can see the tool can open them.
     */
    public function show(Tool $tool, ToolImage $image): StreamedResponse
    {
        Gate::authorize('view', $tool);
        abort_unless(Storage::exists($image->path), 404);

        return Storage::response($image->path, headers: [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Remove an image from a tool.
     */
    public function destroy(Tool $tool, ToolImage $image): Response
    {
        Gate::authorize('update', $tool);

        $image->delete();
        Storage::delete($image->path);

        return response()->noContent();
    }
}
