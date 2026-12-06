<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\File;

class ProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => [
                'required_without:images',
                File::image()
                    ->types(['jpg', 'jpeg', 'png', 'webp'])
                    ->max(2 * 1024),
                new Dimensions()->maxWidth(4000)->maxHeight(4000),
            ],
            'alt' => ['nullable', 'string', 'max:255'],
            'images' => ['required_without:image', 'array', 'max:10'],
            'images.*' => [
                File::image()
                    ->types(['jpg', 'jpeg', 'png', 'webp'])
                    ->max(2 * 1024),
                new Dimensions()->maxWidth(4000)->maxHeight(4000),
            ],
            'alts' => ['nullable', 'array', 'max:10'],
            'alts.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required_without' => 'Sélectionnez au moins une image.',
            'images.required_without' => 'Sélectionnez au moins une image.',
            'images.array' => 'La sélection d\'images est invalide.',
            'images.max' => 'Vous ne pouvez pas ajouter plus de 10 images à la fois.',
            'image.max' => 'L\'image ne doit pas dépasser 2 Mo.',
            'image.mimes' => 'L\'image doit être au format JPG, PNG ou WEBP.',
            'image.uploaded' => 'L\'image n\'a pas pu être chargée : elle dépasse probablement la limite PHP (2 Mo max).',
            'image.dimensions' => 'Les dimensions ne doivent pas dépasser 4000 × 4000 px.',
            'images.*.max' => 'Chaque image ne doit pas dépasser 2 Mo.',
            'images.*.dimensions' => 'Les dimensions ne doivent pas dépasser 4000 × 4000 px.',
            'alt.max' => 'Le texte alternatif ne doit pas dépasser 255 caractères.',
            'alts.*.max' => 'Le texte alternatif ne doit pas dépasser 255 caractères.',
        ];
    }
}
