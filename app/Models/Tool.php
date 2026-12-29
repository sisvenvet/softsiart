<?php

namespace App\Models;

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

#[Fillable(['name', 'type', 'url', 'description', 'how_to_use'])]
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
     * @return HasMany<Recommendation, $this>
     */
    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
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
     * @param  Builder<Tool>  $query
     * @param  array{search?: string|null, type?: string|null, category?: string|null, recommended_for?: string|null}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query
                ->where(fn (Builder $query) => $query
                    ->whereLike('name', "%{$search}%")
                    ->orWhereLike('description', "%{$search}%")))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query
                ->where('type', $type))
            ->when($filters['category'] ?? null, fn (Builder $query, string $slug) => $query
                ->whereHas('categories', fn (Builder $query) => $query->where('slug', $slug)))
            ->when($filters['recommended_for'] ?? null, fn (Builder $query, string $role) => $query
                ->whereHas('recommendations', fn (Builder $query) => $query->forRole(UserRole::from($role))));
    }
}
