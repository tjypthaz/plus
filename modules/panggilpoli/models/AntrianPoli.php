<?php

namespace app\modules\panggilpoli\models;

use DateTimeImmutable;
use yii\db\Connection;
use yii\web\ConflictHttpException;
use yii\web\NotFoundHttpException;

class AntrianPoli
{
    private const DAYS = [1 => 'SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU', 'MINGGU'];
    private const STATUS = [1 => 'Belum Hadir', 'Sudah Hadir', 'Sedang Ada Operasi', 'Poli Selesai', 'Dokter Cuti'];
    private const FROM_QUEUE = 'FROM pendaftaran.antrian_ruangan ar ';
    private const FILTERS = <<<'SQL'
LEFT JOIN pendaftaran.pendaftaran p ON p.NOMOR = ar.REF
LEFT JOIN master.pasien ps ON ps.NORM = p.NORM
WHERE ar.TANGGAL = :date AND ar.RUANGAN = :room AND ar.JENIS = 1
  AND ar.STATUS IN (1, 2) AND COALESCE(p.STATUS, 1) <> 0
  AND (NOT EXISTS (SELECT 1 FROM pendaftaran.kunjungan k WHERE k.NOPEN = ar.REF AND k.RUANGAN = ar.RUANGAN)
       OR EXISTS (SELECT 1 FROM pendaftaran.kunjungan k WHERE k.NOPEN = ar.REF AND k.RUANGAN = ar.RUANGAN AND k.STATUS <> 0))
SQL;
    private const QUEUE = self::FROM_QUEUE . self::FILTERS;
    private const WITH_CALLS = self::FROM_QUEUE
        . 'JOIN pendaftaran.panggilan_antrian_ruangan pc ON pc.ANTRIAN_RUANGAN = ar.ID ' . self::FILTERS;
    private const DONE = 'EXISTS (SELECT 1 FROM pendaftaran.kunjungan k
        WHERE k.NOPEN = ar.REF AND k.RUANGAN = ar.RUANGAN AND k.STATUS = 2)';
    private const PENDING = 'EXISTS (SELECT 1 FROM pendaftaran.panggilan_antrian_ruangan pc
        WHERE pc.ANTRIAN_RUANGAN = ar.ID AND pc.STATUS = 1)';

    private Connection $db;
    private DateTimeImmutable $today;

    public function __construct(Connection $db, DateTimeImmutable $today)
    {
        $this->db = $db;
        $this->today = $today;
    }

    public function hasModuleAccess(int $userId): bool
    {
        $sql = <<<'SQL'
SELECT 1
FROM aplikasi.modules m
JOIN aplikasi.group_pengguna_akses_module g ON g.MODUL = m.ID AND g.STATUS = 1
JOIN aplikasi.pengguna_akses a ON a.GROUP_PENGGUNA_AKSES_MODULE = g.ID
WHERE m.ID = '803003' AND m.STATUS = 1 AND m.LEVEL = 3 AND a.PENGGUNA = :pengguna
LIMIT 1
SQL;
        return (bool) $this->db->createCommand($sql, [':pengguna' => $userId])->queryScalar();
    }

    public function roomsForUser(int $userId): array
    {
        $sql = <<<'SQL'
SELECT DISTINCT r.ID, r.DESKRIPSI
FROM aplikasi.pengguna_akses_ruangan par
JOIN master.ruangan r ON r.ID = par.RUANGAN
JOIN regonline.hfis_ruangan_cokro hrc ON hrc.id_ruangan = r.ID
WHERE par.PENGGUNA = :pengguna AND par.STATUS = 1 AND r.JENIS_KUNJUNGAN = 1 AND r.STATUS = 1
ORDER BY r.DESKRIPSI, r.ID
SQL;
        $rows = $this->db->createCommand($sql, [':pengguna' => $userId])->queryAll();
        return array_column($rows, 'DESKRIPSI', 'ID');
    }

    private function schedules(array $rooms, ?int $hfis = null, bool $lock = false): array
    {
        if (!$rooms) {
            return [];
        }
        $params = [];
        foreach (array_keys($rooms) as $id) {
            $params[':r' . count($params)] = (string) $id;
        }
        $placeholders = implode(',', array_keys($params));
        $params[':day'] = self::DAYS[$this->today->format('N')];
        $sql = <<<SQL
SELECT h.id, h.id_ruangan AS ruangan_id, j.KD_DOKTER AS dokter_id, j.NM_DOKTER AS dokter_nama,
       j.HARI AS hari, j.NM_HARI AS nm_hari,
       TIME_FORMAT(COALESCE(NULLIF(h.jam_poli_mulai, '00:00:00'), j.JAM_MULAI), '%H:%i') AS jam_mulai,
       TIME_FORMAT(COALESCE(NULLIF(h.jam_poli_selesai, '00:00:00'), j.JAM_SELESAI), '%H:%i') AS jam_selesai,
       COALESCE(h.status_dokter, 1) AS status_dokter
FROM regonline.hfis_ruangan_cokro h
JOIN regonline.jadwal_dokter_hfis j ON j.ID = h.id
WHERE h.id_ruangan IN ($placeholders) AND j.STATUS = 1 AND j.NM_HARI = :day
SQL;
        if ($hfis !== null) {
            $sql .= ' AND h.id = :hfis';
            $params[':hfis'] = $hfis;
        }
        $sql .= ' ORDER BY jam_mulai, dokter_nama, h.id' . ($lock ? ' FOR UPDATE' : '');
        $rows = $this->db->createCommand($sql, $params)->queryAll();
        foreach ($rows as &$row) {
            $row['id'] = $row['hfis_id'] = (string) $row['id'];
            $row['ruangan_id'] = (string) $row['ruangan_id'];
            $row['dokter_nama_asli'] = $row['dokter_nama'];
            $row['status'] = $row['status_dokter'] = (int) $row['status_dokter'];
            $row['status_label'] = self::STATUS[$row['status']] ?? 'Belum Setting';
        }
        return $rows;
    }

    public function initialData(array $rooms): array
    {
        $list = [];
        foreach ($rooms as $id => $name) {
            $list[] = ['ID' => (string) $id, 'DESKRIPSI' => $name];
        }
        return ['ruangans' => $list, 'hfis_schedules' => $this->schedules($rooms)];
    }

    private function selected(array $rows, ?int $hfis): ?array
    {
        foreach ($rows as $row) {
            if ($hfis === null ? $row['status'] === 2 : $row['id'] === (string) $hfis) {
                return $row;
            }
        }
        return $hfis === null ? ($rows[0] ?? null) : null;
    }

    private function scope(string $room): array
    {
        return [':room' => $room, ':date' => $this->today->format('Y-m-d')];
    }

    private function patients(string $room, bool $monitor = false): array
    {
        $fields = $monitor ? '' : 'ar.ID, p.NORM, ' . self::PENDING . ' AS PENDING,
            (SELECT COUNT(*) FROM pendaftaran.panggilan_antrian_ruangan pc WHERE pc.ANTRIAN_RUANGAN = ar.ID) AS CALL_COUNT,';
        $sql = "SELECT $fields ar.NOMOR, ps.NAMA, CASE WHEN " . self::DONE . ' THEN 2 ELSE 1 END AS KUNJUNGAN_STATUS '
            . self::QUEUE . ' ORDER BY ar.NOMOR, ar.ID';
        $rows = $this->db->createCommand($sql, $this->scope($room))->queryAll();
        if (!$monitor) {
            foreach ($rows as &$row) {
                $row['ID'] = (string) $row['ID'];
                $row['CALLABLE'] = (int) ((int) $row['KUNJUNGAN_STATUS'] !== 2);
            }
        }
        return $rows;
    }

    private function calls(string $room, bool $pending): array
    {
        $sql = 'SELECT pc.ID, pc.ANTRIAN_RUANGAN, ar.NOMOR, ps.NAMA '
            . self::WITH_CALLS . ' AND pc.STATUS IN (1, 2) '
            . ($pending ? 'AND pc.STATUS = 1 AND NOT ' . self::DONE . ' ORDER BY pc.ID' : 'ORDER BY pc.ID DESC LIMIT 1');
        $rows = $this->db->createCommand($sql, $this->scope($room))->queryAll();
        foreach ($rows as &$row) {
            $row['ID'] = (string) $row['ID'];
            $row['ANTRIAN_RUANGAN'] = (string) $row['ANTRIAN_RUANGAN'];
        }
        return $rows;
    }

    public function queue(string $room, ?int $hfis): array
    {
        $schedules = $this->schedules([$room => true]);
        $setting = $this->selected($schedules, $hfis);
        $rows = $this->patients($room);
        $done = count(array_filter($rows, static fn($row) => (int) $row['KUNJUNGAN_STATUS'] === 2));
        $latest = $this->calls($room, false)[0] ?? null;
        if ($latest) {
            $patients = array_column($rows, null, 'ID');
            $patient = $patients[$latest['ANTRIAN_RUANGAN']] ?? [];
            $latest['NORM'] = $patient['NORM'] ?? '-';
            $latest['CALL_COUNT'] = $patient['CALL_COUNT'] ?? 1;
        }
        return [
            'setting' => $setting, 'hfis_schedules' => $schedules, 'queues' => $rows,
            'counts' => ['belum' => count($rows) - $done, 'selesai' => $done, 'semua' => count($rows)],
            'latest_call' => $latest,
        ];
    }

    public function display(string $room, string $name): array
    {
        $setting = $this->selected($this->schedules([$room => true]), null);
        $details = ['RUANGAN_NAMA' => $name, 'DOKTER_NAMA' => $setting['dokter_nama'] ?? '-'];
        $pending = $this->calls($room, true);
        foreach ($pending as &$call) {
            $call += $details;
        }
        $hero = $pending[0] ?? $this->calls($room, false)[0] ?? null;
        $waiting = $done = [];
        foreach ($this->patients($room, true) as $patient) {
            if ((int) $patient['KUNJUNGAN_STATUS'] === 2) {
                $done[] = $patient;
            } else {
                $waiting[] = $patient;
            }
        }
        return [
            'tanggal' => $this->today->format('Y-m-d'), 'server_time' => $this->today->format('H:i:s'),
            'hero_call' => $hero ? $hero + $details : null, 'pending_calls' => $pending,
            'ruangan_cards' => [[
                'ruangan_id' => $room, 'ruangan_nama' => $name, 'setting' => $setting,
                'belum_dilayani' => $waiting, 'belum_count' => count($waiting),
                'selesai_dilayani' => array_reverse($done), 'selesai_count' => count($done),
            ]],
        ];
    }

    // All writers take the room lock first, including when two doctors share a room.
    private function lockRoom(string $room): void
    {
        $sql = 'SELECT ID FROM master.ruangan WHERE ID = :room AND STATUS = 1 AND JENIS_KUNJUNGAN = 1 FOR UPDATE';
        if ($this->db->createCommand($sql, [':room' => $room])->queryScalar() === false) {
            throw new ConflictHttpException('Poli sudah tidak aktif.');
        }
    }

    private function lockSchedule(string $room, int $hfis): array
    {
        $this->lockRoom($room);
        $row = $this->schedules([$room => true], $hfis, true)[0] ?? null;
        if (!$row) {
            throw new ConflictHttpException('Jadwal dokter tidak aktif hari ini di poli ini.');
        }
        return $row;
    }

    public function saveSetting(string $room, int $hfis, string $start, string $end, int $status): void
    {
        $this->db->transaction(function () use ($room, $hfis, $start, $end, $status) {
            $this->lockSchedule($room, $hfis);
            $this->db->createCommand('UPDATE regonline.hfis_ruangan_cokro
                SET jam_poli_mulai = :start, jam_poli_selesai = :end, status_dokter = :status
                WHERE id = :hfis AND id_ruangan = :room', [
                ':start' => $start . ':00', ':end' => $end . ':00', ':status' => $status,
                ':hfis' => $hfis, ':room' => $room,
            ])->execute();
        });
    }

    public function callPatient(string $room, int $hfis, ?string $id): void
    {
        $this->db->transaction(function () use ($room, $hfis, $id) {
            if ($this->lockSchedule($room, $hfis)['status'] !== 2) {
                throw new ConflictHttpException('Dokter harus berstatus Sudah Hadir.');
            }
            $params = $this->scope($room);
            $sql = 'SELECT ar.ID ' . self::QUEUE . ' AND NOT ' . self::DONE . ' AND NOT ' . self::PENDING;
            if ($id !== null) {
                $sql .= ' AND ar.ID = :id';
                $params[':id'] = $id;
            }
            $sql .= ' ORDER BY EXISTS (SELECT 1 FROM pendaftaran.panggilan_antrian_ruangan pc
                WHERE pc.ANTRIAN_RUANGAN = ar.ID), ar.NOMOR, ar.ID LIMIT 1 FOR UPDATE';
            $target = $this->db->createCommand($sql, $params)->queryScalar();
            if ($target === false || ($id !== null && (string) $target !== $id)) {
                throw new ConflictHttpException('Tidak ada antrean yang dapat dipanggil atau panggilan masih menunggu.');
            }
            $this->db->createCommand('INSERT INTO pendaftaran.panggilan_antrian_ruangan
                (ANTRIAN_RUANGAN, STATUS) VALUES (:id, 1)', [':id' => $target])->execute();
        });
    }

    public function acknowledge(string $room, string $id): void
    {
        $this->db->transaction(function () use ($room, $id) {
            $this->lockRoom($room);
            $sql = 'SELECT pc.ID, pc.STATUS ' . self::WITH_CALLS
                . ' AND pc.ID = :id AND pc.STATUS IN (1, 2) FOR UPDATE';
            $call = $this->db->createCommand($sql, $this->scope($room) + [':id' => $id])->queryOne();
            if (!$call || (string) $call['ID'] !== $id) {
                throw new NotFoundHttpException('Panggilan tidak ditemukan di poli ini.');
            }
            if ((int) $call['STATUS'] === 1) {
                $this->db->createCommand('UPDATE pendaftaran.panggilan_antrian_ruangan
                    SET STATUS = 2 WHERE ID = :id AND STATUS = 1', [':id' => $id])->execute();
            }
        });
    }
}
