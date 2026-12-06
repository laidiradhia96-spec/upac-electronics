<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\File;

class CategoryRequest extends FormRequest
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
        $unique = Rule::unique('categories', 'slug');

        if ($category = $this->route('category')) {
            $unique->ignore($category->id);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $unique],
            'description' => ['nullable', 'string', 'max:5000'],
            'image' => [
                'nullable',
                File::image()
                    ->types(['jpg', 'jpeg', 'png', 'webp'])
                    ->max(2 * 1024),
                new Dimensions()->maxWidth(4000)->maxHeight(4000),
            ],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['required', 'in:active,inactive'],
            'display_order' => ['required', 'integer', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $parentId = $this->input('parent_id');

            if (! $parentId) {
                return;
            }

            $parent = \App\Models\Category::find((int) $parentId);

            if (! $parent || $parent->trashed()) {
                $validator->errors()->add('parent_id', 'La catégorie parente sélectionnée n\'existe pas.');

                return;
            }

            if ($parent->parent_id !== null) {
                $validator->errors()->add('parent_id', 'La catégorie parente doit être une catégorie racine.');

                return;
            }

            $editing = $this->route('category');

            if ($editing && (int) $editing->id === (int) $parent->id) {
                $validator->errors()->add('parent_id', 'Une catégorie ne peut pas être sa propre catégorie parente.');

                return;
            }

            if ($editing && $editing->children()->exists()) {
                $validator->errors()->add('parent_id', 'Une catégorie ayant des sous-catégories ne peut pas elle-même être classée dans une sous-catégorie.');
            }

            if ($editing) {
                $current = $parent;
                $guard = 0;

                while ($current !== null && $guard++ < 50) {
                    if ((int) $current->id === (int) $editing->id) {
                        $validator->errors()->add('parent_id', 'Cette catégorie parente appartient à la branche de cette catégorie (boucle).');
                        break;
                    }

                    $current = $current->parent;
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'slug.unique' => 'Ce slug est déjà utilisé.',
            'slug.regex' => 'Le slug doit être au format : mot-mot-mot (minuscules et tirets).',
            'image.max' => 'L\'image ne doit pas dépasser 2 Mo.',
            'image.dimensions' => 'Les dimensions de l\'image ne doivent pas dépasser 4000 × 4000 px.',
            'parent_id.exists' => 'La catégorie parente sélectionnée n\'existe pas.',
            'status.in' => 'Le statut doit être « active » ou « inactive ».',
            'display_order.min' => 'L\'ordre d\'affichage doit être positif.',
        ];
    }
}
