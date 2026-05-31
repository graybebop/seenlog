<?php

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\ReactionController;
use App\Http\Controllers\Api\WorkController;
use App\Http\Controllers\Api\Admin\ImportController;
use App\Http\Controllers\Api\Admin\TmdbController;
use App\Http\Controllers\Api\Admin\WorkAdminController;
use Illuminate\Support\Facades\Route;

// 공개 엔드포인트
Route::get('/works', [WorkController::class, 'index']);
Route::get('/works/{work}', [WorkController::class, 'show']);
Route::post('/works/{work}/reactions', [ReactionController::class, 'toggle']);
Route::get('/works/{work}/comments', [CommentController::class, 'index']);
Route::post('/works/{work}/comments', [CommentController::class, 'store']);

// 어드민 (단순 비밀번호 인증)
Route::middleware('admin.auth')->prefix('admin')->group(function () {
    Route::get('/tmdb/search', [TmdbController::class, 'search']);
    Route::get('/works', [WorkAdminController::class, 'index']);
    Route::post('/works', [WorkAdminController::class, 'store']);
    Route::post('/works/{work}/review', [WorkAdminController::class, 'upsertReview']);
    Route::patch('/works/{work}/review', [WorkAdminController::class, 'upsertReview']);
    Route::delete('/works/{work}', [WorkAdminController::class, 'destroy']);
    Route::post('/import/netflix', [ImportController::class, 'netflix']);
});
