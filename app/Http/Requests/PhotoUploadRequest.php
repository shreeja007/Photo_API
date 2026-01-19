<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\ImageValidationService;

/**
 * Validates photo upload requests.
 * 
 * Upload field name: "photo"
 * Allowed: JPG/JPEG, max 10MB upload (final must be <2MB)
 */
class PhotoUploadRequest extends ApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'photo' => [
                'required',
                'file',
                'mimes:jpeg,jpg',
                'max:10240', // 10MB max upload (final output must be <2MB)
            ],
        ];
    }

    /**
     * Get custom error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Please upload a photo.',
            'photo.file' => 'The upload must be a valid file.',
            'photo.mimes' => 'Only JPG/JPEG images are allowed.',
            'photo.max' => 'The photo must not exceed 10MB.',
        ];
    }

    /**
     * Get custom attribute names.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'photo' => 'photo',
        ];
    }
}
