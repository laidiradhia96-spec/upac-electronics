<div class="form-panel" style="max-width: none; margin-bottom: 1.5rem;">
    <h2 style="font-size: 1.1rem; margin-bottom: 0.75rem;">Bannière d'accueil (héros)</h2>

    @if (session('status'))
        <p class="hint" style="margin-bottom: 0.75rem;">{{ session('status') }}</p>
    @endif

    @if ($heroMedia)
        <p class="hint" style="margin-bottom: 0.75rem;">
            Média actif : {{ $heroMedia->original_name }} ({{ $heroMedia->type }}).
            @if ($previousHeroMedia)
                Média précédent conservé : {{ $previousHeroMedia->original_name }}.
            @endif
        </p>
    @else
        <p class="hint" style="margin-bottom: 0.75rem;">
            Aucun média administré actif : {{ $heroSlides->first()['src'] ?? 'fallback typographique' }}.
        </p>
    @endif

    <form action="{{ route('admin.hero-media.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="form-row">
            <div class="form-group">
                <label for="hero_media_type">Type de média *</label>
                <select id="hero_media_type" name="type" class="form-control" required>
                    <option value="image" @selected(old('type', 'image') === 'image')>Image</option>
                    <option value="video" @selected(old('type') === 'video')>Vidéo</option>
                </select>
            </div>
            <div class="form-group">
                <label for="hero_media_alt">Texte alternatif</label>
                <input type="text" id="hero_media_alt" name="alt" value="{{ old('alt') }}" maxlength="255" class="form-control">
            </div>
        </div>
        <div class="form-group">
            <label for="hero_media_file">Fichier *</label>
            <input type="file" id="hero_media_file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4" class="form-control" required>
            <p class="hint">Image JPG, PNG ou WEBP — 2 Mo max — 4000 × 4000 px max. Vidéo MP4 — 32 Mo max.</p>
        </div>
        <div id="hero-media-local-preview" class="hero-media-local-preview" aria-live="polite"></div>
        <button type="submit" class="btn btn-primary">Téléverser et prévisualiser</button>
    </form>

    @if ($heroMediaHistory->isNotEmpty())
        <div class="table-wrap" style="margin-top: 1rem;">
            <table class="data">
                <thead>
                    <tr><th>#</th><th>Type</th><th>Fichier</th><th>Taille</th><th>Statut</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @foreach ($heroMediaHistory as $item)
                        <tr>
                            <td>{{ $item->id }}</td>
                            <td>{{ $item->type }}</td>
                            <td>{{ $item->original_name }}</td>
                            <td>{{ number_format((int) $item->size_bytes / 1048576, 2, ',', ' ') }} Mo</td>
                            <td>
                                @if ($item->is_active)
                                    <span class="badge badge-draft">Actif</span>
                                @elseif ($item->is_previous)
                                    <span class="badge badge-draft">Précédent</span>
                                @else
                                    <span class="hint">—</span>
                                @endif
                            </td>
                            <td class="hero-media-admin-actions">
                                <a class="btn" href="{{ route('admin.hero-media.preview', $item) }}" target="_blank" rel="noopener">Aperçu</a>
                                @unless ($item->is_active)
                                    <form action="{{ route('admin.hero-media.activate', $item) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-primary">Activer</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($previousHeroMedia)
            <form action="{{ route('admin.hero-media.rollback') }}" method="POST" style="margin-top: 0.75rem;">
                @csrf
                <button type="submit" class="btn">Revenir au média précédent</button>
            </form>
        @endif
    @endif
</div>

<script>
(function () {
    var type = document.getElementById('hero_media_type');
    var input = document.getElementById('hero_media_file');
    var preview = document.getElementById('hero-media-local-preview');
    var currentUrl = null;

    if (!type || !input || !preview) {
        return;
    }

    function clear() {
        if (currentUrl) {
            URL.revokeObjectURL(currentUrl);
            currentUrl = null;
        }
        preview.replaceChildren();
    }

    function render() {
        clear();
        var file = input.files && input.files[0];

        if (!file) {
            return;
        }

        var isVideo = type.value === 'video' || file.type.indexOf('video/') === 0;
        currentUrl = URL.createObjectURL(file);
        var node = document.createElement(isVideo ? 'video' : 'img');
        node.className = 'hero-media-local';

        if (isVideo) {
            node.muted = true;
            node.loop = true;
            node.playsInline = true;
            node.preload = 'metadata';
        } else {
            node.alt = file.name;
        }

        node.src = currentUrl;
        preview.appendChild(node);
    }

    input.addEventListener('change', render);
    type.addEventListener('change', clear);
})();
</script>
