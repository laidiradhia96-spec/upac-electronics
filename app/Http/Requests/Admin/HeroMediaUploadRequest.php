<?php

namespace App\Http\Requests\Admin;

use App\Rules\RealMp4File;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\File;

class HeroMediaUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role === 'admin';
    }

    public function rules(): array
    {
        $type = $this->input('type');

        $mediaRules = match ($type) {
            'image' => [
                'required',
                'file',
                File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(2 * 1024),
                new Dimensions()->maxWidth(4000)->maxHeight(4000),
            ],
            'video' => [
                'required',
                'file',
                File::types(['video/mp4'])->max(32 * 1024),
                new RealMp4File(),
            ],
            default => ['required'],
        };

        return [
            'type' => ['required', Rule::in(['image', 'video'])],
            'alt' => ['nullable', 'string', 'max:255'],
            'media' => $mediaRules,
        ];
    }
}
