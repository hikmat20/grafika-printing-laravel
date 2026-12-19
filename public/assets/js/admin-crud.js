/* ==========================================================================
   admin-crud.js — interaksi daftar & formulir CRUD admin
   - Pencarian otomatis ala datatable + filter langsung
   - Modal pratinjau gambar dari tabel
   - Counter karakter, status "belum disimpan", kelengkapan isian
   - Unggah gambar: drag & drop, tempel (Ctrl+V), pilih file
   - Pratinjau formulir di desktop, tablet, dan mobile
   ========================================================================== */
(function () {
    'use strict';

    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function rupiah(value) {
        var n = parseInt(value || 0, 10);
        if (isNaN(n)) { n = 0; }
        return 'Rp ' + n.toLocaleString('id-ID');
    }

    function formatSize(bytes) {
        if (bytes < 1024) { return bytes + ' B'; }
        if (bytes < 1024 * 1024) { return Math.round(bytes / 1024) + ' KB'; }
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    /* ======================================================================
       1. Halaman daftar: pencarian/filter otomatis
       ====================================================================== */
    var filterForm = $('[data-crud-filter]');
    if (filterForm) {
        var search = $('[data-crud-search]', filterForm);
        var timer = null;

        if (search) {
            search.addEventListener('input', function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(function () {
                    submitFilter();
                }, 420);
            });
        }

        $$('[data-auto-submit]', filterForm).forEach(function (select) {
            select.addEventListener('change', submitFilter);
        });

        function submitFilter() {
            if (filterForm.requestSubmit) {
                filterForm.requestSubmit();
            } else {
                filterForm.submit();
            }
        }
    }

    /* ======================================================================
       2. Halaman daftar: modal pratinjau gambar
       ====================================================================== */
    var imageModal = document.getElementById('crud-image-modal');
    if (imageModal) {
        var imageTarget = $('[data-image-modal-img]', imageModal);
        var imageTitle = $('[data-image-title]', imageModal);
        var imageTrigger = null;

        function openImage(button) {
            imageTrigger = button;
            if (imageTarget) {
                imageTarget.src = button.getAttribute('data-src') || '';
                imageTarget.alt = button.getAttribute('data-title') || 'Pratinjau gambar';
            }
            if (imageTitle) {
                imageTitle.textContent = button.getAttribute('data-title') || 'Gambar';
            }
            imageModal.hidden = false;
            document.body.style.overflow = 'hidden';
            var close = $('.crud-modal-close', imageModal);
            if (close) { close.focus(); }
        }

        function closeImage() {
            imageModal.hidden = true;
            document.body.style.overflow = '';
            if (imageTarget) { imageTarget.src = ''; }
            if (imageTrigger && imageTrigger.focus) { imageTrigger.focus(); }
        }

        $$('.js-image-preview').forEach(function (button) {
            button.addEventListener('click', function () { openImage(button); });
        });

        $$('[data-close-image]', imageModal).forEach(function (el) {
            el.addEventListener('click', closeImage);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !imageModal.hidden) { closeImage(); }
        });
    }

    /* ======================================================================
       2b. Halaman daftar: modal detail dari nama baris
       ====================================================================== */
    var detailModal = document.getElementById('crud-detail-modal');
    if (detailModal) {
        var detailData = {};
        var detailScript = document.getElementById('crud-detail-data');
        try { detailData = detailScript ? JSON.parse(detailScript.textContent || '{}') : {}; } catch (e) { detailData = {}; }
        var detailTrigger = null;

        function detailEl(tag, className, text) {
            var node = document.createElement(tag);
            if (className) { node.className = className; }
            if (text != null) { node.textContent = text; }
            return node;
        }
        function detailField(name, value) {
            var node = $('[data-detail-field="' + name + '"]', detailModal);
            if (node) { node.textContent = value === '' || value == null ? '—' : String(value); }
        }
        function detailSection(name, show) {
            var node = $('[data-detail-section="' + name + '"]', detailModal);
            if (node) { node.hidden = !show; }
        }
        function fillRows(tbody, rows) {
            tbody.innerHTML = '';
            rows.forEach(function (row) {
                var tr = detailEl('tr');
                row.forEach(function (cell) { tr.appendChild(detailEl('td', null, cell == null || cell === '' ? '—' : cell)); });
                tbody.appendChild(tr);
            });
        }

        function openDetailData(data, trigger) {
            if (!data) { return; }
            detailTrigger = trigger || null;

            $('[data-detail-title]', detailModal).textContent = data.name || 'Detail';
            $('[data-detail-slug]', detailModal).textContent = data.slug ? '/' + data.slug : '';

            var status = $('[data-detail-status]', detailModal);
            status.textContent = data.is_active ? 'Aktif' : 'Nonaktif';
            status.className = 'badge-s ' + (data.is_active ? 'ok' : 'no');

            var categoryBadge = $('[data-detail-category]', detailModal);
            categoryBadge.hidden = !data.category;
            $('[data-detail-category-text]', detailModal).textContent = data.category || '';
            $('[data-detail-featured]', detailModal).hidden = !data.featured;

            var img = $('[data-detail-img]', detailModal);
            var imgEmpty = $('[data-detail-img-empty]', detailModal);
            if (data.image) {
                img.src = data.image;
                img.alt = data.image_alt || data.name || '';
                img.hidden = false;
                imgEmpty.hidden = true;
            } else {
                img.removeAttribute('src');
                img.hidden = true;
                imgEmpty.hidden = false;
            }

            var short = $('[data-detail-short]', detailModal);
            short.textContent = data.short || '';
            short.hidden = !data.short;
            var description = $('[data-detail-description]', detailModal);
            description.textContent = data.description || '';
            description.hidden = !data.description;
            detailSection('ringkasan', !!(data.short || data.description));

            detailField('category', data.category);
            detailField('slug', data.slug ? '/' + data.slug : '');
            detailField('price', rupiah(data.price_from) + (data.unit ? ' / ' + data.unit : ''));
            detailField('eta', data.eta);
            detailField('weight', data.weight_gram ? Number(data.weight_gram).toLocaleString('id-ID') + ' gram' : '');
            detailField('sort', data.sort);
            detailField('link', data.link);
            detailField('created_at', data.created_at);
            detailField('updated_at', data.updated_at);

            var specRows = [];
            if (Array.isArray(data.specs)) {
                data.specs.forEach(function (item) {
                    if (item && typeof item === 'object' && !Array.isArray(item)) {
                        specRows.push([item.label || item.key || item.name || '—', item.value != null ? item.value : item.text || '—']);
                    } else if (Array.isArray(item)) {
                        specRows.push([item[0], item[1]]);
                    }
                });
            } else if (data.specs && typeof data.specs === 'object') {
                Object.keys(data.specs).forEach(function (key) { specRows.push([key, data.specs[key]]); });
            }
            detailSection('specs', specRows.length > 0);
            if (specRows.length) { fillRows($('[data-detail-specs]', detailModal), specRows); }

            var groups = $('[data-detail-options]', detailModal);
            groups.innerHTML = '';
            var optionGroups = Array.isArray(data.option_groups) ? data.option_groups : [];
            optionGroups.forEach(function (group) {
                var wrap = detailEl('div', 'crud-detail-group');
                wrap.appendChild(detailEl('strong', null, group.label || 'Pilihan'));
                wrap.appendChild(detailEl('span', null, (group.choices || []).join(', ')));
                groups.appendChild(wrap);
            });
            detailSection('options', optionGroups.length > 0);

            var pricing = Array.isArray(data.pricing) ? data.pricing : [];
            detailSection('pricing', pricing.length > 0);
            if (pricing.length) {
                fillRows($('[data-detail-pricing]', detailModal), pricing.map(function (row) {
                    return [row.spec || '', row.unit || data.unit || '', rupiah(row.price), row.note || ''];
                }));
            }

            var faqs = $('[data-detail-faqs]', detailModal);
            faqs.innerHTML = '';
            var faqRows = Array.isArray(data.faqs) ? data.faqs : [];
            faqRows.forEach(function (faq) {
                var item = detailEl('div', 'crud-detail-faq');
                item.appendChild(detailEl('strong', null, faq.q || ''));
                item.appendChild(detailEl('p', null, faq.a || ''));
                faqs.appendChild(item);
            });
            detailSection('faqs', faqRows.length > 0);

            var related = $('[data-detail-related]', detailModal);
            related.innerHTML = '';
            var relatedRows = Array.isArray(data.related) ? data.related : [];
            relatedRows.forEach(function (item) {
                related.appendChild(detailEl('span', 'crud-inline', item.name || item.slug || item));
            });
            detailSection('related', relatedRows.length > 0);

            var edit = $('[data-detail-edit]', detailModal);
            if (edit) {
                edit.hidden = !data.edit_url;
                if (data.edit_url) { edit.href = data.edit_url; }
            }
            var pub = $('[data-detail-public]', detailModal);
            var pubNote = $('[data-detail-public-note]', detailModal);
            var pubLabel = $('[data-detail-public-label]', detailModal);
            if (pub) {
                if (data.is_active && data.public_url) {
                    pub.href = data.public_url;
                    pub.hidden = false;
                    pubNote.hidden = true;
                    if (pubLabel) { pubLabel.textContent = 'Lihat halaman publik'; }
                } else if (data.preview_url) {
                    pub.href = data.preview_url;
                    pub.hidden = false;
                    pubNote.hidden = false;
                    if (pubLabel) { pubLabel.textContent = 'Lihat pratinjau admin'; }
                } else {
                    pub.removeAttribute('href');
                    pub.hidden = true;
                    pubNote.hidden = false;
                }
            }

            detailModal.hidden = false;
            document.body.style.overflow = 'hidden';
            var close = $('.crud-modal-close', detailModal);
            if (close) { close.focus(); }
            if (window.lucide) { window.lucide.createIcons(); }
        }

        function closeDetail() {
            detailModal.hidden = true;
            document.body.style.overflow = '';
            var img = $('[data-detail-img]', detailModal);
            if (img) { img.removeAttribute('src'); }
            if (detailTrigger && detailTrigger.focus) { detailTrigger.focus(); }
        }

        window.__crudOpenDetailData = openDetailData;

        $$('.js-row-detail').forEach(function (button) {
            button.addEventListener('click', function () {
                openDetailData(detailData[button.getAttribute('data-detail-id')], button);
            });
        });
        $$('[data-close-detail]', detailModal).forEach(function (el) {
            el.addEventListener('click', closeDetail);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !detailModal.hidden) { closeDetail(); }
        });
    }

    /* ======================================================================
       2. Halaman daftar: drag-and-drop untuk mengatur urutan tampil
       ====================================================================== */
    $$('[data-crud-reorder]').forEach(function (body) {
        var dragged = null;
        var rows = function () { return $$('[data-reorder-row]', body); };

        function updateNumbers() {
            rows().forEach(function (row, index) {
                var number = $('[data-row-number]', row);
                if (number) { number.textContent = String(index + 1); }
            });
        }

        rows().forEach(function (row) {
            row.addEventListener('dragstart', function (event) {
                if (!event.target.closest('.crud-drag-handle')) {
                    event.preventDefault();
                    return;
                }
                dragged = row;
                row.classList.add('is-dragging');
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', row.getAttribute('data-reorder-id'));
            });
            row.addEventListener('dragend', function () {
                row.classList.remove('is-dragging');
                rows().forEach(function (item) { item.classList.remove('is-drop-target'); });
                dragged = null;
            });
            row.addEventListener('dragover', function (event) {
                if (!dragged || dragged === row) { return; }
                event.preventDefault();
                event.dataTransfer.dropEffect = 'move';
                row.classList.add('is-drop-target');
            });
            row.addEventListener('dragleave', function (event) {
                if (!row.contains(event.relatedTarget)) { row.classList.remove('is-drop-target'); }
            });
            row.addEventListener('drop', function (event) {
                event.preventDefault();
                row.classList.remove('is-drop-target');
                if (!dragged || dragged === row) { return; }
                var bounds = row.getBoundingClientRect();
                body.insertBefore(dragged, event.clientY < bounds.top + bounds.height / 2 ? row : row.nextElementSibling);
                updateNumbers();
            });
        });

        body.addEventListener('dragend', function (event) {
            if (!event.target.closest('[data-reorder-row]')) { return; }
            var ids = rows().map(function (row) { return row.getAttribute('data-reorder-id'); });
            fetch(body.getAttribute('data-reorder-url'), {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': body.getAttribute('data-reorder-token'),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ ids: ids })
            }).then(function (response) {
                if (!response.ok) { throw new Error('Gagal menyimpan urutan. Muat ulang halaman lalu coba lagi.'); }
                return response.json();
            }).then(function (result) {
                var status = document.createElement('div');
                status.className = 'crud-reorder-saved';
                status.setAttribute('role', 'status');
                status.textContent = result.message || 'Urutan berhasil disimpan.';
                body.closest('.crud-card').prepend(status);
                window.setTimeout(function () { status.classList.add('is-hidden'); }, 2200);
                window.setTimeout(function () { status.remove(); }, 2600);
            }).catch(function (error) {
                window.alert(error.message);
                window.location.reload();
            });
        });
    });

    /* ======================================================================
       3. Halaman formulir
       ====================================================================== */
    var page = $('.crud-form-page');
    if (!page) { return; }

    var form = document.getElementById('crud-form');
    var hint = $('[data-save-hint]');
    var dirty = false;

    /* ---------- Editor tabel untuk field yang disimpan sebagai JSON ---------- */
    function initJsonTable(wrapper) {
        var source = $('[data-json-source]', wrapper);
        var ui = $('[data-json-editor-ui]', wrapper);
        var kind = wrapper.getAttribute('data-json-editor');
        if (!source || !ui) { return; }

        var options = {};
        var rows = [];
        try { options = JSON.parse(wrapper.getAttribute('data-json-options') || '{}'); } catch (e) { options = {}; }
        try { rows = JSON.parse(source.value || '[]'); } catch (e) { rows = []; }
        if (kind === 'variants') {
            initVariantBuilder();
            return;
        }
        if (!Array.isArray(rows)) { rows = []; }

        function initVariantBuilder() {
            var defaultPrice = parseInt(wrapper.getAttribute('data-json-default-price') || '0', 10) || 0;
            var legacyOptions = [];
            var config = {};
            try { legacyOptions = JSON.parse(wrapper.getAttribute('data-json-legacy-options') || '[]'); } catch (e) { legacyOptions = []; }
            try { config = JSON.parse(source.value || '{}'); } catch (e) { config = {}; }
            var hasGeneratedVariants = !!(config && Array.isArray(config.combinations) && config.combinations.length);
            var dimensions = hasGeneratedVariants && Array.isArray(config.dimensions)
                ? config.dimensions
                : (legacyOptions.length
                    ? legacyOptions.map(function (option) { return { label: option.label || '', choices: option.choices || [] }; })
                    : [{ label: 'Jenis bahan', choices: [] }, { label: 'Ukuran', choices: [] }, { label: 'Warna', choices: [] }]);
            var combinations = hasGeneratedVariants ? config.combinations : [];

            function el(tag, className, text) {
                var node = document.createElement(tag);
                if (className) { node.className = className; }
                if (text != null) { node.textContent = text; }
                return node;
            }
            function parseChoices(value) {
                return Array.from(new Set(String(value || '').split(/[,\n\r]+/).map(function (item) { return item.trim(); }).filter(Boolean)));
            }
            function createDimensionRow(dimension) {
                var row = el('tr', 'crud-variant-dimension');
                var labelCell = el('td');
                var label = el('input', 'form-control crud-json-control');
                label.type = 'text';
                label.maxLength = 40;
                label.placeholder = 'Contoh: Jenis bahan';
                label.value = dimension.label || '';
                label.setAttribute('aria-label', 'Nama dimensi varian');
                labelCell.appendChild(label);
                var valuesCell = el('td');
                var values = el('textarea', 'form-control crud-json-control');
                values.rows = 2;
                values.placeholder = 'Ketik pilihan, pisahkan dengan koma atau baris baru';
                values.value = Array.isArray(dimension.choices) ? dimension.choices.join(', ') : '';
                values.setAttribute('aria-label', 'Nilai dimensi varian');
                valuesCell.appendChild(values);
                var actionCell = el('td', 'crud-json-actions');
                var remove = el('button', 'crud-json-remove', 'Hapus');
                remove.type = 'button';
                remove.addEventListener('click', function () {
                    row.remove();
                    markNeedsGenerate();
                });
                actionCell.appendChild(remove);
                row.append(labelCell, valuesCell, actionCell);
                row._label = label;
                row._values = values;
                [label, values].forEach(function (control) {
                    control.addEventListener('input', markNeedsGenerate);
                });
                return row;
            }

            function currentDimensions(showErrors) {
                var dims = [];
                var invalid = false;
                Array.from(dimensionBody.querySelectorAll('.crud-variant-dimension')).forEach(function (row) {
                    var label = row._label.value.trim();
                    var choices = parseChoices(row._values.value);
                    if (!label && !choices.length) { return; }
                    if (!label || !choices.length) { invalid = true; }
                    dims.push({ label: label, choices: choices });
                });
                if (showErrors && invalid) { showError('Lengkapi nama dimensi dan nilainya, atau hapus baris yang kosong.'); }
                return invalid ? null : dims;
            }

            var shell = el('div', 'crud-variant-builder');
            var intro = el('div', 'crud-variant-intro');
            intro.appendChild(el('strong', '', '1. Atur dimensi pilihan'));
            intro.appendChild(el('p', '', 'Contoh: Jenis bahan, Ukuran, dan Warna. Setiap nilai dipisahkan dengan koma atau baris baru. Dimensi lain seperti finishing juga bisa ditambahkan.'));
            shell.appendChild(intro);

            var legacyNotice = el('div', 'crud-variant-legacy');
            legacyNotice.textContent = 'Layanan ini masih memakai opsi/harga lama. Setelah kombinasi digenerate dan disimpan, data varian baru menjadi sumber pilihan dan harga.';
            if (!legacyOptions.length || hasGeneratedVariants) { legacyNotice.hidden = true; }
            shell.appendChild(legacyNotice);

            var dimensionWrap = el('div', 'crud-json-table-wrap');
            var dimensionTable = el('table', 'crud-json-table crud-variant-dimensions');
            var dimensionHead = el('thead');
            var dimensionHeadRow = el('tr');
            ['Nama dimensi', 'Nilai pilihan', ''].forEach(function (text) { dimensionHeadRow.appendChild(el('th', '', text)); });
            dimensionHead.appendChild(dimensionHeadRow);
            var dimensionBody = el('tbody');
            dimensionTable.append(dimensionHead, dimensionBody);
            dimensionWrap.appendChild(dimensionTable);
            shell.appendChild(dimensionWrap);

            var dimensionActions = el('div', 'crud-variant-actions');
            var addDimension = el('button', 'btn btn-outline-brand crud-json-add', '＋ Tambah dimensi');
            addDimension.type = 'button';
            dimensionActions.appendChild(addDimension);
            var generate = el('button', 'btn btn-brand crud-variant-generate', 'Generate kombinasi');
            generate.type = 'button';
            generate.appendChild(el('span', '', ''));
            dimensionActions.appendChild(generate);
            shell.appendChild(dimensionActions);

            var matrixTitle = el('div', 'crud-variant-matrix-title');
            matrixTitle.appendChild(el('strong', '', '2. Isi harga setiap kombinasi'));
            matrixTitle.appendChild(el('p', '', 'Harga di tabel ini dipakai sekaligus untuk pilihan pelanggan dan daftar harga di situs.'));
            shell.appendChild(matrixTitle);
            var matrixWrap = el('div', 'crud-json-table-wrap crud-variant-matrix-wrap');
            var matrix = el('table', 'crud-json-table crud-variant-matrix');
            var matrixHead = el('thead');
            var matrixBody = el('tbody');
            matrix.append(matrixHead, matrixBody);
            matrixWrap.appendChild(matrix);
            shell.appendChild(matrixWrap);
            var matrixEmpty = el('p', 'crud-json-empty', 'Belum ada kombinasi. Atur dimensi lalu tekan “Generate kombinasi”.');
            shell.appendChild(matrixEmpty);
            var error = el('p', 'crud-error crud-variant-error');
            error.hidden = true;
            shell.appendChild(error);
            ui.appendChild(shell);

            function showError(message) {
                error.textContent = message || '';
                error.hidden = !message;
            }
            function markNeedsGenerate() {
                wrapper.setAttribute('data-variants-needs-generate', 'true');
                showError('');
            }
            function dimensionsFromRows() {
                return Array.from(dimensionBody.querySelectorAll('.crud-variant-dimension')).map(function (row) {
                    return { label: row._label.value.trim(), choices: parseChoices(row._values.value) };
                });
            }
            function sync() {
                var dims = currentDimensions(false) || [];
                var combos = Array.from(matrixBody.querySelectorAll('tr[data-variant-row]')).map(function (row) {
                    var values = {};
                    dims.forEach(function (dimension, index) {
                        values[dimension.label] = row.querySelector('[data-variant-value="' + index + '"]').textContent;
                    });
                    return {
                        values: values,
                        price: parseInt(row.querySelector('[data-variant-price]').value || '0', 10) || 0,
                        note: row.querySelector('[data-variant-note]').value.trim()
                    };
                });
                if (combos.length && wrapper.getAttribute('data-variants-needs-generate') !== 'true') {
                    config = { dimensions: dims, combinations: combos };
                    source.value = JSON.stringify(config, null, 2);
                } else if (!combos.length) {
                    source.value = '[]';
                }
                matrixEmpty.hidden = combos.length > 0;
                matrixWrap.hidden = combos.length === 0;
            }
            function renderMatrix(dims, combos) {
                matrixHead.innerHTML = '';
                matrixBody.innerHTML = '';
                var headRow = el('tr');
                dims.forEach(function (dimension) { headRow.appendChild(el('th', '', dimension.label)); });
                ['Harga (Rp)', 'Catatan'].forEach(function (label) { headRow.appendChild(el('th', '', label)); });
                matrixHead.appendChild(headRow);
                combos.forEach(function (combination) {
                    var row = el('tr');
                    row.setAttribute('data-variant-row', '');
                    dims.forEach(function (dimension, index) {
                        var cell = el('td');
                        cell.appendChild(el('span', 'crud-variant-value', combination.values[dimension.label] || ''));
                        cell.querySelector('span').setAttribute('data-variant-value', String(index));
                        row.appendChild(cell);
                    });
                    var priceCell = el('td');
                    var price = el('input', 'form-control crud-json-control');
                    price.type = 'number'; price.min = '0'; price.step = '1'; price.inputMode = 'numeric';
                    price.value = combination.price == null ? defaultPrice : combination.price;
                    price.setAttribute('data-variant-price', '');
                    price.setAttribute('aria-label', 'Harga varian');
                    priceCell.appendChild(price); row.appendChild(priceCell);
                    var noteCell = el('td');
                    var note = el('input', 'form-control crud-json-control');
                    note.type = 'text'; note.maxLength = 120; note.value = combination.note || '';
                    note.placeholder = 'Opsional'; note.setAttribute('data-variant-note', ''); note.setAttribute('aria-label', 'Catatan varian');
                    noteCell.appendChild(note); row.appendChild(noteCell);
                    matrixBody.appendChild(row);
                    [price, note].forEach(function (control) {
                        control.addEventListener('input', sync);
                        control.addEventListener('change', sync);
                    });
                });
                sync();
            }
            function signature(values, dims) {
                return JSON.stringify(dims.map(function (dimension) { return values[dimension.label] || ''; }));
            }
            function generateMatrix() {
                var dims = currentDimensions(true);
                if (!dims || !dims.length) { showError('Tambahkan minimal satu dimensi beserta nilai pilihannya.'); return; }
                if (dims.length > 6) { showError('Maksimal 6 dimensi dapat digabungkan.'); return; }
                var labels = dims.map(function (dimension) { return dimension.label.toLowerCase(); });
                if (new Set(labels).size !== labels.length) { showError('Nama dimensi tidak boleh berulang.'); return; }
                var total = dims.reduce(function (amount, dimension) { return amount * dimension.choices.length; }, 1);
                if (dims.some(function (dimension) { return dimension.choices.length > 30; }) || total > 500) {
                    showError('Kombinasi maksimal 500. Kurangi jumlah pilihan pada dimensi.'); return;
                }

                var prior = {};
                if (config && Array.isArray(config.combinations) && Array.isArray(config.dimensions)) {
                    config.combinations.forEach(function (combination) {
                        prior[signature(combination.values || {}, config.dimensions)] = combination;
                    });
                } else {
                    Array.from(matrixBody.querySelectorAll('tr[data-variant-row]')).forEach(function (row) {
                        var values = {};
                        dims.forEach(function (dimension, index) {
                            var cell = row.querySelector('[data-variant-value="' + index + '"]');
                            if (cell) { values[dimension.label] = cell.textContent; }
                        });
                        var priceInput = row.querySelector('[data-variant-price]');
                        if (priceInput) { prior[signature(values, dims)] = { price: priceInput.value }; }
                    });
                }

                var products = [{}];
                dims.forEach(function (dimension) {
                    var next = [];
                    products.forEach(function (product) {
                        dimension.choices.forEach(function (choice) {
                            var values = Object.assign({}, product);
                            values[dimension.label] = choice;
                            next.push(values);
                        });
                    });
                    products = next;
                });
                var generated = products.map(function (values) {
                    var old = prior[signature(values, dims)];
                    return {
                        values: values,
                        price: old && old.price != null ? old.price : defaultPrice,
                        note: old && old.note ? old.note : ''
                    };
                });
                dimensions = dims;
                combinations = generated;
                config = { dimensions: dims, combinations: generated };
                wrapper.removeAttribute('data-variants-needs-generate');
                showError('');
                legacyNotice.hidden = true;
                renderMatrix(dims, generated);
            }

            dimensions.forEach(function (dimension) { dimensionBody.appendChild(createDimensionRow(dimension)); });
            addDimension.addEventListener('click', function () {
                var row = createDimensionRow({ label: '', choices: [] });
                dimensionBody.appendChild(row);
                row._label.focus();
                markNeedsGenerate();
            });
            generate.addEventListener('click', generateMatrix);
            if (hasGeneratedVariants) {
                renderMatrix(config.dimensions, config.combinations);
            } else {
                matrixWrap.hidden = true;
                matrixEmpty.hidden = false;
            }
            wrapper.classList.add('is-enhanced');
            source.setAttribute('aria-hidden', 'true');
            source.setAttribute('tabindex', '-1');
            form.addEventListener('submit', function (event) {
                if (wrapper.getAttribute('data-variants-needs-generate') === 'true') {
                    event.preventDefault();
                    event.stopPropagation();
                    showError('Perubahan dimensi belum diterapkan. Tekan “Generate kombinasi” sebelum menyimpan.');
                    generate.scrollIntoView({ block: 'center', behavior: 'smooth' });
                    generate.focus();
                }
            });
        }

        var schemas = {
            specs: [
                { key: 'label', label: 'Nama informasi', placeholder: 'Contoh: Ukuran' },
                { key: 'value', label: 'Nilai', placeholder: 'Contoh: A4' }
            ],
            pricing: [
                { key: 'spec', label: 'Spesifikasi', placeholder: 'Contoh: A4 hitam putih' },
                { key: 'unit', label: 'Satuan', placeholder: 'Contoh: lembar' },
                { key: 'price', label: 'Harga (Rp)', type: 'number', placeholder: '250' },
                { key: 'note', label: 'Catatan', placeholder: 'Opsional' }
            ],
            faqs: [
                { key: 'q', label: 'Pertanyaan', type: 'textarea', placeholder: 'Tulis pertanyaan pelanggan' },
                { key: 'a', label: 'Jawaban', type: 'textarea', placeholder: 'Tulis jawaban singkat' }
            ],
            options: [
                { key: 'label', label: 'Nama pilihan', placeholder: 'Contoh: Ukuran' },
                { key: 'choices', label: 'Pilihan (pisahkan dengan koma)', placeholder: 'Contoh: A4, F4' },
                { key: 'prices', label: 'Tambahan harga (opsional)', placeholder: 'Contoh: F4=500, A3=1000' }
            ],
            'service-list': [
                { key: 'slug', label: 'Pilih layanan', type: 'select' }
            ]
        };
        var schema = schemas[kind] || [];

        function element(tag, className, text) {
            var node = document.createElement(tag);
            if (className) { node.className = className; }
            if (text != null) { node.textContent = text; }
            return node;
        }

        function parseOptions(data) {
            if (kind === 'options') {
                var choices = String(data.choices || '');
                if (Array.isArray(data.choices)) { choices = data.choices.join(', '); }
                var priceText = data.prices && typeof data.prices === 'object'
                    ? Object.keys(data.prices).map(function (key) { return key + '=' + data.prices[key]; }).join(', ')
                    : '';
                return { label: data.label || '', choices: choices, prices: priceText };
            }
            if (kind === 'article-body') {
                return { type: data.type || 'p', text: data.type === 'ul' ? (data.items || []).join('\n') : (data.text || '') };
            }
            if (kind === 'service-list') { return { slug: typeof data === 'string' ? data : '' }; }
            return data && typeof data === 'object' ? data : {};
        }

        function columns() {
            return kind === 'article-body'
                ? [{ key: 'type', label: 'Jenis blok', type: 'block-type' }, { key: 'text', label: 'Isi teks / daftar poin', type: 'textarea', placeholder: 'Tulis konten. Jika memilih daftar, tulis satu poin per baris.' }]
                : schema;
        }

        function makeControl(column, value) {
            var control;
            if (column.type === 'textarea') {
                control = element('textarea', 'form-control crud-json-control');
                control.rows = column.key === 'text' ? 3 : 2;
            } else if (column.type === 'select' || column.type === 'block-type') {
                control = element('select', 'form-select crud-json-control');
                var selectOptions = column.type === 'block-type'
                    ? { p: 'Paragraf', h2: 'Subjudul', ul: 'Daftar poin', note: 'Catatan' }
                    : options;
                Object.keys(selectOptions).forEach(function (key) {
                    var option = element('option', '', selectOptions[key]);
                    option.value = key;
                    control.appendChild(option);
                });
                if (!Object.keys(selectOptions).length) {
                    var none = element('option', '', 'Belum ada layanan');
                    none.value = '';
                    control.appendChild(none);
                }
            } else {
                control = element('input', 'form-control crud-json-control');
                control.type = column.type || 'text';
                if (column.type === 'number') { control.min = '0'; control.step = '1'; control.inputMode = 'numeric'; }
            }
            control.value = value == null ? '' : value;
            control.placeholder = column.placeholder || '';
            control.setAttribute('data-json-column', column.key);
            control.setAttribute('aria-label', column.label);
            return control;
        }

        var shell = element('div', 'crud-json-table-shell');
        var tableWrap = element('div', 'crud-json-table-wrap');
        var table = element('table', 'crud-json-table');
        var head = element('thead');
        var headRow = element('tr');
        columns().forEach(function (column) { headRow.appendChild(element('th', '', column.label)); });
        headRow.appendChild(element('th', 'crud-json-actions-head', ''));
        head.appendChild(headRow);
        var body = element('tbody');
        table.appendChild(head);
        table.appendChild(body);
        tableWrap.appendChild(table);
        shell.appendChild(tableWrap);
        var empty = element('p', 'crud-json-empty', 'Belum ada data. Gunakan tombol di bawah untuk menambahkan baris.');
        var add = element('button', 'btn btn-outline-brand crud-json-add', '＋ Tambah baris');
        add.type = 'button';
        shell.appendChild(empty);
        shell.appendChild(add);
        ui.appendChild(shell);
        wrapper.classList.add('is-enhanced');
        source.setAttribute('aria-hidden', 'true');
        source.setAttribute('tabindex', '-1');

        function serialize() {
            return Array.prototype.map.call(body.querySelectorAll('tr[data-json-row]'), function (tr) {
                var data = {};
                $$('[data-json-column]', tr).forEach(function (control) {
                    data[control.getAttribute('data-json-column')] = control.value.trim();
                });
                if (kind === 'options') {
                    var choices = data.choices.split(',').map(function (item) { return item.trim(); }).filter(Boolean);
                    var prices = {};
                    data.prices.split(',').forEach(function (item) {
                        var splitAt = item.indexOf('=');
                        if (splitAt < 1) { return; }
                        var choice = item.slice(0, splitAt).trim();
                        var amount = parseInt(item.slice(splitAt + 1).replace(/[^\d-]/g, ''), 10);
                        if (choice && !isNaN(amount) && amount >= 0) { prices[choice] = amount; }
                    });
                    return { label: data.label, choices: choices, prices: prices };
                }
                if (kind === 'article-body') {
                    return data.type === 'ul'
                        ? { type: 'ul', items: data.text.split(/\r?\n/).map(function (item) { return item.trim(); }).filter(Boolean) }
                        : { type: data.type, text: data.text };
                }
                if (kind === 'service-list') { return data.slug; }
                if (kind === 'pricing') {
                    data.price = parseInt(data.price || '0', 10) || 0;
                    return data;
                }
                return data;
            }).filter(function (item) {
                if (typeof item === 'string') { return item !== ''; }
                return Object.keys(item).some(function (key) {
                    return Array.isArray(item[key]) ? item[key].length > 0 : String(item[key] || '').trim() !== '';
                });
            });
        }

        function sync() {
            source.value = JSON.stringify(serialize(), null, 2);
            empty.hidden = body.children.length > 0;
        }

        function addRow(initial) {
            var data = parseOptions(initial || {});
            var tr = element('tr');
            tr.setAttribute('data-json-row', '');
            columns().forEach(function (column) {
                var td = element('td');
                td.appendChild(makeControl(column, data[column.key]));
                tr.appendChild(td);
            });
            var actionCell = element('td', 'crud-json-actions');
            var remove = element('button', 'crud-json-remove', 'Hapus');
            remove.type = 'button';
            remove.setAttribute('aria-label', 'Hapus baris');
            remove.addEventListener('click', function () { tr.remove(); sync(); });
            actionCell.appendChild(remove);
            tr.appendChild(actionCell);
            body.appendChild(tr);
            tr.addEventListener('input', sync);
            tr.addEventListener('change', sync);
            sync();
        }

        rows.forEach(addRow);
        add.addEventListener('click', function () { addRow({}); });
        sync();
    }

    $$('[data-json-editor]').forEach(initJsonTable);

    function setDirty(value) {
        dirty = value;
        page.classList.toggle('is-dirty', value);
        if (hint) {
            hint.textContent = value ? 'Ada perubahan yang belum disimpan.' : 'Tidak ada perubahan baru.';
        }
    }

    /* ---------- Counter karakter ---------- */
    $$('[data-count-for]').forEach(function (counter) {
        var input = document.getElementById(counter.getAttribute('data-count-for'));
        if (!input) { return; }

        var max = parseInt(input.getAttribute('maxlength') || '0', 10);

        function update() {
            var length = input.value.length;
            counter.textContent = max ? length + '/' + max : String(length);
            counter.classList.toggle('is-near', max > 0 && length >= max * 0.9 && length < max);
            counter.classList.toggle('is-full', max > 0 && length >= max);
        }

        input.addEventListener('input', update);
        update();
    });

    /* ---------- Kelengkapan isian wajib ---------- */
    function fieldValue(wrapper) {
        var checkbox = wrapper.querySelector('input[type="checkbox"]');
        if (checkbox) { return checkbox.checked; }
        var input = wrapper.querySelector('input:not([type="file"]):not([type="hidden"]), textarea, select');
        return input ? input.value.trim() : '';
    }

    function updateCompletion() {
        var required = $$('[data-required-field]');
        var total = required.length;
        var filled = required.filter(function (wrapper) {
            var value = fieldValue(wrapper);
            return value !== '' && value !== false;
        }).length;
        var percent = total ? Math.round((filled / total) * 100) : 100;

        var ring = $('[data-form-ring]');
        if (ring) { ring.style.setProperty('--pct', percent); }
        var percentEl = $('[data-form-percent]');
        if (percentEl) { percentEl.textContent = percent + '%'; }
        var filledEl = $('[data-form-filled]');
        if (filledEl) { filledEl.textContent = String(filled); }
        var bar = $('[data-form-bar]');
        if (bar) { bar.style.width = percent + '%'; }
    }

    /* ---------- Buka/tutup bagian lanjutan ---------- */
    $$('[data-toggle-section]').forEach(function (button) {
        button.addEventListener('click', function () {
            var section = button.closest('.crud-section');
            if (!section) { return; }
            var body = section.querySelector('.crud-section-body');
            if (!body) { return; }

            var willOpen = body.hidden;
            body.hidden = !willOpen;
            button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            var label = button.querySelector('span');
            if (label) { label.textContent = willOpen ? 'Tutup' : 'Buka'; }
        });
    });

    /* ---------- Unggah gambar interaktif ---------- */
    function initImageField(wrapper) {
        var drop = wrapper.querySelector('[data-dropzone]');
        var input = wrapper.querySelector('[data-image-input]');
        var path = wrapper.querySelector('[data-image-path]');
        var pathText = wrapper.querySelector('[data-image-path-text]');
        var preview = wrapper.querySelector('[data-image-preview]');
        var empty = wrapper.querySelector('[data-drop-empty]');
        var previewBox = wrapper.querySelector('[data-drop-preview]');
        var count = wrapper.querySelector('[data-image-count]');
        var error = wrapper.querySelector('[data-image-error]');
        var browse = wrapper.querySelector('[data-image-browse]');
        var remove = wrapper.querySelector('[data-image-remove]');
        var base = page.getAttribute('data-image-base') || '';

        if (!drop || !input) { return; }

        function syncPathText(pendingName) {
            if (!pathText) { return; }
            if (pendingName) {
                pathText.textContent = pendingName + ' · akan disimpan';
                return;
            }
            pathText.textContent = (path && path.value) ? path.value : 'Belum ada gambar';
        }

        syncPathText();

        function showError(message) {
            if (!error) { return; }
            error.hidden = !message;
            error.innerHTML = message ? '<i data-lucide="alert-circle" class="i"></i> ' + esc(message) : '';
            if (window.lucide) { window.lucide.createIcons(); }
        }

        function resolve(value) {
            if (!value) { return ''; }
            if (/^(https?:)?\/\//i.test(value) || value.charAt(0) === '/') { return value; }
            return base + value.replace(/^\/+/, '');
        }

        function show(src, label) {
            if (!preview || !empty || !previewBox) { return; }
            if (src) {
                preview.src = src;
                previewBox.hidden = false;
                empty.hidden = true;
                if (count) { count.textContent = label || 'Gambar siap diunggah'; }
            } else {
                preview.removeAttribute('src');
                previewBox.hidden = true;
                empty.hidden = false;
                if (count) { count.textContent = 'Belum ada gambar'; }
            }
        }

        function clearSelection() {
            var objectUrl = wrapper.getAttribute('data-object-url');
            if (objectUrl) {
                try { URL.revokeObjectURL(objectUrl); } catch (e) { /* abaikan */ }
                wrapper.removeAttribute('data-object-url');
            }
            input.value = '';
        }

        function accept(file) {
            if (!file) { return; }
            if (file.type && !/^image\//.test(file.type)) {
                showError('File harus berupa gambar (JPG, PNG, WEBP, atau GIF).');
                return;
            }
            var maxFileBytes = parseInt(drop.getAttribute('data-max-file-bytes') || '', 10) || (4 * 1024 * 1024);
            if (file.size > maxFileBytes) {
                showError('Ukuran gambar maksimal ' + formatSize(maxFileBytes) + '. Kompres gambar lalu coba lagi.');
                return;
            }

            showError('');

            clearSelection();

            try {
                var transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
            } catch (e) {
                // Browser lama: biarkan file tidak terpasang, pratinjau tetap tampil.
            }

            var objectUrl = URL.createObjectURL(file);
            wrapper.setAttribute('data-object-url', objectUrl);
            show(objectUrl, file.name + ' · ' + formatSize(file.size));
            syncPathText(file.name);
        }

        function openPicker(event) {
            if (event) { event.preventDefault(); event.stopPropagation(); }
            input.click();
        }

        drop.addEventListener('click', function (event) {
            // Klik sintetis dari input file sendiri akan memicu handler ini lagi → rekursi tanpa akhir.
            if (event.target === input) { return; }
            if (event.target.closest('[data-image-remove]') || event.target.closest('[data-image-browse]')) { return; }
            openPicker(event);
        });

        if (browse) { browse.addEventListener('click', openPicker); }

        if (remove) {
            remove.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                clearSelection();
                if (path) { path.value = ''; }
                show('');
                showError('');
                syncPathText();
            });
        }

        if (path) {
            path.addEventListener('input', function () {
                if (input.files && input.files.length) { clearSelection(); }
                show(path.value ? resolve(path.value) : '', path.value ? 'Gambar tersimpan' : '');
                syncPathText();
            });
        }

        input.addEventListener('change', function () {
            if (input.files && input.files[0]) { accept(input.files[0]); }
        });

        ['dragenter', 'dragover'].forEach(function (name) {
            drop.addEventListener(name, function (event) {
                event.preventDefault();
                event.stopPropagation();
                drop.classList.add('is-dragover');
            });
        });

        ['dragleave', 'dragend'].forEach(function (name) {
            drop.addEventListener(name, function (event) {
                event.preventDefault();
                drop.classList.remove('is-dragover');
            });
        });

        drop.addEventListener('drop', function (event) {
            event.preventDefault();
            event.stopPropagation();
            drop.classList.remove('is-dragover');
            if (event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0]) {
                accept(event.dataTransfer.files[0]);
            }
        });

        function handlePaste(event) {
            if (!event.clipboardData || !event.clipboardData.items) { return; }
            var items = event.clipboardData.items;
            for (var i = 0; i < items.length; i++) {
                if (items[i].type && items[i].type.indexOf('image') === 0) {
                    var file = items[i].getAsFile();
                    if (file) {
                        event.preventDefault();
                        accept(file);
                    }
                    return;
                }
            }
        }

        wrapper.addEventListener('paste', handlePaste);
        drop.addEventListener('paste', handlePaste);

        drop.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') { openPicker(event); }
        });
    }

    $$('[data-image-field]').forEach(initImageField);

    /* ---------- Slider angka: tampilkan nilainya ---------- */
    $$('[data-range]').forEach(function (wrapper) {
        var input = $('[data-range-input]', wrapper);
        var output = $('[data-range-output]', wrapper);
        input.addEventListener('input', function () {
            output.textContent = input.value + (wrapper.getAttribute('data-suffix') || '');
        });
    });

    /* ---------- Field yang hanya tampil untuk pilihan tertentu (show_when) ---------- */
    var conditionalFields = $$('[data-show-when]');
    function syncConditionalFields() {
        conditionalFields.forEach(function (field) {
            var rules = {};
            try { rules = JSON.parse(field.getAttribute('data-show-when') || '{}'); } catch (e) { rules = {}; }
            field.hidden = !Object.keys(rules).every(function (key) {
                var allowed = [].concat(rules[key]).map(String);
                return allowed.indexOf(String(get(key))) !== -1;
            });
        });
    }
    if (conditionalFields.length) {
        document.addEventListener('change', syncConditionalFields);
        syncConditionalFields();
    }

    /* ---------- Tab dalam kartu form (mis. Desktop / Tablet / Mobile) ---------- */
    $$('[data-tabs-root]').forEach(function (root) {
        var buttons = $$('[data-tab-btn]', root);
        var panels = $$('[data-tab-panel]', root);

        function activate(id, focus) {
            buttons.forEach(function (button) {
                var on = button.getAttribute('data-tab-btn') === id;
                button.classList.toggle('is-active', on);
                button.setAttribute('aria-selected', on ? 'true' : 'false');
                button.tabIndex = on ? 0 : -1;
                if (on && focus) { button.focus(); }
            });
            panels.forEach(function (panel) { panel.hidden = panel.getAttribute('data-tab-panel') !== id; });
            root.setAttribute('data-active-tab', id);
        }

        function syncBadges() {
            buttons.forEach(function (button) {
                var modeField = button.getAttribute('data-tab-mode');
                if (!modeField) { return; }
                var custom = get(modeField) === 'custom';
                var badge = $('[data-tab-badge]', button);
                badge.textContent = custom ? 'Manual' : 'Ikuti desktop';
                button.classList.toggle('is-custom', custom);
            });
        }

        buttons.forEach(function (button, index) {
            button.addEventListener('click', function () { activate(button.getAttribute('data-tab-btn')); });
            button.addEventListener('keydown', function (event) {
                var step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
                if (!step) { return; }
                event.preventDefault();
                var next = buttons[(index + step + buttons.length) % buttons.length];
                activate(next.getAttribute('data-tab-btn'), true);
            });
        });

        // Setelah validasi gagal, buka tab pertama yang berisi kesalahan.
        var errorPanel = panels.filter(function (panel) { return panel.querySelector('.has-error'); })[0];
        activate(errorPanel ? errorPanel.getAttribute('data-tab-panel') : buttons[0].getAttribute('data-tab-btn'));
        document.addEventListener('change', syncBadges);
        syncBadges();
    });

    /* ---------- Pratinjau langsung gambar latar card (form banner) ---------- */
    var bgOpacityField = document.querySelector('[data-field-name="background_opacity"]');
    if (bgOpacityField && document.querySelector('[data-field-name="background_mode"]')) {
        var bgBox = document.createElement('div');
        bgBox.className = 'crud-field crud-field-full crud-bg-preview';
        bgBox.innerHTML = '<div class="crud-label-row"><span class="crud-label">Pratinjau latar card</span><span class="crud-tag">Langsung</span></div>'
            + '<div class="crud-bg-preview-card" data-bg-card><div class="crud-bg-preview-layer" data-bg-layer></div>'
            + '<strong class="crud-bg-preview-title" data-bg-title></strong><img class="crud-bg-preview-art" alt="" data-bg-art hidden>'
            + '<video class="crud-bg-preview-art" muted loop playsinline data-bg-video hidden></video></div>'
            + '<p class="crud-help" data-bg-note>Perkiraan tampilan desktop. Berubah langsung saat pengaturan diganti.</p>';
        bgOpacityField.insertAdjacentElement('afterend', bgBox);

        var bgCard = $('[data-bg-card]', bgBox);
        var bgLayer = $('[data-bg-layer]', bgBox);
        var bgTitle = $('[data-bg-title]', bgBox);
        var bgArt = $('[data-bg-art]', bgBox);
        var bgVideo = $('[data-bg-video]', bgBox);
        var bgNote = $('[data-bg-note]', bgBox);
        var bgNatural = { url: '', width: 0 };
        var REAL_CARD_WIDTH = 1211; // lebar card slider di desktop lebar, untuk menskalakan mode Single

        var imageUrlOf = function (name) {
            var wrapper = document.querySelector('[data-field-name="' + name + '"] [data-image-field]');
            return (wrapper && wrapper.getAttribute('data-object-url')) || (get(name) ? currentImage(name) : '');
        };
        var isLight = function (hex) {
            if (!/^#[0-9a-f]{6}$/i.test(hex || '')) { return false; }
            var c = [1, 3, 5].map(function (i) {
                var v = parseInt(hex.substr(i, 2), 16) / 255;
                return v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
            });
            return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2] > 0.3;
        };

        var renderBgPreview = function () {
            var color = get('background_color') || '#253B82';
            var url = imageUrlOf('background_image');
            var mode = get('background_mode') || 'fit';
            var axis = get('background_repeat') || 'both';
            var scale = parseInt(get('background_scale'), 10) || 50;
            var opacity = parseInt(get('background_opacity'), 10);
            if (isNaN(opacity)) { opacity = 100; }

            bgCard.style.backgroundColor = color;
            bgCard.classList.toggle('is-light', isLight(color));
            bgTitle.textContent = get('title') || 'Judul banner';

            var desktopView = bannerDisplay('desktop');
            var art = desktopView.src;
            var isVideo = desktopView.media === 'video';
            bgArt.hidden = !art || isVideo;
            bgVideo.hidden = !art || !isVideo;
            if (art && !isVideo && bgArt.getAttribute('src') !== art) { bgArt.src = art; }
            if (art && isVideo && bgVideo.getAttribute('src') !== art) {
                bgVideo.src = art;
                bgVideo.muted = true;
                var playing = bgVideo.play();
                if (playing && playing.catch) { playing.catch(function () { /* abaikan */ }); }
            }
            if (!isVideo && !bgVideo.paused) { bgVideo.pause(); }

            var s = bgLayer.style;
            s.backgroundImage = url ? 'url("' + url + '")' : 'none';
            s.opacity = String(opacity / 100);
            s.backgroundRepeat = 'no-repeat';
            s.backgroundPosition = 'left bottom';
            if (mode === 'fill') { s.backgroundSize = 'cover'; s.backgroundPosition = 'center'; }
            else if (mode === 'repeat') {
                s.backgroundSize = 'auto ' + scale + '%';
                s.backgroundRepeat = axis === 'x' ? 'repeat-x' : (axis === 'y' ? 'repeat-y' : 'repeat');
                s.backgroundPosition = axis === 'x' ? 'left bottom' : 'left top';
            } else if (mode === 'single') {
                // Ukuran asli gambar, diperkecil sebanding dengan lebar card pratinjau.
                if (url && bgNatural.url !== url) {
                    var probe = new Image();
                    probe.onload = function () { bgNatural = { url: url, width: probe.naturalWidth }; renderBgPreview(); };
                    probe.src = url;
                    bgNatural = { url: url, width: 0 };
                }
                var k = bgCard.clientWidth / REAL_CARD_WIDTH;
                s.backgroundSize = bgNatural.width ? Math.round(bgNatural.width * k) + 'px auto' : 'auto';
            } else { s.backgroundSize = 'auto 100%'; }

            bgNote.textContent = url
                ? 'Perkiraan tampilan desktop. Berubah langsung saat pengaturan diganti.'
                : 'Belum ada gambar latar card. Unggah gambar di atas untuk melihat hasilnya.';
        };

        if (form) {
            form.addEventListener('input', renderBgPreview);
            form.addEventListener('change', renderBgPreview);
        }
        // Gambar bisa berganti lewat tarik-lepas, tempel, atau tombol Hapus tanpa event input.
        ['background_image', 'image', 'video'].forEach(function (name) {
            var field = document.querySelector('[data-field-name="' + name + '"]');
            if (field && window.MutationObserver) {
                new MutationObserver(function () { window.requestAnimationFrame(renderBgPreview); })
                    .observe(field, { attributes: true, subtree: true, attributeFilter: ['src', 'data-object-url', 'value', 'hidden'] });
            }
        });
        window.addEventListener('resize', renderBgPreview);
        renderBgPreview();
    }

    /* ---------- Unggah video: pratinjau, batas ukuran, dan hapus ---------- */
    $$('[data-video-field]').forEach(function (wrapper) {
        var input = $('[data-video-input]', wrapper);
        var path = $('[data-video-path]', wrapper);
        var preview = $('[data-video-preview-el]', wrapper);
        var remove = $('[data-video-remove]', wrapper);
        var error = $('[data-video-error]', wrapper);
        var savedSrc = preview.getAttribute('src') || '';
        var objectUrl = '';

        function show(src) {
            if (objectUrl && objectUrl !== src) { URL.revokeObjectURL(objectUrl); objectUrl = ''; }
            preview.hidden = !src;
            remove.hidden = !src;
            if (src) { preview.src = src; } else { preview.pause(); preview.removeAttribute('src'); preview.load(); }
        }

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            var maxBytes = parseInt(wrapper.getAttribute('data-max-kb'), 10) * 1024;
            var message = '';
            if (file && ['video/mp4', 'video/webm'].indexOf(file.type) === -1) { message = 'Video harus berformat MP4 atau WebM.'; }
            else if (file && file.size > maxBytes) { message = 'Video maksimal ' + formatSize(maxBytes) + '. File ini ' + formatSize(file.size) + '.'; }
            error.textContent = message;
            error.hidden = !message;
            if (message) { input.value = ''; file = null; }
            if (file) {
                var url = URL.createObjectURL(file);
                show(url);
                objectUrl = url;
            } else {
                show(path.value ? savedSrc : '');
            }
        });

        remove.addEventListener('click', function () {
            input.value = '';
            path.value = '';
            error.hidden = true;
            show('');
            path.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    /* ---------- Story: kotak media + modal tambah/ubah ---------- */
    function initStoryField(wrapper) {
        var list = $('[data-story-list]', wrapper);
        var template = $('[data-story-template]', wrapper);
        var modal = $('[data-story-modal]', wrapper);
        if (!list || !template || !modal) { return; }

        var counter = 0;
        var activeItem = null;
        var pending = null;

        var previewImg = $('[data-story-preview-img]', modal);
        var previewVideo = $('[data-story-preview-video]', modal);
        var previewEmpty = $('[data-story-preview-empty]', modal);
        var modalTitle = $('[data-story-modal-title]', modal);
        var modalFile = $('[data-story-modal-file]', modal);
        var modalCaption = $('[data-story-modal-caption]', modal);
        var modalActive = $('[data-story-modal-active]', modal);
        var modalActiveLabel = $('[data-story-modal-active-label]', modal);
        var modalError = $('[data-story-modal-error]', modal);
        var dropzone = $('[data-story-dropzone]', modal);
        var dropText = $('[data-story-drop-text]', modal);

        function activeLabel() {
            if (!modalActiveLabel) { return; }
            modalActiveLabel.textContent = modalActive && modalActive.checked ? 'Tampil' : 'Tidak tampil';
        }

        function setDropText(text) {
            if (dropText) { dropText.innerHTML = text; }
        }

        function defaultDropText() {
            return 'Tarik &amp; lepas, tempel, atau <strong>pilih file</strong>';
        }

        function updateDropText(fileName) {
            if (fileName) {
                setDropText('<strong>' + esc(fileName) + '</strong>');
            } else {
                setDropText(defaultDropText());
            }
        }

        function itemField(row, selector) { return row ? $(selector, row) : null; }

        function visibleItems() {
            return $$('[data-story-item]', list).filter(function (item) { return !item.hidden; });
        }

        function updateCount() {
            var total = $('[data-story-total]', wrapper);
            if (total) { total.textContent = visibleItems().length + ' story'; }
        }

        function addRow() {
            var html = template.innerHTML.replace(/__INDEX__/g, 'n' + (++counter));
            var holder = document.createElement('div');
            holder.innerHTML = html.trim();
            var row = holder.firstElementChild;
            if (row) {
                list.appendChild(row);
                updateCount();
            }
            return row;
        }

        function setTypeLabel(row, type) {
            var label = itemField(row, '[data-story-type-label]');
            if (label) { label.textContent = type === 'video' ? 'Video' : (type === 'image' ? 'Gambar' : ''); }
        }

        function setThumb(row, type, url) {
            var thumb = itemField(row, '[data-story-thumb]');
            if (!thumb) { return; }
            thumb.querySelectorAll('img, video, .crud-story-plus').forEach(function (el) { el.remove(); });

            if (type === 'video' && url) {
                var video = document.createElement('video');
                video.src = url.indexOf('blob:') === 0 ? url : url + '#t=0.1';
                video.muted = true;
                video.playsInline = true;
                video.preload = 'metadata';
                thumb.insertBefore(video, thumb.firstChild);
            } else if (url) {
                var img = document.createElement('img');
                img.src = url;
                img.alt = '';
                thumb.insertBefore(img, thumb.firstChild);
            } else {
                var plus = document.createElement('span');
                plus.className = 'crud-story-plus';
                plus.textContent = '+';
                thumb.insertBefore(plus, thumb.firstChild);
            }

            row.setAttribute('data-media-type', type || '');
            row.setAttribute('data-media-src', url || '');
            setTypeLabel(row, type);
            var tile = itemField(row, '[data-story-edit]');
            if (tile) { tile.classList.toggle('is-empty', !url); }
        }

        function setCaption(row, caption) {
            var input = itemField(row, '[data-story-caption]');
            if (input) { input.value = caption; }
            var tile = itemField(row, '[data-story-edit]');
            if (tile) {
                tile.title = caption || 'Story tanpa caption';
                tile.setAttribute('aria-label', 'Ubah story ' + (caption || 'tanpa caption'));
            }
        }

        function setActiveDot(row, active) {
            var dot = itemField(row, '[data-story-inactive]');
            if (dot) { dot.hidden = active; }
        }

        function copyFiles(files, target) {
            if (!target || !files || !files.length) { return; }
            try {
                var transfer = new DataTransfer();
                for (var i = 0; i < files.length; i++) { transfer.items.add(files[i]); }
                target.files = transfer.files;
            } catch (error) {
                // Peramban lama: file harus dipilih ulang.
            }
        }

        function revokePending() {
            if (pending && pending.url) { URL.revokeObjectURL(pending.url); }
            pending = null;
        }

        function showPreview(url, type) {
            if (previewImg) {
                var showImage = !!(url && type === 'image');
                previewImg.hidden = !showImage;
                if (showImage) { previewImg.src = url; }
                else { previewImg.removeAttribute('src'); }
            }
            if (previewVideo) {
                var showVideo = !!(url && type === 'video');
                previewVideo.hidden = !showVideo;
                if (showVideo) {
                    if (previewVideo.getAttribute('src') !== url) { previewVideo.src = url; }
                } else {
                    previewVideo.pause();
                    previewVideo.removeAttribute('src');
                    previewVideo.load();
                }
            }
            if (previewEmpty) { previewEmpty.hidden = !!url; }
        }

        function acceptMedia(file) {
            if (!file) { return; }
            var allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/mp4', 'video/webm'];
            var type = /^video\//.test(file.type || '') ? 'video' : (/^image\//.test(file.type || '') ? 'image' : '');
            if (!type || allowed.indexOf(file.type) === -1) {
                if (modalError) {
                    modalError.textContent = 'Media harus berupa gambar (JPG, PNG, WEBP, GIF) atau video (MP4, WebM).';
                    modalError.hidden = false;
                }
                return;
            }
            var maxBytes = type === 'image' ? 4 * 1024 * 1024 : 50 * 1024 * 1024;
            if (file.size > maxBytes) {
                if (modalError) {
                    modalError.textContent = (type === 'image' ? 'Gambar' : 'Video') + ' maksimal ' + formatSize(maxBytes) + '.';
                    modalError.hidden = false;
                }
                return;
            }

            revokePending();
            pending = { file: file, type: type, url: URL.createObjectURL(file) };
            modalFile.value = '';
            if (modalError) { modalError.hidden = true; }
            showPreview(pending.url, type);
            updateDropText(file.name);
        }

        function openModal(row) {
            if (!row) { return; }
            activeItem = row;
            revokePending();
            var type = row.getAttribute('data-media-type') || '';
            var url = row.getAttribute('data-media-src') || '';
            var idInput = itemField(row, '[data-story-id]');
            modalTitle.textContent = idInput && idInput.value ? 'Ubah story' : 'Tambah story';
            modalCaption.value = (itemField(row, '[data-story-caption]') || {}).value || '';
            var activeValue = (itemField(row, '[data-story-active]') || {}).value;
            if (modalActive) { modalActive.checked = activeValue !== '0'; }
            activeLabel();
            modalFile.value = '';
            if (dropzone) { dropzone.classList.remove('is-dragover'); }
            updateDropText('');
            if (url) { setDropText('<strong>Media tersimpan</strong> · pilih file untuk mengganti'); }
            if (modalError) { modalError.hidden = true; }
            showPreview(url, type);
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            window.setTimeout(function () { if (modalCaption) { modalCaption.focus(); } }, 60);
        }

        function closeModal(discard) {
            if (modal.hidden) { return; }
            modal.hidden = true;
            document.body.style.overflow = '';
            revokePending();
            modalFile.value = '';
            updateDropText('');
            if (dropzone) { dropzone.classList.remove('is-dragover'); }
            showPreview('', '');

            var row = activeItem;
            activeItem = null;
            if (discard && row) {
                var idInput = itemField(row, '[data-story-id]');
                var fileInput = itemField(row, '[data-story-file]');
                var hasFile = fileInput && fileInput.files && fileInput.files.length;
                if ((!idInput || !idInput.value) && !row.getAttribute('data-media-src') && !hasFile) {
                    if (row._ownPreviewUrl) { URL.revokeObjectURL(row._ownPreviewUrl); }
                    row.remove();
                    updateCount();
                }
            }
        }

        function saveModal() {
            if (!activeItem) { return; }
            var row = activeItem;
            var caption = modalCaption ? modalCaption.value.trim() : '';
            var active = modalActive && !modalActive.checked ? '0' : '1';
            var fileInput = itemField(row, '[data-story-file]');
            var hasExisting = !!row.getAttribute('data-media-src');

            if (!pending && !hasExisting && !(fileInput && fileInput.files && fileInput.files.length)) {
                if (modalError) { modalError.hidden = false; }
                if (dropzone) { dropzone.focus(); }
                return;
            }

            if (pending) {
                copyFiles([pending.file], fileInput);
                if (row._ownPreviewUrl) { URL.revokeObjectURL(row._ownPreviewUrl); }
                row._ownPreviewUrl = pending.url;
                setThumb(row, pending.type, pending.url);
                pending = null; // URL tetap dipakai untuk thumbnail tile.
            }

            setCaption(row, caption);
            var activeInput = itemField(row, '[data-story-active]');
            if (activeInput) { activeInput.value = active; }
            setActiveDot(row, active === '1');
            closeModal(false);
        }

        function removeActive() {
            if (!activeItem) { return; }
            var row = activeItem;
            var idInput = itemField(row, '[data-story-id]');
            var flag = itemField(row, '[data-story-remove-flag]');
            if (idInput && idInput.value && flag) {
                flag.value = '1';
                row.hidden = true;
                row.classList.add('is-removed');
            } else {
                row.remove();
            }
            if (row._ownPreviewUrl) { URL.revokeObjectURL(row._ownPreviewUrl); row._ownPreviewUrl = null; }
            closeModal(false);
            updateCount();
        }

        wrapper.addEventListener('click', function (event) {
            if (event.target.closest('[data-story-add]')) {
                openModal(addRow());
                return;
            }
            var edit = event.target.closest('[data-story-edit]');
            if (edit) { openModal(edit.closest('[data-story-item]')); return; }
            if (event.target.closest('[data-story-modal-save]')) { saveModal(); return; }
            if (event.target.closest('[data-story-modal-remove]')) { removeActive(); return; }
            if (event.target.closest('[data-story-close-modal]')) { closeModal(true); }
        });

        if (dropzone) {
            ['dragenter', 'dragover'].forEach(function (name) {
                dropzone.addEventListener(name, function (event) {
                    event.preventDefault();
                    dropzone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'dragend'].forEach(function (name) {
                dropzone.addEventListener(name, function () { dropzone.classList.remove('is-dragover'); });
            });
            dropzone.addEventListener('drop', function (event) {
                event.preventDefault();
                dropzone.classList.remove('is-dragover');
                var file = event.dataTransfer && event.dataTransfer.files ? event.dataTransfer.files[0] : null;
                acceptMedia(file);
            });
            dropzone.addEventListener('click', function (event) {
                if (event.target === modalFile) { return; }
                event.preventDefault();
                modalFile.click();
            });
            dropzone.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    modalFile.click();
                }
            });
        }

        modalFile.addEventListener('change', function () {
            var file = modalFile.files && modalFile.files[0];
            if (file) { acceptMedia(file); }
        });

        // Tempel gambar/video langsung dari clipboard saat modal terbuka.
        modal.addEventListener('paste', function (event) {
            if (modal.hidden || !event.clipboardData) { return; }
            var files = event.clipboardData.files;
            if (!files || !files.length) { return; }
            event.preventDefault();
            acceptMedia(files[0]);
        });

        if (modalActive) {
            modalActive.addEventListener('change', activeLabel);
        }

        modal.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeModal(true);
            } else if (event.key === 'Enter' && event.target.tagName === 'INPUT' && event.target !== modalFile) {
                event.preventDefault();
                saveModal();
            } else if (event.key === 'Enter' && event.target.tagName === 'TEXTAREA' && (event.ctrlKey || event.metaKey)) {
                event.preventDefault();
                saveModal();
            }
        });

        updateCount();
    }

    $$('[data-story-field]').forEach(initStoryField);

    /* ---------- Pratinjau formulir: memuat halaman asli situs ---------- */
    var previewModal = document.getElementById('crud-preview-modal');
    var previewFrame = document.getElementById('crud-preview-frame');
    var previewLoading = previewModal ? $('[data-preview-loading]', previewModal) : null;
    var previewOffline = previewModal ? $('[data-preview-offline]', previewModal) : null;
    var deviceFrame = previewModal ? $('[data-device-frame]', previewModal) : null;
    var deviceButtons = previewModal ? $$('.crud-devices [data-device]', previewModal) : [];
    var deviceSize = previewModal ? $('[data-device-size]', previewModal) : null;
    var previewUrlLabel = previewModal ? $('[data-preview-url]', previewModal) : null;
    var previewTrigger = null;
    var previewReady = false;
    var previewTimer = null;

    function get(name) {
        var wrapper = document.querySelector('[data-field-name="' + name + '"]');
        if (!wrapper) { return ''; }
        var radios = wrapper.querySelectorAll('input[type="radio"]');
        if (radios.length) {
            var checkedRadio = wrapper.querySelector('input[type="radio"]:checked');
            return checkedRadio ? checkedRadio.value : '';
        }
        var checkbox = wrapper.querySelector('input[type="checkbox"]');
        if (checkbox) { return checkbox.checked; }
        var input = wrapper.querySelector('[name="' + name + '"]');
        return input ? input.value : '';
    }

    function selectedText(name) {
        var wrapper = document.querySelector('[data-field-name="' + name + '"]');
        var select = wrapper ? wrapper.querySelector('select') : null;
        return select && select.selectedIndex >= 0 ? select.options[select.selectedIndex].text : '';
    }

    function currentImage(name) {
        var fieldName = name || 'image';
        var field = document.querySelector('[data-field-name="' + fieldName + '"]');
        var wrapper = field ? $('[data-image-field]', field) : null;
        var objectUrl = wrapper ? wrapper.getAttribute('data-object-url') : '';
        if (objectUrl) { return objectUrl; }

        var path = name ? get(name) : (get('image') || get('photo') || get('thumbnail'));
        if (!path) { return page.getAttribute('data-image-fallback') || ''; }
        if (/^(https?:)?\/\//i.test(path) || path.charAt(0) === '/') { return path; }
        return (page.getAttribute('data-image-base') || '') + path.replace(/^\/+/, '');
    }

    /* URL gambar/video sebuah field: file baru (blob) atau yang tersimpan; kosong bila tidak ada. */
    function fieldImageUrl(name) {
        var wrapper = document.querySelector('[data-field-name="' + name + '"] [data-image-field]');
        return (wrapper && wrapper.getAttribute('data-object-url')) || (get(name) ? currentImage(name) : '');
    }
    function fieldVideoUrl(name) {
        var el = document.querySelector('[data-field-name="' + name + '"] [data-video-preview-el]');
        return el && !el.hidden && el.getAttribute('src') ? el.src : '';
    }
    /* Ukuran file field (file baru atau tersimpan), dalam byte. */
    function fieldBytes(name) {
        var field = document.querySelector('[data-field-name="' + name + '"]');
        if (!field) { return 0; }
        var input = field.querySelector('input[type="file"]');
        if (input && input.files && input.files[0]) { return input.files[0].size; }
        var holder = field.querySelector('[data-saved-bytes]');
        return holder && get(name) ? parseInt(holder.getAttribute('data-saved-bytes'), 10) || 0 : 0;
    }

    /* Tampilan efektif slider per perangkat — sama dengan Banner::display() di server. */
    function bannerDisplay(device) {
        var desktopVideoUrl = fieldVideoUrl('video');
        var desktopVideo = get('media_type') === 'video' && !!desktopVideoUrl;
        var desktop = {
            layout: get('layout') === 'image' ? 'image' : 'split',
            media: desktopVideo ? 'video' : 'image',
            src: desktopVideo ? desktopVideoUrl : fieldImageUrl('image'),
            field: desktopVideo ? 'video' : 'image',
            own: true
        };
        if ((device !== 'tablet' && device !== 'mobile') || get(device + '_mode') !== 'custom') { return desktop; }

        var layout = get(device + '_layout');
        layout = layout === 'split' || layout === 'image' ? layout : desktop.layout;
        var imageField = device === 'mobile' ? 'image_mobile' : 'tablet_image';
        var ownImage = fieldImageUrl(imageField);
        var ownVideo = fieldVideoUrl(device + '_video');
        var desktopImage = fieldImageUrl('image');

        if (get(device + '_media_type') === 'video') {
            if (ownVideo || desktopVideo) {
                return { layout: layout, media: 'video', src: ownVideo || desktopVideoUrl, field: ownVideo ? device + '_video' : 'video', own: !!ownVideo };
            }
            return { layout: layout, media: 'image', src: ownImage || desktopImage, field: ownImage ? imageField : 'image', own: !!ownImage };
        }
        if (!ownImage && !desktopImage && desktopVideo) {
            return { layout: layout, media: 'video', src: desktopVideoUrl, field: 'video', own: false };
        }
        return { layout: layout, media: 'image', src: ownImage || desktopImage, field: ownImage ? imageField : 'image', own: !!ownImage };
    }

    function slugify(value) {
        return String(value || '').toLowerCase().trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    }

    function setText(root, selector, value) {
        if (!value) { return; }
        var el = root.querySelector(selector);
        if (el) { el.textContent = value; }
    }

    /* Terapkan isian formulir ke halaman asli yang dimuat di iframe. */
    function patchServicePreview(doc) {
        var name = get('name');
        var image = currentImage();
        var category = selectedText('category_id');
        var rawPrice = get('price_from');
        var price = parseInt(rawPrice || '0', 10);
        if (isNaN(price)) { price = 0; }

        setText(doc, '#page-title', name);
        setText(doc, '.breadcrumb-item.active', name);
        setText(doc, '.page-lead', get('short'));

        var descriptionBox = doc.querySelector('.service-description');
        if (descriptionBox) {
            var paragraphs = String(get('description') || '').split(/\r?\n\s*\r?\n/).filter(function (p) { return p.trim() !== ''; });
            descriptionBox.innerHTML = '';
            paragraphs.forEach(function (paragraph) {
                var p = doc.createElement('p');
                p.className = 'text-muted-x';
                paragraph.split(/\r?\n/).forEach(function (line, index, lines) {
                    p.appendChild(doc.createTextNode(line));
                    if (index < lines.length - 1) { p.appendChild(doc.createElement('br')); }
                });
                descriptionBox.appendChild(p);
            });
        }

        var tag = doc.querySelector('.tag-pill');
        if (tag && category) { tag.textContent = category; }

        var img = doc.querySelector('.detail-media img');
        if (img && image) {
            img.src = image;
            img.alt = name || img.alt;
        }

        Array.prototype.forEach.call(doc.querySelectorAll('[data-cfg-unit], [data-cfg-total]'), function (el) {
            if (rawPrice !== '') { el.textContent = rupiah(price); }
        });

        var config = doc.querySelector('form[data-config]');
        if (config && rawPrice !== '') { config.setAttribute('data-base', String(price)); }

        var slugInput = doc.querySelector('form[data-config] input[name="slug"]');
        var slug = get('slug') || slugify(name);
        if (slugInput && slug) { slugInput.value = slug; }

        var eta = get('eta');
        if (eta) { setText(doc, '.order-card .eta span', eta); }

        var unit = get('unit');
        if (unit) {
            Array.prototype.forEach.call(doc.querySelectorAll('.cfg-step h3'), function (h) {
                if (/^Jumlah\b/.test(h.textContent.trim())) { h.textContent = 'Jumlah (' + unit + ')'; }
            });
        }

        if (name) {
            doc.title = name + ' | ' + (doc.title.split('|').pop() || '').trim();
        }
    }

    function patchBannerPreview(doc) {
        var slides = doc.querySelectorAll('.banner-slide');
        if (!slides.length) { return; }

        var recordID = page.getAttribute('data-record-id') || '';
        var slide = recordID ? doc.querySelector('.banner-slide[data-banner-id="' + recordID + '"]') : null;
        if (!slide) { slide = slides[0]; }

        /* Tampilkan hanya banner yang sedang diubah agar tidak tertukar
           dengan banner lain pada slider beranda. */
        Array.prototype.forEach.call(slides, function (item) {
            item.style.display = item === slide ? '' : 'none';
        });
        var track = doc.querySelector('.slider-track');
        if (track) { track.scrollLeft = 0; }

        var root = doc.querySelector('[data-banner]');
        if (root) {
            try {
                var stop = doc.createEvent('Event');
                stop.initEvent('pointerdown', true, true);
                root.dispatchEvent(stop);
            } catch (e) { /* abaikan */ }
            root.removeAttribute('data-banner');
        }

        var eyebrow = get('eyebrow');
        var title = get('title');
        var text = get('text');

        var eyebrowEl = slide.querySelector('.banner-eyebrow');
        if (eyebrow && eyebrowEl) {
            eyebrowEl.textContent = eyebrow;
        } else if (eyebrow) {
            eyebrowEl = doc.createElement('span');
            eyebrowEl.className = 'banner-eyebrow';
            eyebrowEl.textContent = eyebrow;
            var copy = slide.querySelector('.banner-copy');
            if (copy) { copy.insertBefore(eyebrowEl, copy.firstChild); }
        } else if (eyebrowEl) {
            eyebrowEl.remove();
        }

        setText(slide, '.banner-copy h2', title);
        setText(slide, '.banner-copy p', text);

        /* Media & layout per perangkat, susunannya sama dengan resources/views/pages/home.blade.php. */
        var views = { desktop: bannerDisplay('desktop'), tablet: bannerDisplay('tablet'), mobile: bannerDisplay('mobile') };
        var fallbackImage = page.getAttribute('data-image-fallback') || '';
        Array.prototype.slice.call(slide.classList).forEach(function (name) {
            if (/^banner-(layout|tablet-layout|mobile-layout|media-desktop|media-tablet|media-mobile)-|^banner-(mobile-)?image-(left|right)$|^banner-has-mobile-image$/.test(name)) {
                slide.classList.remove(name);
            }
        });
        var position = get('image_position') === 'left' ? 'left' : 'right';
        ['desktop', 'tablet', 'mobile'].forEach(function (device) {
            var prefix = device === 'desktop' ? 'banner-layout-' : 'banner-' + device + '-layout-';
            slide.classList.add(prefix + views[device].layout, 'banner-media-' + device + '-' + views[device].media);
        });
        slide.classList.add('banner-image-' + position, 'banner-mobile-image-' + position);
        if (views.mobile.media === 'image' && views.mobile.own) { slide.classList.add('banner-has-mobile-image'); }

        var art = slide.querySelector('.banner-art');
        if (art) {
            var alt = get('image_alt') || title || '';
            var imageLink = get('image_link');
            var imageViews = {};
            var videoGroups = {};
            ['desktop', 'tablet', 'mobile'].forEach(function (device) {
                var view = views[device];
                if (view.media === 'image') { imageViews[device] = view; }
                else { (videoGroups[view.src] = videoGroups[view.src] || []).push(device); }
            });
            var baseImage = views.desktop.media === 'image' ? views.desktop.src
                : ((imageViews.tablet || imageViews.mobile || {}).src || '');
            var html = '';
            if (Object.keys(imageViews).length) {
                html += '<picture>';
                if (imageViews.mobile && imageViews.mobile.src !== baseImage) {
                    html += '<source media="(max-width: 767px)" srcset="' + esc(imageViews.mobile.src || fallbackImage) + '">';
                }
                if (imageViews.tablet && imageViews.tablet.src !== baseImage) {
                    html += '<source media="(min-width: 768px) and (max-width: 991px)" srcset="' + esc(imageViews.tablet.src || fallbackImage) + '">';
                }
                html += '<img src="' + esc(baseImage || fallbackImage) + '" alt="' + esc(alt) + '" width="800" height="600"></picture>';
            }
            Object.keys(videoGroups).forEach(function (src) {
                html += '<video class="banner-video ' + videoGroups[src].map(function (d) { return 'on-' + d; }).join(' ')
                    + '" src="' + esc(src) + '" muted loop playsinline aria-label="' + esc(alt) + '"></video>';
            });
            var tag = imageLink ? 'a' : 'div';
            art.innerHTML = '<' + tag + ' class="banner-art-link"' + (imageLink ? ' href="' + esc(imageLink) + '"' : '') + '>' + html + '</' + tag + '>';
            Array.prototype.forEach.call(art.querySelectorAll('video'), function (video) {
                video.muted = true;
                if (doc.defaultView.getComputedStyle(video).display === 'none') { return; }
                var playing = video.play();
                if (playing && playing.catch) { playing.catch(function () { /* abaikan */ }); }
            });
        }

        /* Gambar latar card: file baru/tersimpan, cara tampil, skala, dan transparansi
           (kelas sama dengan Banner::backgroundClasses()). */
        var bgWrapper = document.querySelector('[data-field-name="background_image"] [data-image-field]');
        var bgUrl = (bgWrapper && bgWrapper.getAttribute('data-object-url')) || (get('background_image') ? currentImage('background_image') : '');
        slide.classList.remove('has-banner-background', 'banner-bg-repeat', 'banner-bg-single', 'banner-bg-fit', 'banner-bg-fill',
            'banner-bg-repeat-both', 'banner-bg-repeat-x', 'banner-bg-repeat-y');
        slide.style.removeProperty('--banner-bg-opacity');
        slide.style.removeProperty('--banner-bg-scale');
        if (bgUrl) {
            var bgMode = get('background_mode') || 'fit';
            slide.classList.add('has-banner-background', 'banner-bg-' + bgMode);
            if (bgMode === 'repeat') {
                slide.classList.add('banner-bg-repeat-' + (get('background_repeat') || 'both'));
                slide.style.setProperty('--banner-bg-scale', (get('background_scale') || 50) + '%');
            }
            slide.style.setProperty('--banner-background-image', 'url("' + bgUrl + '")');
            var bgOpacity = parseInt(get('background_opacity'), 10);
            if (!isNaN(bgOpacity) && bgOpacity < 100) { slide.style.setProperty('--banner-bg-opacity', String(bgOpacity / 100)); }
        } else {
            slide.style.removeProperty('--banner-background-image');
        }

        var backgroundColor = get('background_color');
        var validBackground = /^#[0-9a-f]{6}$/i.test(backgroundColor);
        slide.classList.toggle('banner-has-background', validBackground);
        /* Rumus kecerahan sama dengan Banner::hasLightBackground(). */
        var channels = validBackground ? [1, 3, 5].map(function (start) {
            var value = parseInt(backgroundColor.substr(start, 2), 16) / 255;
            return value <= 0.04045 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
        }) : [0, 0, 0];
        slide.classList.toggle('banner-bg-light', 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2] > 0.3);
        if (backgroundColor) { slide.style.setProperty('--banner-background', backgroundColor); }
        else { slide.style.removeProperty('--banner-background'); }


        var cta = get('cta_label'), ctaUrl = get('cta_url');
        var button = slide.querySelector('.banner-copy .btn');
        if (cta && ctaUrl) {
            if (!button) {
                button = doc.createElement('a');
                button.className = 'btn btn-brand btn-lg';
                slide.querySelector('.banner-copy').appendChild(button);
            }
            button.href = ctaUrl;
            button.textContent = cta + ' ';
            var arrow = doc.createElement('i');
            arrow.setAttribute('data-lucide', 'arrow-right');
            arrow.className = 'i';
            button.appendChild(arrow);
        } else if (button) {
            button.remove();
        }
    }

    function syncPreviewFrame() {
        if (!previewFrame) { return; }
        var src = previewFrame.getAttribute('src');
        if (!src || src === 'about:blank') { return; }

        if (previewLoading) { previewLoading.hidden = true; }
        if (previewOffline) { previewOffline.hidden = true; }

        var doc = null;
        try { doc = previewFrame.contentDocument; } catch (e) { doc = null; }

        if (!doc || !doc.body) {
            if (previewOffline) { previewOffline.hidden = false; }
            return;
        }

        previewReady = true;

        try {
            var kind = page.getAttribute('data-preview-kind') || 'generic';
            if (kind === 'service') { patchServicePreview(doc); }
            if (kind === 'banner') { patchBannerPreview(doc); }
            if (previewFrame.contentWindow) { previewFrame.contentWindow.scrollTo(0, 0); }
        } catch (e) {
            // Halaman tetap tampil apa adanya bila penyesuaian isian gagal.
        }
    }

    function setDevice(device) {
        if (!deviceFrame) { return; }
        deviceFrame.setAttribute('data-device', device);
        deviceButtons.forEach(function (button) {
            var active = button.getAttribute('data-device') === device;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        if (deviceSize) {
            deviceSize.textContent = device === 'mobile' ? 'Mobile · 390px' : (device === 'tablet' ? 'Tablet · 768px' : 'Desktop');
        }
    }

    function watchPreview(target) {
        window.clearInterval(previewTimer);
        var tries = 0;

        previewTimer = window.setInterval(function () {
            tries += 1;
            var doc = null;
            try { doc = previewFrame.contentDocument; } catch (e) { doc = null; }

            var loaded = false;
            try {
                // Abaikan garis miring di akhir: route('home') tanpa "/", browser menambahkannya.
                var sameUrl = doc && doc.location && doc.location.href.replace(/\/+$/, '') === target.replace(/\/+$/, '');
                loaded = sameUrl && doc.readyState !== 'loading';
            } catch (e) {
                loaded = false;
            }

            if (loaded) {
                window.clearInterval(previewTimer);
                syncPreviewFrame();
            } else if (tries > 80) {
                window.clearInterval(previewTimer);
                if (previewLoading) { previewLoading.hidden = true; }
                if (previewOffline) { previewOffline.hidden = false; }
            }
        }, 100);
    }

    function loadPreview(force) {
        if (!previewFrame) { return; }

        var target = page.getAttribute('data-preview-url') || '';
        if (!target) {
            previewFrame.hidden = true;
            if (previewLoading) { previewLoading.hidden = true; }
            if (previewOffline) { previewOffline.hidden = false; }
            return;
        }

        previewFrame.hidden = false;
        if (previewOffline) { previewOffline.hidden = true; }
        if (previewUrlLabel) { previewUrlLabel.textContent = target.replace(/^https?:\/\//i, ''); }

        var current = previewFrame.getAttribute('src');
        if (!force && current === target) {
            if (previewReady) { syncPreviewFrame(); }
            return;
        }

        previewReady = false;
        if (previewLoading) { previewLoading.hidden = false; }

        if (current === target) {
            try {
                previewFrame.contentWindow.location.reload();
            } catch (e) {
                previewFrame.setAttribute('src', target);
            }
        } else {
            previewFrame.setAttribute('src', target);
        }

        watchPreview(target);
    }

    function openPreview(trigger) {
        if (!previewModal) { return; }
        previewTrigger = trigger || document.activeElement;

        previewModal.hidden = false;
        document.body.style.overflow = 'hidden';
        // Pratinjau dibuka sesuai tab perangkat yang sedang diatur.
        var deviceTabs = document.querySelector('[data-tabs-root]');
        var activeDevice = deviceTabs ? deviceTabs.getAttribute('data-active-tab') : '';
        setDevice(['desktop', 'tablet', 'mobile'].indexOf(activeDevice) !== -1 ? activeDevice : 'desktop');
        loadPreview(false);

        if (window.lucide) { window.lucide.createIcons(); }
        var close = $('.crud-modal-close', previewModal);
        if (close) { close.focus(); }
    }

    function closePreview() {
        if (!previewModal || previewModal.hidden) { return; }
        previewModal.hidden = true;
        document.body.style.overflow = '';
        window.clearInterval(previewTimer);
        if (previewTrigger && previewTrigger.focus) { previewTrigger.focus(); }
    }

    if (previewModal) {
        if (previewFrame) {
            previewFrame.addEventListener('load', syncPreviewFrame);
        }

        $$('[data-open-preview]').forEach(function (button) {
            button.addEventListener('click', function () { openPreview(button); });
        });

        $$('[data-close-preview]', previewModal).forEach(function (el) {
            el.addEventListener('click', closePreview);
        });

        $$('[data-reload-preview]', previewModal).forEach(function (button) {
            button.addEventListener('click', function () { loadPreview(true); });
        });

        deviceButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                setDevice(button.getAttribute('data-device'));
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !previewModal.hidden) { closePreview(); }
        });
    }

    /* ---------- Slug: mode Otomatis (teks saja) / Manual (ikon pensil) ---------- */
    $$('[data-slug-mode]').forEach(function (wrapper) {
        var input = $('[data-slug-input]', wrapper);
        var text = $('[data-slug-text]', wrapper);
        var autoBox = $('[data-slug-auto]', wrapper);
        var inputWrap = $('[data-slug-inputwrap]', wrapper);
        var buttons = $$('[data-slug-set]', wrapper);
        var pencil = $('[data-slug-pencil]', wrapper);
        var nameInput = document.querySelector('[data-field-name="name"] input, [data-field-name="title"] input');
        var initialName = nameInput ? nameInput.value.trim() : '';
        var currentSlug = wrapper.getAttribute('data-current-slug') || '';
        var prefix = wrapper.getAttribute('data-slug-prefix') || '/';
        var mode = 'auto';

        function displaySlug() {
            var name = nameInput ? nameInput.value.trim() : '';
            if (currentSlug && name === initialName) { return currentSlug; }
            return slugify(name);
        }
        function syncAuto() {
            var slug = displaySlug();
            if (text) { text.textContent = slug ? prefix + slug : '—'; }
            if (input) {
                input.value = (currentSlug && nameInput && nameInput.value.trim() === initialName) ? currentSlug : '';
            }
        }
        function setMode(next) {
            mode = next;
            buttons.forEach(function (button) {
                var active = button.getAttribute('data-slug-set') === mode;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            if (mode === 'auto') {
                if (inputWrap) { inputWrap.hidden = true; }
                if (autoBox) { autoBox.hidden = false; }
                syncAuto();
            } else {
                if (autoBox) { autoBox.hidden = true; }
                if (inputWrap) { inputWrap.hidden = false; }
                if (input) {
                    if (!input.value) { input.value = displaySlug(); }
                    input.focus();
                    if (input.select) { input.select(); }
                }
            }
        }

        buttons.forEach(function (button) {
            button.addEventListener('click', function () { setMode(button.getAttribute('data-slug-set')); });
        });
        if (pencil) { pencil.addEventListener('click', function () { setMode('manual'); }); }
        if (nameInput) {
            nameInput.addEventListener('input', function () { if (mode === 'auto') { syncAuto(); } });
        }
        syncAuto();
    });

    /* ---------- Pemilih ikon Lucide (form kategori) ---------- */
    function lucideKnown(name) {
        if (!window.lucide || !window.lucide.icons) { return true; }
        var pascal = name.split('-').map(function (part) { return part.charAt(0).toUpperCase() + part.slice(1); }).join('');
        return !!window.lucide.icons[pascal];
    }
    $$('[data-icon-field]').forEach(function (wrapper) {
        var input = $('[data-icon-input]', wrapper);
        var preview = $('[data-icon-preview]', wrapper);
        var error = $('[data-icon-error]', wrapper);
        var picks = $$('[data-icon-pick]', wrapper);

        function render() {
            var name = input.value.trim().toLowerCase();
            var known = !name || lucideKnown(name);
            preview.innerHTML = '<i data-lucide="' + esc(known && name ? name : 'help-circle') + '" class="i"></i>';
            preview.classList.toggle('is-unknown', !known);
            error.hidden = known;
            picks.forEach(function (pick) {
                var on = pick.getAttribute('data-icon-pick') === name;
                pick.classList.toggle('is-active', on);
                pick.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            if (window.lucide) { window.lucide.createIcons(); }
        }

        // Sembunyikan saran yang tidak ada di versi Lucide yang terpasang.
        picks.forEach(function (pick) {
            if (!lucideKnown(pick.getAttribute('data-icon-pick'))) { pick.hidden = true; }
            pick.addEventListener('click', function () {
                input.value = pick.getAttribute('data-icon-pick');
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
        input.addEventListener('input', render);
        render();
    });

    /* ---------- Kategori searchable (combobox) ---------- */
    $$('[data-combobox]').forEach(function (root) {
        var input = $('[data-combo-input]', root);
        var select = $('[data-combo-select]', root);
        var list = $('[data-combo-list]', root);
        var toggle = $('[data-combo-toggle]', root);
        if (!input || !select || !list) { return; }

        var options = Array.prototype.filter.call(select.options, function (o) { return o.value !== ''; });
        if (!select.value && options.length) { select.value = options[0].value; }

        function labelFor(value) {
            for (var i = 0; i < select.options.length; i++) {
                if (select.options[i].value === value) { return select.options[i].textContent.trim(); }
            }
            return '';
        }
        function syncInput() { input.value = labelFor(select.value); }

        function close() {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
        }
        function render(filter) {
            var query = (filter || '').toLowerCase();
            list.innerHTML = '';
            var shown = options.filter(function (o) { return o.textContent.toLowerCase().indexOf(query) > -1; });
            if (!shown.length) {
                var empty = document.createElement('li');
                empty.className = 'crud-combo-empty';
                empty.textContent = 'Tidak ada pilihan yang cocok.';
                list.appendChild(empty);
            }
            shown.forEach(function (option) {
                var li = document.createElement('li');
                var item = document.createElement('button');
                item.type = 'button';
                item.className = 'crud-combo-item' + (option.value === select.value ? ' is-active' : '');
                item.textContent = option.textContent.trim();
                item.addEventListener('click', function () { pick(option.value); });
                li.appendChild(item);
                list.appendChild(li);
            });
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }
        function pick(value) {
            select.value = value;
            syncInput();
            close();
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        input.addEventListener('focus', function () { render(''); });
        input.addEventListener('input', function () { render(input.value); });
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') { close(); }
            if (event.key === 'Enter' && !list.hidden) {
                var first = $('.crud-combo-item', list);
                if (first) { event.preventDefault(); first.click(); }
            }
        });
        if (toggle) {
            toggle.addEventListener('click', function () {
                if (list.hidden) { render(''); input.focus(); } else { close(); }
            });
        }
        document.addEventListener('click', function (event) {
            if (!root.contains(event.target)) { close(); }
        });

        syncInput();
    });

    /* ---------- Tautan pemesanan: Default / Link internal / Tautan lain ---------- */
    $$('[data-link-mode]').forEach(function (wrapper) {
        var hidden = $('[data-link-value]', wrapper);
        var internal = $('[data-link-internal]', wrapper);
        var external = $('[data-link-external]', wrapper);
        var externalError = $('[data-link-error]', wrapper);
        var buttons = $$('[data-link-set]', wrapper);
        var panels = $$('[data-link-panel]', wrapper);
        var current = wrapper.getAttribute('data-current-link') || '';
        var mode = 'default';

        function checkExternal() {
            var value = external ? external.value.trim() : '';
            var valid = value === '' || /^https:\/\//i.test(value);
            if (external) { external.classList.toggle('is-invalid', !valid); }
            if (externalError) { externalError.hidden = valid; }
            return valid;
        }
        function setMode(next) {
            mode = next;
            buttons.forEach(function (button) {
                var active = button.getAttribute('data-link-set') === mode;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            panels.forEach(function (panel) {
                panel.hidden = panel.getAttribute('data-link-panel') !== mode;
            });
            if (hidden) {
                if (mode === 'default') { hidden.value = ''; }
                if (mode === 'internal') { hidden.value = internal ? internal.value : ''; }
                if (mode === 'external') { hidden.value = external ? external.value.trim() : ''; }
            }
            if (mode === 'external') { checkExternal(); }
        }

        buttons.forEach(function (button) {
            button.addEventListener('click', function () { setMode(button.getAttribute('data-link-set')); });
        });
        if (internal) {
            internal.addEventListener('change', function () {
                if (mode === 'internal' && hidden) { hidden.value = internal.value; }
            });
        }
        if (external) {
            external.addEventListener('input', function () {
                if (mode === 'external' && hidden) { hidden.value = external.value.trim(); }
                checkExternal();
            });
        }

        if (current.charAt(0) === '/') {
            if (internal) {
                var exists = Array.prototype.some.call(internal.options, function (o) { return o.value === current; });
                if (!exists) {
                    var option = document.createElement('option');
                    option.value = current;
                    option.textContent = current + ' (tersimpan saat ini)';
                    internal.appendChild(option);
                }
                internal.value = current;
            }
            setMode('internal');
        } else if (/^https?:\/\//i.test(current)) {
            if (external) { external.value = current; }
            setMode('external');
        } else {
            setMode('default');
        }
    });

    /* ---------- Tombol view detail: isi modal dari isian formulir saat ini ---------- */
    function parseJsonField(name, fallback) {
        var value = get(name);
        if (!value) { return fallback; }
        try { var parsed = JSON.parse(value); return parsed == null ? fallback : parsed; } catch (e) { return fallback; }
    }

    function formDetailImage() {
        var field = document.querySelector('[data-field-name="image"]');
        var wrapper = field ? $('[data-image-field]', field) : null;
        var objectUrl = wrapper ? wrapper.getAttribute('data-object-url') : '';
        if (objectUrl) { return objectUrl; }
        var path = get('image');
        if (!path) { return null; }
        if (/^(https?:)?\/\//i.test(path) || path.charAt(0) === '/') { return path; }
        return (page.getAttribute('data-image-base') || '') + path.replace(/^\/+/, '');
    }

    function buildFormDetail() {
        var name = get('name') || '';
        var variants = parseJsonField('variants', []);
        var optionGroups = [];
        var pricing = parseJsonField('pricing', []);
        if (!pricing.length) { pricing = recordPricingRows(); }
        if (variants && Array.isArray(variants.dimensions) && Array.isArray(variants.combinations)) {
            optionGroups = variants.dimensions;
            pricing = variants.combinations.map(function (combination) {
                var parts = [];
                variants.dimensions.forEach(function (dimension) {
                    var value = combination.values ? combination.values[dimension.label] : '';
                    if (value) { parts.push(dimension.label + ': ' + value); }
                });
                return { spec: parts.join(' · '), unit: get('unit') || '', price: combination.price, note: combination.note || '' };
            });
        } else {
            var legacyOptions = parseJsonField('options', []);
            if (Array.isArray(legacyOptions)) { optionGroups = legacyOptions; }
        }

        var relatedSlugs = parseJsonField('related', []);
        var related = (Array.isArray(relatedSlugs) ? relatedSlugs : []).map(function (slug) {
            return { slug: slug, name: slug };
        });

        var metaValues = $$('.crud-side-meta dd');
        var recordId = page.getAttribute('data-record-id') || '';
        var previewUrl = page.getAttribute('data-preview-url') || '';
        var savedActive = recordId && previewUrl.indexOf('/layanan/') > -1;

        return {
            name: name || 'Detail',
            slug: get('slug') || slugify(name),
            category: selectedText('category_id'),
            image: formDetailImage(),
            image_alt: get('image_alt'),
            price_from: parseInt(get('price_from') || '0', 10) || 0,
            unit: get('unit'),
            eta: get('eta'),
            weight_gram: parseInt(get('weight_gram') || '0', 10) || 0,
            is_active: get('is_active') === true,
            featured: get('featured') === true,
            short: get('short'),
            description: get('description'),
            link: get('link'),
            specs: parseJsonField('specs', []),
            pricing: Array.isArray(pricing) ? pricing : [],
            option_groups: optionGroups,
            faqs: parseJsonField('faqs', []),
            related: related,
            sort: null,
            created_at: metaValues[0] ? metaValues[0].textContent.trim() : null,
            updated_at: metaValues[1] ? metaValues[1].textContent.trim() : null,
            edit_url: null,
            public_url: savedActive ? previewUrl : null,
            preview_url: recordId && previewUrl.indexOf('/preview') > -1 ? previewUrl : null
        };
    }

    var detailFormButton = $('[data-open-detail]');
    if (detailFormButton) {
        detailFormButton.addEventListener('click', function () {
            if (window.__crudOpenDetailData) {
                window.__crudOpenDetailData(buildFormDetail(), detailFormButton);
            }
        });
    }

    function recordPricingRows() {
        var holder = document.querySelector('[data-record-pricing]');
        if (!holder) { return []; }
        try {
            var parsed = JSON.parse(holder.getAttribute('data-record-pricing') || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) { return []; }
    }

    /* ---------- Harga mulai otomatis dari varian termurah (form layanan) ---------- */
    var priceFromField = document.querySelector('[data-field-name="price_from"]');
    var priceFromInput = priceFromField ? priceFromField.querySelector('input[name="price_from"]') : null;
    if (priceFromInput && document.querySelector('[data-field-name="variants"]')) {
        var priceFromNote = document.createElement('p');
        priceFromNote.className = 'crud-auto-note';
        priceFromNote.hidden = true;
        priceFromInput.insertAdjacentElement('afterend', priceFromNote);
        var manualPriceFrom = priceFromInput.value;

        // Sama dengan ServiceController::normalizeFormData(): termurah dari kombinasi yang harganya > 0.
        var syncPriceFrom = function () {
            var variants = parseJsonField('variants', []);
            var prices = variants && Array.isArray(variants.combinations)
                ? variants.combinations.map(function (c) { return parseInt(c.price, 10) || 0; }).filter(function (p) { return p > 0; })
                : [];
            var locked = prices.length > 0;
            if (locked) {
                priceFromInput.readOnly = true; // kunci dulu agar angka otomatis tidak dianggap isian manual
                var cheapest = String(Math.min.apply(null, prices));
                if (priceFromInput.value !== cheapest) {
                    priceFromInput.value = cheapest;
                    priceFromInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
                priceFromNote.innerHTML = '';
                var icon = document.createElement('i');
                icon.setAttribute('data-lucide', 'lock');
                icon.className = 'i';
                priceFromNote.append(icon, document.createTextNode(' Otomatis dari harga varian termurah. Ubah harga di tabel varian di bawah.'));
                if (window.lucide) { window.lucide.createIcons(); }
            } else if (priceFromInput.readOnly) {
                priceFromInput.value = manualPriceFrom;
            }
            if (!locked) { manualPriceFrom = priceFromInput.value; }
            priceFromInput.readOnly = locked;
            priceFromField.classList.toggle('is-auto', locked);
            priceFromNote.hidden = !locked;
        };

        if (form) {
            form.addEventListener('input', function (event) {
                if (event.target !== priceFromInput) { syncPriceFrom(); }
                else if (!priceFromInput.readOnly) { manualPriceFrom = priceFromInput.value; }
            });
            form.addEventListener('change', syncPriceFrom);
            form.addEventListener('click', function () { window.setTimeout(syncPriceFrom, 0); });
        }
        syncPriceFrom();
    }

    /* ---------- Peringatan konsistensi harga: tabel tampilan vs hitungan keranjang ---------- */
    var priceAlert = $('[data-price-alert]');
    if (priceAlert) {
        function uniqueSorted(values) {
            return Array.from(new Set(values)).sort(function (a, b) { return a - b; });
        }
        function legacyComputedPrices(base) {
            var wrapper = document.querySelector('[data-json-editor="variants"]');
            var legacy = [];
            try { legacy = JSON.parse(wrapper ? wrapper.getAttribute('data-json-legacy-options') || '[]' : '[]'); } catch (e) { legacy = []; }
            if (!Array.isArray(legacy) || !legacy.length) { return null; }

            var combos = [base];
            for (var g = 0; g < legacy.length; g++) {
                var group = legacy[g];
                var choices = Array.isArray(group.choices) ? group.choices : [];
                if (!choices.length) { return null; }
                var next = [];
                combos.forEach(function (subtotal) {
                    choices.forEach(function (choice) {
                        var delta = group.prices && group.prices[choice] != null ? parseInt(group.prices[choice], 10) || 0 : 0;
                        next.push(subtotal + delta);
                    });
                });
                combos = next;
                if (combos.length > 500) { break; }
            }
            return uniqueSorted(combos);
        }

        function updatePriceAlert() {
            var base = parseInt(get('price_from') || '0', 10) || 0;
            var variants = parseJsonField('variants', []);
            var pricing = parseJsonField('pricing', []);
            if (!pricing.length) { pricing = recordPricingRows(); }
            var manualRows = Array.isArray(pricing) ? pricing.filter(function (r) { return r && parseInt(r.price, 10) > 0; }) : [];
            var variantPrices = variants && Array.isArray(variants.combinations)
                ? variants.combinations.map(function (c) { return parseInt(c.price, 10) || 0; }).filter(function (p) { return p > 0; })
                : [];
            var messages = [];

            if (variantPrices.length) {
                if (manualRows.length) {
                    messages.push('Layanan ini memakai varian. Tabel harga manual lama tidak dipakai di halaman maupun keranjang — hapus/abaikan data tabel manual tersebut agar tidak membingungkan.');
                }
                var unpriced = variants.combinations.filter(function (c) { return !(parseInt(c.price, 10) > 0); }).length;
                if (unpriced) {
                    messages.push(unpriced + ' kombinasi varian belum diberi harga (Rp 0). Kombinasi ini tidak dihitung sebagai harga mulai, tetapi pembeli tetap bisa memilihnya dengan harga Rp 0 — isi harganya sebelum disimpan.');
                }
            } else if (manualRows.length) {
                var rowPrices = uniqueSorted(manualRows.map(function (r) { return parseInt(r.price, 10) || 0; }));
                var computed = legacyComputedPrices(base);
                if (computed) {
                    var mismatch = rowPrices.filter(function (p) { return computed.indexOf(p) === -1; });
                    if (mismatch.length) {
                        messages.push(
                            'Harga di tabel harga manual (' + mismatch.map(rupiah).join(', ') + ') tidak ada dalam hitungan keranjang dari pilihan pelanggan (' +
                            rupiah(computed[0]) + '–' + rupiah(computed[computed.length - 1]) +
                            '). Pelanggan akan ditagih menurut hitungan pilihan, bukan tabel. Samakan tabel dengan hitungan pilihan, atau buat varian khusus untuk tier jumlah tersebut.'
                        );
                    }
                } else {
                    var different = rowPrices.filter(function (p) { return p !== base; });
                    if (different.length) {
                        messages.push(
                            'Tabel harga memuat harga selain harga mulai ' + rupiah(base) + ', tetapi keranjang menagih flat ' + rupiah(base) +
                            ' untuk semua pilihan. Pelanggan akan ditagih ' + rupiah(base) + ', bukan angka pada tabel.'
                        );
                    }
                }
            }

            var list = $('[data-price-alert-list]', priceAlert);
            list.innerHTML = '';
            messages.forEach(function (message) {
                var li = document.createElement('li');
                li.textContent = message;
                list.appendChild(li);
            });
            priceAlert.hidden = !messages.length;
        }

        if (form) {
            form.addEventListener('input', updatePriceAlert);
            form.addEventListener('change', updatePriceAlert);
            form.addEventListener('click', function () { window.setTimeout(updatePriceAlert, 0); });
        }
        updatePriceAlert();
    }

    /* ---------- Indikator SEO proforma (form layanan) ---------- */
    var seoCard = $('[data-seo-card]');
    if (seoCard) {
        function seoGeneratedTitle(v) {
            if (v.seoTitle) { return v.seoTitle; }
            var parts = [];
            if (v.name) { parts.push(v.name); }
            if (v.city) { parts.push('di ' + v.city); }
            parts.push('Mulai ' + rupiah(v.price) + (v.unit ? '/' + v.unit : ''));
            return parts.join(' - ') + (v.brand ? ' | ' + v.brand : '');
        }
        function seoGeneratedDescription(v) {
            if (v.seoDescription) { return v.seoDescription; }
            return (v.short + ' Mulai ' + rupiah(v.price) + (v.unit ? ' per ' + v.unit : '') + '.').trim();
        }

        function updateSeoIndicator() {
            var variants = parseJsonField('variants', []);
            var pricingRows = parseJsonField('pricing', []);
            if (!pricingRows.length) { pricingRows = recordPricingRows(); }
            var pricingCount = (Array.isArray(pricingRows) ? pricingRows.length : 0)
                + (variants && Array.isArray(variants.combinations) ? variants.combinations.length : 0);
            var specs = parseJsonField('specs', []);
            var faqs = parseJsonField('faqs', []);

            var v = {
                name: (get('name') || '').trim(),
                category: selectedText('category_id'),
                short: (get('short') || '').trim(),
                description: (get('description') || '').trim(),
                slug: (get('slug') || '').trim() || slugify(get('name') || ''),
                image: formDetailImage(),
                imageAlt: (get('image_alt') || '').trim(),
                price: parseInt(get('price_from') || '0', 10) || 0,
                unit: (get('unit') || '').trim(),
                eta: (get('eta') || '').trim(),
                active: get('is_active') === true,
                seoTitle: (get('seo_title') || '').trim(),
                seoDescription: (get('seo_description') || '').trim(),
                brand: page.getAttribute('data-brand') || '',
                city: page.getAttribute('data-seo-city') || ''
            };

            var title = seoGeneratedTitle(v);
            var description = seoGeneratedDescription(v);

            var checks = [
                { label: 'Nama layanan terisi', ok: !!v.name },
                { label: 'Kategori dipilih', ok: !!v.category },
                { label: 'Ringkasan singkat cukup jelas', ok: v.short.length >= 30, warn: v.short.length > 0 },
                { label: 'Deskripsi lengkap terisi', ok: v.description.length >= 50, warn: v.description.length > 0 },
                { label: 'Gambar dan teks alternatif terisi', ok: !!v.image && !!v.imageAlt, warn: !!v.image || !!v.imageAlt },
                { label: 'Harga mulai dan satuan terisi', ok: v.price > 0 && !!v.unit, warn: v.price > 0 || !!v.unit },
                { label: 'Estimasi selesai terisi', ok: !!v.eta },
                { label: 'Spesifikasi terisi', ok: Array.isArray(specs) && specs.length > 0 },
                { label: 'Daftar harga atau varian terisi', ok: pricingCount > 0 },
                { label: 'FAQ terisi', ok: Array.isArray(faqs) && faqs.length > 0 },
                {
                    label: 'Judul SEO ideal (30–60 karakter)',
                    ok: title.length >= 30 && title.length <= 60,
                    warn: title.length > 0
                },
                {
                    label: 'Deskripsi SEO ideal (120–160 karakter)',
                    ok: description.length >= 120 && description.length <= 160,
                    warn: description.length > 30
                },
                { label: 'Aktif agar bisa terindeks Google', ok: v.active }
            ];

            var passed = checks.filter(function (c) { return c.ok; }).length;
            var score = checks.length ? Math.round((passed / checks.length) * 100) : 0;

            var ring = $('[data-seo-ring]', seoCard);
            if (ring) { ring.style.setProperty('--pct', score); }
            var percent = $('[data-seo-percent]', seoCard);
            if (percent) { percent.textContent = score + '%'; }
            var label = $('[data-seo-label]', seoCard);
            if (label) {
                label.textContent = score >= 85 ? 'Sangat baik' : score >= 70 ? 'Baik' : score >= 50 ? 'Cukup' : 'Perlu dilengkapi';
            }
            var summary = $('[data-seo-summary]', seoCard);
            if (summary) { summary.textContent = passed + ' dari ' + checks.length + ' indikator terpenuhi.'; }

            var list = $('[data-seo-list]', seoCard);
            list.innerHTML = '';
            checks.forEach(function (check) {
                var li = document.createElement('li');
                li.className = check.ok ? 'is-ok' : check.warn ? 'is-warn' : 'is-missing';
                var icon = document.createElement('span');
                icon.className = 'crud-seo-ico';
                var i = document.createElement('i');
                i.setAttribute('data-lucide', check.ok ? 'check' : check.warn ? 'alert-triangle' : 'x');
                i.className = 'i';
                icon.appendChild(i);
                var text = document.createElement('span');
                text.textContent = check.label;
                li.append(icon, text);
                list.appendChild(li);
            });

            var snippetUrl = $('[data-seo-snippet-url]', seoCard);
            if (snippetUrl) {
                snippetUrl.textContent = window.location.hostname + ' › layanan › ' + (v.slug || '…');
            }
            var snippetTitle = $('[data-seo-snippet-title]', seoCard);
            if (snippetTitle) { snippetTitle.textContent = title || 'Judul layanan…'; }
            var snippetDesc = $('[data-seo-snippet-desc]', seoCard);
            if (snippetDesc) { snippetDesc.textContent = description || 'Deskripsi layanan…'; }
            var titleCount = $('[data-seo-title-count]', seoCard);
            if (titleCount) {
                titleCount.textContent = 'Judul: ' + title.length + '/60';
                titleCount.classList.toggle('is-warn', title.length > 60);
            }
            var descCount = $('[data-seo-desc-count]', seoCard);
            if (descCount) {
                descCount.textContent = 'Deskripsi: ' + description.length + '/160';
                descCount.classList.toggle('is-warn', description.length > 160);
            }

            if (window.lucide) { window.lucide.createIcons(); }
        }

        if (form) {
            form.addEventListener('input', updateSeoIndicator);
            form.addEventListener('change', updateSeoIndicator);
        }
        updateSeoIndicator();
    }

    /* Isi card indikator SEO: skor, label, dan daftar pemeriksaan (ok / perlu dicek / belum). */
    function renderSeoChecks(card, checks) {
        var passed = checks.filter(function (c) { return c.ok; }).length;
        var score = Math.round((passed / checks.length) * 100);
        $('[data-seo-ring]', card).style.setProperty('--pct', score);
        $('[data-seo-percent]', card).textContent = score + '%';
        $('[data-seo-label]', card).textContent = score >= 85 ? 'Sangat baik' : score >= 70 ? 'Baik' : score >= 50 ? 'Cukup' : 'Perlu dilengkapi';
        $('[data-seo-summary]', card).textContent = passed + ' dari ' + checks.length + ' indikator terpenuhi.';
        var list = $('[data-seo-list]', card);
        list.innerHTML = '';
        checks.forEach(function (check) {
            var state = check.ok ? 'ok' : check.warn ? 'warn' : 'missing';
            var li = document.createElement('li');
            li.className = 'is-' + state;
            li.innerHTML = '<span class="crud-seo-ico"><i data-lucide="' + (state === 'ok' ? 'check' : state === 'warn' ? 'alert-triangle' : 'x') + '" class="i"></i></span>';
            var text = document.createElement('span');
            text.textContent = check.label;
            if (check.hint && !check.ok) {
                var hint = document.createElement('small');
                hint.textContent = check.hint;
                text.appendChild(hint);
            }
            li.appendChild(text);
            list.appendChild(li);
        });
        if (window.lucide) { window.lucide.createIcons(); }
    }

    /* ---------- Indikator SEO kategori ---------- */
    var categorySeoCard = $('[data-category-seo-card]');
    if (categorySeoCard) {
        var seoMeta = {};
        try { seoMeta = JSON.parse(page.getAttribute('data-seo-meta') || '{}'); } catch (e) { seoMeta = {}; }

        var updateCategorySeo = function () {
            var name = (get('name') || '').trim();
            var slug = (get('slug') || '').trim() || slugify(name);
            var description = (get('description') || '').trim().replace(/\s+/g, ' ');
            var city = page.getAttribute('data-seo-city') || '';
            var brand = page.getAttribute('data-brand') || '';
            var icon = (get('icon') || '').trim();
            var hasImage = !!fieldImageUrl('image');
            var services = parseInt(seoMeta.activeServices, 10) || 0;

            // Sama dengan Category::seoTitle() / seoDescription().
            var title = (get('seo_title') || '').trim() || (name + (city ? ' di ' + city : '') + (brand ? ' | ' + brand : ''));
            var desc = (get('seo_description') || '').trim();
            if (!desc && description) { desc = description.length > 157 ? description.slice(0, 157).replace(/\s+$/, '') + '...' : description; }
            if (!desc) { desc = 'Pilihan layanan ' + name + (brand ? ' di ' + brand : '') + '. Cek harga dan pesan langsung lewat WhatsApp.'; }

            renderSeoChecks(categorySeoCard, [
                { label: 'Nama kategori jelas (3–60 karakter)', ok: name.length >= 3 && name.length <= 60, warn: name.length > 0 },
                { label: 'Slug ringkas dan rapi', ok: /^[a-z0-9]+(-[a-z0-9]+)*$/.test(slug) && slug.length <= 50, warn: !!slug,
                    hint: 'Huruf kecil, angka, dan tanda hubung; maksimal 50 karakter.' },
                { label: 'Deskripsi kategori cukup jelas', ok: description.length >= 80, warn: description.length > 0,
                    hint: 'Minimal 80 karakter; tampil di halaman kategori.' },
                { label: 'Gambar kategori diunggah', ok: hasImage, warn: !hasImage && services > 0,
                    hint: 'Tanpa gambar, beranda memakai gambar layanan pertama.' },
                { label: 'Ikon valid', ok: !!icon && lucideKnown(icon) },
                { label: 'Judul SEO ideal (30–60 karakter)', ok: title.length >= 30 && title.length <= 60, warn: title.length > 0,
                    hint: 'Saat ini ' + title.length + ' karakter.' },
                { label: 'Deskripsi SEO ideal (120–160 karakter)', ok: desc.length >= 120 && desc.length <= 160, warn: desc.length > 30,
                    hint: 'Saat ini ' + desc.length + ' karakter.' },
                { label: 'Punya layanan aktif', ok: services > 0,
                    hint: 'Halaman kategori kosong tidak berguna bagi pengunjung maupun Google.' },
                { label: 'Aktif agar tampil dan terindeks', ok: get('is_active') === true }
            ]);

            $('[data-seo-snippet-url]', categorySeoCard).textContent = window.location.hostname + ' › layanan › ' + (slug || '…');
            $('[data-seo-snippet-title]', categorySeoCard).textContent = title || 'Judul kategori…';
            $('[data-seo-snippet-desc]', categorySeoCard).textContent = desc;
            var titleCount = $('[data-seo-title-count]', categorySeoCard);
            titleCount.textContent = 'Judul: ' + title.length + '/60';
            titleCount.classList.toggle('is-warn', title.length > 60);
            var descCount = $('[data-seo-desc-count]', categorySeoCard);
            descCount.textContent = 'Deskripsi: ' + desc.length + '/160';
            descCount.classList.toggle('is-warn', desc.length > 160);
        };

        if (form) {
            form.addEventListener('input', updateCategorySeo);
            form.addEventListener('change', function () { window.setTimeout(updateCategorySeo, 0); });
            form.addEventListener('click', function () { window.setTimeout(updateCategorySeo, 0); });
        }
        updateCategorySeo();
    }

    /* ---------- Indikator SEO banner ---------- */
    var bannerSeoCard = $('[data-banner-seo-card]');
    if (bannerSeoCard) {

        var updateBannerSeo = function () {
            var title = (get('title') || '').trim();
            var text = (get('text') || '').trim();
            var alt = (get('image_alt') || '').trim();
            var keyword = (get('seo_keyword') || '').trim().toLowerCase();
            var desktop = bannerDisplay('desktop');
            var fullImage = desktop.layout === 'image';
            var links = [get('image_link'), get('cta_label') ? get('cta_url') : ''].filter(Boolean);
            var bytes = desktop.src ? fieldBytes(desktop.field) : 0;
            var limit = desktop.media === 'video' ? 5 * 1024 * 1024 : 300 * 1024;
            var has = function (value) { return keyword && value.toLowerCase().indexOf(keyword) !== -1; };

            renderSeoChecks(bannerSeoCard, [
                { label: 'Judul jelas (20–70 karakter)', ok: title.length >= 20 && title.length <= 70, warn: title.length > 0,
                    hint: title.length ? 'Saat ini ' + title.length + ' karakter.' : '' },
                { label: 'Teks pendukung terisi', ok: text.length >= 50, warn: text.length > 0,
                    hint: fullImage ? 'Di mode Gambar penuh teks disembunyikan, tetapi tetap berguna untuk tablet/mobile.' : 'Minimal 50 karakter.' },
                { label: 'Teks alternatif gambar/video (10–125 karakter)', ok: alt.length >= 10 && alt.length <= 125, warn: alt.length > 0,
                    hint: alt.length > 125 ? 'Terlalu panjang; ringkas jadi satu kalimat.' : 'Isi di bagian SEO & Aksesibilitas.' },
                { label: fullImage ? 'Isi gambar penuh dijelaskan di teks alternatif' : 'Teks alternatif tidak sekadar mengulang judul',
                    ok: fullImage ? alt.length >= 40 : (!!alt && alt.toLowerCase() !== title.toLowerCase()), warn: !!alt,
                    hint: fullImage ? 'Tulisan di dalam gambar tidak terbaca Google; jelaskan promonya minimal 40 karakter.' : '' },
                { label: 'Kata kunci utama diisi', ok: !!keyword },
                { label: 'Kata kunci ada di judul', ok: has(title), warn: !keyword ? false : has(text) },
                { label: 'Kata kunci ada di teks alternatif', ok: has(alt) },
                { label: 'Ada tautan ke halaman situs', ok: links.some(function (l) { return /^\/(?!\/)/.test(l); }), warn: links.length > 0,
                    hint: links.length ? 'Tautan ke situs lain tidak menambah nilai SEO situs ini.' : 'Isi tautan tombol atau tautan gambar, diawali /.' },
                { label: desktop.media === 'video' ? 'Ukuran video ringan (≤ 5 MB)' : 'Ukuran gambar ringan (≤ 300 KB)',
                    ok: !!desktop.src && bytes > 0 && bytes <= limit, warn: bytes > limit && bytes <= limit * 2,
                    hint: !desktop.src ? 'Belum ada media desktop.' : bytes ? 'Saat ini ' + formatSize(bytes) + '. File besar memperlambat beranda.' : '' },
                { label: 'Banner aktif', ok: get('is_active') === true }
            ]);
        };

        if (form) {
            form.addEventListener('input', updateBannerSeo);
            form.addEventListener('change', function () { window.setTimeout(updateBannerSeo, 0); });
            form.addEventListener('click', function () { window.setTimeout(updateBannerSeo, 0); });
        }
        updateBannerSeo();
    }

    /* ---------- Status berubah ---------- */
    if (form) {
        form.addEventListener('input', function (event) {
            setDirty(true);
            if (event.target && event.target.matches('[data-required-field] input, [data-required-field] textarea, [data-required-field] select')) {
                updateCompletion();
            }
        });
        form.addEventListener('change', function () { setDirty(true); updateCompletion(); });
        form.addEventListener('submit', function () { setDirty(false); });
    }

    document.addEventListener('input', function (event) {
        if (event.target && event.target.matches('[data-required-field] input, [data-required-field] textarea, [data-required-field] select')) {
            updateCompletion();
        }
    });

    window.addEventListener('beforeunload', function (event) {
        if (!dirty) { return; }
        event.preventDefault();
        event.returnValue = '';
    });

    /* ---------- Inisialisasi ---------- */
    setDirty(false);
    updateCompletion();
})();
