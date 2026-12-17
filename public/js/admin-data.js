document.addEventListener('DOMContentLoaded', () => {
    const configEl = document.getElementById('admin-data-config');
    if (!configEl) return;

    const form = document.getElementById(configEl.dataset.formId);
    const title = document.getElementById(configEl.dataset.titleId);
    const submitBtn = document.getElementById(configEl.dataset.submitId || 'btnSubmit');
    const btnTambah = document.getElementById(configEl.dataset.tambahBtnId);
    const idField = document.getElementById(configEl.dataset.idField);

    const isUserMode = configEl.dataset.mode === 'user';
    const santriMode = configEl.dataset.santriMode || '';
    const roleValue = configEl.dataset.role || '';
    const fieldMap = JSON.parse(configEl.dataset.fieldMap || '{}');

    const initAutocomplete = ({ inputEl, boxEl, hiddenEl, infoEl, list, defaultText, pickText, notFoundText, getMeta, matchFn }) => {
        const byId = new Map();
        list.forEach(item => {
            if (item.id) byId.set(String(item.id), item);
        });
        if (!inputEl || !boxEl) {
            return { byId, reset: () => {}, setById: () => {}, validateSubmit: () => true };
        }

        const renderList = query => {
            const kw = query.trim().toLocaleLowerCase('id');
            if (kw === '') {
                boxEl.innerHTML = '';
                boxEl.style.display = 'none';
                return;
            }
            const matches = list
                .filter(item => matchFn(item, kw))
                .sort((a, b) => {
                    const aStarts = a.nama.toLocaleLowerCase('id').startsWith(kw) ? 0 : 1;
                    const bStarts = b.nama.toLocaleLowerCase('id').startsWith(kw) ? 0 : 1;
                    return aStarts - bStarts || a.nama.localeCompare(b.nama, 'id');
                });

            boxEl.innerHTML = '';
            if (matches.length === 0) {
                const emptyItem = document.createElement('div');
                emptyItem.className = 'list-group-item text-muted small';
                emptyItem.textContent = notFoundText;
                boxEl.appendChild(emptyItem);
                boxEl.style.display = 'block';
                return;
            }

            matches.forEach(itemData => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'list-group-item list-group-item-action py-2 px-3 text-start';

                const nameEl = document.createElement('div');
                nameEl.className = 'fw-semibold';
                nameEl.textContent = itemData.nama;

                const metaEl = document.createElement('small');
                metaEl.className = 'text-muted';
                metaEl.textContent = getMeta(itemData);

                item.appendChild(nameEl);
                item.appendChild(metaEl);
                item.addEventListener('click', () => {
                    inputEl.value = itemData.nama;
                    if (hiddenEl) hiddenEl.value = itemData.id;
                    if (infoEl) {
                        infoEl.textContent = `Terpilih: ${itemData.nama} (${getMeta(itemData)})`;
                        infoEl.className = 'form-text text-success fw-semibold';
                    }
                    boxEl.style.display = 'none';
                });
                boxEl.appendChild(item);
            });
            boxEl.style.display = 'block';
        };

        inputEl.addEventListener('input', () => {
            if (hiddenEl) hiddenEl.value = '';
            if (infoEl) {
                if (inputEl.value.trim() === '') {
                    infoEl.textContent = defaultText;
                    infoEl.className = 'form-text text-muted';
                } else {
                    infoEl.textContent = pickText;
                    infoEl.className = 'form-text text-warning';
                }
            }
            renderList(inputEl.value);
        });

        inputEl.addEventListener('focus', () => {
            if (inputEl.value.trim() !== '' && (!hiddenEl || !hiddenEl.value)) {
                renderList(inputEl.value);
            }
        });

        document.addEventListener('click', e => {
            if (e.target !== inputEl && !boxEl.contains(e.target)) {
                boxEl.style.display = 'none';
            }
        });

        return {
            byId,
            reset: () => {
                if (hiddenEl) hiddenEl.value = '';
                inputEl.value = '';
                boxEl.style.display = 'none';
                if (infoEl) {
                    infoEl.textContent = defaultText;
                    infoEl.className = 'form-text text-muted';
                }
            },
            setById: id => {
                const found = byId.get(String(id || ''));
                if (hiddenEl) hiddenEl.value = id || '';
                inputEl.value = found ? found.nama : '';
                boxEl.style.display = 'none';
                if (infoEl) {
                    if (found) {
                        infoEl.textContent = `Terpilih: ${found.nama} (${getMeta(found)})`;
                        infoEl.className = 'form-text text-success fw-semibold';
                    } else {
                        infoEl.textContent = defaultText;
                        infoEl.className = 'form-text text-muted';
                    }
                }
            },
            validateSubmit: (e, errorMsg) => {
                if (!hiddenEl || !hiddenEl.value) {
                    e.preventDefault();
                    if (infoEl) {
                        infoEl.textContent = errorMsg;
                        infoEl.className = 'form-text text-danger fw-semibold';
                    }
                    inputEl.focus();
                    return false;
                }
                return true;
            }
        };
    };

    const santriSuggestionsBox = document.getElementById('santri-suggestions');
    const santriAuto = initAutocomplete({
        inputEl: santriMode === 'nama' ? document.getElementById('nama_santri_input') : null,
        boxEl: santriSuggestionsBox,
        hiddenEl: document.getElementById('id_santri'),
        infoEl: document.getElementById('santri-info'),
        list: santriSuggestionsBox ? JSON.parse(santriSuggestionsBox.dataset.santri || '[]') : [],
        defaultText: 'Ketik nama depan santri, lalu klik nama yang sesuai.',
        pickText: 'Pilih salah satu nama santri dari daftar di bawah.',
        notFoundText: 'Nama santri tidak ditemukan.',
        getMeta: s => `NIS: ${s.nis} • Kelas ${s.kelas}`,
        matchFn: (s, kw) => s.nama.toLocaleLowerCase('id').includes(kw)
    });

    const ortuSuggestionsBox = document.getElementById('ortu-suggestions');
    const ortuAuto = initAutocomplete({
        inputEl: document.getElementById('nama_ortu_input'),
        boxEl: ortuSuggestionsBox,
        hiddenEl: document.getElementById('id_ortu'),
        infoEl: document.getElementById('ortu-info'),
        list: ortuSuggestionsBox ? JSON.parse(ortuSuggestionsBox.dataset.ortu || '[]') : [],
        defaultText: 'Ketik nama atau username orang tua, lalu klik yang sesuai.',
        pickText: 'Pilih salah satu orang tua dari daftar di bawah.',
        notFoundText: 'Nama orang tua tidak ditemukan.',
        getMeta: o => `Username: ${o.username}`,
        matchFn: (o, kw) => o.nama.toLocaleLowerCase('id').includes(kw) || (o.username || '').toLocaleLowerCase('id').includes(kw)
    });

    // Validate strings so leading zeroes and short contact numbers stay intact.
    const numericFields = !isUserMode && form
        ? Array.from(form.querySelectorAll('[data-digits-only]'))
        : [];
    const validateDigits = input => {
        const invalid = /[^0-9]/.test(input.value);
        input.setCustomValidity(invalid ? 'masukkan angka' : '');
        input.classList.toggle('is-invalid', invalid);
        if (invalid) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
    };
    numericFields.forEach(input => {
        input.addEventListener('input', () => validateDigits(input));
        input.addEventListener('change', () => validateDigits(input));
        input.addEventListener('invalid', () => validateDigits(input));
    });
    const clearNumericErrors = () => {
        numericFields.forEach(input => {
            input.setCustomValidity('');
            input.classList.remove('is-invalid');
            input.removeAttribute('aria-invalid');
        });
    };
    const setAvailableParents = currentValue => {
        if (!form || isUserMode) return;
        form.querySelectorAll('#id_ortu option[data-parent-assigned]').forEach(option => {
            const unavailable = option.dataset.parentAssigned === 'true' && option.value !== currentValue;
            option.hidden = unavailable;
            option.disabled = unavailable;
        });
    };
    const setLegacyClasses = currentValue => {
        if (!form || isUserMode) return;
        form.querySelectorAll('[data-legacy-class]').forEach(option => {
            option.disabled = option.value !== currentValue;
            option.hidden = option.disabled;
        });
    };


    if (btnTambah && form) {
        btnTambah.addEventListener('click', () => {
            form.action = BASEURL + configEl.dataset.tambahUrl;
            if (title) title.textContent = configEl.dataset.tambahTitle;
            if (submitBtn) submitBtn.textContent = 'Tambah Data';
            form.reset();
            setLegacyClasses('');
            setAvailableParents('');
            clearNumericErrors();
            if (idField) idField.value = '';
            if (santriMode === 'nama') santriAuto.reset();
            if (ortuSuggestionsBox) ortuAuto.reset();
            const tanggalEl = document.getElementById('tanggal');
            if (tanggalEl) tanggalEl.value = new Date().toISOString().slice(0, 10);

            if (isUserMode) {
                const roleEl = document.getElementById('role');
                const passEl = document.getElementById('password');
                const confirmEl = document.getElementById('confirm');
                if (roleEl) roleEl.value = roleValue;
                if (passEl) passEl.required = true;
                if (confirmEl) confirmEl.required = true;
            }
        });
    }

    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', () => {
            if (!form) return;
            form.action = BASEURL + configEl.dataset.updateUrl;
            if (title) title.textContent = configEl.dataset.editTitle;
            if (submitBtn) submitBtn.textContent = 'Simpan Perubahan';
            if (idField) idField.value = btn.dataset.id || '';

            setLegacyClasses(btn.dataset.kelas || '');
            setAvailableParents(btn.dataset.ortu || '');
            clearNumericErrors();
            Object.entries(fieldMap).forEach(([elementId, datasetKey]) => {
                const el = document.getElementById(elementId);
                if (el) el.value = btn.dataset[datasetKey] || '';
            });

            if (santriMode === 'nama') {
                santriAuto.setById(btn.dataset.idSantri || '');
            }
            if (ortuSuggestionsBox) {
                ortuAuto.setById(btn.dataset.ortu || '');
            }

            if (isUserMode) {
                const roleEl = document.getElementById('role');
                const passEl = document.getElementById('password');
                const confirmEl = document.getElementById('confirm');
                if (passEl) {
                    passEl.value = '';
                    passEl.required = false;
                }
                if (confirmEl) {
                    confirmEl.value = '';
                    confirmEl.required = false;
                }
                if (roleEl) roleEl.value = roleValue;
            }
        });
    });

    if (form && santriMode === 'nama') {
        form.addEventListener('submit', e => {
            santriAuto.validateSubmit(e, 'Silakan ketik dan klik nama santri dari daftar terlebih dahulu.');
        });
    }
    if (form && ortuSuggestionsBox) {
        form.addEventListener('submit', e => {
            ortuAuto.validateSubmit(e, 'Silakan ketik dan klik nama orang tua dari daftar terlebih dahulu.');
        });
    }

    // --- Search & Pagination ---
    const search = document.getElementById(configEl.dataset.searchId);
    if (!search) return;

    const limit = document.getElementById(configEl.dataset.limitId);
    const rows = Array.from(document.querySelectorAll('[data-row]'));
    const records = rows.map(row => ({
        row,
        text: Array.from(row.cells)
            .slice(1)
            .filter(c => !c.classList.contains('actions'))
            .map(c => c.textContent.replace(/\s+/g, ' ').trim())
            .join(' ')
            .toLocaleLowerCase('id')
    }));
    const prev = document.getElementById('tbl-prev');
    const next = document.getElementById('tbl-next');
    const emptyRow = document.getElementById('row-empty');
    const emptyTitle = document.getElementById('empty-title');
    const emptyText = document.getElementById('empty-text');
    const summaryEl = document.getElementById('tbl-summary');
    const pageEl = document.getElementById('tbl-page');
    const paginationEl = document.getElementById('tbl-pagination');
    const entityLabel = configEl.dataset.entityLabel || 'data';

    let page = 1;
    const render = () => {
        const kw = search.value.trim().toLocaleLowerCase('id');
        const matches = records.filter(r => r.text.includes(kw));
        const size = Number(limit?.value) || 10;
        const pages = Math.max(1, Math.ceil(matches.length / size));
        page = Math.min(page, pages);
        const start = (page - 1) * size;

        rows.forEach(row => { row.hidden = true; });
        matches.slice(start, start + size).forEach((r, i) => {
            r.row.hidden = false;
            r.row.cells[0].textContent = start + i + 1;
        });

        if (emptyRow) emptyRow.hidden = matches.length > 0;
        if (emptyTitle && configEl.dataset.emptyFoundTitle && configEl.dataset.emptyDefaultTitle) {
            emptyTitle.textContent = rows.length ? configEl.dataset.emptyFoundTitle : configEl.dataset.emptyDefaultTitle;
        }
        if (emptyText && configEl.dataset.emptyFoundText && configEl.dataset.emptyDefaultText) {
            emptyText.textContent = rows.length ? configEl.dataset.emptyFoundText : configEl.dataset.emptyDefaultText;
        }
        if (summaryEl) {
            summaryEl.textContent = `Menampilkan ${matches.length ? start + 1 : 0}–${Math.min(start + size, matches.length)} dari ${matches.length} ${entityLabel}${kw ? ` (total ${rows.length} data)` : ''}`;
        }
        if (pageEl) pageEl.textContent = `${page} / ${pages}`;
        if (paginationEl) paginationEl.hidden = false;
        if (prev) prev.disabled = page <= 1;
        if (next) next.disabled = page >= pages;
    };

    const resetAndRender = () => { page = 1; render(); };
    search.addEventListener('input', resetAndRender);
    search.addEventListener('search', resetAndRender);
    if (limit) limit.addEventListener('change', resetAndRender);
    if (prev) prev.addEventListener('click', () => { if (page > 1) { page--; render(); } });
    if (next) next.addEventListener('click', () => { page++; render(); });
    render();
});
