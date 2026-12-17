<?php
$santriList = $data['santri'] ?? [];
$todayRecords = $data['today_records'] ?? [];
$todayIso = $data['today_iso'] ?? date('Y-m-d');
$todayFormatted = $data['today_formatted'] ?? date('d F Y');
$guruNama = $data['guru_nama'] ?? 'Guru';
$savedMeta = $data['saved_meta'] ?? [];
$requestedKelas = $data['selected_kelas'] ?? '';

$kelasList = array_values(array_unique(array_filter(array_map(static fn($s) => trim((string)($s['kelas'] ?? '')), $santriList))));
natcasesort($kelasList);
$kelasList = array_values($kelasList);

$defaultKelas = '';
if ($requestedKelas !== '' && in_array($requestedKelas, $kelasList, true)) {
    $defaultKelas = $requestedKelas;
} elseif (in_array('3B', $kelasList, true)) {
    $defaultKelas = '3B';
} elseif (!empty($kelasList)) {
    $defaultKelas = $kelasList[0];
}

$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$statusOptions = [
    'Hadir' => 'hadir',
    'Izin' => 'izin',
    'Sakit' => 'sakit',
    'Alpha' => 'alpha',
];

$metaJson = json_encode($savedMeta, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<p class="breadcrumb">Panel Guru <span aria-hidden="true">/</span> Absensi</p>
<div class="att-page-header">
    <div>
        <h1>Absensi Santri</h1>
        <div class="att-context-bar" aria-label="Konteks absensi">
            <span class="att-context-pill">
                <span>Tanggal Absensi: <strong><?= $escape($todayFormatted) ?></strong></span>
            </span>
        </div>
    </div>
</div>

<?php Flasher::flash(); ?>

<div id="absensi-alert" class="att-banner" role="status" aria-live="polite" hidden>
    <span class="att-banner-icon" id="absensi-alert-icon" aria-hidden="true">✓</span>
    <span class="att-banner-text" id="absensi-alert-text"></span>
</div>

<section class="card att-card" aria-labelledby="absensi-title">
    <div class="card-heading">
        <div class="att-heading-left">
            <h2 id="absensi-title">Daftar Absensi <span id="absensi-heading-kelas"><?= $defaultKelas !== '' ? 'Kelas ' . $escape($defaultKelas) : '' ?></span></h2>
            <span class="badge" id="absensi-count-badge">0 santri</span>
        </div>
        <div class="att-heading-right">
            <span class="att-unsaved-badge" id="absensi-unsaved-badge" hidden>
                <span aria-hidden="true">●</span> Perubahan belum disimpan
            </span>
        </div>
    </div>

    <div class="toolbar att-toolbar">
        <div class="field search-field">
            <label for="absensi-search">Cari absensi</label>
            <input type="search" id="absensi-search" placeholder="Cari nama santri atau NIS..." autocomplete="off">
        </div>
        <div class="field att-kelas-field">
            <label for="absensi-kelas">Filter Kelas</label>
            <select id="absensi-kelas">
                <?php if (empty($kelasList)): ?>
                    <option value="">Belum ada kelas</option>
                <?php else: ?>
                    <?php foreach ($kelasList as $kelas): ?>
                        <option value="<?= $escape($kelas) ?>"<?= $kelas === $defaultKelas ? ' selected' : '' ?>>Kelas <?= $escape($kelas) ?></option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
    </div>

    <form id="form-absensi-harian" method="post" action="<?= BASEURL ?>/Guru/simpanAbsensi" novalidate>
        <input type="hidden" name="kelas" id="input-kelas-aktif" value="<?= $escape($defaultKelas) ?>">
        <div class="table-wrap">
            <table id="absensi-table">
                <caption>Daftar absensi harian santri</caption>
                <thead>
                    <tr>
                        <th scope="col" class="number">No</th>
                        <th scope="col" class="att-col-nis">NIS</th>
                        <th scope="col">Nama Santri</th>
                        <th scope="col" class="att-col-status">Hadir</th>
                        <th scope="col" class="att-col-status">Izin</th>
                        <th scope="col" class="att-col-status">Sakit</th>
                        <th scope="col" class="att-col-status">Alpha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($santriList as $index => $santri): ?>
                        <?php
                        $sid = (int) ($santri['id_santri'] ?? 0);
                        $kelas = trim((string) ($santri['kelas'] ?? ''));
                        $savedRecord = $todayRecords[$sid] ?? null;
                        $savedStatus = $savedRecord['status_kehadiran'] ?? '';
                        $savedGuru = $savedRecord['nama_guru'] ?? '';
                        ?>
                        <tr data-absensi-row
                            data-santri-id="<?= $sid ?>"
                            data-nis="<?= $escape($santri['nis'] ?? '') ?>"
                            data-nama="<?= $escape($santri['nama_santri'] ?? '') ?>"
                            data-kelas="<?= $escape($kelas) ?>"
                            data-saved-status="<?= $escape($savedStatus) ?>"
                            data-saved-guru="<?= $escape($savedGuru) ?>"
                            <?= $kelas !== $defaultKelas ? 'hidden' : '' ?>>
                            <td class="number" data-label="No"><?= $index + 1 ?></td>
                            <td class="att-nis" data-label="NIS"><?= $escape($santri['nis'] ?? '-') ?></td>
                            <td class="admin-name att-name-cell" data-label="Nama Santri">
                                <span class="att-student-name"><?= $escape($santri['nama_santri'] ?? '-') ?></span>
                                <span class="att-row-validation" hidden>Belum dipilih</span>
                            </td>
                            <?php foreach ($statusOptions as $statusLabel => $statusKey): ?>
                                <?php $inputId = 'att-' . $sid . '-' . $statusKey; ?>
                                <td class="att-status-cell" data-label="<?= $escape($statusLabel) ?>">
                                    <label class="att-radio" for="<?= $escape($inputId) ?>">
                                        <input type="radio"
                                               id="<?= $escape($inputId) ?>"
                                               name="statuses[<?= $sid ?>]"
                                               value="<?= $escape($statusLabel) ?>"
                                               aria-label="<?= $escape($statusLabel) ?> untuk <?= $escape($santri['nama_santri'] ?? 'santri') ?>"
                                               <?= $savedStatus === $statusLabel ? 'checked' : '' ?>>
                                        <span class="att-radio-circle" aria-hidden="true"></span>
                                    </label>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="absensi-empty-row" hidden>
                        <td colspan="7" class="empty">
                            <strong id="absensi-empty-title">Belum ada data santri</strong>
                            <span id="absensi-empty-text">Data santri pada kelas yang dipilih akan ditampilkan di sini.</span>
                            <div class="att-empty-action">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btn-reset-search" hidden>Tampilkan semua santri di kelas</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="table-bottom att-footer">
            <div class="att-footer-info">
                <p class="table-info att-progress-text" id="absensi-progress" role="status" aria-live="polite">0 dari 0 status terisi</p>
            </div>
            <div class="att-footer-actions">
                <button type="button" class="btn btn-success" id="btn-simpan-absensi" disabled>Simpan Absensi</button>
                <button type="button" class="btn btn-ubah-absensi" id="btn-ubah-absensi" hidden>Ubah Absensi</button>
                <button type="button" class="btn btn-secondary" id="btn-batal-edit" hidden>Batal</button>
                <button type="button" class="btn btn-success" id="btn-simpan-perubahan" hidden>Simpan Perubahan</button>
            </div>
        </div>
    </form>
</section>

<div class="modal fade" id="modalKonfirmasiKelas" tabindex="-1" aria-labelledby="modalKonfirmasiKelasLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalKonfirmasiKelasLabel">Perubahan Belum Disimpan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup" id="btn-konfirmasi-close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="konfirmasi-kelas-text">Anda memiliki perubahan absensi yang belum disimpan. Yakin ingin pindah kelas dan membuang perubahan tersebut?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal" id="btn-konfirmasi-batal">Tetap di Kelas Ini</button>
                <button type="button" class="btn btn-danger btn-sm" id="btn-konfirmasi-lanjut">Pindah &amp; Buang Perubahan</button>
            </div>
        </div>
    </div>
</div>

<div id="guru-absensi-config"
     data-save-url="<?= BASEURL ?>/Guru/simpanAbsensi"
     data-today-formatted="<?= $escape($todayFormatted) ?>"
     data-guru-nama="<?= $escape($guruNama) ?>"
     data-saved-meta="<?= $escape($metaJson ?: '{}') ?>"></div>
<script src="<?= BASEURL ?>/js/guru-absensi.js?v=<?= @filemtime(__DIR__ . '/../../../public/js/guru-absensi.js') ?: '1' ?>"></script>
