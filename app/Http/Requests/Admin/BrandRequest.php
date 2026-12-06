<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\File;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->input('slug') ?: Str::slug((string) $this->input('name')),
        ]);
    }

    public function rules(): array
    {
        $uniqueName = Rule::unique('brands', 'name');
        $uniqueSlug = Rule::unique('brands', 'slug');

        if ($brand = $this->route('brand')) {
            $uniqueName->ignore($brand->id);
            $uniqueSlug->ignore($brand->id);
        }

        return [
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $uniqueSlug],
            'logo' => [
                'nullable',
                File::image()
                    ->types(['jpg', 'jpeg', 'png', 'webp'])
                    ->max(2 * 1024),
                new Dimensions()->maxWidth(4000)->maxHeight(4000),
            ],
            'status' => ['required', 'in:active,inactive'],
            'display_order' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la marque est obligatoire.',
            'name.unique' => 'Une marque avec ce nom existe déjà.',
            'slug.unique' => 'Ce slug est déjà utilisé.',
            'slug.regex' => 'Le slug doit être au format : mot-mot-mot (minuscules et tirets).',
            'logo.max' => 'Le logo ne doit pas dépasser 2 Mo.',
            'logo.dimensions' => 'Les dimensions ne doivent pas dépasser 4000 × 4000 px.',
            'status.in' => 'Le statut doit être « active » ou « inactive ».',
            'display_order.min' => 'L\'ordre d\'affichage doit être positif.',
        ];
    }
}
