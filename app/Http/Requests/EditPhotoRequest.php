<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * Validates edit operation requests.
 * 
 * Allowed operations:
 * - crop: requires x, y, width, height
 * - rotate: requires degrees (90, 180, 270)
 * - flip: requires direction (horizontal, vertical)
 * - blackandwhite: no additional params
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
        $rules = [
            'photo' => [
                'required',
                'file',
                'mimes:jpeg,jpg',
                'max:10240',
            ],
            'operation' => [
                'required',
                'string',
                'in:crop,rotate,flip,blackandwhite,bw,grayscale,greyscale',
            ],
        ];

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
        return [
            'photo.required' => 'Please upload a photo.',
            'photo.mimes' => 'Only JPG/JPEG images are allowed.',
            'photo.max' => 'The photo must not exceed 10MB.',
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
        ];
    }
}
