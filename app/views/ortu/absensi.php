<?php
$tableConfig = [
    'breadcrumb' => 'Absensi Anak',
    'title' => 'Absensi Anak',
    'subtitle' => 'Catatan kehadiran harian anak Anda di pesantren.',
    'summaryLabel' => 'Total Catatan Absensi',
    'cardTitle' => 'Riwayat Absensi Anak',
    'caption' => 'Daftar absensi anak pada sistem monitoring santri',
    'searchLabel' => 'Cari absensi',
    'searchPlaceholder' => 'Cari tanggal, nama santri, atau status...',
    'emptyTitle' => 'Belum ada data absensi anak',
    'emptyText' => 'Catatan kehadiran anak akan tampil di sini setelah diinput oleh guru.',
    'iconSvg' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
    'records' => $data['absensi'] ?? [],
    'columns' => [
        ['key' => 'tanggal', 'label' => 'Tanggal'],
        ['key' => 'nama_santri', 'label' => 'Nama Santri', 'class' => 'admin-name'],
        ['key' => 'kelas', 'label' => 'Kelas'],
        [
            'key' => 'status_kehadiran',
            'label' => 'Status Kehadiran',
            'badge' => static function ($val) {
                return match (strtolower($val)) {
                    'hadir' => 'background:#d1fae5;color:#065f46;',
                    'izin' => 'background:#dbeafe;color:#1e40af;',
                    'sakit' => 'background:#fef3c7;color:#92400e;',
                    'alpha' => 'background:#fee2e2;color:#991b1b;',
                    default => 'background:#f3f4f6;color:#374151;',
                };
            },
        ],
        ['key' => 'catatan', 'label' => 'Catatan'],
    ],
];
require __DIR__ . '/_table_page.php';
