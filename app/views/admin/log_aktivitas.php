<?php
$escape = static function ($value) {
    return htmlspecialchars((string)($value ?? '-'), ENT_QUOTES, 'UTF-8');
};

$keyword = $data['keyword'] ?? '';
$aktivitas = $data['aktivitas'] ?? '';
$logs = $data['logs'] ?? [];
$jenisList = ['CREATE', 'UPDATE', 'DELETE', 'LOGIN', 'LOGOUT'];
?>
<p class="breadcrumb">Audit Trail <span aria-hidden="true">/</span> Log Aktivitas</p>
<h1>Log Aktivitas Sistem</h1>
<p class="subtitle">Catatan jejak aktivitas penting pengguna (WHO &rarr; DID WHAT &rarr; WHEN) pada Sistem Monitoring Santri.</p>

<section class="card mb-4" aria-label="Pencarian log aktivitas">
    <div class="p-4">
        <form method="POST" action="<?= BASEURL ?>/Admin/logAktivitas" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="keyword" class="form-label">Cari</label>
                <input type="text" id="keyword" name="keyword" class="form-control" placeholder="user, modul, atau keterangan..." value="<?= $escape($keyword) ?>">
            </div>
            <div class="col-md-3">
                <label for="aktivitas" class="form-label">Jenis Aktivitas</label>
                <select id="aktivitas" name="aktivitas" class="form-select">
                    <option value="">Semua</option>
                    <?php foreach ($jenisList as $jenis): ?>
                        <option value="<?= $escape($jenis) ?>" <?= $aktivitas === $jenis ? 'selected' : '' ?>>
                            <?= $escape($jenis) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Cari</button>
            </div>
            <?php if ($keyword !== '' || $aktivitas !== ''): ?>
                <div class="col-md-2">
                    <a href="<?= BASEURL ?>/Admin/logAktivitas" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</section>

<section class="card" aria-labelledby="log-title">
    <div class="card-heading">
        <h2 id="log-title">Daftar Log Aktivitas</h2>
        <span class="badge"><?= count($logs) ?> entri</span>
    </div>
    <div class="table-wrap">
        <table class="table table-bordered table-sm mb-0">
            <thead>
                <tr>
                    <th scope="col" class="number">No</th>
                    <th scope="col">Waktu</th>
                    <th scope="col">User</th>
                    <th scope="col">Aktivitas</th>
                    <th scope="col">Modul</th>
                    <th scope="col">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="empty">
                            <strong>Belum ada log aktivitas</strong>
                            Aktivitas CRUD dan login/logout akan otomatis tercatat di sini setelah tabel <code>activity_logs</code> tersedia.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $index => $row): ?>
                        <?php
                        $act = strtoupper((string)($row['activity'] ?? ''));
                        $badgeClass = match ($act) {
                            'CREATE' => 'activity-badge--info',
                            'UPDATE' => 'activity-badge--warning',
                            'DELETE' => 'activity-badge--danger',
                            'LOGIN'  => 'activity-badge--success',
                            'LOGOUT' => 'activity-badge--danger',
                            default  => 'activity-badge--neutral',
                        };
                        ?>
                        <tr>
                            <td class="number"><?= $index + 1 ?></td>
                            <td><?= isset($row['waktu']) ? date('d-m-Y H:i', strtotime($row['waktu'])) : '-' ?></td>
                            <td class="admin-name"><?= $escape($row['username'] ?? '-') ?></td>
                            <td><span class="badge activity-badge <?= $badgeClass ?>"><?= $escape($act) ?></span></td>
                            <td><?= $escape($row['module'] ?? '-') ?></td>
                            <td><?= $escape($row['record_info'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
