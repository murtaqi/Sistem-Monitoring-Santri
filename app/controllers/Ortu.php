<?php

    class Ortu extends Controller {
        public function __construct(){
            $this->authOrtu();
        }
        
        public function index() {
            $data['judul'] = 'Dashboard Ortu';
            $data['ortu'] = $this->model('Users_model')->getAllOrtu();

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
