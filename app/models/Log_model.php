<?php

    class Log_model {
        private $table = 'activity_logs';
        private $db;

        public function __construct(){
            $this->db = new Database;
        }

        public function catatLog($aktivitas, $modul, $keterangan){
            $username = $_SESSION['username'] ?? ($_SESSION['user'] ?? 'system');
            $this->db->query('INSERT INTO ' . $this->table . ' (username, activity, module, record_info) VALUES (:username, :activity, :module, :record_info)');
            $this->db->bind(':username', substr((string)$username, 0, 50));
            $this->db->bind(':activity', substr((string)$aktivitas, 0, 20));
            $this->db->bind(':module', substr((string)$modul, 0, 50));
            $this->db->bind(':record_info', substr((string)$keterangan, 0, 255));
            $this->db->execute();
            return $this->db->rowCount();
        }

        public function getLogs($keyword = '', $aktivitas = ''){
            $sql = 'SELECT * FROM ' . $this->table . ' WHERE 1=1';

            if ($keyword !== '') {
                $sql .= ' AND (username LIKE :kw1 OR module LIKE :kw2 OR record_info LIKE :kw3)';
            }

            if ($aktivitas !== '') {
                $sql .= ' AND activity = :aktivitas';
            }

            $sql .= ' ORDER BY waktu DESC, id_log DESC LIMIT 100';

            $this->db->query($sql);

            if ($keyword !== '') {
                $like = '%' . $keyword . '%';
                $this->db->bind(':kw1', $like);
                $this->db->bind(':kw2', $like);
                $this->db->bind(':kw3', $like);
            }

            if ($aktivitas !== '') {
                $this->db->bind(':aktivitas', $aktivitas);
            }

            return $this->db->resultSet();
        }
    }
