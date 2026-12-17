<?php
$records = $data['records'] ?? [];
$santriList = $data['santri'] ?? [];
$guruList = $data['guru'] ?? [];
$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<p class="breadcrumb">Kegiatan Santri <span aria-hidden="true">/</span> Data Hafalan</p>
<h1>Data Hafalan</h1>
<p class="subtitle">Kelola seluruh catatan setoran hafalan Al-Qur'an santri dari semua guru.</p>
<?php Flasher::flash(); ?>
<div class="summary">
    <span class="summary-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
    </span>
    <div><span class="summary-label">Total Data Hafalan</span><strong><?= count($records) ?></strong></div>
</div>
<section class="card" aria-labelledby="hafalan-title">
    <div class="card-heading">
        <h2 id="hafalan-title">Daftar Hafalan</h2>
        <span class="badge"><?= count($records) ?> data</span>
        <button type="button" class="btn btn-success btn-sm" id="btnTambahHafalan" data-bs-toggle="modal" data-bs-target="#modalHafalan" style="margin-left:auto;">
            + Tambah Hafalan
        </button>
    </div>
    <div class="toolbar">
        <div class="field search-field">
            <label for="hafalan-search">Cari hafalan</label>
            <input type="search" id="hafalan-search" placeholder="Cari nama santri, guru, surah, atau juz..." autocomplete="off">
        </div>
        <div class="field">
            <label for="hafalan-limit">Baris per halaman</label>
            <select id="hafalan-limit">
                <option value="10">10 baris</option>
                <option value="25">25 baris</option>
                <option value="50">50 baris</option>
            </select>
        </div>
    </div>
    <div class="table-wrap">
        <table id="hafalan-table">
            <caption>Daftar seluruh data hafalan santri</caption>
            <thead>
                <tr>
                    <th scope="col" class="number">No</th>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Nama Santri</th>
                    <th scope="col">Guru Pencatat</th>
                    <th scope="col">Surah</th>
                    <th scope="col">Juz</th>
                    <th scope="col">Ayat</th>
                    <th scope="col">Status Setoran</th>
                    <th scope="col">Nilai</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $index => $record): ?>
                    <tr data-row <?= $index >= 10 ? 'hidden' : '' ?>>
                        <td class="number"><?= $index + 1 ?></td>
                        <td><?= $escape($record['tanggal'] ?? '-') ?></td>
                        <td class="admin-name">
                            <?= $escape($record['nama_santri'] ?? '-') ?>
                            <small style="display:block;color:#6c757d;font-weight:400;">NIS: <?= $escape($record['nis'] ?? '-') ?> &middot; Kelas <?= $escape($record['kelas'] ?? '-') ?></small>
                        </td>
                        <td><?= $escape($record['nama_guru'] ?? '-') ?></td>
                        <td><?= $escape($record['surah'] ?? '-') ?></td>
                        <td><?= $escape($record['juz'] ?? '-') ?></td>
                        <td><?= $escape($record['ayat'] ?? '-') ?></td>
                        <td>
                            <?php
                            $statusLabel = $record['status_setoran'] ?? '-';
                            $statusKey = strtolower($statusLabel);
                            $badgeColor = match($statusKey) {
                                'lancar' => 'background:#d1fae5;color:#065f46;',
                                'kurang lancar' => 'background:#fef3c7;color:#92400e;',
                                'belum lancar' => 'background:#fee2e2;color:#991b1b;',
                                default => 'background:#f3f4f6;color:#374151;',
                            };
                            ?>
                            <span style="padding:3px 10px;border-radius:12px;font-size:12px;font-weight:600;<?= $badgeColor ?>"><?= $escape($statusLabel) ?></span>
                        </td>
                        <td><?= $escape($record['nilai_kelancaran'] ?? '-') ?></td>
                        <td class="actions">
                            <button type="button" class="btn btn-sm btn-outline-primary btn-edit"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalHafalan"
                                    data-id="<?= $escape($record['id_hafalan'] ?? '') ?>"
                                    data-tanggal="<?= $escape($record['tanggal'] ?? '') ?>"
                                    data-id-santri="<?= $escape($record['id_santri'] ?? '') ?>"
                                    data-id-guru="<?= $escape($record['id_guru'] ?? '') ?>"
                                    data-surah="<?= $escape($record['surah'] ?? '') ?>"
                                    data-juz="<?= $escape($record['juz'] ?? '') ?>"
                                    data-ayat="<?= $escape($record['ayat'] ?? '') ?>"
                                    data-status="<?= $escape($record['status_setoran'] ?? '') ?>"
                                    data-nilai="<?= $escape($record['nilai_kelancaran'] ?? '') ?>">
                                Edit
                            </button>
                            <a href="<?= BASEURL ?>/Admin/deleteHafalan/<?= $escape($record['id_hafalan'] ?? '') ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus data hafalan ini?')">Hapus</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr id="row-empty" <?= count($records) ? 'hidden' : '' ?>>
                    <td colspan="10" class="empty"><strong id="empty-title">Belum ada data hafalan</strong><span id="empty-text">Data hafalan akan ditampilkan di sini setelah tersedia.</span></td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="table-bottom">
        <p class="table-info" id="tbl-summary" role="status" aria-live="polite">Menampilkan <?= count($records) ? 1 : 0 ?>–<?= min(10, count($records)) ?> dari <?= count($records) ?> data hafalan</p>
        <nav class="pagination" aria-label="Halaman tabel" id="tbl-pagination" hidden>
            <button type="button" id="tbl-prev" disabled>Sebelumnya</button>
            <span class="page-info" id="tbl-page"></span>
            <button type="button" id="tbl-next">Berikutnya</button>
        </nav>
    </div>
