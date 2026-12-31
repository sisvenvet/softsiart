<?php

use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CurrentUserController;
use App\Http\Controllers\Api\V1\RecommendationController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\TagController;
use App\Http\Controllers\Api\V1\ToolController;
use App\Http\Controllers\Api\V1\ToolImageController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserPasswordController;
use App\Http\Controllers\Api\V1\UserRoleController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware('auth:sanctum')->group(function () {
    Route::get('user', [CurrentUserController::class, 'show'])->name('user.show');
    Route::patch('user', [CurrentUserController::class, 'update'])->name('user.update');
    // Both check the current password, so limit guessing.
    Route::middleware('throttle:6,1,current-password')->group(function () {
        Route::delete('user', [CurrentUserController::class, 'destroy'])->name('user.destroy');
        Route::put('user/password', [UserPasswordController::class, 'update'])->name('user.password.update');
    });

    Route::apiResource('tools', ToolController::class);
    Route::apiResource('tools.images', ToolImageController::class)->only(['store', 'show', 'destroy'])->scoped();
    Route::get('tools/{tool}/recommendations', [RecommendationController::class, 'index'])->name('tools.recommendations.index');
    Route::put('tools/{tool}/recommendation', [RecommendationController::class, 'update'])->name('tools.recommendation.update');
    Route::delete('tools/{tool}/recommendation', [RecommendationController::class, 'destroy'])->name('tools.recommendation.destroy');

    Route::apiResource('categories', CategoryController::class)->except('show');

    Route::get('tags', [TagController::class, 'index'])->name('tags.index');
    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::put('users/{user}/role', [UserRoleController::class, 'update'])->name('users.role.update');
});
