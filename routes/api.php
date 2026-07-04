<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::post('/users', [AuthController::class, 'register']);
Route::post('/users/login', [AuthController::class, 'login']);
Route::get('/tags', [TagController::class, 'index']);

Route::middleware('optional.auth')->group(function () {
    Route::get('/articles', [ArticleController::class, 'index']);
    Route::get('/articles/{slug}', [ArticleController::class, 'show']);
    Route::get('/articles/{slug}/comments', [CommentController::class, 'index']);
    Route::get('/profiles/{username}', [ProfileController::class, 'show']);
});

Route::middleware('auth.token')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::put('/user', [AuthController::class, 'update']);

    Route::get('/articles/feed', [ArticleController::class, 'feed']);
    Route::post('/articles', [ArticleController::class, 'store']);
    Route::put('/articles/{slug}', [ArticleController::class, 'update']);
    Route::delete('/articles/{slug}', [ArticleController::class, 'destroy']);
    Route::post('/articles/{slug}/favorite', [ArticleController::class, 'favorite']);
    Route::delete('/articles/{slug}/favorite', [ArticleController::class, 'unfavorite']);
    Route::post('/articles/{slug}/comments', [CommentController::class, 'store']);
    Route::delete('/articles/{slug}/comments/{id}', [CommentController::class, 'destroy']);

    Route::post('/profiles/{username}/follow', [ProfileController::class, 'follow']);
    Route::delete('/profiles/{username}/follow', [ProfileController::class, 'unfollow']);
});
