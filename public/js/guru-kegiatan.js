document.addEventListener('DOMContentLoaded', () => {
    const configEl = document.getElementById('guru-kegiatan-config');
    if (!configEl) return;

    const form = document.getElementById(configEl.dataset.formId);
    const title = document.getElementById(configEl.dataset.titleId);
    const submitBtn = document.getElementById('btnSubmit');
    const idField = document.getElementById(configEl.dataset.idField);
    const tanggalField = document.getElementById('tanggal');

    const santriMode = configEl.dataset.santriMode || 'nis';
    const nisInput = document.getElementById('nis_santri');
    const namaInput = document.getElementById('nama_santri_input');
    const suggestionsBox = document.getElementById('santri-suggestions');
    const idSantriField = document.getElementById('id_santri');
    const santriInfo = document.getElementById('santri-info');
    const datalist = document.getElementById('list-nis-santri');

    const santriList = suggestionsBox
        ? JSON.parse(suggestionsBox.dataset.santri || '[]')
        : [];

    const santriByNis = new Map();
    const santriById = new Map();
    if (datalist) {
        Array.from(datalist.options).forEach(opt => {
            const info = {
                id: opt.dataset.id || '',
                nis: opt.value || '',
                nama: opt.dataset.nama || '',
                kelas: opt.dataset.kelas || '-'
            };
            if (info.nis) santriByNis.set(info.nis, info);
            if (info.id) santriById.set(info.id, info);
        });
    }
    santriList.forEach(s => {
        if (s.id) santriById.set(String(s.id), s);
    });

    const syncSantriByNis = () => {
        if (!nisInput || !idSantriField) return;
        const val = nisInput.value.trim();
        const found = santriByNis.get(val);
        if (found) {
            idSantriField.value = found.id;
            if (santriInfo) {
                santriInfo.textContent = `${found.nama} (Kelas ${found.kelas})`;
                santriInfo.className = 'form-text text-success fw-semibold';
            }
        } else {
            idSantriField.value = '';
            if (santriInfo) {
                if (val === '') {
                    santriInfo.textContent = 'Ketik angka NIS untuk melihat daftar santri.';
                    santriInfo.className = 'form-text text-muted';
                } else {
                    santriInfo.textContent = 'NIS tidak ditemukan di database.';
                    santriInfo.className = 'form-text text-danger';
                }
            }
        }
    };

    const renderNamaSuggestions = (query) => {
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

    if (nisInput) {
        nisInput.addEventListener('input', syncSantriByNis);
        nisInput.addEventListener('change', syncSantriByNis);
    }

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

        document.addEventListener('click', (e) => {
            if (suggestionsBox && e.target !== namaInput && !suggestionsBox.contains(e.target)) {
                suggestionsBox.style.display = 'none';
            }
        });
    }

    const btnTambah = document.getElementById('btnTambah');
    if (btnTambah && form) {
        btnTambah.addEventListener('click', () => {
            form.action = BASEURL + configEl.dataset.tambahUrl;
            if (title) title.textContent = configEl.dataset.tambahTitle;
            if (submitBtn) submitBtn.textContent = 'Tambah Data';
            form.reset();
            if (idField) idField.value = '';
            if (idSantriField) idSantriField.value = '';
            if (nisInput) {
                nisInput.value = '';
                syncSantriByNis();
            }
            if (namaInput) {
                namaInput.value = '';
                if (suggestionsBox) suggestionsBox.style.display = 'none';
                if (santriInfo) {
                    santriInfo.textContent = 'Ketik nama depan santri, lalu klik nama yang sesuai.';
                    santriInfo.className = 'form-text text-muted';
                }
            }
            if (tanggalField) tanggalField.value = new Date().toISOString().slice(0, 10);
        });
    }

    const fieldMap = JSON.parse(configEl.dataset.fieldMap || '{}');
    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', () => {
            if (!form) return;
            form.action = BASEURL + configEl.dataset.updateUrl;
            if (title) title.textContent = configEl.dataset.editTitle;
            if (submitBtn) submitBtn.textContent = 'Simpan Perubahan';

            if (idField) idField.value = btn.dataset.id || '';
            if (tanggalField) tanggalField.value = btn.dataset.tanggal || '';

            const santriId = btn.dataset.idSantri || '';
            const santri = santriById.get(santriId);
            if (nisInput) {
                nisInput.value = btn.dataset.nis || (santri ? santri.nis : '');
            }
            if (namaInput && santri) {
                namaInput.value = santri.nama;
            }
            if (idSantriField) {
                idSantriField.value = santriId;
            }
            if (nisInput) syncSantriByNis();

            Object.entries(fieldMap).forEach(([elementId, datasetKey]) => {
                const el = document.getElementById(elementId);
                if (el) el.value = btn.dataset[datasetKey] || '';
            });
        });
    });

    if (form) {
        form.addEventListener('submit', (e) => {
            if (nisInput) syncSantriByNis();
            if (!idSantriField || !idSantriField.value) {
                e.preventDefault();
                if (santriInfo) {
                    santriInfo.textContent = santriMode === 'nama'
                        ? 'Silakan ketik dan klik nama santri dari daftar terlebih dahulu.'
                        : 'NIS tidak ditemukan di database.';
                    santriInfo.className = 'form-text text-danger fw-semibold';
                }
                if (santriMode === 'nama' && namaInput) {
                    namaInput.focus();
                } else if (nisInput) {
                    nisInput.focus();
                }
            }
        });
    }

    // --- Search, Filter Kelas & Pagination ---
    const search = document.getElementById('tbl-search');
    if (!search) return;
    const filterKelas = document.getElementById('tbl-kelas');
    const limit = document.getElementById('tbl-limit');
    const rows = Array.from(document.querySelectorAll('[data-row]'));
    const records = rows.map(row => ({
        row,
        kelas: (row.dataset.kelas || '').trim(),
        text: Array.from(row.cells).slice(1).map(c => c.textContent).join(' ').toLocaleLowerCase('id')
    }));
    const prev = document.getElementById('tbl-prev');
    const next = document.getElementById('tbl-next');
    let page = 1;

    const render = () => {
        const kw = search.value.trim().toLocaleLowerCase('id');
        const kelasVal = filterKelas ? filterKelas.value.trim() : '';
        const matches = records.filter(r => {
            const matchText = r.text.includes(kw);
            const matchKelas = kelasVal === '' || r.kelas === kelasVal;
            return matchText && matchKelas;
        });
        const size = Number(limit.value);
        const pages = Math.max(1, Math.ceil(matches.length / size));
        page = Math.min(page, pages);
        const start = (page - 1) * size;
        rows.forEach(row => { row.hidden = true; });
        matches.slice(start, start + size).forEach((r, i) => {
            r.row.hidden = false;
            r.row.cells[0].textContent = start + i + 1;
        });
        document.getElementById('row-empty').hidden = matches.length > 0;
        const isFiltered = kw !== '' || kelasVal !== '';
        document.getElementById('tbl-summary').textContent = `Menampilkan ${matches.length ? start + 1 : 0}–${Math.min(start + size, matches.length)} dari ${matches.length} data${isFiltered ? ` (total ${rows.length})` : ''}`;
        document.getElementById('tbl-page').textContent = `${page} / ${pages}`;
        document.getElementById('tbl-pagination').hidden = false;
        prev.disabled = page <= 1;
        next.disabled = page >= pages;
    };

    search.addEventListener('input', () => { page = 1; render(); });
    if (filterKelas) filterKelas.addEventListener('change', () => { page = 1; render(); });
    limit.addEventListener('change', () => { page = 1; render(); });
    prev.addEventListener('click', () => { if (page > 1) { page--; render(); } });
    next.addEventListener('click', () => { page++; render(); });
    render();
});
