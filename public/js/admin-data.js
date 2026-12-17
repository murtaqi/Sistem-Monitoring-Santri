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

    const namaInput = document.getElementById('nama_santri_input');
    const suggestionsBox = document.getElementById('santri-suggestions');
    const idSantriField = document.getElementById('id_santri');
    const santriInfo = document.getElementById('santri-info');
    const santriList = suggestionsBox
        ? JSON.parse(suggestionsBox.dataset.santri || '[]')
        : [];
    const santriById = new Map();
    santriList.forEach(s => {
        if (s.id) santriById.set(String(s.id), s);
    });

    const renderNamaSuggestions = query => {
        if (!suggestionsBox) return;
        const kw = query.trim().toLocaleLowerCase('id');
        if (kw === '') {
            suggestionsBox.innerHTML = '';
            suggestionsBox.style.display = 'none';
            return;
        }

        const matches = santriList
            .filter(s => s.nama.toLocaleLowerCase('id').includes(kw))
            .sort((a, b) => {
                const aStarts = a.nama.toLocaleLowerCase('id').startsWith(kw) ? 0 : 1;
                const bStarts = b.nama.toLocaleLowerCase('id').startsWith(kw) ? 0 : 1;
                return aStarts - bStarts || a.nama.localeCompare(b.nama, 'id');
            });

        suggestionsBox.innerHTML = '';
        if (matches.length === 0) {
            const emptyItem = document.createElement('div');
            emptyItem.className = 'list-group-item text-muted small';
            emptyItem.textContent = 'Nama santri tidak ditemukan.';
            suggestionsBox.appendChild(emptyItem);
            suggestionsBox.style.display = 'block';
            return;
        }

        matches.forEach(s => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'list-group-item list-group-item-action py-2 px-3 text-start';

            const nameEl = document.createElement('div');
            nameEl.className = 'fw-semibold';
            nameEl.textContent = s.nama;

            const metaEl = document.createElement('small');
            metaEl.className = 'text-muted';
            metaEl.textContent = `NIS: ${s.nis} • Kelas ${s.kelas}`;

            item.appendChild(nameEl);
            item.appendChild(metaEl);
            item.addEventListener('click', () => {
                if (namaInput) namaInput.value = s.nama;
                if (idSantriField) idSantriField.value = s.id;
                if (santriInfo) {
                    santriInfo.textContent = `Terpilih: ${s.nama} (NIS: ${s.nis} - Kelas ${s.kelas})`;
                    santriInfo.className = 'form-text text-success fw-semibold';
                }
                suggestionsBox.style.display = 'none';
            });
            suggestionsBox.appendChild(item);
        });
        suggestionsBox.style.display = 'block';
    };

    if (santriMode === 'nama' && namaInput) {
        namaInput.addEventListener('input', () => {
            if (idSantriField) idSantriField.value = '';
            if (santriInfo) {
                if (namaInput.value.trim() === '') {
                    santriInfo.textContent = 'Ketik nama depan santri, lalu klik nama yang sesuai.';
                    santriInfo.className = 'form-text text-muted';
                } else {
                    santriInfo.textContent = 'Pilih salah satu nama santri dari daftar di bawah.';
                    santriInfo.className = 'form-text text-warning';
                }
            }
            renderNamaSuggestions(namaInput.value);
        });

        namaInput.addEventListener('focus', () => {
            if (namaInput.value.trim() !== '' && (!idSantriField || !idSantriField.value)) {
                renderNamaSuggestions(namaInput.value);
            }
        });

        document.addEventListener('click', e => {
            if (suggestionsBox && e.target !== namaInput && !suggestionsBox.contains(e.target)) {
                suggestionsBox.style.display = 'none';
            }
        });
    }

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
            if (santriMode === 'nama') {
                if (idSantriField) idSantriField.value = '';
                if (namaInput) namaInput.value = '';
                if (suggestionsBox) suggestionsBox.style.display = 'none';
                if (santriInfo) {
                    santriInfo.textContent = 'Ketik nama depan santri, lalu klik nama yang sesuai.';
                    santriInfo.className = 'form-text text-muted';
                }
            }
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
                const santriId = btn.dataset.idSantri || '';
                const santri = santriById.get(String(santriId));
                if (idSantriField) idSantriField.value = santriId;
                if (namaInput) namaInput.value = santri ? santri.nama : '';
                if (suggestionsBox) suggestionsBox.style.display = 'none';
                if (santriInfo) {
                    if (santri) {
                        santriInfo.textContent = `Terpilih: ${santri.nama} (NIS: ${santri.nis} - Kelas ${santri.kelas})`;
                        santriInfo.className = 'form-text text-success fw-semibold';
                    } else {
                        santriInfo.textContent = 'Ketik nama depan santri, lalu klik nama yang sesuai.';
                        santriInfo.className = 'form-text text-muted';
                    }
                }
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
            if (!idSantriField || !idSantriField.value) {
                e.preventDefault();
                if (santriInfo) {
                    santriInfo.textContent = 'Silakan ketik dan klik nama santri dari daftar terlebih dahulu.';
                    santriInfo.className = 'form-text text-danger fw-semibold';
                }
                if (namaInput) namaInput.focus();
            }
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
