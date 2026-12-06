<?php
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$children = $data['santri'] ?? [];
?>
<h1>Ringkasan monitoring</h1>
<p class="subtitle">Perkembangan dan kegiatan anak Anda.</p>
<?php if (!$children): ?>
    <section class="card"><p class="empty"><strong>Belum ada santri terhubung</strong>Hubungi admin untuk menautkan data anak ke akun Anda.</p></section>
<?php endif; ?>
<?php foreach ($children as $child): ?>
    <?php
    $milikAnak = static fn($row) => (int) $row['id_santri'] === (int) $child['id_santri'];
    $absensi = array_values(array_filter($data['absensi'] ?? [], $milikAnak));
    $hafalan = array_values(array_filter($data['hafalan'] ?? [], $milikAnak));
    $pelanggaran = array_values(array_filter($data['pelanggaran'] ?? [], $milikAnak));
    $hadir = count(array_filter($absensi, static fn($row) => $row['status_kehadiran'] === 'Hadir'));
    $izinSakit = count(array_filter($absensi, static fn($row) => in_array($row['status_kehadiran'], ['Izin', 'Sakit'], true)));
    $belumSelesai = count(array_filter($pelanggaran, static fn($row) => $row['status_sanksi'] !== 'Selesai'));
    $terakhir = $hafalan[0] ?? null;
    ?>
    <section class="child-overview" aria-label="Ringkasan <?= $escape($child['nama_santri']) ?>">
        <div class="child-card">
            <h2><?= $escape($child['nama_santri']) ?></h2>
            <p>NIS <?= $escape($child['nis']) ?> &middot; Kelas <?= $escape($child['kelas']) ?></p>
            <span><?= (int) ($child['target_juz'] ?? 0) > 0 ? 'Target ' . (int) $child['target_juz'] . ' juz' : 'Target juz belum ditetapkan' ?></span>
        </div>
        <h2 class="section-title">Kehadiran &middot; Seluruh catatan</h2>
        <div class="parent-stats">
            <a class="kpi" href="<?= BASEURL ?>/Ortu/absensi"><span class="kpi-label">Hadir</span><strong class="kpi-value"><?= $hadir ?></strong></a>
            <a class="kpi" href="<?= BASEURL ?>/Ortu/absensi"><span class="kpi-label">Izin / sakit</span><strong class="kpi-value"><?= $izinSakit ?></strong></a>
        </div>
        <div class="parent-stats">
            <a class="card overview-link" href="<?= BASEURL ?>/Ortu/hafalan">
                <span class="kpi-label">Hafalan terakhir</span>
                <strong><?= $terakhir ? $escape($terakhir['surah']) : 'Belum ada setoran' ?></strong>
                <span><?= $terakhir ? 'Juz ' . (int) $terakhir['juz'] . ' - Ayat ' . $escape($terakhir['ayat']) : 'Catatan akan tampil di sini.' ?></span>
                <?php if ($terakhir): ?><small><?= $escape($terakhir['tanggal']) ?></small><?php endif; ?>
            </a>
            <a class="card overview-link" href="<?= BASEURL ?>/Ortu/pelanggaran">
                <span class="kpi-label">Pelanggaran</span><strong><?= $belumSelesai ?> belum selesai</strong><span>Lihat catatan dan sanksi &rarr;</span>
            </a>
        </div>
    </section>
<?php endforeach; ?>
