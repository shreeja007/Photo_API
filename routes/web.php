<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| SEO-focused landing pages for Nepal Form Photo Tool.
| These pages are cacheable via spatie/laravel-responsecache.
|
*/

// Homepage
Route::get('/', function () {
    return view('welcome');
})->name('home');

/*
|--------------------------------------------------------------------------
| SEO Landing Pages
|--------------------------------------------------------------------------
| Each page targets one specific user intent.
| These are GET-only and can be response-cached.
*/

// Nepal Passport Size Photo Validator (PRIMARY tool)
Route::get('/nepal-pp-size-photo', function () {
    return view('tools.nepal-pp-size');
})->name('tool.nepal-pp-size');

// Photo Size Reducer (< 2MB)
Route::get('/reduce-photo-size-2mb', function () {
    return view('tools.reduce-size');
})->name('tool.reduce-size');

// Form Photo Editor Nepal
Route::get('/form-photo-editor-nepal', function () {
    return view('tools.photo-editor');
})->name('tool.photo-editor');

/*
|--------------------------------------------------------------------------
| Development/Debug Routes (remove in production)
|--------------------------------------------------------------------------
*/
if (app()->environment('local')) {
    Route::get('/_img-test', function () {
        $path = public_path('images/test.jpg');

        if (!file_exists($path)) {
            return response()->json(['error' => 'Test image not found'], 404);
        }

        $img = \Intervention\Image\Laravel\Facades\Image::read($path)->resize(200, 200);

        return response(
            $img->toJpeg(85),
            200,
            ['Content-Type' => 'image/jpeg']
        );
    });

    Route::get('/_cache-test', function () {
        return 'Generated at: ' . now();
    });
}
