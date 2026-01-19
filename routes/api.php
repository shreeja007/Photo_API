<?php

use App\Http\Controllers\Api\V1\AutofixController;
use App\Http\Controllers\Api\V1\EditController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\ReduceController;
use App\Http\Controllers\Api\V1\ValidateController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Nepal Form Photo Tool API v1
|
| All routes are anonymous (no authentication).
| All routes return JSON with consistent schema:
| { success: bool, data: mixed, errors: array, meta: object }
|
| Rate limiting is applied via throttle middleware.
| Response caching is DISABLED for all API routes (explicit exclusion).
|
| Upload Limits (v1.2):
| - Max file size: 20MB
| - Max megapixels: 30MP
| - Max dimensions: 8000x8000
| - Formats: JPEG, PNG, WebP, GIF (restricted)
|
| Privacy:
| - Default: Files deleted 30 seconds after processing
| - Session mode: 10 minute TTL (continue_editing=true)
| - Manual delete: Always available
|
*/

Route::prefix('v1')->group(function () {

    // Photo processing endpoints with rate limiting
    // throttle:60,1 = 60 requests per minute per IP
    Route::middleware(['throttle:60,1'])->group(function () {

        /*
        |----------------------------------------------------------------------
        | POST /api/v1/validate
        |----------------------------------------------------------------------
        | Validate a photo against Nepal passport requirements.
        | Does NOT store the image permanently.
        |
        | Request: multipart/form-data with "photo" field
        | Response: Validation results with aspect ratio, file size checks
        |
        | GIF: Returns info only, cannot validate against passport requirements
        |
        | Not validated (explicit):
        | - No ML-based face detection
        | - No automatic background verification
        */
        Route::post('/validate', ValidateController::class)
            ->name('api.v1.validate');

        /*
        |----------------------------------------------------------------------
        | POST /api/v1/autofix
        |----------------------------------------------------------------------
        | Automatically crop photo to correct aspect ratio (7:9).
        | Uses center-weighted crop. Returns error if unsafe.
        |
        | Request: multipart/form-data with "photo" field
        | Optional: output_format (jpg|png|webp), quality, continue_editing
        | Response: Token for downloading fixed image
        |
        | GIF: Rejected with error (cannot transform GIF)
        */
        Route::post('/autofix', AutofixController::class)
            ->name('api.v1.autofix');

        /*
        |----------------------------------------------------------------------
        | POST /api/v1/reduce
        |----------------------------------------------------------------------
        | Reduce photo file size to under 2MB.
        | Iteratively reduces quality until target is reached.
        |
        | Request: multipart/form-data with "photo" field
        | Optional: output_format (jpg|png|webp), continue_editing
        | Response: Token for downloading reduced image + reduction stats
        |
        | GIF: Rejected with error (cannot transform GIF)
        */
        Route::post('/reduce', ReduceController::class)
            ->name('api.v1.reduce');

        /*
        |----------------------------------------------------------------------
        | POST /api/v1/edit
        |----------------------------------------------------------------------
        | Apply simple edit operations to a photo.
        | Allowed: crop, rotate (90/180/270), flip (h/v), blackandwhite
        |
        | Request: multipart/form-data with "photo" OR json with "token"
        | Required: operation
        | Optional: output_format, quality, continue_editing
        | Response: Token for downloading edited image
        |
        | Session mode: Use "token" instead of "photo" for continued editing
        |
        | GIF: Rejected with error (cannot transform GIF)
        */
        Route::post('/edit', EditController::class)
            ->name('api.v1.edit');
    });

    // File access endpoints (higher rate limit)
    Route::middleware(['throttle:120,1'])->group(function () {

        /*
        |----------------------------------------------------------------------
        | GET /api/v1/file/{token}
        |----------------------------------------------------------------------
        | Download a processed image by token.
        | Files auto-expire based on mode (30s default, 10min session).
        |
        | Query params:
        | - download=1 : Force download (Content-Disposition: attachment)
        |
        | Response: Binary image (JPEG/PNG/WebP/GIF)
        */
        Route::get('/file/{token}', [FileController::class, 'show'])
            ->name('api.v1.file.show')
            ->where('token', '[a-f0-9-]{36}');

        /*
        |----------------------------------------------------------------------
        | GET /api/v1/status/{token}
        |----------------------------------------------------------------------
        | Get file status including expiry information.
        | Useful for frontend countdown timers.
        |
        | Response:
        | - exists: bool
        | - mode: 'default' | 'session'
        | - remaining_seconds: int|null
        | - expires_at: ISO timestamp|null
        */
        Route::get('/status/{token}', [FileController::class, 'status'])
            ->name('api.v1.status')
            ->where('token', '[a-f0-9-]{36}');

        /*
        |----------------------------------------------------------------------
        | HEAD /api/v1/file/{token}/exists
        |----------------------------------------------------------------------
        | Check if a file exists (for frontend polling).
        |
        | Response: 200 if exists, 404 if not
        */
        Route::match(['head'], '/file/{token}/exists', [FileController::class, 'exists'])
            ->name('api.v1.file.exists')
            ->where('token', '[a-f0-9-]{36}');

        /*
        |----------------------------------------------------------------------
        | DELETE /api/v1/file/{token}
        |----------------------------------------------------------------------
        | Manually delete a file (privacy feature).
        | Allows users to immediately delete their photo.
        |
        | Response: Confirmation of deletion
        */
        Route::delete('/file/{token}', [FileController::class, 'destroy'])
            ->name('api.v1.file.destroy')
            ->where('token', '[a-f0-9-]{36}');

        /*
        |----------------------------------------------------------------------
        | POST /api/v1/file/{token}/session
        |----------------------------------------------------------------------
        | Enable session mode for an existing file.
        | Extends TTL to 10 minutes from now.
        |
        | Response: Confirmation with new expiry time
        */
        Route::post('/file/{token}/session', [FileController::class, 'enableSession'])
            ->name('api.v1.file.session')
            ->where('token', '[a-f0-9-]{36}');
    });
});
