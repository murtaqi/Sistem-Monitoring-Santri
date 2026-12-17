<?php

    class Admin extends Controller {
        public function __construct(){
            $this->authAdmin();
        }
        public function index() {
            $data['judul'] = 'Dashboard Admin';
            $data['admin'] = $this->model('Users_model')->getAllAdmin();
            $data['guru'] = $this->model('Users_model')->getAllGuru();
            $data['ortu'] = $this->model('Users_model')->getAllOrtu();
            $data['santri'] = $this->model('Santri_model')->getAll();
            $dashboard = $this->model('Dashboard_model');
            $data['totalSantri'] = $dashboard->totalSantri();
            $data['totalPelanggaran'] = $dashboard->totalPelanggaran();
            $data['pelanggaranBelumSelesai'] = $dashboard->pelanggaranBelumSelesai();
            $data['absensiPerStatus'] = $dashboard->absensiPerStatus();
            $data['pelanggaranPerStatus'] = $dashboard->pelanggaranPerStatus();
            $data['totalHafalan'] = $dashboard->totalHafalan();
            $data['hafalanPerStatus'] = $dashboard->hafalanPerStatus();
            $data['absensiPerBulan'] = $dashboard->absensiPerBulan();
            $data['absensiTerbaru'] = $dashboard->absensiTerbaru(10);

            $this->view('templates/header_admin', $data);
            $this->view('admin/index', $data);
            $this->view('templates/footer');
        }

        public function admin() {
            $data['judul'] = 'Data Admin';
            $data['admin'] = $this->model('Users_model')->getAllAdmin();

            $this->view('templates/header_admin', $data);
            $this->view('admin/admin', $data);
            $this->view('templates/footer');
        }

        public function guru() {
            $data['judul'] = 'Data Guru';
            $data['records'] = $this->model('Users_model')->getAllGuru();

            $this->view('templates/header_admin', $data);
            $this->view('admin/guru', $data);
            $this->view('templates/footer');
        }

        public function ortu() {
            $data['judul'] = 'Data Orang Tua';
            $data['records'] = $this->model('Users_model')->getAllOrtu();

            $this->view('templates/header_admin', $data);
            $this->view('admin/ortu', $data);
            $this->view('templates/footer');
        }

        public function santri() {
            $data['judul'] = 'Data Santri';
            $data['records'] = $this->model('Santri_model')->getAll();
            $data['ortu'] = $this->model('Users_model')->getAllOrtu();

            $this->view('templates/header_admin', $data);
            $this->view('admin/santri', $data);
            $this->view('templates/footer');
        }

        public function laporan() {
            header('Location: ' . BASEURL . '/Admin');
            exit;
        }

        public function laporanAbsensi($tglAwalParam = '', $tglAkhirParam = '', $idGuruParam = '') {
            $tglAwal = trim((string) ($_POST['tgl_awal'] ?? $tglAwalParam));
            $tglAkhir = trim((string) ($_POST['tgl_akhir'] ?? $tglAkhirParam));
            $rawGuru = $_POST['id_guru'] ?? $idGuruParam;
            $idGuru = $rawGuru !== '' && $rawGuru !== null ? (int) $rawGuru : null;

            $laporanModel = $this->model('Laporan_model');
            $records = [];
            $rekap = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpha' => 0];

            if ($tglAwal !== '' && $tglAkhir !== '') {
                $records = $laporanModel->getLaporanAbsensi($tglAwal, $tglAkhir, $idGuru);
                foreach ($records as $row) {
                    $status = $row['status_kehadiran'] ?? '';
                    if (isset($rekap[$status])) {
                        $rekap[$status]++;
                    }
                }
            }

            $data['judul'] = 'Laporan Absensi Santri';
            $data['guru'] = $this->model('Users_model')->getAllGuru();
            $data['tgl_awal'] = $tglAwal;
            $data['tgl_akhir'] = $tglAkhir;
            $data['id_guru'] = $idGuru;
            $data['records'] = $records;
            $data['rekap'] = $rekap;
            $data['grand_total'] = count($records);

            $this->view('templates/header_admin', $data);
            $this->view('admin/laporan_absensi', $data);
            $this->view('templates/footer');
        }

        public function exportLaporanAbsensi($tglAwal = '', $tglAkhir = '', $idGuru = '') {
            $tglAwal = trim((string) $tglAwal);
            $tglAkhir = trim((string) $tglAkhir);
            $idGuruInt = $idGuru !== '' ? (int) $idGuru : null;

            $records = [];
            if ($tglAwal !== '' && $tglAkhir !== '') {
                $records = $this->model('Laporan_model')->getLaporanAbsensi($tglAwal, $tglAkhir, $idGuruInt);
            }
            $this->outputAbsensiCsv($records);
        }

        private function outputAbsensiCsv($records) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=laporan_absensi.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'NIS', 'Nama Santri', 'Kelas', 'Guru Pencatat', 'Status Kehadiran', 'Catatan']);
            foreach ($records as $row) {
                fputcsv($out, [
                    $row['tanggal'] ?? '',
                    $row['nis'] ?? '',
                    $row['nama_santri'] ?? '',
                    $row['kelas'] ?? '',
                    $row['nama_guru'] ?? '',
                    $row['status_kehadiran'] ?? '',
                    $row['catatan'] ?? '-',
                ]);
            }
            fclose($out);
            exit;
        }

        public function laporanSantri($kelasParam = '') {
            $kelas = urldecode(trim((string) ($_POST['kelas'] ?? $kelasParam)));
            $laporanModel = $this->model('Laporan_model');
            $records = $laporanModel->getLaporanKondisiSantri($kelas);

            $totalSantri = count($records);
            $totalHafalan = 0;
            $totalPelanggaranBelumSelesai = 0;
            foreach ($records as $row) {
                $totalHafalan += (int) ($row['total_hafalan'] ?? 0);
                $totalPelanggaranBelumSelesai += (int) ($row['pelanggaran_belum_selesai'] ?? 0);
            }

            $data['judul'] = 'Laporan Kondisi Santri';
            $data['daftar_kelas'] = $laporanModel->getDaftarKelas();
            $data['kelas'] = $kelas;
            $data['records'] = $records;
            $data['total_santri'] = $totalSantri;
            $data['total_hafalan'] = $totalHafalan;
            $data['total_pelanggaran_belum_selesai'] = $totalPelanggaranBelumSelesai;

            $this->view('templates/header_admin', $data);
            $this->view('admin/laporan_santri', $data);
            $this->view('templates/footer');
        }

        public function exportLaporanSantri($kelas = '') {
            $kelas = urldecode(trim((string) $kelas));
            $records = $this->model('Laporan_model')->getLaporanKondisiSantri($kelas);
            $this->outputSantriCsv($records);
        }

        private function outputSantriCsv($records) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=laporan_kondisi_santri.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['NIS', 'Nama Santri', 'Kelas', 'Target Juz', 'Total Hafalan', 'Rata-rata Nilai', 'Total Pelanggaran', 'Pelanggaran Belum Selesai', 'Status']);
            foreach ($records as $row) {
                $belumSelesai = (int) ($row['pelanggaran_belum_selesai'] ?? 0);
                fputcsv($out, [
                    $row['nis'] ?? '',
                    $row['nama_santri'] ?? '',
                    $row['kelas'] ?? '',
                    $row['target_juz'] ?? 0,
                    $row['total_hafalan'] ?? 0,
                    $row['rata_nilai'] ?? 0,
                    $row['total_pelanggaran'] ?? 0,
                    $belumSelesai,
                    $belumSelesai > 0 ? 'Perlu Perhatian' : 'Baik',
                ]);
            }
            fclose($out);
            exit;
        }

        public function logAktivitas($keywordParam = '', $aktivitasParam = '') {
            $keyword = urldecode(trim((string) ($_POST['keyword'] ?? $keywordParam)));
            $aktivitas = urldecode(trim((string) ($_POST['aktivitas'] ?? $aktivitasParam)));

            $data['judul'] = 'Log Aktivitas';
            $data['keyword'] = $keyword;
            $data['aktivitas'] = $aktivitas;
            $data['logs'] = $this->model('Log_model')->getLogs($keyword, $aktivitas);

            $this->view('templates/header_admin', $data);
            $this->view('admin/log_aktivitas', $data);
            $this->view('templates/footer');
        }

        private function redirectAdminSection($section, $message = null, $type = 'success') {
            if ($message !== null) {
                Flasher::setFlash($message, $type);
            }
            header('Location: ' . BASEURL . '/Admin/' . $section);
            exit;
        }

        private function validateKegiatanInput($section) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->redirectAdminSection($section);
            }
            $idSantri = (int) ($_POST['id_santri'] ?? 0);
            $idGuru = (int) ($_POST['id_guru'] ?? 0);
            $tanggal = trim((string) ($_POST['tanggal'] ?? ''));

            if ($idSantri <= 0 || !$this->model('Santri_model')->getById($idSantri)) {
                $this->redirectAdminSection($section, 'Santri tidak valid', 'danger');
            }
            $guru = $this->model('Users_model')->getUserById($idGuru);
            if ($idGuru <= 0 || !$guru || ($guru['role'] ?? '') !== 'guru') {
                $this->redirectAdminSection($section, 'Guru pencatat tidak valid', 'danger');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
                $this->redirectAdminSection($section, 'Tanggal tidak valid', 'danger');
            }

            return ['id_santri' => $idSantri, 'id_guru' => $idGuru, 'tanggal' => $tanggal];
        }

        // --- Absensi (Admin) ---
        public function absensi() {
            $data['judul'] = 'Data Absensi';
            $data['records'] = $this->model('Absensi_model')->getAll();
            $data['santri'] = $this->model('Santri_model')->getAll();
            $data['guru'] = $this->model('Users_model')->getAllGuru();

            $this->view('templates/header_admin', $data);
            $this->view('admin/absensi', $data);
            $this->view('templates/footer');
        }

        public function tambahAbsensi() {
            $base = $this->validateKegiatanInput('absensi');
            $status = trim((string) ($_POST['status_kehadiran'] ?? ''));
            if (!in_array($status, ['Hadir', 'Izin', 'Sakit', 'Alpha'], true)) {
                $this->redirectAdminSection('absensi', 'Status kehadiran tidak valid', 'danger');
            }
            $payload = $base + [
                'status_kehadiran' => $status,
                'catatan' => $_POST['catatan'] ?? '',
            ];
            if ($this->model('Absensi_model')->addAbsensi($payload) > 0) {
                $this->catatLog('CREATE', 'Absensi', 'Admin menambah absensi santri ID #' . $base['id_santri'] . ' (' . $status . ')');
                $this->redirectAdminSection('absensi', 'Absensi Berhasil Ditambahkan', 'success');
            }
            $this->redirectAdminSection('absensi', 'Absensi Gagal Ditambahkan', 'danger');
        }

        public function updateAbsensi() {
            $base = $this->validateKegiatanInput('absensi');
            $idAbsensi = (int) ($_POST['id_absensi'] ?? 0);
            $status = trim((string) ($_POST['status_kehadiran'] ?? ''));
            if ($idAbsensi <= 0 || !in_array($status, ['Hadir', 'Izin', 'Sakit', 'Alpha'], true)) {
                $this->redirectAdminSection('absensi', 'Data absensi tidak valid', 'danger');
            }
            $model = $this->model('Absensi_model');
            if (!$model->getById($idAbsensi)) {
                $this->redirectAdminSection('absensi', 'Data absensi tidak ditemukan', 'danger');
            }
            $model->updateAbsensiAdmin($base + [
                'id_absensi' => $idAbsensi,
                'status_kehadiran' => $status,
                'catatan' => $_POST['catatan'] ?? '',
            ]);
            $this->catatLog('UPDATE', 'Absensi', 'Admin mengubah absensi #' . $idAbsensi . ' (' . $status . ')');
            $this->redirectAdminSection('absensi', 'Absensi Berhasil Diubah', 'success');
        }

        public function deleteAbsensi($id = 0) {
            $idAbsensi = (int) $id;
            if ($idAbsensi > 0 && $this->model('Absensi_model')->deleteAbsensiAdmin($idAbsensi) > 0) {
                $this->catatLog('DELETE', 'Absensi', 'Admin menghapus absensi #' . $idAbsensi);
                $this->redirectAdminSection('absensi', 'Absensi Berhasil Dihapus', 'success');
            }
            $this->redirectAdminSection('absensi', 'Absensi Gagal Dihapus', 'danger');
        }

        // --- Hafalan (Admin) ---
        public function hafalan() {
            $data['judul'] = 'Data Hafalan';
            $data['records'] = $this->model('Hafalan_model')->getAll();
            $data['santri'] = $this->model('Santri_model')->getAll();
            $data['guru'] = $this->model('Users_model')->getAllGuru();

            $this->view('templates/header_admin', $data);
            $this->view('admin/hafalan', $data);
            $this->view('templates/footer');
        }

        public function tambahHafalan() {
            $base = $this->validateKegiatanInput('hafalan');
            $surah = trim((string) ($_POST['surah'] ?? ''));
            $juz = (int) ($_POST['juz'] ?? 0);
            $ayat = trim((string) ($_POST['ayat'] ?? ''));
            $statusSetoran = trim((string) ($_POST['status_setoran'] ?? ''));
            $nilai = $_POST['nilai_kelancaran'] ?? '';
            if ($surah === '' || $juz < 1 || $juz > 30 || $ayat === '' || !in_array($statusSetoran, ['Lancar', 'Kurang Lancar', 'Belum Lancar'], true) || !is_numeric($nilai) || $nilai < 0 || $nilai > 100) {
                $this->redirectAdminSection('hafalan', 'Data hafalan tidak valid atau belum lengkap', 'danger');
            }
            $payload = $base + [
                'surah' => $surah,
                'juz' => $juz,
                'ayat' => $ayat,
                'status_setoran' => $statusSetoran,
                'nilai_kelancaran' => $nilai,
            ];
            if ($this->model('Hafalan_model')->addHafalan($payload) > 0) {
                $this->catatLog('CREATE', 'Hafalan', 'Admin menambah hafalan santri ID #' . $base['id_santri'] . ' (' . $surah . ' Juz ' . $juz . ')');
                $this->redirectAdminSection('hafalan', 'Hafalan Berhasil Ditambahkan', 'success');
            }
            $this->redirectAdminSection('hafalan', 'Hafalan Gagal Ditambahkan', 'danger');
        }

        public function updateHafalan() {
            $base = $this->validateKegiatanInput('hafalan');
            $idHafalan = (int) ($_POST['id_hafalan'] ?? 0);
            $surah = trim((string) ($_POST['surah'] ?? ''));
            $juz = (int) ($_POST['juz'] ?? 0);
            $ayat = trim((string) ($_POST['ayat'] ?? ''));
            $statusSetoran = trim((string) ($_POST['status_setoran'] ?? ''));
            $nilai = $_POST['nilai_kelancaran'] ?? '';
            if ($idHafalan <= 0 || $surah === '' || $juz < 1 || $juz > 30 || $ayat === '' || !in_array($statusSetoran, ['Lancar', 'Kurang Lancar', 'Belum Lancar'], true) || !is_numeric($nilai) || $nilai < 0 || $nilai > 100) {
                $this->redirectAdminSection('hafalan', 'Data hafalan tidak valid atau belum lengkap', 'danger');
            }
            $model = $this->model('Hafalan_model');
            if (!$model->getById($idHafalan)) {
                $this->redirectAdminSection('hafalan', 'Data hafalan tidak ditemukan', 'danger');
            }
            $model->updateHafalanAdmin($base + [
                'id_hafalan' => $idHafalan,
                'surah' => $surah,
                'juz' => $juz,
                'ayat' => $ayat,
                'status_setoran' => $statusSetoran,
                'nilai_kelancaran' => $nilai,
            ]);
            $this->catatLog('UPDATE', 'Hafalan', 'Admin mengubah hafalan #' . $idHafalan . ' (' . $surah . ' Juz ' . $juz . ')');
            $this->redirectAdminSection('hafalan', 'Hafalan Berhasil Diubah', 'success');
        }

        public function deleteHafalan($id = 0) {
            $idHafalan = (int) $id;
            if ($idHafalan > 0 && $this->model('Hafalan_model')->deleteHafalanAdmin($idHafalan) > 0) {
                $this->catatLog('DELETE', 'Hafalan', 'Admin menghapus hafalan #' . $idHafalan);
                $this->redirectAdminSection('hafalan', 'Hafalan Berhasil Dihapus', 'success');
            }
            $this->redirectAdminSection('hafalan', 'Hafalan Gagal Dihapus', 'danger');
        }

        // --- Pelanggaran (Admin) ---
        public function pelanggaran() {
            $data['judul'] = 'Data Pelanggaran';
            $data['records'] = $this->model('Pelanggaran_model')->getAll();
            $data['santri'] = $this->model('Santri_model')->getAll();
            $data['guru'] = $this->model('Users_model')->getAllGuru();

            $this->view('templates/header_admin', $data);
            $this->view('admin/pelanggaran', $data);
            $this->view('templates/footer');
        }

        public function tambahPelanggaran() {
            $base = $this->validateKegiatanInput('pelanggaran');
            $jenis = trim((string) ($_POST['jenis_pelanggaran'] ?? ''));
            $sanksi = trim((string) ($_POST['sanksi'] ?? ''));
            $statusSanksi = trim((string) ($_POST['status_sanksi'] ?? ''));
            if ($jenis === '' || $sanksi === '' || !in_array($statusSanksi, ['Belum Selesai', 'Selesai'], true)) {
                $this->redirectAdminSection('pelanggaran', 'Data pelanggaran tidak valid atau belum lengkap', 'danger');
            }
            $payload = $base + [
                'jenis_pelanggaran' => $jenis,
                'sanksi' => $sanksi,
                'status_sanksi' => $statusSanksi,
            ];
            if ($this->model('Pelanggaran_model')->addPelanggaran($payload) > 0) {
                $this->catatLog('CREATE', 'Pelanggaran', 'Admin mencatat pelanggaran santri ID #' . $base['id_santri'] . ' (' . $jenis . ')');
                $this->redirectAdminSection('pelanggaran', 'Pelanggaran Berhasil Ditambahkan', 'success');
            }
            $this->redirectAdminSection('pelanggaran', 'Pelanggaran Gagal Ditambahkan', 'danger');
        }

        public function updatePelanggaran() {
            $base = $this->validateKegiatanInput('pelanggaran');
            $idPelanggaran = (int) ($_POST['id_pelanggaran'] ?? 0);
            $jenis = trim((string) ($_POST['jenis_pelanggaran'] ?? ''));
            $sanksi = trim((string) ($_POST['sanksi'] ?? ''));
            $statusSanksi = trim((string) ($_POST['status_sanksi'] ?? ''));
            if ($idPelanggaran <= 0 || $jenis === '' || $sanksi === '' || !in_array($statusSanksi, ['Belum Selesai', 'Selesai'], true)) {
                $this->redirectAdminSection('pelanggaran', 'Data pelanggaran tidak valid atau belum lengkap', 'danger');
            }
            $model = $this->model('Pelanggaran_model');
            if (!$model->getById($idPelanggaran)) {
                $this->redirectAdminSection('pelanggaran', 'Data pelanggaran tidak ditemukan', 'danger');
            }
            $model->updatePelanggaranAdmin($base + [
                'id_pelanggaran' => $idPelanggaran,
                'jenis_pelanggaran' => $jenis,
                'sanksi' => $sanksi,
                'status_sanksi' => $statusSanksi,
            ]);
            $this->catatLog('UPDATE', 'Pelanggaran', 'Admin mengubah pelanggaran #' . $idPelanggaran . ' (' . $statusSanksi . ')');
            $this->redirectAdminSection('pelanggaran', 'Pelanggaran Berhasil Diubah', 'success');
        }

        public function deletePelanggaran($id = 0) {
            $idPelanggaran = (int) $id;
            if ($idPelanggaran > 0 && $this->model('Pelanggaran_model')->deletePelanggaranAdmin($idPelanggaran) > 0) {
                $this->catatLog('DELETE', 'Pelanggaran', 'Admin menghapus pelanggaran #' . $idPelanggaran);
                $this->redirectAdminSection('pelanggaran', 'Pelanggaran Berhasil Dihapus', 'success');
            }
            $this->redirectAdminSection('pelanggaran', 'Pelanggaran Gagal Dihapus', 'danger');
        }

        public function tambahUser(){
            $username = $this->model('Users_model')->getUserByUsername($_POST['username']);
            if($username){
                Flasher::setFlash('Username Sudah Terdaftar', 'danger');
                header('Location: '.BASEURL.'/Admin');
                exit;
            }

            if($_POST['password'] !== $_POST['confirm']){
                Flasher::setFlash('Konfirmasi Password Salah', 'danger');
                header('Location: '.BASEURL.'/Admin');
                exit;
            }

            if($this->model('Users_model')->addUser($_POST) > 0){
                $roleLabel = ucfirst((string)($_POST['role'] ?? 'User'));
                $this->catatLog('CREATE', 'User (' . $roleLabel . ')', 'Menambah: ' . ($_POST['nama_lengkap'] ?? $_POST['username'] ?? ''));
                Flasher::setFlash('User Berhasil Ditambahkan', 'success');
                header('Location: '.BASEURL.'/Admin');
                exit;
            }else{
                Flasher::setFlash('User Gagal Ditambahkan', 'danger');
                header('Location: '.BASEURL.'/Admin');
                exit;
            }
        }

        public function editUser(){
            $role = $_POST['role'];
            $redirect = match ($role){
                'admin' => BASEURL.'/Admin/admin',
                'guru' => BASEURL.'/Admin/guru',
                'ortu' => BASEURL.'/Admin/ortu',
                default => BASEURL.'/Admin',     
            };

            if(!empty($_POST['password'])){
                if($_POST['password'] !== $_POST['confirm']){
                    Flasher::setFlash('Konfirmasi Password Tidak Cocok', 'danger');
                    header('Location: '.$redirect);
                    exit;
                }
                $_POST['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }else{
                $_POST['password'] = null;
            }

            if($this->model('Users_model')->updateUser($_POST) > 0){
                $roleLabel = ucfirst((string)$role);
                $this->catatLog('UPDATE', 'User (' . $roleLabel . ')', 'Mengubah: ' . ($_POST['nama_lengkap'] ?? $_POST['username'] ?? ''));
                Flasher::setFlash('User Berhasil diupdate', 'success');
                header('Location: '.$redirect);
                exit;
            }else{
                Flasher::setFlash('User Gagal diupdate', 'danger');
                header('Location: '.$redirect);
                exit;
            }
        }

        public function hapusUser($id, $role = ''){
            $redirect = match ($role){
                'admin' => BASEURL.'/Admin/admin',
                'guru' => BASEURL.'/Admin/guru',
                'ortu' => BASEURL.'/Admin/ortu',
                default => BASEURL.'/Admin',     
            };

            $userModel = $this->model('Users_model');
            $targetUser = $userModel->getUserById($id);

            if($userModel->deleteUser($id) > 0){
                $roleLabel = ucfirst((string)($role ?: ($targetUser['role'] ?? 'User')));
                $namaTarget = $targetUser['nama_lengkap'] ?? ($targetUser['username'] ?? ('ID #' . $id));
                $this->catatLog('DELETE', 'User (' . $roleLabel . ')', 'Menghapus: ' . $namaTarget);
                Flasher::setFlash('User Berhasil dihapus', 'success');
                header('Location: '.$redirect);
                exit;
            }else{
                Flasher::setFlash('User Gagal dihapus', 'danger');
                header('Location: '.$redirect);
                exit;
            }
        }
    }
