<?php

namespace App\Http\Resources;

use App\Models\Tool;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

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
            'status' => $this->status->value,
            'url' => $this->url,
            'description' => $this->description,
            'how_to_use' => $this->how_to_use,
            'documentation_url' => $this->documentation_url,
            'documentation' => $this->documentation,
            'examples' => $this->examples,
            // Lists don't show these, so skip the conversion there.
            $this->mergeUnless($request->routeIs('api.v1.tools.index'), fn (): array => [
                'documentation_html' => $this->toSafeHtml($this->documentation),
                'examples_html' => $this->toSafeHtml($this->examples),
            ]),
            'video_url' => $this->video_url,
            'difficulty' => $this->difficulty?->value,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'roles' => RoleResource::collection($this->whenLoaded('roles')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'images' => ToolImageResource::collection($this->whenLoaded('images')),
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
            'ratings_count' => $this->whenCounted('ratings'),
            'average_rating' => $this->whenAggregated('ratings', 'score', 'avg', fn (string|float $average): float => round((float) $average, 1)),
            'my_rating' => $this->whenLoaded(
                'ratings',
                fn (): ?int => $this->ratings->firstWhere('user_id', $request->user()->id)?->score,
            ),
            'can' => [
                'update' => $request->user()->can('update', $this->resource),
                'delete' => $request->user()->can('delete', $this->resource),
                'review' => $request->user()->can('review', $this->resource),
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * Convert Markdown to HTML without raw HTML or script links, so it is safe to show to others.
     */
    private function toSafeHtml(?string $markdown): ?string
    {
        return $markdown === null ? null : Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
    }
}
