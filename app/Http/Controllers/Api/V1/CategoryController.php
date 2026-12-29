<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    /**
     * List all categories with the number of tools in each.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Category::class);

        return CategoryResource::collection(
            Category::withCount('tools')->orderBy('name')->get()
        );
    }

    /**
     * Create a category.
     */
    public function store(CategoryRequest $request): CategoryResource
    {
        return new CategoryResource(Category::create($request->categoryAttributes()));
    }

    /**
     * Rename a category.
     */
    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->categoryAttributes());

        return new CategoryResource($category);
    }

    /**
     * Delete a category. Its tools are kept.
     */
    public function destroy(Category $category): Response
    {
        Gate::authorize('delete', $category);

        $category->delete();

        return response()->noContent();
    }
}
