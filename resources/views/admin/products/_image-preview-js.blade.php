<script>
    window.ImagePreview = {
        init: function (inputId, previewId, clearId) {
            var input = document.getElementById(inputId);
            var preview = document.getElementById(previewId);
            var clear = clearId ? document.getElementById(clearId) : null;
            if (!input || !preview) { return; }

            var files = [];

            input.addEventListener('change', function () {
                files = Array.prototype.slice.call(input.files || []);
                render();
            });

            if (clear) {
                clear.addEventListener('click', function () {
                    input.value = '';
                    files = [];
                    render();
                });
            }

            function render() {
                preview.innerHTML = '';
                if (clear) { clear.hidden = files.length === 0; }

                files.forEach(function (file) {
                    var figure = document.createElement('figure');
                    var img = document.createElement('img');
                    img.alt = file.name;
                    img.src = URL.createObjectURL(file);
                    img.onload = function () { URL.revokeObjectURL(img.src); };
                    var caption = document.createElement('figcaption');
                    caption.textContent = file.name;
                    caption.title = file.name;
                    var alt = document.createElement('input');
                    alt.type = 'text';
                    alt.name = 'alts[]';
                    alt.maxLength = 255;
                    alt.className = 'form-control';
                    alt.placeholder = 'Texte alternatif';
                    alt.setAttribute('aria-label', 'Texte alternatif pour ' + file.name);
                    figure.appendChild(img);
                    figure.appendChild(caption);
                    figure.appendChild(alt);
                    preview.appendChild(figure);
                });
            }
        }
    };
</script>
