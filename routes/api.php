<?php

use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\AdminToolController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\CurrentUserController;
use App\Http\Controllers\Api\V1\RatingController;
use App\Http\Controllers\Api\V1\RecommendationController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\TagController;
use App\Http\Controllers\Api\V1\ToolController;
use App\Http\Controllers\Api\V1\ToolImageController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserEmailController;
use App\Http\Controllers\Api\V1\UserPasswordController;
use App\Http\Controllers\Api\V1\UserRoleController;
use App\Http\Controllers\Api\V1\UserTwoFactorController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware(['auth:sanctum', 'two-factor'])->group(function () {
    // Open to people who are still waiting for a role.
    Route::get('user', [CurrentUserController::class, 'show'])->name('user.show');
    Route::patch('user', [CurrentUserController::class, 'update'])->name('user.update');
    Route::get('user/two-factor', [UserTwoFactorController::class, 'show'])->name('user.two-factor.show');
    Route::put('user/two-factor', [UserTwoFactorController::class, 'update'])->name('user.two-factor.update');
    // These check the current password, so limit guessing.
    Route::middleware('throttle:6,1,current-password')->group(function () {
        Route::delete('user', [CurrentUserController::class, 'destroy'])->name('user.destroy');
        Route::put('user/password', [UserPasswordController::class, 'update'])->name('user.password.update');
        Route::post('user/two-factor', [UserTwoFactorController::class, 'store'])->name('user.two-factor.store');
    });

    // Any role. Policies then decide about each tool.
    Route::middleware('role')->group(function () {
        Route::apiResource('tools', ToolController::class);
        Route::apiResource('tools.images', ToolImageController::class)->only(['store', 'show', 'destroy'])->scoped();
        Route::get('tools/{tool}/recommendations', [RecommendationController::class, 'index'])->name('tools.recommendations.index');
        Route::put('tools/{tool}/recommendation', [RecommendationController::class, 'update'])->name('tools.recommendation.update');
        Route::delete('tools/{tool}/recommendation', [RecommendationController::class, 'destroy'])->name('tools.recommendation.destroy');
        Route::put('tools/{tool}/rating', [RatingController::class, 'update'])->name('tools.rating.update');
        Route::delete('tools/{tool}/rating', [RatingController::class, 'destroy'])->name('tools.rating.destroy');
        Route::apiResource('tools.comments', CommentController::class)->only(['index', 'store', 'destroy'])->scoped();

        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('tags', [TagController::class, 'index'])->name('tags.index');
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    });

    Route::middleware('role:owner')->group(function () {
        Route::apiResource('categories', CategoryController::class)->only(['store', 'update', 'destroy']);

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::put('users/{user}/role', [UserRoleController::class, 'update'])->name('users.role.update');
        Route::put('users/{user}/email', [UserEmailController::class, 'update'])->middleware('throttle:6,1,current-password')->name('users.email.update');

        Route::get('admin/tools', [AdminToolController::class, 'index'])->name('admin.tools.index');
        Route::put('admin/tools/{tool}/status', [AdminToolController::class, 'update'])->name('admin.tools.status.update');
        Route::get('admin/activities', [ActivityController::class, 'index'])->name('admin.activities.index');
    });
});
