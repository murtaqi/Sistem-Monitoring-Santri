<?php
$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$records = $tableConfig['records'] ?? [];
$columns = $tableConfig['columns'] ?? [];
$totalCols = count($columns) + 1;
$defaultEmptyTitle = $tableConfig['emptyTitle'] ?? 'Belum ada data';
$defaultEmptyText = $tableConfig['emptyText'] ?? 'Data akan ditampilkan di sini setelah tersedia.';
?>
<p class="breadcrumb">Monitoring Anak <span aria-hidden="true">/</span> <?= $escape($tableConfig['breadcrumb'] ?? '') ?></p>
<h1><?= $escape($tableConfig['title'] ?? '') ?></h1>
<p class="subtitle"><?= $escape($tableConfig['subtitle'] ?? '') ?></p>

<div class="summary">
    <span class="summary-icon" aria-hidden="true">
        <?= $tableConfig['iconSvg'] ?? '' ?>
    </span>
    <div>
        <span class="summary-label"><?= $escape($tableConfig['summaryLabel'] ?? 'Total Data') ?></span>
        <strong><?= count($records) ?></strong>
    </div>
</div>

<section class="card" aria-labelledby="ortu-list-title">
    <div class="card-heading">
        <h2 id="ortu-list-title"><?= $escape($tableConfig['cardTitle'] ?? '') ?></h2>
        <span class="badge"><?= count($records) ?> data</span>
    </div>
    <div class="toolbar">
        <div class="field search-field">
            <label for="tbl-search"><?= $escape($tableConfig['searchLabel'] ?? 'Cari data') ?></label>
            <input type="search" id="tbl-search" placeholder="<?= $escape($tableConfig['searchPlaceholder'] ?? 'Cari data...') ?>" autocomplete="off">
        </div>
        <div class="field">
            <label for="tbl-limit">Baris per halaman</label>
            <select id="tbl-limit">
                <option value="10">10 baris</option>
                <option value="25">25 baris</option>
                <option value="50">50 baris</option>
            </select>
        </div>
    </div>
    <div class="table-wrap">
        <table id="tbl-data">
            <caption><?= $escape($tableConfig['caption'] ?? '') ?></caption>
            <thead>
                <tr>
                    <th scope="col" class="number">No</th>
                    <?php foreach ($columns as $col): ?>
                        <th scope="col"><?= $escape($col['label']) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $index => $record): ?>
                    <tr data-row <?= $index >= 10 ? 'hidden' : '' ?>>
                        <td class="number"><?= $index + 1 ?></td>
                        <?php foreach ($columns as $col): ?>
                            <?php
                            $val = $record[$col['key']] ?? null;
                            $display = ($val !== null && $val !== '') ? $val : '-';
                            $classAttr = !empty($col['class']) ? ' class="' . $escape($col['class']) . '"' : '';
                            ?>
                            <td<?= $classAttr ?>>
                                <?php if (!empty($col['badge']) && is_callable($col['badge'])): ?>
                                    <?php $badgeStyle = $col['badge']((string) $display); ?>
                                    <span style="padding:3px 10px;border-radius:12px;font-size:12px;font-weight:600;<?= $badgeStyle ?>"><?= $escape($display) ?></span>
                                <?php else: ?>
                                    <?= $escape($display) ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                <tr id="row-empty" <?= count($records) ? 'hidden' : '' ?>>
                    <td colspan="<?= $totalCols ?>" class="empty">
                        <strong id="empty-title"><?= $escape($defaultEmptyTitle) ?></strong>
                        <span id="empty-text"><?= $escape($defaultEmptyText) ?></span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="table-bottom">
        <p class="table-info" id="tbl-summary" role="status" aria-live="polite">Menampilkan <?= count($records) ? 1 : 0 ?>–<?= min(10, count($records)) ?> dari <?= count($records) ?> data</p>
        <nav class="pagination" aria-label="Halaman tabel" id="tbl-pagination" hidden>
            <button type="button" id="tbl-prev" disabled>Sebelumnya</button>
            <span class="page-info" id="tbl-page"></span>
            <button type="button" id="tbl-next">Berikutnya</button>
        </nav>
    </div>
</section>

<script>
(() => {
    const search = document.getElementById('tbl-search');
    if (!search) return;
    const limit = document.getElementById('tbl-limit');
    const rows = Array.from(document.querySelectorAll('[data-row]'));
    const records = rows.map(row => ({
        row,
        text: Array.from(row.cells).slice(1).map(c => c.textContent).join(' ').toLocaleLowerCase('id')
    }));
    const prev = document.getElementById('tbl-prev');
    const next = document.getElementById('tbl-next');
    const emptyTitle = document.getElementById('empty-title');
    const emptyText = document.getElementById('empty-text');
    const defaultTitle = <?= json_encode($defaultEmptyTitle) ?>;
    const defaultText = <?= json_encode($defaultEmptyText) ?>;
    let page = 1;

    const render = () => {
        const kw = search.value.trim().toLocaleLowerCase('id');
        const matches = records.filter(r => r.text.includes(kw));
        const size = Number(limit.value);
        const pages = Math.max(1, Math.ceil(matches.length / size));
        page = Math.min(page, pages);
        const start = (page - 1) * size;
        rows.forEach(r => { r.row.hidden = true; });
        matches.slice(start, start + size).forEach((r, i) => {
            r.row.hidden = false;
            r.row.cells[0].textContent = start + i + 1;
        });
        document.getElementById('row-empty').hidden = matches.length > 0;
        if (matches.length === 0) {
            emptyTitle.textContent = rows.length ? 'Data tidak ditemukan' : defaultTitle;
            emptyText.textContent = rows.length ? 'Coba gunakan kata kunci lain.' : defaultText;
        }
        document.getElementById('tbl-summary').textContent = `Menampilkan ${matches.length ? start + 1 : 0}–${Math.min(start + size, matches.length)} dari ${matches.length} data${kw ? ` (total ${rows.length})` : ''}`;
        document.getElementById('tbl-page').textContent = `${page} / ${pages}`;
        document.getElementById('tbl-pagination').hidden = false;
        prev.disabled = page <= 1;
        next.disabled = page >= pages;
    };

    search.addEventListener('input', () => { page = 1; render(); });
    limit.addEventListener('change', () => { page = 1; render(); });
    prev.addEventListener('click', () => { if (page > 1) { page--; render(); } });
    next.addEventListener('click', () => { page++; render(); });
    render();
})();
</script>
