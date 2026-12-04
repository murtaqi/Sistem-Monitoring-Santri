<?php
$tableConfig = [
    'breadcrumb' => 'Hafalan Anak',
    'title' => 'Hafalan Anak',
    'subtitle' => 'Perkembangan setoran hafalan Al-Qur\'an anak Anda.',
    'summaryLabel' => 'Total Setoran Hafalan',
    'cardTitle' => 'Riwayat Hafalan Anak',
    'caption' => 'Daftar setoran hafalan anak pada sistem monitoring santri',
    'searchLabel' => 'Cari hafalan',
    'searchPlaceholder' => 'Cari tanggal, nama santri, surah, atau juz...',
    'emptyTitle' => 'Belum ada data hafalan anak',
    'emptyText' => 'Catatan setoran hafalan anak akan tampil di sini setelah diinput oleh guru.',
    'iconSvg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
    'records' => $data['hafalan'] ?? [],
    'columns' => [
        ['key' => 'tanggal', 'label' => 'Tanggal'],
        ['key' => 'nama_santri', 'label' => 'Nama Santri', 'class' => 'admin-name'],
        ['key' => 'kelas', 'label' => 'Kelas'],
        ['key' => 'surah', 'label' => 'Surah'],
        ['key' => 'juz', 'label' => 'Juz'],
        ['key' => 'ayat', 'label' => 'Ayat'],
        [
            'key' => 'status_setoran',
            'label' => 'Status Setoran',
            'badge' => static function ($val) {
                return match (strtolower($val)) {
                    'lancar' => 'background:#d1fae5;color:#065f46;',
                    'kurang lancar' => 'background:#fef3c7;color:#92400e;',
                    'belum lancar' => 'background:#fee2e2;color:#991b1b;',
                    default => 'background:#f3f4f6;color:#374151;',
                };
            },
        ],
        ['key' => 'nilai_kelancaran', 'label' => 'Nilai'],
    ],
];
require __DIR__ . '/_table_page.php';
