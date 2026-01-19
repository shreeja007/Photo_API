<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\ImageValidationService;

/**
 * Validates photo upload requests.
 *
 * Upload field name: "photo"
 * Allowed: JPEG, PNG, WebP, GIF (restricted)
 * Max upload size: 20MB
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
        // 20MB in KB
        $maxSizeKb = (ImageValidationService::MAX_UPLOAD_SIZE_BYTES / 1024);

        return [
            'photo' => [
                'required',
                'file',
                'mimes:jpeg,jpg,png,webp,gif',
                'max:' . $maxSizeKb,
            ],
            'output_format' => [
                'sometimes',
                'string',
                'in:jpg,jpeg,png,webp',
            ],
            'quality' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
            'continue_editing' => [
                'sometimes',
                'boolean',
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
        $maxSizeMb = ImageValidationService::MAX_UPLOAD_SIZE_BYTES / (1024 * 1024);

        return [
            'photo.required' => 'Please upload a photo.',
            'photo.file' => 'The upload must be a valid file.',
            'photo.mimes' => 'Unsupported file type. Allowed: JPEG, PNG, WebP, GIF.',
            'photo.max' => "The photo must not exceed {$maxSizeMb}MB.",
            'output_format.in' => 'Invalid output format. Allowed: jpg, png, webp.',
            'quality.min' => 'Quality must be at least 1.',
            'quality.max' => 'Quality must not exceed 100.',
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
            'output_format' => 'output format',
            'quality' => 'quality',
            'continue_editing' => 'continue editing',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Convert string boolean to actual boolean
        if ($this->has('continue_editing')) {
            $value = $this->input('continue_editing');
            if (is_string($value)) {
                $this->merge([
                    'continue_editing' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                ]);
            }
        }
    }
}
