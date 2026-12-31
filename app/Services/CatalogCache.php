<?php

namespace App\Services;

use App\Enums\ToolStatus;
use App\Models\Category;
use App\Models\Tool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Remembers the categories and tool counts, which every page needs and which rarely change.
 *
 * Call forget() after anything that changes them. The lifetime only limits how long a missed change can show.
 */
class CatalogCache
{
    private const string CATEGORIES = 'catalog.categories';

    private const string TOOL_COUNTS = 'catalog.tool-counts';

    private const int SECONDS = 600;

    /**
     * All categories by name, each with its number of approved tools.
     *
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        // Arrays, because config/cache.php doesn't allow objects to be restored from the cache.
        return Category::hydrate(Cache::remember(self::CATEGORIES, self::SECONDS, fn (): array => Category::query()
            ->select(['id', 'name', 'slug'])
            ->withCount(['tools' => fn (Builder $query) => $query->where('status', ToolStatus::Approved)])
            ->orderBy('name')
            ->get()
            ->toArray()));
    }

    /**
     * The number of tools with each status.
     *
     * @return array<string, int>
     */
    public function toolCounts(): array
    {
        return Cache::remember(self::TOOL_COUNTS, self::SECONDS, fn (): array => [
            ...array_fill_keys(array_column(ToolStatus::cases(), 'value'), 0),
            ...Tool::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
        ]);
    }

    public function forget(): void
    {
        Cache::forget(self::CATEGORIES);
        Cache::forget(self::TOOL_COUNTS);
    }
}
