<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ERP;

Route::get('/',[ERP::class,'home']);
Route::post('/login',[ERP::class,'login'])->middleware('throttle:10,1');
Route::post('/logout',[ERP::class,'logout']);
Route::get('/b/{slug}/{page}',[ERP::class,'show']);
Route::post('/b/{slug}/{action}',[ERP::class,'save']);
