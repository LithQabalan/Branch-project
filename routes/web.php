<?php

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/redis-test', function () {
    Cache::put('name', 'redis working', 10);
    return Cache::get('name');
});
Route::get('/who', function () {
    return 'Server: ' . gethostname() . ' Port: ' . request()->getPort();
});


Route::get('/', function () {
    // تسجيل اسم المنفذ في ملف laravel.log
    Log::info('الطلب تم معالجته بواسطة السيرفر العامل على المنفذ: ' . $_SERVER['SERVER_PORT']);
    
    return "أنا السيرفر رقم: " . $_SERVER['SERVER_PORT'];
});
Route::get('/q-p', function () {
    $product = Product::find(57);
   
    Return $product->quantity;
  
});
Route::get('oop' ,function () {
 Log::error('الطلب تم معالجته بواسطة السيرفر العامل على المنفذ: ' . $_SERVER['SERVER_PORT']);
});

