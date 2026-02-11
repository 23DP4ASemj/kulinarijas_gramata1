<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/home', [HomeController::class, 'index']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/recipes', [RecipeController::class, 'index']);
Route::get('/recipes/{id}', [RecipeController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::get('/users/{id}', [UserController::class, 'show']);

    Route::post('/recipes', [RecipeController::class, 'store']);
    Route::post('/recipes/{id}/rate', [RecipeController::class, 'rate']);
    Route::post('/recipes/{id}/comment', [RecipeController::class, 'comment']);
    Route::post('/recipes/{id}/favorite', [RecipeController::class, 'favorite']);
    Route::delete('/recipes/{id}/favorite', [RecipeController::class, 'unfavorite']);

    Route::post('/users/{id}/follow', [UserController::class, 'follow']);
    Route::delete('/users/{id}/follow', [UserController::class, 'unfollow']);

    Route::get('/collections', [CollectionController::class, 'index']);
    Route::post('/collections', [CollectionController::class, 'store']);
    Route::post('/collections/{id}/recipes', [CollectionController::class, 'addRecipe']);
    Route::delete('/collections/{id}/recipes/{recipeId}', [CollectionController::class, 'removeRecipe']);
});
