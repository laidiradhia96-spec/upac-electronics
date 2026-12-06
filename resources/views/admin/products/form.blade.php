@extends('layouts.admin')

@section('title', $product->exists ? 'Modifier le produit' : 'Nouveau produit')

@section('content')
    <h1 class="page-title">{{ $product->exists ? "Modifier : {$product->name}" : 'Nouveau produit' }}</h1>

    <div class="form-panel" style="max-width: none;">
        <form action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if ($product->exists)
                @method('PUT')
            @endif

            <fieldset class="form-section">
                <legend>Informations générales</legend>

                <div class="form-group">
                    <label for="name">Nom *</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $product->name) }}" required maxlength="255" class="form-control">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="category_id">Catégorie *</label>
                        <select id="category_id" name="category_id" required class="form-control">
                            <option value="">— Choisir —</option>
                            @foreach ($categories as $root)
                                @if ($root->children->isNotEmpty())
                                    <optgroup label="{{ $root->name }}">
                                        <option value="{{ $root->id }}" @selected(old('category_id', $product->category_id) == $root->id)>{{ $root->name }}</option>
                                        @foreach ($root->children as $child)
                                            <option value="{{ $child->id }}" @selected(old('category_id', $product->category_id) == $child->id)>&nbsp;&nbsp;↳ {{ $child->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @else
                                    <option value="{{ $root->id }}" @selected(old('category_id', $product->category_id) == $root->id)>{{ $root->name }}</option>
                                @endif
                            @endforeach
                        </select>
                        <p class="hint">Choisissez une catégorie principale ou une sous-catégorie.</p>
                    </div>
                    <div class="form-group">
                        <label for="brand_id">Marque</label>
                        <select id="brand_id" name="brand_id" class="form-control" {{ $brandsEnabled ? '' : 'disabled' }}>
                            <option value="">— Aucune —</option>
                            @foreach ($brands as $b)
                                <option value="{{ $b->id }}" @selected(old('brand_id', $product->brand_id ?? null) == $b->id)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                        @unless ($brandsEnabled)
                            <p class="hint">Module Marques non disponible sur cette base.</p>
                        @endunless
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="slug">Slug</label>
                        <input type="text" id="slug" name="slug" value="{{ old('slug', $product->slug) }}" maxlength="255" class="form-control">
                        <p class="hint">Laisser vide pour générer depuis le nom.</p>
                    </div>
                    <div class="form-group">
                        <label for="sku">Référence (SKU) *</label>
                        <input type="text" id="sku" name="sku" value="{{ old('sku', $product->sku) }}" required maxlength="64" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label for="status">Statut *</label>
                    <select id="status" name="status" class="form-control">
                        <option value="draft" @selected(old('status', $product->status ?? 'draft') === 'draft')>draft</option>
                        <option value="active" @selected(old('status', $product->status) === 'active')>active</option>
                        <option value="archived" @selected(old('status', $product->status) === 'archived')>archived</option>
                    </select>
                </div>
            </fieldset>

            <fieldset class="form-section">
                <legend>Stock et publication</legend>

                <div class="form-row">
                    <div class="form-group">
                        <label for="stock">Stock *</label>
                        <input type="number" id="stock" name="stock" value="{{ old('stock', $product->stock ?? 0) }}" required min="0" step="1" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="published_at">Date de publication</label>
                        <input type="datetime-local" id="published_at" name="published_at" value="{{ old('published_at', $product->published_at ? $product->published_at->format('Y-m-d\TH:i') : null) }}" class="form-control">
                    </div>
                </div>
                <input type="hidden" name="is_visible" value="0">
                <label class="checkbox"><input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $product->exists ? $product->is_visible : true))> Visible dans le catalogue</label>
            </fieldset>

            <fieldset class="form-section">
                <legend>Description</legend>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="5" maxlength="20000" class="form-control">{{ old('description', $product->description) }}</textarea>
                </div>
            </fieldset>

            @if ($specsEnabled)
            <fieldset class="form-section">
                <legend>Caractéristiques techniques</legend>
                @php
                    $specRows = $product->exists
                        ? $product->specs->map(fn ($s) => ['label' => $s->label, 'value' => $s->value])->all()
                        : [];
                    $specRows = old('specs', $specRows);
                @endphp
                <div id="spec-rows" class="spec-rows">
                    @forelse ($specRows as $index => $row)
                        <div class="spec-row">
                            <input type="text" name="specs[{{ $index }}][label]" value="{{ $row['label'] ?? '' }}" maxlength="255" class="form-control spec-label" placeholder="Nom (ex: Capacité)" aria-label="Nom de la caractéristique">
                            <input type="text" name="specs[{{ $index }}][value]" value="{{ $row['value'] ?? '' }}" maxlength="5000" class="form-control spec-value" placeholder="Valeur (ex: 32 L)" aria-label="Valeur de la caractéristique">
                            <div class="spec-actions">
                                <button type="button" class="btn btn-outline btn-sm spec-move-up" aria-label="Monter cette caractéristique">↑</button>
                                <button type="button" class="btn btn-outline btn-sm spec-move-down" aria-label="Descendre cette caractéristique">↓</button>
                                <button type="button" class="btn btn-danger btn-sm spec-remove" aria-label="Supprimer cette caractéristique">×</button>
                            </div>
                        </div>
                    @empty
                    @endforelse
                </div>
                <button type="button" id="spec-add" class="btn btn-outline btn-sm" style="margin-top: 0.5rem;">Ajouter une caractéristique</button>
                <p class="hint">Ajoutez autant de caractéristiques que nécessaire (capacité, puissance, couleur…). L'ordre est l'ordre d'affichage sur la fiche publique.</p>
            </fieldset>
            @else
            <fieldset class="form-section">
                <legend>Caractéristiques techniques</legend>
                <p class="hint">Module Caractéristiques non disponible sur cette base de données : les migrations correspondantes n'y sont pas appliquées.</p>
            </fieldset>
            @endif

            @if ($specsEnabled)
            <fieldset class="form-section">
                <legend>Documentation</legend>
                <div class="form-group">
                    <label for="datasheet">Fiche technique (PDF)</label>
                    <input type="file" id="datasheet" name="datasheet" accept="application/pdf,.pdf" class="form-control">
                    <p class="hint">PDF uniquement — 10 Mo max. La fiche remplace l'éventuel PDF précédent après enregistrement.</p>
                    @if ($product->datasheet_path)
                        <p class="hint" style="margin-top: 0.4rem;">
                            Fichier actuel : <a href="{{ route('media.datasheets.show', $product) }}" target="_blank" rel="noopener">Télécharger le PDF</a>
                        </p>
                        <label class="checkbox" style="display: inline-flex; gap: 0.4rem; align-items: center; margin-top: 0.4rem;">
                            <input type="checkbox" name="remove_datasheet" value="1" @checked(old('remove_datasheet'))> Retirer la fiche PDF actuelle
                        </label>
                    @endif
                </div>
            </fieldset>
            @endif

            <fieldset class="form-section">
                <legend>Badges</legend>
                @php
                    $manualBadges = (array) old('manual_badges', $product->manual_badges ?? []);
                @endphp
                <div class="checkbox-row">
                    <label class="checkbox"><input type="checkbox" name="manual_badges[]" value="rupture" @checked(in_array('rupture', $manualBadges, true))> Rupture de stock</label>
                    <label class="checkbox"><input type="checkbox" name="manual_badges[]" value="stock_limited" @checked(in_array('stock_limited', $manualBadges, true))> Stock limité</label>
                    <label class="checkbox"><input type="checkbox" name="manual_badges[]" value="best_seller" @checked(in_array('best_seller', $manualBadges, true))> Meilleure vente</label>
                </div>
                <p class="hint">Plusieurs badges peuvent être sélectionnés. « Nouveau » s'ajoute automatiquement pendant 30 jours puis disparaît sans désactiver les autres. « Rupture de stock » s'affiche seul pendant 15 jours, puis masque le produit.</p>
            </fieldset>

            @unless ($product->exists)
                <fieldset class="form-section">
                    <legend>Médias</legend>

                    <div class="form-group">
                        <label for="images">Images du produit</label>
                        <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="form-control">
                        <p class="hint">JPG, PNG ou WEBP — 2 Mo max — 4000 × 4000 px max — 10 images max. La première image devient l'image principale.</p>
                        <div id="image-preview" class="image-preview" aria-live="polite"></div>
                        <div style="margin-top: 0.5rem;">
                            <button type="button" id="image-clear" class="btn btn-outline btn-sm" hidden>Annuler la sélection</button>
                        </div>
                    </div>
                </fieldset>
            @endunless

            <fieldset class="form-section">
                <legend>SEO</legend>

                <div class="form-row">
                    <div class="form-group">
                        <label for="meta_title">Meta titre</label>
                        <input type="text" id="meta_title" name="meta_title" value="{{ old('meta_title', $product->meta_title) }}" maxlength="255" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="meta_description">Meta description</label>
                        <input type="text" id="meta_description" name="meta_description" value="{{ old('meta_description', $product->meta_description) }}" maxlength="500" class="form-control">
                    </div>
                </div>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ $product->exists ? 'Enregistrer' : 'Créer' }}</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Annuler</a>
            </div>
        </form>

        @if ($product->exists)
            <fieldset class="form-section">
                <legend>Médias</legend>

                @include('admin.products._images', ['product' => $product])
            </fieldset>
        @endif
    </div>

    @include('admin.products._image-preview-js')
    <script>
        (function () {
            var container = document.getElementById('spec-rows');
            var add = document.getElementById('spec-add');
            if (!container || !add) { return; }

            function reindex() {
                Array.prototype.forEach.call(container.children, function (row, index) {
                    var label = row.querySelector('.spec-label');
                    var value = row.querySelector('.spec-value');
                    if (label) { label.name = 'specs[' + index + '][label]'; }
                    if (value) { value.name = 'specs[' + index + '][value]'; }
                });
            }

            function buildRow(labelValue, valueValue) {
                var row = document.createElement('div');
                row.className = 'spec-row';
                row.innerHTML =
                    '<input type="text" class="form-control spec-label" placeholder="Nom (ex: Capacité)" maxlength="255" aria-label="Nom de la caractéristique">' +
                    '<input type="text" class="form-control spec-value" placeholder="Valeur (ex: 32 L)" maxlength="5000" aria-label="Valeur de la caractéristique">' +
                    '<div class="spec-actions">' +
                    '<button type="button" class="btn btn-outline btn-sm spec-move-up" aria-label="Monter cette caractéristique">↑</button>' +
                    '<button type="button" class="btn btn-outline btn-sm spec-move-down" aria-label="Descendre cette caractéristique">↓</button>' +
                    '<button type="button" class="btn btn-danger btn-sm spec-remove" aria-label="Supprimer cette caractéristique">×</button>' +
                    '</div>';
                row.querySelector('.spec-label').value = labelValue || '';
                row.querySelector('.spec-value').value = valueValue || '';
                return row;
            }

            add.addEventListener('click', function () {
                container.appendChild(buildRow());
                reindex();
            });

            container.addEventListener('click', function (event) {
                var row = event.target.closest('.spec-row');
                if (!row) { return; }

                if (event.target.closest('.spec-remove')) {
                    row.remove();
                    reindex();
                    return;
                }

                if (event.target.closest('.spec-move-up') && row.previousElementSibling) {
                    container.insertBefore(row, row.previousElementSibling);
                    reindex();
                    return;
                }

                if (event.target.closest('.spec-move-down') && row.nextElementSibling) {
                    container.insertBefore(row.nextElementSibling, row);
                    reindex();
                }
            });
        })();

        window.ImagePreview.init('images', 'image-preview', 'image-clear');
    </script>
@endsection
