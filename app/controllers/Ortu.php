<?php

    class Ortu extends Controller {
        public function __construct(){
            $this->authOrtu();
        }
        
        public function index() {
            $data['judul'] = 'Dashboard Ortu';
            $idOrtu = $this->getLoggedInOrtuId();
            $data['santri'] = array_values(array_filter(
                $this->model('Santri_model')->getAll(),
                static fn($row) => (int) ($row['id_ortu'] ?? 0) === (int) $idOrtu
            ));
            $data['absensi'] = $this->model('Absensi_model')->getAllByOrtu($idOrtu);
            $data['hafalan'] = $this->model('Hafalan_model')->getAllByOrtu($idOrtu);
            $data['pelanggaran'] = $this->model('Pelanggaran_model')->getAllByOrtu($idOrtu);

            $this->view('templates/header_ortu', $data);
            $this->view('ortu/index', $data);
            $this->view('templates/footer');
        }

        private function getLoggedInOrtuId() {
            return $this->model('Users_model')->getOrtuIdByName($_SESSION['user'] ?? '');
        }

        public function absensi() {
            $idOrtu = $this->getLoggedInOrtuId();
            $data['judul'] = 'Absensi Anak';
            $data['absensi'] = $this->model('Absensi_model')->getAllByOrtu($idOrtu);

            $this->view('templates/header_ortu', $data);
            $this->view('ortu/absensi', $data);
            $this->view('templates/footer');
        }

        public function hafalan() {
            $idOrtu = $this->getLoggedInOrtuId();
            $data['judul'] = 'Hafalan Anak';
            $data['hafalan'] = $this->model('Hafalan_model')->getAllByOrtu($idOrtu);

            $this->view('templates/header_ortu', $data);
            $this->view('ortu/hafalan', $data);
            $this->view('templates/footer');
        }

        public function pelanggaran() {
            $idOrtu = $this->getLoggedInOrtuId();
            $data['judul'] = 'Pelanggaran Anak';
            $data['pelanggaran'] = $this->model('Pelanggaran_model')->getAllByOrtu($idOrtu);

            $this->view('templates/header_ortu', $data);
            $this->view('ortu/pelanggaran', $data);
            $this->view('templates/footer');
        }
    }
