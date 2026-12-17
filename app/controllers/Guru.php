<?php

    class Guru extends Controller {
        public function __construct(){
            $this->authGuru();
        }

        public function index() {
            $data['judul'] = 'Dashboard Guru';
            $idGuru = $this->getLoggedInGuruId();
            $data['absensi'] = $this->model('Absensi_model')->getAll($idGuru);
            $data['hafalan'] = $this->model('Hafalan_model')->getAll($idGuru);
            $data['pelanggaran'] = $this->model('Pelanggaran_model')->getAll($idGuru);

            $this->view('templates/header_guru', $data);
            $this->view('guru/index', $data);
            $this->view('templates/footer');
        }

        public function laporan() {
            $data['judul'] = 'Dashboard Sistem Informasi';
            $data['subtitle'] = 'Ringkasan data santri, kehadiran, dan pelanggaran yang Anda catat.';
            $dashboard = $this->model('Dashboard_model');
            $idGuru = $dashboard->getGuruIdByName($_SESSION['user'] ?? '');
            $data['totalSantri'] = $dashboard->totalSantri();
            $data['totalPelanggaran'] = $dashboard->totalPelanggaran($idGuru);
            $data['pelanggaranBelumSelesai'] = $dashboard->pelanggaranBelumSelesai($idGuru);
            $data['absensiPerStatus'] = $dashboard->absensiPerStatus($idGuru);
            $data['pelanggaranPerStatus'] = $dashboard->pelanggaranPerStatus($idGuru);
            $data['totalHafalan'] = $dashboard->totalHafalan($idGuru);
            $data['hafalanPerStatus'] = $dashboard->hafalanPerStatus($idGuru);
            $data['absensiPerBulan'] = $dashboard->absensiPerBulan($idGuru);
            $data['absensiTerbaru'] = $dashboard->absensiTerbaru(10, $idGuru);

            $this->view('templates/header_guru', $data);
            $this->view('guru/laporan', $data);
            $this->view('templates/footer');
        }

        private function getLoggedInGuruId() {
            return $this->model('Dashboard_model')->getGuruIdByName($_SESSION['user'] ?? '');
        }

        private function redirectGuru($section, $message = null, $type = 'success') {
            if ($message !== null) {
                Flasher::setFlash($message, $type);
            }
            header('Location: ' . BASEURL . '/Guru/' . $section);
            exit;
        }

        private function validateBaseInput($section) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirectGuru($section);
            }
            $idGuru = $this->getLoggedInGuruId();
            if ($idGuru <= 0) {
                $this->redirectGuru($section, 'Akun guru tidak ditemukan', 'danger');
            }
            $idSantri = (int) ($_POST['id_santri'] ?? 0);
            $nis = trim((string) ($_POST['nis'] ?? ''));
            $santriModel = $this->model('Santri_model');
            if ($idSantri <= 0 && $nis !== '') {
                $santriByNis = $santriModel->getSantriByNis($nis);
                if ($santriByNis && isset($santriByNis['id_santri'])) {
                    $idSantri = (int) $santriByNis['id_santri'];
                }
            }
            $tanggal = trim((string) ($_POST['tanggal'] ?? ''));
            if ($idSantri <= 0 || !$santriModel->getById($idSantri)) {
                $this->redirectGuru($section, 'Santri / NIS tidak valid', 'danger');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
                $this->redirectGuru($section, 'Tanggal tidak valid', 'danger');
            }
            return ['id_guru' => $idGuru, 'id_santri' => $idSantri, 'tanggal' => $tanggal];
        }

        private function formatTanggalIndonesia($dateIso) {
            $bulan = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
            ];
            $parts = explode('-', $dateIso);
            if (count($parts) !== 3) {
                return $dateIso;
            }
            return (int) $parts[2] . ' ' . ($bulan[(int) $parts[1]] ?? $parts[1]) . ' ' . $parts[0];
        }

        public function absensi($kelas = '') {
            date_default_timezone_set('Asia/Jakarta');
            $today = date('Y-m-d');
            $santriList = $this->model('Santri_model')->getAll();
            $todayRows = $this->model('Absensi_model')->getByTanggal($today);
            $todayMap = [];
            foreach ($todayRows as $row) {
                $sid = (int) ($row['id_santri'] ?? 0);
                if ($sid > 0 && !isset($todayMap[$sid])) {
                    $todayMap[$sid] = $row;
                }
            }

            $data['judul'] = 'Absensi Santri';
            $data['santri'] = $santriList;
            $data['today_records'] = $todayMap;
            $data['today_iso'] = $today;
            $data['today_formatted'] = $this->formatTanggalIndonesia($today);
            $data['guru_nama'] = $_SESSION['user'] ?? 'Guru';
            $data['saved_meta'] = $_SESSION['absensi_saved_meta'][$today] ?? [];
            $data['selected_kelas'] = urldecode(trim((string) $kelas));

            $this->view('templates/header_guru', $data);
            $this->view('guru/absensi', $data);
            $this->view('templates/footer');
        }

        public function simpanAbsensi() {
            date_default_timezone_set('Asia/Jakarta');
            $isJson = strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false
                || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

            $respond = static function ($statusCode, $payload) use ($isJson) {
                if ($isJson) {
                    http_response_code($statusCode);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode($payload);
                    exit;
                }
                Flasher::setFlash($payload['message'] ?? 'Terjadi kesalahan', !empty($payload['ok']) ? 'success' : 'danger');
                $kelasParam = !empty($payload['kelas']) ? '/' . urlencode((string) $payload['kelas']) : '';
                header('Location: ' . BASEURL . '/Guru/absensi' . $kelasParam);
                exit;
            };

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $respond(405, ['ok' => false, 'message' => 'Metode tidak diizinkan']);
            }

            $idGuru = $this->getLoggedInGuruId();
            if ($idGuru <= 0) {
                $respond(403, ['ok' => false, 'message' => 'Akun guru tidak ditemukan']);
            }

            $raw = $isJson ? json_decode((string) file_get_contents('php://input'), true) : $_POST;
            if (!is_array($raw)) {
                $respond(400, ['ok' => false, 'message' => 'Data absensi tidak valid']);
            }

            $kelas = trim((string) ($raw['kelas'] ?? ''));
            $statuses = $raw['statuses'] ?? [];
            if ($kelas === '' || !is_array($statuses)) {
                $respond(422, ['ok' => false, 'message' => 'Kelas dan status kehadiran wajib diisi', 'kelas' => $kelas]);
            }

            $allSantri = $this->model('Santri_model')->getAll();
            $classSantri = array_values(array_filter($allSantri, static fn($s) => trim((string) ($s['kelas'] ?? '')) === $kelas));
            if (empty($classSantri)) {
                $respond(422, ['ok' => false, 'message' => 'Tidak ada santri pada kelas ' . $kelas, 'kelas' => $kelas]);
            }

            $items = [];
            $missing = [];
            foreach ($classSantri as $s) {
                $sid = (int) ($s['id_santri'] ?? 0);
                $status = trim((string) ($statuses[(string) $sid] ?? ($statuses[$sid] ?? '')));
                if (!in_array($status, ['Hadir', 'Izin', 'Sakit', 'Alpha'], true)) {
                    $missing[] = $sid;
                } else {
                    $items[] = ['id_santri' => $sid, 'status_kehadiran' => $status];
                }
            }

            if (!empty($missing)) {
                $respond(422, [
                    'ok' => false,
                    'message' => 'Lengkapi status kehadiran untuk semua santri (' . count($missing) . ' santri belum diisi).',
                    'missingIds' => $missing,
                    'kelas' => $kelas
                ]);
            }

            $today = date('Y-m-d');
            $absensiModel = $this->model('Absensi_model');
            $existingRows = $absensiModel->getByTanggal($today);
            $existingIds = [];
            foreach ($existingRows as $row) {
                $existingIds[(int) ($row['id_santri'] ?? 0)] = true;
            }
            $isUpdate = false;
            foreach ($items as $item) {
                if (isset($existingIds[$item['id_santri']])) {
                    $isUpdate = true;
                    break;
                }
            }

            $absensiModel->saveBatch($idGuru, $today, $items);
            $savedAt = date('H:i') . ' WIB';
            $guruNama = $_SESSION['user'] ?? 'Guru';
            $_SESSION['absensi_saved_meta'][$today][$kelas] = [
                'saved_at' => $savedAt,
                'guru' => $guruNama
            ];

            $this->catatLog(
                $isUpdate ? 'UPDATE' : 'CREATE',
                'Absensi',
                ($isUpdate ? 'Memperbarui' : 'Menyimpan') . ' absensi Kelas ' . $kelas . ' (' . count($items) . ' santri)'
            );

            $respond(200, [
                'ok' => true,
                'message' => 'Absensi Kelas ' . $kelas . ' berhasil disimpan. Semua status kehadiran sudah terisi.',
                'savedAt' => $savedAt,
                'guru' => $guruNama,
                'kelas' => $kelas,
                'tanggal' => $this->formatTanggalIndonesia($today),
                'count' => count($items)
            ]);
        }

        public function tambahAbsensi() {
            $base = $this->validateBaseInput('absensi');
            $status = trim((string) ($_POST['status_kehadiran'] ?? ''));
            if (!in_array($status, ['Hadir', 'Izin', 'Sakit', 'Alpha'], true)) {
                $this->redirectGuru('absensi', 'Status kehadiran tidak valid', 'danger');
            }
            $payload = $base + [
                'status_kehadiran' => $status,
                'catatan' => $_POST['catatan'] ?? '',
            ];
            if ($this->model('Absensi_model')->addAbsensi($payload) > 0) {
                $this->catatLog('CREATE', 'Absensi', 'Menambah absensi santri ID #' . $base['id_santri'] . ' (' . $status . ')');
                $this->redirectGuru('absensi', 'Absensi Berhasil Ditambahkan', 'success');
            }
            $this->redirectGuru('absensi', 'Absensi Gagal Ditambahkan', 'danger');
        }

        public function updateAbsensi() {
            $base = $this->validateBaseInput('absensi');
            $idAbsensi = (int) ($_POST['id_absensi'] ?? 0);
            $status = trim((string) ($_POST['status_kehadiran'] ?? ''));
            if ($idAbsensi <= 0 || !in_array($status, ['Hadir', 'Izin', 'Sakit', 'Alpha'], true)) {
                $this->redirectGuru('absensi', 'Data absensi tidak valid', 'danger');
            }
            $model = $this->model('Absensi_model');
            if (!$model->getByIdAndGuru($idAbsensi, $base['id_guru'])) {
                $this->redirectGuru('absensi', 'Data absensi tidak ditemukan', 'danger');
            }
            $model->updateAbsensi($base + [
                'id_absensi' => $idAbsensi,
                'status_kehadiran' => $status,
                'catatan' => $_POST['catatan'] ?? '',
            ]);
            $this->catatLog('UPDATE', 'Absensi', 'Mengubah absensi #' . $idAbsensi . ' (' . $status . ')');
            $this->redirectGuru('absensi', 'Absensi Berhasil Diubah', 'success');
        }

        public function deleteAbsensi($id = 0) {
            $idGuru = $this->getLoggedInGuruId();
            if ((int) $id > 0 && $this->model('Absensi_model')->deleteAbsensi((int) $id, $idGuru) > 0) {
                $this->catatLog('DELETE', 'Absensi', 'Menghapus absensi #' . (int) $id);
                $this->redirectGuru('absensi', 'Absensi Berhasil Dihapus', 'success');
            }
            $this->redirectGuru('absensi', 'Absensi Gagal Dihapus', 'danger');
        }

        public function hafalan() {
            $idGuru = $this->getLoggedInGuruId();
            $data['judul'] = 'Hafalan Santri';
            $data['hafalan'] = $this->model('Hafalan_model')->getAll($idGuru);
            $data['santri'] = $this->model('Santri_model')->getAll();

            $this->view('templates/header_guru', $data);
            $this->view('guru/hafalan', $data);
            $this->view('templates/footer');
        }

        public function tambahHafalan() {
            $base = $this->validateBaseInput('hafalan');
            $surah = trim((string) ($_POST['surah'] ?? ''));
            $juz = (int) ($_POST['juz'] ?? 0);
            $ayat = trim((string) ($_POST['ayat'] ?? ''));
            $statusSetoran = trim((string) ($_POST['status_setoran'] ?? ''));
            $nilai = $_POST['nilai_kelancaran'] ?? '';
            if ($surah === '' || $juz < 1 || $juz > 30 || $ayat === '' || !in_array($statusSetoran, ['Lancar', 'Kurang Lancar', 'Belum Lancar'], true) || !is_numeric($nilai) || $nilai < 0 || $nilai > 100) {
                $this->redirectGuru('hafalan', 'Data hafalan tidak valid atau belum lengkap', 'danger');
            }
            $payload = $base + [
                'surah' => $surah,
                'juz' => $juz,
                'ayat' => $ayat,
                'status_setoran' => $statusSetoran,
                'nilai_kelancaran' => $nilai,
            ];
            if ($this->model('Hafalan_model')->addHafalan($payload) > 0) {
                $this->catatLog('CREATE', 'Hafalan', 'Menambah hafalan santri ID #' . $base['id_santri'] . ' (' . $surah . ' Juz ' . $juz . ')');
                $this->redirectGuru('hafalan', 'Hafalan Berhasil Ditambahkan', 'success');
            }
            $this->redirectGuru('hafalan', 'Hafalan Gagal Ditambahkan', 'danger');
        }

        public function updateHafalan() {
            $base = $this->validateBaseInput('hafalan');
            $idHafalan = (int) ($_POST['id_hafalan'] ?? 0);
            $surah = trim((string) ($_POST['surah'] ?? ''));
            $juz = (int) ($_POST['juz'] ?? 0);
            $ayat = trim((string) ($_POST['ayat'] ?? ''));
            $statusSetoran = trim((string) ($_POST['status_setoran'] ?? ''));
            $nilai = $_POST['nilai_kelancaran'] ?? '';
            if ($idHafalan <= 0 || $surah === '' || $juz < 1 || $juz > 30 || $ayat === '' || !in_array($statusSetoran, ['Lancar', 'Kurang Lancar', 'Belum Lancar'], true) || !is_numeric($nilai) || $nilai < 0 || $nilai > 100) {
                $this->redirectGuru('hafalan', 'Data hafalan tidak valid atau belum lengkap', 'danger');
            }
            $model = $this->model('Hafalan_model');
            if (!$model->getByIdAndGuru($idHafalan, $base['id_guru'])) {
                $this->redirectGuru('hafalan', 'Data hafalan tidak ditemukan', 'danger');
            }
            $model->updateHafalan($base + [
                'id_hafalan' => $idHafalan,
                'surah' => $surah,
                'juz' => $juz,
                'ayat' => $ayat,
                'status_setoran' => $statusSetoran,
                'nilai_kelancaran' => $nilai,
            ]);
            $this->catatLog('UPDATE', 'Hafalan', 'Mengubah hafalan #' . $idHafalan . ' (' . $surah . ' Juz ' . $juz . ')');
            $this->redirectGuru('hafalan', 'Hafalan Berhasil Diubah', 'success');
        }

        public function deleteHafalan($id = 0) {
            $idGuru = $this->getLoggedInGuruId();
            if ((int) $id > 0 && $this->model('Hafalan_model')->deleteHafalan((int) $id, $idGuru) > 0) {
                $this->catatLog('DELETE', 'Hafalan', 'Menghapus hafalan #' . (int) $id);
                $this->redirectGuru('hafalan', 'Hafalan Berhasil Dihapus', 'success');
            }
            $this->redirectGuru('hafalan', 'Hafalan Gagal Dihapus', 'danger');
        }

        public function pelanggaran() {
            $idGuru = $this->getLoggedInGuruId();
            $data['judul'] = 'Pelanggaran Santri';
            $data['pelanggaran'] = $this->model('Pelanggaran_model')->getAll($idGuru);
            $data['santri'] = $this->model('Santri_model')->getAll();

            $this->view('templates/header_guru', $data);
            $this->view('guru/pelanggaran', $data);
            $this->view('templates/footer');
        }

        public function tambahPelanggaran() {
            $base = $this->validateBaseInput('pelanggaran');
            $jenis = trim((string) ($_POST['jenis_pelanggaran'] ?? ''));
            $sanksi = trim((string) ($_POST['sanksi'] ?? ''));
            $statusSanksi = trim((string) ($_POST['status_sanksi'] ?? ''));
            if ($jenis === '' || $sanksi === '' || !in_array($statusSanksi, ['Belum Selesai', 'Selesai'], true)) {
                $this->redirectGuru('pelanggaran', 'Data pelanggaran tidak valid atau belum lengkap', 'danger');
            }
            $payload = $base + [
                'jenis_pelanggaran' => $jenis,
                'sanksi' => $sanksi,
                'status_sanksi' => $statusSanksi,
            ];
            if ($this->model('Pelanggaran_model')->addPelanggaran($payload) > 0) {
                $this->catatLog('CREATE', 'Pelanggaran', 'Mencatat pelanggaran santri ID #' . $base['id_santri'] . ' (' . $jenis . ')');
                $this->redirectGuru('pelanggaran', 'Pelanggaran Berhasil Ditambahkan', 'success');
            }
            $this->redirectGuru('pelanggaran', 'Pelanggaran Gagal Ditambahkan', 'danger');
        }

        public function updatePelanggaran() {
            $base = $this->validateBaseInput('pelanggaran');
            $idPelanggaran = (int) ($_POST['id_pelanggaran'] ?? 0);
            $jenis = trim((string) ($_POST['jenis_pelanggaran'] ?? ''));
            $sanksi = trim((string) ($_POST['sanksi'] ?? ''));
            $statusSanksi = trim((string) ($_POST['status_sanksi'] ?? ''));
            if ($idPelanggaran <= 0 || $jenis === '' || $sanksi === '' || !in_array($statusSanksi, ['Belum Selesai', 'Selesai'], true)) {
                $this->redirectGuru('pelanggaran', 'Data pelanggaran tidak valid atau belum lengkap', 'danger');
            }
            $model = $this->model('Pelanggaran_model');
            if (!$model->getByIdAndGuru($idPelanggaran, $base['id_guru'])) {
                $this->redirectGuru('pelanggaran', 'Data pelanggaran tidak ditemukan', 'danger');
            }
            $model->updatePelanggaran($base + [
                'id_pelanggaran' => $idPelanggaran,
                'jenis_pelanggaran' => $jenis,
                'sanksi' => $sanksi,
                'status_sanksi' => $statusSanksi,
            ]);
            $this->catatLog('UPDATE', 'Pelanggaran', 'Mengubah pelanggaran #' . $idPelanggaran . ' (' . $statusSanksi . ')');
            $this->redirectGuru('pelanggaran', 'Pelanggaran Berhasil Diubah', 'success');
        }

        public function deletePelanggaran($id = 0) {
            $idGuru = $this->getLoggedInGuruId();
            if ((int) $id > 0 && $this->model('Pelanggaran_model')->deletePelanggaran((int) $id, $idGuru) > 0) {
                $this->catatLog('DELETE', 'Pelanggaran', 'Menghapus pelanggaran #' . (int) $id);
                $this->redirectGuru('pelanggaran', 'Pelanggaran Berhasil Dihapus', 'success');
            }
            $this->redirectGuru('pelanggaran', 'Pelanggaran Gagal Dihapus', 'danger');
        }

        public function selesaikanPelanggaran($id = 0) {
            $idGuru = $this->getLoggedInGuruId();
            $idPelanggaran = (int) $id;
            $model = $this->model('Pelanggaran_model');
            if ($idPelanggaran > 0 && $model->getByIdAndGuru($idPelanggaran, $idGuru)) {
                $model->selesaikanPelanggaran($idPelanggaran, $idGuru);
                $this->catatLog('UPDATE', 'Pelanggaran', 'Menyelesaikan pelanggaran #' . $idPelanggaran);
                $this->redirectGuru('pelanggaran', 'Status Pelanggaran Diubah Menjadi Selesai', 'success');
            }
            $this->redirectGuru('pelanggaran', 'Data pelanggaran tidak ditemukan', 'danger');
        }
    }
