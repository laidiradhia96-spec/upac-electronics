(function () {
    'use strict';

    if (window.__UPAC_COMPARE__) { return; }
    window.__UPAC_COMPARE__ = true;

    var root = document.getElementById('compare-root');
    var bar = document.getElementById('compare-bar');
    var status = document.getElementById('compare-status');
    var chips = document.getElementById('compare-chips');
    var count = document.getElementById('compare-count');
    var open = document.getElementById('compare-open');
    var clear = document.getElementById('compare-clear');
    var message = document.getElementById('compare-message');
    var modal = document.getElementById('compare-modal');
    var modalBody = document.getElementById('compare-modal-body');
    var modalClose = modal ? modal.querySelector('.compare-modal__close') : null;
    var max = parseInt(root ? root.getAttribute('data-compare-max') : '4', 10) || 4;
    var baseUrl = root ? root.getAttribute('data-compare-url') : '/comparateur';
    var storageKey = 'upac_compare_selection_v1';
    var lastFocused = null;
    var previousOverflow = '';
    var previousScrollY = 0;
    var modalToken = 0;

    function normalize(values) {
        var result = [];
        var list = Array.isArray(values) ? values : [];

        list.forEach(function (value) {
            var slug = typeof value === 'string' ? value.trim() : '';
            if (slug === '' || result.indexOf(slug) !== -1) { return; }
            result.push(slug);
        });

        return result.slice(0, max);
    }

    function read() {
        try {
            var stored = JSON.parse(window.localStorage.getItem(storageKey) || '[]');
            return normalize(stored);
        } catch (error) {
            return [];
        }
    }

    function write(values) {
        try {
            window.localStorage.setItem(storageKey, JSON.stringify(normalize(values)));
        } catch (error) {
            announce('La sélection ne peut pas être conservée par ce navigateur.');
        }
    }

    function announce(text) {
        if (!message) { return; }
        message.textContent = '';
        window.setTimeout(function () { message.textContent = text; }, 0);
    }

    function nameFor(slug) {
        var button = document.querySelector('[data-compare-slug="' + slug + '"]');
        return button ? (button.getAttribute('data-compare-name') || slug) : slug;
    }

    function buildUrl(values) {
        var url = new URL(baseUrl, window.location.origin);
        values.forEach(function (slug) { url.searchParams.append('produits[]', slug); });
        return url.pathname + url.search;
    }

    function syncButtons(values) {
        document.querySelectorAll('[data-compare-slug]').forEach(function (button) {
            var slug = button.getAttribute('data-compare-slug');
            var name = button.getAttribute('data-compare-name') || slug;
            var selected = values.indexOf(slug) !== -1;

            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
            button.setAttribute('aria-label', (selected ? 'Retirer ' : 'Ajouter ') + name + (selected ? ' de la comparaison' : ' à la comparaison'));
            button.classList.toggle('is-selected', selected);
            button.textContent = selected ? 'Retirer' : 'Comparer';
        });
    }

    function sync() {
        var values = read();

        syncButtons(values);

        if (bar) { bar.hidden = values.length === 0; }
        if (count) { count.textContent = String(values.length); }
        if (status) { status.textContent = values.length + ' produit(s) sélectionné(s)'; }
        if (open) {
            open.href = buildUrl(values);
            if (values.length < 2) {
                open.setAttribute('aria-disabled', 'true');
            } else {
                open.removeAttribute('aria-disabled');
            }
        }

        if (chips) {
            chips.textContent = '';
            values.forEach(function (slug) {
                var chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'compare-chip';
                chip.setAttribute('data-compare-remove', slug);
                chip.setAttribute('aria-label', 'Retirer ' + nameFor(slug) + ' de la comparaison');
                chip.textContent = nameFor(slug);
                chips.appendChild(chip);
            });
        }
    }

    function toggleSlug(slug) {
        var values = read();
        var index = values.indexOf(slug);

        if (index !== -1) {
            values.splice(index, 1);
            write(values);
            announce(nameFor(slug) + ' retiré de la comparaison.');
        } else if (values.length >= max) {
            announce('Limite de ' + max + ' produits atteinte. Retirez un produit avant d’en ajouter un autre.');
            return;
        } else {
            values.push(slug);
            write(values);
            announce(nameFor(slug) + ' ajouté à la comparaison.');
        }

        sync();
    }

    function removeSlug(slug) {
        var values = read();
        var index = values.indexOf(slug);

        if (index !== -1) {
            values.splice(index, 1);
            write(values);
        }

        sync();
    }

    function addPriceRow() {
        if (!modalBody) { return; }

        var table = modalBody.querySelector('.compare-table');
        var tbody = table ? table.querySelector('tbody') : null;
        if (!tbody || tbody.querySelector('[data-compare-price-row]')) { return; }

        var names = Array.prototype.map.call(table.querySelectorAll('thead .compare-product h2'), function (heading) {
            return heading.textContent.trim();
        });

        var row = document.createElement('tr');
        row.setAttribute('data-compare-price-row', '1');
        row.setAttribute('data-differs', '0');

        var label = document.createElement('th');
        label.setAttribute('scope', 'row');
        label.textContent = 'Prix';
        row.appendChild(label);

        names.forEach(function (name) {
            var cell = document.createElement('td');
            cell.setAttribute('data-product', name);
            cell.textContent = 'Non renseigné';
            row.appendChild(cell);
        });

        tbody.insertBefore(row, tbody.firstChild);
    }

    function prepareModalContent() {
        if (!modalBody) { return; }

        modalBody.querySelectorAll('[data-site-reveal]').forEach(function (element) {
            element.removeAttribute('data-site-reveal');
            element.classList.add('is-site-revealed');
        });

        modalBody.querySelectorAll('[data-site-stagger]').forEach(function (element) {
            element.removeAttribute('data-site-stagger');
        });

        var ids = {};
        modalBody.querySelectorAll('[id]').forEach(function (element) {
            var oldId = element.id;
            var newId = 'compare-modal-' + oldId;
            ids[oldId] = newId;
            element.id = newId;
        });

        Object.keys(ids).forEach(function (oldId) {
            modalBody.querySelectorAll('[for="' + oldId + '"]').forEach(function (label) {
                label.setAttribute('for', ids[oldId]);
            });
        });

        addPriceRow();
    }

    function renderModal() {
        if (!modalBody) { return; }

        var token = ++modalToken;
        modalBody.setAttribute('aria-busy', 'true');

        fetch(buildUrl(read()), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.text();
            })
            .then(function (html) {
                if (token !== modalToken || modal.hidden) { return; }

                var documentFromHtml = new DOMParser().parseFromString(html, 'text/html');
                var section = documentFromHtml.querySelector('.compare-page');

                modalBody.textContent = '';
                if (section) {
                    Array.prototype.forEach.call(section.childNodes, function (node) {
                        modalBody.appendChild(document.importNode(node, true));
                    });
                    prepareModalContent();
                } else {
                    var error = document.createElement('p');
                    error.className = 'compare-modal-error';
                    error.textContent = 'La comparaison ne peut pas être affichée.';
                    modalBody.appendChild(error);
                }

                modalBody.setAttribute('aria-busy', 'false');
            })
            .catch(function () {
                if (token !== modalToken || modal.hidden) { return; }

                modalBody.textContent = '';
                var error = document.createElement('p');
                error.className = 'compare-modal-error';
                error.textContent = 'La comparaison ne peut pas être chargée. Réessayez.';
                modalBody.appendChild(error);
                modalBody.setAttribute('aria-busy', 'false');
            });
    }

    function openModal() {
        if (!modal) { return; }
        if (read().length < 2) {
            announce('Sélectionnez au moins 2 produits pour comparer.');
            return;
        }

        lastFocused = document.activeElement && document.activeElement !== document.body ? document.activeElement : open;
        previousOverflow = document.body.style.overflow;
        previousScrollY = window.scrollY || document.documentElement.scrollTop || 0;
        document.body.style.overflow = 'hidden';
        modal.hidden = false;
        renderModal();
        if (modalClose) { modalClose.focus(); }
    }

    function closeModal() {
        if (!modal || modal.hidden) { return; }

        modal.hidden = true;
        modalToken++;
        if (modalBody) {
            modalBody.textContent = '';
            modalBody.setAttribute('aria-busy', 'false');
        }
        document.body.style.overflow = previousOverflow;
        window.scrollTo(0, previousScrollY);
        if (lastFocused && document.contains(lastFocused)) { lastFocused.focus(); }
    }

    function refreshModalIfOpen() {
        if (modal && !modal.hidden) { renderModal(); }
    }

    function syncFromComparePage() {
        if (!root || root.getAttribute('data-compare-page') !== '1') { return; }

        var params = new URLSearchParams(window.location.search);
        if (params.get('vider') === '1') {
            write([]);
            announce('Sélection vidée.');
            sync();
            return;
        }

        if (params.has('produits[]') || params.has('produits')) {
            var values = params.getAll('produits[]').concat(params.getAll('produits'));
            write(values);
            sync();
        }
    }

    document.addEventListener('click', function (event) {
        var closeControl = event.target.closest('[data-compare-close]');
        if (closeControl) {
            closeModal();
            return;
        }

        var toggle = event.target.closest('[data-compare-slug]');
        if (toggle) {
            event.preventDefault();
            toggleSlug(toggle.getAttribute('data-compare-slug'));
            return;
        }

        var remove = event.target.closest('[data-compare-remove]');
        if (remove) {
            if (modal && modal.contains(remove)) { event.preventDefault(); }
            removeSlug(remove.getAttribute('data-compare-remove'));
            refreshModalIfOpen();
            return;
        }

        var clearControl = event.target.closest('#compare-clear, [id$="compare-clear-page"]');
        if (clearControl) {
            if (modal && modal.contains(clearControl)) { event.preventDefault(); }
            write([]);
            announce('Sélection vidée.');
            sync();
            refreshModalIfOpen();
        }
    });

    if (open) {
        open.addEventListener('click', function (event) {
            if (!modal) { return; }
            event.preventDefault();
            openModal();
        });
    }

    document.addEventListener('change', function (event) {
        var target = event.target;
        if (!target || (target.id !== 'compare-diff-only' && target.id !== 'compare-modal-compare-diff-only')) { return; }

        var scope = target.closest('.compare-page') || document;
        scope.querySelectorAll('.compare-table tbody tr[data-differs]').forEach(function (row) {
            row.hidden = target.checked && row.getAttribute('data-differs') !== '1';
        });
    });

    document.addEventListener('keydown', function (event) {
        if (!modal || modal.hidden) { return; }

        if (event.key === 'Escape') {
            closeModal();
            return;
        }

        if (event.key !== 'Tab') { return; }

        var focusables = Array.prototype.filter.call(
            modal.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])'),
            function (element) { return element.offsetParent !== null; }
        );
        if (!focusables.length) { return; }

        var first = focusables[0];
        var last = focusables[focusables.length - 1];

        if (!modal.contains(document.activeElement)) {
            event.preventDefault();
            first.focus();
        } else if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    window.addEventListener('storage', function (event) {
        if (event.key === storageKey) {
            sync();
            refreshModalIfOpen();
        }
    });

    syncFromComparePage();
    sync();
})();
