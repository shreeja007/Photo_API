<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\ImageValidationService;

/**
 * Validates edit operation requests.
 *
 * Allowed operations:
 * - crop: requires x, y, width, height
 * - rotate: requires degrees (90, 180, 270)
 * - flip: requires direction (horizontal, vertical)
 * - blackandwhite: no additional params
 *
 * Supports either:
 * - Fresh upload with "photo" field
 * - Existing file with "token" field (for session mode)
 */
class EditPhotoRequest extends ApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxSizeKb = (ImageValidationService::MAX_UPLOAD_SIZE_BYTES / 1024);

        $rules = [
            'operation' => [
                'required',
                'string',
                'in:crop,rotate,flip,blackandwhite,bw,grayscale,greyscale',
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

        // Either photo upload OR token is required
        if ($this->hasFile('photo')) {
            $rules['photo'] = [
                'required',
                'file',
                'mimes:jpeg,jpg,png,webp,gif',
                'max:' . $maxSizeKb,
            ];
        } else {
            $rules['token'] = [
                'required',
                'string',
                'uuid',
            ];
        }

        // Add operation-specific rules
        $operation = $this->input('operation');

        if ($operation === 'crop') {
            $rules['x'] = ['required', 'integer', 'min:0'];
            $rules['y'] = ['required', 'integer', 'min:0'];
            $rules['width'] = ['required', 'integer', 'min:1'];
            $rules['height'] = ['required', 'integer', 'min:1'];
        }

        if ($operation === 'rotate') {
            $rules['degrees'] = ['required', 'integer', 'in:90,180,270,-90,-180,-270'];
        }

        if ($operation === 'flip') {
            $rules['direction'] = ['required', 'string', 'in:horizontal,vertical,h,v'];
        }

        return $rules;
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
            'photo.required' => 'Please upload a photo or provide a token.',
            'photo.mimes' => 'Unsupported file type. Allowed: JPEG, PNG, WebP, GIF.',
            'photo.max' => "The photo must not exceed {$maxSizeMb}MB.",
            'token.required' => 'Please upload a photo or provide a valid token.',
            'token.uuid' => 'Invalid token format.',
            'operation.required' => 'Please specify an edit operation.',
            'operation.in' => 'Invalid operation. Allowed: crop, rotate, flip, blackandwhite.',
            'x.required' => 'Crop X offset is required.',
            'y.required' => 'Crop Y offset is required.',
            'width.required' => 'Crop width is required.',
            'height.required' => 'Crop height is required.',
            'degrees.required' => 'Rotation degrees is required.',
            'degrees.in' => 'Invalid rotation. Allowed: 90, 180, 270.',
            'direction.required' => 'Flip direction is required.',
            'direction.in' => 'Invalid flip direction. Allowed: horizontal, vertical.',
            'output_format.in' => 'Invalid output format. Allowed: jpg, png, webp.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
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