</section>

<!-- Modal Tambah/Edit Hafalan -->
<div class="modal fade" id="modalHafalan" tabindex="-1" aria-labelledby="modalHafalanLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalHafalanLabel">Tambah Hafalan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="<?= BASEURL ?>/Admin/tambahHafalan" method="post" id="formHafalan">
                <div class="modal-body">
                    <input type="hidden" id="id_hafalan" name="id_hafalan">
                    <div class="mb-3">
                        <label for="tanggal" class="form-label">Tanggal</label>
                        <input type="date" class="form-control" id="tanggal" name="tanggal" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3 position-relative">
                        <label for="nama_santri_input" class="form-label">Nama Santri</label>
                        <input type="hidden" id="id_santri" name="id_santri">
                        <input type="text" class="form-control" id="nama_santri_input" autocomplete="off" required placeholder="Ketik nama depan santri...">
                        <?php
                        $santriPayload = array_map(static fn($s) => [
                            'id' => (string)($s['id_santri'] ?? ''),
                            'nama' => (string)($s['nama_santri'] ?? ''),
                            'nis' => (string)($s['nis'] ?? '-'),
                            'kelas' => (string)($s['kelas'] ?? '-'),
                        ], $santriList);
                        ?>
                        <div id="santri-suggestions"
                             class="list-group position-absolute w-100 shadow-sm"
                             style="z-index: 1055; max-height: 200px; overflow-y: auto; display: none;"
                             data-santri="<?= htmlspecialchars(json_encode($santriPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"></div>
                        <small id="santri-info" class="form-text text-muted">Ketik nama depan santri, lalu klik nama yang sesuai.</small>
                    </div>
                    <div class="mb-3">
                        <label for="id_guru" class="form-label">Guru Pencatat</label>
                        <select class="form-select" id="id_guru" name="id_guru" required>
                            <option value="">-- Pilih Guru --</option>
                            <?php foreach ($guruList as $guru): ?>
                                <option value="<?= $escape($guru['id_user'] ?? '') ?>">
                                    <?= $escape($guru['nama_lengkap'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="surah" class="form-label">Surah</label>
                        <input type="text" class="form-control" id="surah" name="surah" required placeholder="Contoh: Al-Baqarah">
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label for="juz" class="form-label">Juz</label>
                            <input type="number" class="form-control" id="juz" name="juz" min="1" max="30" required placeholder="1–30">
                        </div>
                        <div class="col-6">
                            <label for="ayat" class="form-label">Ayat</label>
                            <input type="text" class="form-control" id="ayat" name="ayat" required placeholder="Contoh: 1-20">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label for="status_setoran" class="form-label">Status Setoran</label>
                            <select class="form-select" id="status_setoran" name="status_setoran" required>
                                <option value="">-- Pilih Status --</option>
                                <option value="Lancar">Lancar</option>
                                <option value="Kurang Lancar">Kurang Lancar</option>
                                <option value="Belum Lancar">Belum Lancar</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="nilai_kelancaran" class="form-label">Nilai Kelancaran</label>
                            <input type="number" class="form-control" id="nilai_kelancaran" name="nilai_kelancaran" min="0" max="100" step="0.01" required placeholder="0–100">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm" id="btnSubmit">Tambah Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="admin-data-config"
     data-mode="kegiatan"
     data-santri-mode="nama"
     data-form-id="formHafalan"
     data-title-id="modalHafalanLabel"
     data-submit-id="btnSubmit"
     data-tambah-btn-id="btnTambahHafalan"
     data-id-field="id_hafalan"
     data-tambah-url="/Admin/tambahHafalan"
     data-update-url="/Admin/updateHafalan"
     data-tambah-title="Tambah Hafalan"
     data-edit-title="Edit Hafalan"
     data-field-map='{"tanggal":"tanggal","id_santri":"idSantri","id_guru":"idGuru","surah":"surah","juz":"juz","ayat":"ayat","status_setoran":"status","nilai_kelancaran":"nilai"}'
     data-search-id="hafalan-search"
     data-limit-id="hafalan-limit"
     data-entity-label="data hafalan"></div>
<script src="<?= BASEURL ?>/js/admin-data.js"></script>
