<?php

use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CurrentUserController;
use App\Http\Controllers\Api\V1\RecommendationController;
use App\Http\Controllers\Api\V1\ToolController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserRoleController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware('auth:sanctum')->group(function () {
    Route::get('user', [CurrentUserController::class, 'show'])->name('user.show');

    Route::apiResource('tools', ToolController::class);
    Route::get('tools/{tool}/recommendations', [RecommendationController::class, 'index'])->name('tools.recommendations.index');
    Route::put('tools/{tool}/recommendation', [RecommendationController::class, 'update'])->name('tools.recommendation.update');
    Route::delete('tools/{tool}/recommendation', [RecommendationController::class, 'destroy'])->name('tools.recommendation.destroy');

    Route::apiResource('categories', CategoryController::class)->except('show');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::put('users/{user}/role', [UserRoleController::class, 'update'])->name('users.role.update');
});
