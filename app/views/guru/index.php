<?php
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$absensi = $data['absensi'] ?? [];
$hafalan = $data['hafalan'] ?? [];
$pelanggaran = $data['pelanggaran'] ?? [];
$belumSelesai = array_filter($pelanggaran, static fn($row) => ($row['status_sanksi'] ?? '') !== 'Selesai');
?>
<h1>Ringkasan monitoring</h1>
<p class="subtitle">Catatan <?= $escape($_SESSION['user'] ?? '') ?> &middot; Seluruh periode</p>
<section class="kpi-grid" aria-label="Ringkasan kegiatan">
    <?php foreach ([['Kehadiran', count($absensi)], ['Setoran hafalan', count($hafalan)], ['Pelanggaran', count($pelanggaran)], ['Belum selesai', count($belumSelesai)]] as [$label, $count]): ?>
        <div class="kpi"><span class="kpi-label"><?= $label ?></span><strong class="kpi-value"><?= $count ?></strong><span class="kpi-note">Seluruh catatan Anda</span></div>
    <?php endforeach; ?>
</section>
<h2 class="section-title">Catat kegiatan</h2>
<div class="activity-grid">
    <?php foreach (['absensi' => 'Catat absensi', 'hafalan' => 'Catat hafalan', 'pelanggaran' => 'Catat pelanggaran'] as $route => $label): ?>
        <a class="activity-link" href="<?= BASEURL ?>/Guru/<?= $route ?>"><span><?= $label ?></span><span aria-hidden="true">&rarr;</span></a>
    <?php endforeach; ?>
</div>
<section class="card">
    <div class="card-heading"><h2>Perlu tindak lanjut</h2><span class="badge"><?= count($belumSelesai) ?> belum selesai</span></div>
    <?php if (!$belumSelesai): ?>
        <p class="empty">Tidak ada pelanggaran yang perlu ditindaklanjuti.</p>
    <?php else: ?>
        <?php foreach (array_slice($belumSelesai, 0, 5) as $row): ?>
            <a class="record-link" href="<?= BASEURL ?>/Guru/pelanggaran"><span><strong><?= $escape($row['nama_santri'] ?? '') ?></strong><small><?= $escape($row['jenis_pelanggaran'] ?? '') ?></small></span><span aria-hidden="true">&rarr;</span></a>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
