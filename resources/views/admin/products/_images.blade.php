<form action="{{ route('admin.products.images.store', $product) }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="form-group">
        <label for="image-edit">Ajouter des images</label>
        <input type="file" id="image-edit" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="form-control">
        <p class="hint">JPG, PNG ou WEBP — 2 Mo max — 4000 × 4000 px max — 10 images max. La première image devient l'image principale si le produit n'en a pas.</p>
        <div id="image-preview-edit" class="image-preview" aria-live="polite"></div>
        <div style="margin-top: 0.5rem;">
            <button type="button" id="image-clear-edit" class="btn btn-outline btn-sm" hidden>Annuler la sélection</button>
            <button type="submit" class="btn btn-primary">Ajouter</button>
        </div>
    </div>
</form>

@include('admin.products._image-preview-js')
<script>
    window.ImagePreview.init('image-edit', 'image-preview-edit', 'image-clear-edit');
</script>

@if ($product->images->isNotEmpty())
    <div class="image-grid" style="margin-top: 0.75rem;">
        @foreach ($product->images as $image)
            <div class="image-card">
                <img src="{{ $image->url }}" alt="{{ $image->alt ?: $product->name }}">
                <p>
                    <span class="badge {{ $image->is_primary ? 'badge-primary-yes' : 'badge-inactive' }}">
                        {{ $image->is_primary ? 'principale' : 'secondaire' }}
                    </span>
                    <span class="hint">#{{ $image->position }}</span>
                </p>
                <form action="{{ route('admin.products.images.update', [$product, $image]) }}" method="POST" class="image-alt-form">
                    @csrf
                    <input type="text" name="alt" value="{{ $image->alt }}" maxlength="255" class="form-control" placeholder="Texte alternatif" aria-label="Texte alternatif de l'image {{ $loop->iteration }}">
                    <button type="submit" class="btn btn-outline btn-sm">Enregistrer</button>
                </form>
                <div class="image-actions-row">
                    <form action="{{ route('admin.products.images.move', [$product, $image]) }}" method="POST">
                        @csrf
                        <input type="hidden" name="direction" value="up">
                        <button type="submit" class="btn btn-outline btn-sm" @disabled($loop->first) aria-label="Monter cette image">↑</button>
                    </form>
                    <form action="{{ route('admin.products.images.move', [$product, $image]) }}" method="POST">
                        @csrf
                        <input type="hidden" name="direction" value="down">
                        <button type="submit" class="btn btn-outline btn-sm" @disabled($loop->last) aria-label="Descendre cette image">↓</button>
                    </form>
                </div>
                <div class="actions">
                    @unless ($image->is_primary)
                        <form action="{{ route('admin.products.images.primary', [$product, $image]) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline btn-sm">Définir principale</button>
                        </form>
                    @endunless
                    <form action="{{ route('admin.products.images.destroy', [$product, $image]) }}" method="POST"
                          onsubmit="return confirm('Supprimer cette image ?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@else
    <p class="hint" style="margin-top: 0.75rem;">Aucune image. La première image ajoutée devient automatiquement l'image principale.</p>
@endif
