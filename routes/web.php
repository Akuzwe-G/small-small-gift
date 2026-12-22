<?php

use App\Http\Controllers\LoginLinkController;
use App\Http\Middleware\PrivacyHeaders;
use App\Http\Middleware\PrivateGift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(PrivacyHeaders::class)->group(function () {
    Route::view('/', 'login')->name('login');
    Route::post('/login', [LoginLinkController::class, 'request'])->middleware('throttle:5,1')->name('login.request');
    Route::get('/login/{token}', [LoginLinkController::class, 'confirm'])->middleware('throttle:20,1')->name('login.confirm');
    Route::post('/login/{token}', [LoginLinkController::class, 'consume'])->middleware('throttle:10,1')->name('login.consume');
    Route::get('/gift', function () {
        return view('gift', ['story' => json_decode(file_get_contents(storage_path('app/private/story.json')), true, flags: JSON_THROW_ON_ERROR)]);
    })->middleware(PrivateGift::class)->name('gift');
    Route::post('/logout', function (Request $request) {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    })->name('logout');
});
