<?php

namespace App\Http\Resources;

use App\Models\Tool;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Tool
 */
class ToolResource extends JsonResource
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
            'type' => $this->type->value,
            'url' => $this->url,
            'description' => $this->description,
            'how_to_use' => $this->how_to_use,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'creator' => $this->whenLoaded('creator', fn (): ?array => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'role' => $this->creator->role?->value,
            ] : null),
            'recommendations_count' => $this->whenCounted('recommendations'),
            'recommended_for_my_role_count' => $this->whenCounted('recommended_for_my_role'),
            'my_recommendation' => $this->whenLoaded(
                'recommendations',
                fn (): ?RecommendationResource => ($mine = $this->recommendations->firstWhere('user_id', $request->user()->id))
                    ? new RecommendationResource($mine)
                    : null,
            ),
            'can' => [
                'update' => $request->user()->can('update', $this->resource),
                'delete' => $request->user()->can('delete', $this->resource),
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
