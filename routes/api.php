<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FoodController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::prefix('categories')->group(function () {
    
    Route::get('/search', [CategoryController::class, 'search']); 
    Route::get('/', [CategoryController::class, 'index']); 
    Route::post('/', [CategoryController::class, 'store']); 
    Route::get('/{id}', [CategoryController::class, 'show']);
    Route::post('/{id}', [CategoryController::class, 'update']);
    Route::delete('/{id}', [CategoryController::class, 'destroy']); 
});


Route::prefix('foods')->group(function () {
    Route::get('/search', [FoodController::class, 'search']); 
    Route::post('/', [FoodController::class, 'store']);       
    Route::get('/', [FoodController::class, 'index']);               
    Route::get('/{id}', [FoodController::class, 'show']);           
    Route::post('/{id}', [FoodController::class, 'update']);   
    Route::delete('/{id}', [FoodController::class, 'destroy']);      
});