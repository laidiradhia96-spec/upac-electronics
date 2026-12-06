<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\File;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawSlug = (string) ($this->input('slug') ?? '');

        $merge = [
            'slug' => $rawSlug !== '' ? Str::slug($rawSlug) : Str::slug((string) $this->input('name')),
        ];

        if ($this->has('manual_badges')) {
            $merge['manual_badges'] = array_values(array_filter(
                (array) $this->input('manual_badges', []),
                fn ($badge) => is_string($badge) && $badge !== ''
            ));
        }

        $this->merge($merge);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            foreach ((array) $this->input('specs', []) as $index => $row) {
                $label = trim((string) ($row['label'] ?? ''));
                $value = trim((string) ($row['value'] ?? ''));

                if ($label === '' xor $value === '') {
                    $validator->errors()->add("specs.{$index}.label", 'Chaque caractéristique doit avoir un nom et une valeur (ou les deux champs vides).');
                }
            }
        });
    }

    public function rules(): array
    {
        $uniqueSlug = Rule::unique('products', 'slug');
        $uniqueSku = Rule::unique('products', 'sku');

        if ($product = $this->route('product')) {
            $uniqueSlug->ignore($product->id);
            $uniqueSku->ignore($product->id);
        }

        $brandRule = Schema::hasTable('brands')
            ? ['nullable', 'integer', 'exists:brands,id']
            : ['nullable', 'integer'];

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => $brandRule,
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $uniqueSlug],
            'sku' => ['required', 'string', 'max:64', $uniqueSku],
            'description' => ['nullable', 'string', 'max:20000'],
            'status' => ['required', 'in:draft,active,archived'],
            'stock' => ['required', 'integer', 'min:0'],
            'is_visible' => ['boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'published_at' => ['nullable', 'date'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => [
                File::image()
                    ->types(['jpg', 'jpeg', 'png', 'webp'])
                    ->max(2 * 1024),
                new Dimensions()->maxWidth(4000)->maxHeight(4000),
            ],
            'alts' => ['nullable', 'array', 'max:10'],
            'alts.*' => ['nullable', 'string', 'max:255'],
            'specs' => ['nullable', 'array', 'max:50'],
            'specs.*.label' => ['nullable', 'string', 'max:255'],
            'specs.*.value' => ['nullable', 'string', 'max:5000'],
            'manual_badges' => ['nullable', 'array', 'max:3'],
            'manual_badges.*' => ['string', Rule::in(['rupture', 'best_seller', 'stock_limited'])],
            'datasheet' => ['nullable', File::types(['application/pdf'])->max(10 * 1024)],
            'remove_datasheet' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'brand_id.exists' => 'La marque sélectionnée n\'existe pas.',
            'category_id.exists' => 'La catégorie sélectionnée n\'existe pas.',
            'slug.unique' => 'Ce slug est déjà utilisé.',
            'slug.regex' => 'Le slug doit être au format : mot-mot-mot (minuscules et tirets).',
            'sku.unique' => 'Cette référence (SKU) est déjà utilisée.',
            'status.in' => 'Le statut doit être « draft », « active » ou « archived ».',
            'stock.integer' => 'Le stock doit être un nombre entier.',
            'is_visible.boolean' => 'La visibilité doit être un booléen.',
            'manual_badges.max' => 'Sélectionnez au maximum trois badges.',
            'stock.min' => 'Le stock ne peut pas être négatif.',
            'published_at.date' => 'La date de publication est invalide.',
            'images.max' => 'Vous ne pouvez pas ajouter plus de 10 images à la fois.',
            'images.*.uploaded' => 'Cette image n\'apparaît pas correctement : elle dépasse la limite PHP (2 Mo max).',
            'images.*.max' => 'Chaque image ne doit pas dépasser 2 Mo.',
            'images.*.dimensions' => 'Les dimensions ne doivent pas dépasser 4000 × 4000 px.',
            'image.uploaded' => 'L\'image n\'a pas pu être chargée : elle dépasse probablement la limite PHP (2 Mo max).',
            'alts.*.max' => 'Le texte alternatif ne doit pas dépasser 255 caractères.',
        ];
    }
}
