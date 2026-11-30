<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| GiveHope API routes (all prefixed with /api)
|--------------------------------------------------------------------------
*/

Route::get('/health', fn () => response()->json(['status' => 'ok']));
