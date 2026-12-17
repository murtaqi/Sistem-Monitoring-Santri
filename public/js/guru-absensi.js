document.addEventListener('DOMContentLoaded', () => {
    const configEl = document.getElementById('guru-absensi-config');
    if (!configEl) return;

    const saveUrl = configEl.dataset.saveUrl || '';
    const todayFormatted = configEl.dataset.todayFormatted || '';
    const currentGuruName = configEl.dataset.guruNama || 'Guru';
    let savedMetaByClass = {};
    try {
        savedMetaByClass = JSON.parse(configEl.dataset.savedMeta || '{}');
    } catch (_) {
        savedMetaByClass = {};
    }

    const kelasSelect = document.getElementById('absensi-kelas');
    const searchInput = document.getElementById('absensi-search');
    const headingKelasEl = document.getElementById('absensi-heading-kelas');
    const countBadgeEl = document.getElementById('absensi-count-badge');
    const inputKelasAktif = document.getElementById('input-kelas-aktif');

    const alertEl = document.getElementById('absensi-alert');
    const alertIconEl = document.getElementById('absensi-alert-icon');
    const alertTextEl = document.getElementById('absensi-alert-text');

    const unsavedBadgeEl = document.getElementById('absensi-unsaved-badge');
    const progressEl = document.getElementById('absensi-progress');

    const btnSimpan = document.getElementById('btn-simpan-absensi');
    const btnUbah = document.getElementById('btn-ubah-absensi');
    const btnBatal = document.getElementById('btn-batal-edit');
    const btnSimpanPerubahan = document.getElementById('btn-simpan-perubahan');

    const emptyRow = document.getElementById('absensi-empty-row');
    const emptyTitle = document.getElementById('absensi-empty-title');
    const emptyText = document.getElementById('absensi-empty-text');
    const btnResetSearch = document.getElementById('btn-reset-search');
    const formEl = document.getElementById('form-absensi-harian');

    const modalEl = document.getElementById('modalKonfirmasiKelas');
    const modalTextEl = document.getElementById('konfirmasi-kelas-text');
    const btnKonfirmasiBatal = document.getElementById('btn-konfirmasi-batal');
    const btnKonfirmasiClose = document.getElementById('btn-konfirmasi-close');
    const btnKonfirmasiLanjut = document.getElementById('btn-konfirmasi-lanjut');

    const rows = Array.from(document.querySelectorAll('[data-absensi-row]'));
    const statuses = ['Hadir', 'Izin', 'Sakit', 'Alpha'];

    const rowData = rows.map(row => {
        const radios = Array.from(row.querySelectorAll('input[type="radio"]'));
        const validationEl = row.querySelector('.att-row-validation');
        return {
            row,
            id: row.dataset.santriId || '',
            nis: (row.dataset.nis || '').trim(),
            nama: (row.dataset.nama || '').trim(),
            kelas: (row.dataset.kelas || '').trim(),
            searchText: `${row.dataset.nis || ''} ${row.dataset.nama || ''}`.toLocaleLowerCase('id'),
            savedStatus: (row.dataset.savedStatus || '').trim(),
            savedGuru: (row.dataset.savedGuru || '').trim(),
            radios,
            validationEl
        };
    });

    let activeKelas = kelasSelect ? kelasSelect.value.trim() : '';
    let pendingKelas = null;
    let mode = 'fill';
    let showValidationErrors = false;
    let isSaving = false;
    let confirmModal = null;
    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        confirmModal = new bootstrap.Modal(modalEl);
    }

    const getRowSelectedStatus = item => {
        const checked = item.radios.find(r => r.checked);
        return checked ? checked.value : '';
    };

    const setRowSelectedStatus = (item, value) => {
        item.radios.forEach(r => {
            r.checked = r.value === value && value !== '';
        });
    };

    const getClassRows = (kelas = activeKelas) => rowData.filter(item => item.kelas === kelas);

    const isClassSavedComplete = (kelas = activeKelas) => {
        const items = getClassRows(kelas);
        return items.length > 0 && items.every(item => statuses.includes(item.savedStatus));
    };

    const hasUnsavedChanges = () => {
        const items = getClassRows();
        if (items.length === 0) return false;
        if (mode === 'saved') return false;
        return items.some(item => getRowSelectedStatus(item) !== item.savedStatus);
    };

    const showAlert = (type, message) => {
        if (!alertEl || !alertTextEl || !alertIconEl) return;
        alertEl.hidden = false;
        alertEl.className = `att-banner att-banner--${type}`;
        alertIconEl.textContent = type === 'success' ? '✓' : '!';
        alertTextEl.textContent = message;
    };

    const hideAlert = () => {
        if (!alertEl) return;
        alertEl.hidden = true;
        alertTextEl.textContent = '';
    };

    const applySavedStateForClass = kelas => {
        const items = getClassRows(kelas);
        items.forEach(item => {
            setRowSelectedStatus(item, item.savedStatus);
        });
        showValidationErrors = false;
        if (isClassSavedComplete(kelas)) {
            mode = 'saved';
            const meta = savedMetaByClass[kelas];
            if (meta && meta.saved_at) {
                showAlert('success', `Absensi Kelas ${kelas} berhasil disimpan. Semua status kehadiran sudah terisi.`);
            } else {
                showAlert('success', `Absensi Kelas ${kelas} pada ${todayFormatted} sudah tersimpan.`);
            }
        } else {
            mode = 'fill';
            hideAlert();
        }
    };

    const updateRadioStates = item => {
        const selected = getRowSelectedStatus(item);
        const isLocked = mode === 'saved';
        item.radios.forEach(radio => {
            const label = radio.closest('.att-radio');
            const isSelected = radio.value === selected;
            radio.disabled = isLocked;
            if (label) {
                label.classList.toggle('is-selected', isSelected);
                label.classList.toggle('is-locked', isLocked);
            }
        });

        const isInvalid = showValidationErrors && selected === '';
        item.row.classList.toggle('is-invalid-row', isInvalid);
        if (item.validationEl) {
            item.validationEl.hidden = !isInvalid;
        }
    };

    const render = () => {
        const kw = searchInput ? searchInput.value.trim().toLocaleLowerCase('id') : '';
        const classItems = getClassRows();
        const totalInClass = classItems.length;

        if (headingKelasEl) headingKelasEl.textContent = activeKelas ? `Kelas ${activeKelas}` : '';
        if (inputKelasAktif) inputKelasAktif.value = activeKelas;
        if (countBadgeEl) countBadgeEl.textContent = `${totalInClass} santri`;

        let emptyCount = 0;
        classItems.forEach(item => {
            if (!getRowSelectedStatus(item)) {
                emptyCount++;
            }
        });

        const filledCount = totalInClass - emptyCount;
        const allFilled = totalInClass > 0 && emptyCount === 0;
        const dirty = hasUnsavedChanges();

        rowData.forEach(item => {
            item.row.hidden = true;
        });

        const visibleItems = classItems.filter(item => kw === '' || item.searchText.includes(kw));
        visibleItems.forEach((item, index) => {
            item.row.hidden = false;
            if (item.row.cells[0]) {
                item.row.cells[0].textContent = String(index + 1);
            }
            updateRadioStates(item);
        });

        if (emptyRow) {
            const hasNoVisible = visibleItems.length === 0;
            emptyRow.hidden = !hasNoVisible;
            if (hasNoVisible) {
                if (totalInClass === 0) {
                    if (emptyTitle) emptyTitle.textContent = 'Belum ada santri di kelas ini';
                    if (emptyText) emptyText.textContent = 'Pilih kelas lain atau tambahkan data santri terlebih dahulu.';
                    if (btnResetSearch) btnResetSearch.hidden = true;
                } else {
                    if (emptyTitle) emptyTitle.textContent = 'Santri tidak ditemukan';
                    if (emptyText) emptyText.textContent = 'Tidak ada santri yang cocok dengan kata kunci pencarian.';
                    if (btnResetSearch) btnResetSearch.hidden = kw === '';
                }
            }
        }

        if (unsavedBadgeEl) {
            unsavedBadgeEl.hidden = !dirty;
        }

        if (progressEl) {
            if (mode === 'saved' && totalInClass > 0) {
                progressEl.textContent = `${totalInClass} dari ${totalInClass} status tersimpan`;
            } else {
                progressEl.textContent = `${filledCount} dari ${totalInClass} status terisi`;
            }
        }

        if (btnSimpan) {
            btnSimpan.hidden = mode !== 'fill';
            btnSimpan.disabled = isSaving || !allFilled;
        }
        if (btnUbah) {
            btnUbah.hidden = mode !== 'saved' || totalInClass === 0;
        }
        if (btnBatal) {
            btnBatal.hidden = mode !== 'edit';
            btnBatal.disabled = isSaving;
        }
        if (btnSimpanPerubahan) {
            btnSimpanPerubahan.hidden = mode !== 'edit';
            btnSimpanPerubahan.disabled = isSaving || !allFilled;
        }
    };

    const validateAndFocusEmpty = () => {
        const items = getClassRows();
        const emptyItems = items.filter(item => getRowSelectedStatus(item) === '');
        if (emptyItems.length === 0) return true;

        showValidationErrors = true;
        showAlert('error', `Lengkapi status kehadiran untuk semua santri (${emptyItems.length} santri belum diisi).`);
        render();

        const firstEmpty = emptyItems[0];
        if (firstEmpty && firstEmpty.row.hidden && searchInput) {
            searchInput.value = '';
            render();
        }
        if (firstEmpty && firstEmpty.radios[0]) {
            firstEmpty.radios[0].focus();
        }
        return false;
    };

    const saveAttendance = async () => {
        if (isSaving) return;
        if (!validateAndFocusEmpty()) return;

        const items = getClassRows();
        const statusesPayload = {};
        items.forEach(item => {
            statusesPayload[item.id] = getRowSelectedStatus(item);
        });

        isSaving = true;
        const activeSaveBtn = mode === 'edit' ? btnSimpanPerubahan : btnSimpan;
        const originalText = activeSaveBtn ? activeSaveBtn.textContent : '';
        if (activeSaveBtn) activeSaveBtn.textContent = 'Menyimpan...';
        render();

        try {
            const response = await fetch(saveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    kelas: activeKelas,
                    statuses: statusesPayload
                })
            });

            const result = await response.json();
            if (!response.ok || !result.ok) {
                showValidationErrors = true;
                showAlert('error', result.message || 'Gagal menyimpan absensi.');
                return;
            }

            items.forEach(item => {
                item.savedStatus = statusesPayload[item.id];
                item.savedGuru = result.guru || currentGuruName;
            });
            savedMetaByClass[activeKelas] = {
                saved_at: result.savedAt || '',
                guru: result.guru || currentGuruName
            };
            showValidationErrors = false;
            mode = 'saved';
            showAlert('success', result.message || `Absensi Kelas ${activeKelas} berhasil disimpan. Semua status kehadiran sudah terisi.`);
        } catch (_) {
            showAlert('error', 'Terjadi gangguan koneksi saat menyimpan absensi.');
        } finally {
            isSaving = false;
            if (activeSaveBtn) activeSaveBtn.textContent = originalText;
            render();
        }
    };

    rowData.forEach(item => {
        item.radios.forEach(radio => {
            radio.addEventListener('change', () => {
                if (showValidationErrors) {
                    const remainingEmpty = getClassRows().filter(r => getRowSelectedStatus(r) === '').length;
                    if (remainingEmpty === 0) {
                        showValidationErrors = false;
                        hideAlert();
                    }
                }
                render();
            });
        });
    });

    if (searchInput) {
        const handleSearch = () => render();
        searchInput.addEventListener('input', handleSearch);
        searchInput.addEventListener('search', handleSearch);
    }

    if (btnResetSearch && searchInput) {
        btnResetSearch.addEventListener('click', () => {
            searchInput.value = '';
            render();
            searchInput.focus();
        });
    }

    if (kelasSelect) {
        kelasSelect.addEventListener('change', () => {
            const nextKelas = kelasSelect.value.trim();
            if (nextKelas === activeKelas) return;

            if (hasUnsavedChanges()) {
                pendingKelas = nextKelas;
                kelasSelect.value = activeKelas;
                if (modalTextEl) {
                    modalTextEl.textContent = `Anda memiliki perubahan absensi yang belum disimpan pada Kelas ${activeKelas}. Jika pindah ke Kelas ${nextKelas}, perubahan tersebut akan dibuang.`;
                }
                if (confirmModal) {
                    confirmModal.show();
                } else if (window.confirm(`Anda memiliki perubahan absensi yang belum disimpan pada Kelas ${activeKelas}. Pindah ke Kelas ${nextKelas}?`)) {
                    activeKelas = nextKelas;
                    kelasSelect.value = activeKelas;
                    applySavedStateForClass(activeKelas);
                    render();
                }
                return;
            }

            activeKelas = nextKelas;
            applySavedStateForClass(activeKelas);
            render();
        });
    }

    const cancelClassSwitch = () => {
        pendingKelas = null;
        if (kelasSelect) kelasSelect.value = activeKelas;
    };

    if (btnKonfirmasiBatal) btnKonfirmasiBatal.addEventListener('click', cancelClassSwitch);
    if (btnKonfirmasiClose) btnKonfirmasiClose.addEventListener('click', cancelClassSwitch);
    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', () => {
            if (pendingKelas !== null) cancelClassSwitch();
        });
    }
    if (btnKonfirmasiLanjut) {
        btnKonfirmasiLanjut.addEventListener('click', () => {
            if (pendingKelas !== null) {
                getClassRows(activeKelas).forEach(item => setRowSelectedStatus(item, item.savedStatus));
                activeKelas = pendingKelas;
                pendingKelas = null;
                if (kelasSelect) kelasSelect.value = activeKelas;
                applySavedStateForClass(activeKelas);
                render();
            }
            if (confirmModal) confirmModal.hide();
        });
    }

    if (btnSimpan) {
        btnSimpan.addEventListener('click', saveAttendance);
    }

    if (btnSimpanPerubahan) {
        btnSimpanPerubahan.addEventListener('click', saveAttendance);
    }

    if (btnUbah) {
        btnUbah.addEventListener('click', () => {
            mode = 'edit';
            showValidationErrors = false;
            hideAlert();
            render();
            const firstItem = getClassRows()[0];
            if (firstItem && firstItem.radios[0]) {
                firstItem.radios[0].focus();
            }
        });
    }

    if (btnBatal) {
        btnBatal.addEventListener('click', () => {
            getClassRows().forEach(item => setRowSelectedStatus(item, item.savedStatus));
            showValidationErrors = false;
            mode = 'saved';
            showAlert('success', `Absensi Kelas ${activeKelas} tetap menggunakan data tersimpan.`);
            render();
        });
    }

    if (formEl) {
        formEl.addEventListener('submit', e => {
            e.preventDefault();
            if (mode === 'fill' || mode === 'edit') {
                saveAttendance();
            }
        });
    }

    applySavedStateForClass(activeKelas);
    render();
});
