<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * ToolController handles frontend views for the photo tools.
 *
 * These views consume the API endpoints - they do NOT contain
 * business logic. All processing goes through the API.
 */
class ToolController extends Controller
{
    /**
     * Homepage with primary upload.
     */
    public function home(): View
    {
        return view('tools.home');
    }

    /**
     * Nepal Passport Size Photo Validator (PRIMARY tool).
     */
    public function nepalPpSize(): View
    {
        return view('tools.nepal-pp-size');
    }

    /**
     * Photo Size Reducer (< 2MB).
     */
    public function reduceSize(): View
    {
        return view('tools.reduce-size');
    }

    /**
     * Form Photo Editor Nepal.
     */
    public function photoEditor(): View
    {
        return view('tools.photo-editor');
    }
}
