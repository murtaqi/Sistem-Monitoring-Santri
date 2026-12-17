<?php

    class Absensi_model {
        private $table = 'absensi';
        private $db;

        public function __construct(){
            $this->db = new Database;
        }

        public function getAll($idGuru = null){
            $sql = 'SELECT santri.*, absensi.*, users.nama_lengkap AS nama_guru FROM ' . $this->table . ' JOIN santri ON santri.id_santri = absensi.id_santri LEFT JOIN users ON users.id_user = absensi.id_guru';
            if ($idGuru !== null) {
                $sql .= ' WHERE absensi.id_guru = :id_guru';
            }
            $sql .= ' ORDER BY absensi.tanggal DESC, absensi.id_absensi DESC';
            $this->db->query($sql);
            if ($idGuru !== null) {
                $this->db->bind(':id_guru', (int) $idGuru);
            }
            return $this->db->resultSet();
        }

        public function getAllByOrtu($idOrtu){
            $this->db->query('SELECT santri.*, absensi.* FROM ' . $this->table . ' JOIN santri ON santri.id_santri = absensi.id_santri WHERE santri.id_ortu = :id_ortu ORDER BY absensi.tanggal DESC, absensi.id_absensi DESC');
            $this->db->bind(':id_ortu', (int) $idOrtu);
            return $this->db->resultSet();
        }

        public function getByTanggal($tanggal){
            $this->db->query('SELECT absensi.*, users.nama_lengkap AS nama_guru FROM ' . $this->table . ' LEFT JOIN users ON users.id_user = absensi.id_guru WHERE absensi.tanggal = :tanggal ORDER BY absensi.id_absensi DESC');
            $this->db->bind(':tanggal', $tanggal);
            return $this->db->resultSet();
        }

        public function saveBatch($idGuru, $tanggal, $items){
            $saved = 0;
            foreach ($items as $item) {
                $idSantri = (int) ($item['id_santri'] ?? 0);
                $status = (string) ($item['status_kehadiran'] ?? '');
                if ($idSantri <= 0 || !in_array($status, ['Hadir', 'Izin', 'Sakit', 'Alpha'], true)) {
                    continue;
                }
                $this->db->query('SELECT id_absensi FROM ' . $this->table . ' WHERE id_santri = :id_santri AND tanggal = :tanggal LIMIT 1');
                $this->db->bind(':id_santri', $idSantri);
                $this->db->bind(':tanggal', $tanggal);
                $existing = $this->db->single();

                if ($existing && isset($existing['id_absensi'])) {
                    $this->db->query('UPDATE ' . $this->table . ' SET id_guru = :id_guru, status_kehadiran = :status_kehadiran WHERE id_absensi = :id_absensi');
                    $this->db->bind(':id_guru', (int) $idGuru);
                    $this->db->bind(':status_kehadiran', $status);
                    $this->db->bind(':id_absensi', (int) $existing['id_absensi']);
                    $this->db->execute();
                    $saved++;
                } else {
                    $this->db->query('INSERT INTO ' . $this->table . ' (id_santri, id_guru, tanggal, status_kehadiran, catatan) VALUES (:id_santri, :id_guru, :tanggal, :status_kehadiran, NULL)');
                    $this->db->bind(':id_santri', $idSantri);
                    $this->db->bind(':id_guru', (int) $idGuru);
                    $this->db->bind(':tanggal', $tanggal);
                    $this->db->bind(':status_kehadiran', $status);
                    $this->db->execute();
                    if ($this->db->rowCount() > 0) {
                        $saved++;
                    }
                }
            }
            return $saved;
        }

        public function getByIdAndGuru($idAbsensi, $idGuru){
            $this->db->query('SELECT * FROM ' . $this->table . ' WHERE id_absensi = :id_absensi AND id_guru = :id_guru LIMIT 1');
            $this->db->bind(':id_absensi', (int) $idAbsensi);
            $this->db->bind(':id_guru', (int) $idGuru);
            return $this->db->single();
        }

        public function addAbsensi($data){
            $catatan = isset($data['catatan']) && trim((string) $data['catatan']) !== '' ? trim((string) $data['catatan']) : null;
            $this->db->query('INSERT INTO ' . $this->table . ' (id_santri, id_guru, tanggal, status_kehadiran, catatan) VALUES (:id_santri, :id_guru, :tanggal, :status_kehadiran, :catatan)');
            $this->db->bind(':id_santri', (int) $data['id_santri']);
            $this->db->bind(':id_guru', (int) $data['id_guru']);
            $this->db->bind(':tanggal', $data['tanggal']);
            $this->db->bind(':status_kehadiran', $data['status_kehadiran']);
            $this->db->bind(':catatan', $catatan);
            $this->db->execute();
            return $this->db->rowCount();
        }

        public function updateAbsensi($data){
            $catatan = isset($data['catatan']) && trim((string) $data['catatan']) !== '' ? trim((string) $data['catatan']) : null;
            $this->db->query('UPDATE ' . $this->table . ' SET id_santri = :id_santri, tanggal = :tanggal, status_kehadiran = :status_kehadiran, catatan = :catatan WHERE id_absensi = :id_absensi AND id_guru = :id_guru');
            $this->db->bind(':id_santri', (int) $data['id_santri']);
            $this->db->bind(':tanggal', $data['tanggal']);
            $this->db->bind(':status_kehadiran', $data['status_kehadiran']);
            $this->db->bind(':catatan', $catatan);
            $this->db->bind(':id_absensi', (int) $data['id_absensi']);
            $this->db->bind(':id_guru', (int) $data['id_guru']);
            $this->db->execute();
            return $this->db->rowCount();
        }

        public function deleteAbsensi($idAbsensi, $idGuru){
            $this->db->query('DELETE FROM ' . $this->table . ' WHERE id_absensi = :id_absensi AND id_guru = :id_guru');
            $this->db->bind(':id_absensi', (int) $idAbsensi);
            $this->db->bind(':id_guru', (int) $idGuru);
            $this->db->execute();
            return $this->db->rowCount();
        }

        public function getById($idAbsensi){
            $this->db->query('SELECT * FROM ' . $this->table . ' WHERE id_absensi = :id_absensi LIMIT 1');
            $this->db->bind(':id_absensi', (int) $idAbsensi);
            return $this->db->single();
        }

        public function updateAbsensiAdmin($data){
            $catatan = isset($data['catatan']) && trim((string) $data['catatan']) !== '' ? trim((string) $data['catatan']) : null;
            $this->db->query('UPDATE ' . $this->table . ' SET id_santri = :id_santri, id_guru = :id_guru, tanggal = :tanggal, status_kehadiran = :status_kehadiran, catatan = :catatan WHERE id_absensi = :id_absensi');
            $this->db->bind(':id_santri', (int) $data['id_santri']);
            $this->db->bind(':id_guru', (int) $data['id_guru']);
            $this->db->bind(':tanggal', $data['tanggal']);
            $this->db->bind(':status_kehadiran', $data['status_kehadiran']);
            $this->db->bind(':catatan', $catatan);
            $this->db->bind(':id_absensi', (int) $data['id_absensi']);
            $this->db->execute();
            return $this->db->rowCount();
        }

        public function deleteAbsensiAdmin($idAbsensi){
            $this->db->query('DELETE FROM ' . $this->table . ' WHERE id_absensi = :id_absensi');
            $this->db->bind(':id_absensi', (int) $idAbsensi);
            $this->db->execute();
            return $this->db->rowCount();
        }
    }