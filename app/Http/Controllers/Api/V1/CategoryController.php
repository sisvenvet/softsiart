<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Activity;
use App\Models\Category;
use App\Services\CatalogCache;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * List all categories with the number of tools in each.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Category::class);

        return CategoryResource::collection($this->catalogCache->categories());
    }

    /**
     * Create a category.
     */
    public function store(CategoryRequest $request): CategoryResource
    {
        $category = DB::transaction(function () use ($request): Category {
            $category = Category::create($request->categoryAttributes());
            Activity::record($request->user(), ActivityAction::CategoryCreated, $category->name);

            return $category;
        });
        $this->catalogCache->forget();

        return new CategoryResource($category);
    }

    /**
     * Rename a category.
     */
    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        DB::transaction(function () use ($request, $category): void {
            $oldName = $category->name;
            $category->update($request->categoryAttributes());
            Activity::record($request->user(), ActivityAction::CategoryRenamed, $oldName, details: $category->name);
        });
        $this->catalogCache->forget();

        return new CategoryResource($category);
    }

    /**
     * Delete a category. Its tools are kept.
     */
    public function destroy(Request $request, Category $category): Response
    {
        Gate::authorize('delete', $category);

        DB::transaction(function () use ($request, $category): void {
            $category->delete();
            Activity::record($request->user(), ActivityAction::CategoryDeleted, $category->name);
        });
        $this->catalogCache->forget();

        return response()->noContent();
    }
}
