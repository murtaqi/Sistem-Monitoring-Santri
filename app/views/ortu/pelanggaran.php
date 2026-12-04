<?php
$tableConfig = [
    'breadcrumb' => 'Pelanggaran Anak',
    'title' => 'Pelanggaran Anak',
    'subtitle' => 'Catatan kedisiplinan dan tindak lanjut sanksi anak Anda.',
    'summaryLabel' => 'Total Catatan Pelanggaran',
    'cardTitle' => 'Riwayat Pelanggaran Anak',
    'caption' => 'Daftar catatan pelanggaran anak pada sistem monitoring santri',
    'searchLabel' => 'Cari pelanggaran',
    'searchPlaceholder' => 'Cari tanggal, nama santri, jenis, atau sanksi...',
    'emptyTitle' => 'Belum ada data pelanggaran anak',
    'emptyText' => 'Catatan pelanggaran anak akan tampil di sini jika ada laporan dari guru.',
    'iconSvg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    'records' => $data['pelanggaran'] ?? [],
    'columns' => [
        ['key' => 'tanggal', 'label' => 'Tanggal'],
        ['key' => 'nama_santri', 'label' => 'Nama Santri', 'class' => 'admin-name'],
        ['key' => 'kelas', 'label' => 'Kelas'],
        ['key' => 'jenis_pelanggaran', 'label' => 'Jenis Pelanggaran'],
        ['key' => 'sanksi', 'label' => 'Sanksi'],
        [
            'key' => 'status_sanksi',
            'label' => 'Status Sanksi',
            'badge' => static function ($val) {
                return strtolower($val) === 'selesai'
                    ? 'background:#d1fae5;color:#065f46;'
                    : 'background:#fee2e2;color:#991b1b;';
            },
        ],
    ],
];
require __DIR__ . '/_table_page.php';
