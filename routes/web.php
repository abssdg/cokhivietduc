<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DataController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

/* ---------- Trang công khai ---------- */
Route::view('/', 'trangchu');
Route::view('/trangchu', 'trangchu');
Route::view('/sanpham', 'sanpham');
Route::view('/chitietsp', 'chitietsp');
Route::view('/chitietbaiviet', 'chitietbaiviet');
Route::view('/tintuc', 'tintuc');
Route::view('/dichvu', 'dichvu');
Route::view('/gioithieu', 'gioithieu');
Route::view('/lienhe', 'lienhe');
Route::view('/huongdan', 'huongdan');
Route::view('/chinhsach', 'chinhsach');
Route::view('/admin', 'admin');

/* ---------- API (giữ nguyên đường dẫn/định dạng JSON như bản PHP cũ) ---------- */
Route::prefix('api')->group(function () {
    Route::get('products', [ProductController::class, 'index']);
    Route::get('articles', [ArticleController::class, 'index']);
    Route::post('login', [AuthController::class, 'login']);
    Route::get('me', [AuthController::class, 'me']);

    Route::middleware('auth')->group(function () {
        Route::post('products', [ProductController::class, 'store']);
        Route::put('products', [ProductController::class, 'update']);
        Route::delete('products', [ProductController::class, 'destroy']);

        Route::post('articles', [ArticleController::class, 'store']);
        Route::put('articles', [ArticleController::class, 'update']);
        Route::delete('articles', [ArticleController::class, 'destroy']);

        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('change-password', [AuthController::class, 'changePassword']);
        Route::post('import', [DataController::class, 'import']);
        Route::post('reset', [DataController::class, 'reset']);
    });
});
