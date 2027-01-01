<?php

namespace App\Models;

use App\Enums\ToolDifficulty;
use App\Enums\ToolStatus;
use App\Enums\ToolType;
use App\Enums\UserRole;
use Database\Factories\ToolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'url', 'description', 'how_to_use', 'documentation_url', 'documentation', 'examples', 'video_url', 'difficulty'])]
class Tool extends Model
{
    /** @use HasFactory<ToolFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ToolType::class,
            'status' => ToolStatus::class,
            'difficulty' => ToolDifficulty::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->orderBy('name');
    }

    /**
     * The roles this tool is meant for, chosen by the person who shares it.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->orderBy('name');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    /**
     * @return HasMany<ToolImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ToolImage::class)->orderBy('id');
    }

    public function imageDirectory(): string
    {
        return "tools/{$this->id}";
    }

    /**
     * Replace the tags, creating the ones that don't exist yet.
     *
     * @param  list<string>  $names
     */
    public function syncTags(array $names): void
    {
        $this->tags()->sync(array_map(fn (string $name): int => Tag::firstOrCreate(['name' => $name])->id, $names));
    }

    /**
     * @return HasMany<Recommendation, $this>
     */
    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    /**
     * @return HasMany<Rating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * Order by number of recommendations, counting only those for the given role if there is one.
     *
     * @param  Builder<Tool>  $query
     */
    #[Scope]
    protected function mostRecommended(Builder $query, ?UserRole $role = null): void
    {
        $query
            ->withCount(['recommendations as ranking_count' => fn (Builder $query) => $query
                ->when($role, fn (Builder $query, UserRole $role) => $query->forRole($role))])
            ->orderByDesc('ranking_count');
    }

    /**
     * Order by average rating, and among equals by number of ratings. Tools without ratings come last.
     *
     * @param  Builder<Tool>  $query
     */
    #[Scope]
    protected function highestRated(Builder $query): void
    {
        $query
            ->withAvg('ratings as ranking_score', 'score')
            ->withCount('ratings as ranking_count')
            ->orderByRaw('ranking_score desc nulls last')
            ->orderByDesc('ranking_count');
    }

    /**
     * Leave out tools that are not approved, except the person's own.
     *
     * @param  Builder<Tool>  $query
     */
    #[Scope]
    protected function listedFor(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('status', ToolStatus::Approved)
            ->orWhereBelongsTo($user, 'creator'));
    }

    /**
     * @param  Builder<Tool>  $query
     * @param  array{search?: string|null, status?: string|null, type?: string|null, category?: string|null, role?: string|null, tag?: string|null, recommended_for?: string|null}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query
                ->where(fn (Builder $query) => $query
                    ->whereLike('name', "%{$search}%")
                    ->orWhereLike('description', "%{$search}%")))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query
                ->where('status', $status))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query
                ->where('type', $type))
            ->when($filters['category'] ?? null, fn (Builder $query, string $slug) => $query
                ->whereHas('categories', fn (Builder $query) => $query->where('slug', $slug)))
            ->when($filters['role'] ?? null, fn (Builder $query, string $slug) => $query
                ->whereHas('roles', fn (Builder $query) => $query->where('slug', $slug)))
            ->when($filters['tag'] ?? null, fn (Builder $query, string $name) => $query
                ->whereHas('tags', fn (Builder $query) => $query->where('name', $name)))
            ->when($filters['recommended_for'] ?? null, fn (Builder $query, string $role) => $query
                ->whereHas('recommendations', fn (Builder $query) => $query->forRole(UserRole::from($role))));
    }
}
