<?php

namespace App\Http\Resources;

use App\Models\ToolImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ToolImage
 */
class ToolImageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // Relative, because the browser reaches the API through Next.js.
            'url' => route('api.v1.tools.images.show', [$this->tool_id, $this->id], absolute: false),
        ];
    }
}
