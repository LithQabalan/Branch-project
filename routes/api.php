<?php

use App\Http\Controllers\Api\OrderBatchController as ApiOrderBatchController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;



/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
Route::post('/register', [AuthController::class, 'register']);
Route::post('/update-product/{product_id}/{quantity}', [ProductController::class, 'UpdateProduct']);
Route::post('/checkout', [OrderController::class, 'checkout']);
Route::post('/checkout-not', [OrderController::class, 'checkoutNot']);
Route::get('/batch/start', [ApiOrderBatchController::class, 'start']);
Route::get('/batch/status/{id}', [ApiOrderBatchController::class, 'status']);
Route::get('/batch/retry/{id}', [ApiOrderBatchController::class, 'retryFailed']);
Route::get('grd',[OrderController::class,'jrd']);
Route::post('demo/{id}',[ProductController::class,'raceConditionDemo']); 
Route::get('getHotProducts',[OrderController::class,'getHotProducts']); 
Route::get('users',[OrderController::class,'users'])  ;

