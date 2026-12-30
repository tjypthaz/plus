<?php

declare(strict_types=1);

namespace app\modules\panggilpoli\models;

use app\components\SimgosDb;

/**
 * Data akses & antrian poli dari basis data SIMGoS.
 *
 * Skema yang dibaca:
 * - aplikasi.pengguna, aplikasi.pengguna_akses_ruangan
 * - master.ruangan, master.pasien
 * - pendaftaran.antrian_ruangan, pendaftaran.pendaftaran, pendaftaran.kunjungan
 * - pendaftaran.panggilan_antrian_ruangan
 * - regonline.hfis_ruangan_cokro, regonline.jadwal_dokter_hfis
 */
class AntrianPoli
{
    public const STATUS_LABELS = [
        1 => 'Belum Hadir',
        2 => 'Sudah Hadir',
        3 => 'Sedang Ada Operasi',
        4 => 'Poli Selesai',
        5 => 'Dokter Cuti',
    ];

    private SimgosDb $db;

    public function __construct(?SimgosDb $db = null)
    {
        $this->db = $db ?? new SimgosDb();
    }

    public static function statusLabel(int $status): string
    {
        return self::STATUS_LABELS[$status] ?? 'Belum Setting';
    }

    public static function statusClass(int $status): string
    {
        return match ($status) {
            1 => 'status-belum-hadir',
            2 => 'status-sudah-hadir',
            3 => 'status-operasi',
            4 => 'status-selesai',
            5 => 'status-cuti',
            default => 'status-belum-setting',
        };
    }

    /**
     * Ruangan (poli rawat jalan) yang boleh diakses pengguna.
     *
     * @return array<int, array{ID:string, DESKRIPSI:string}>
     */
    public function ruanganByUser(int $penggunaId): array
    {
        $sql = 'SELECT DISTINCT r.ID, r.DESKRIPSI
                FROM aplikasi.pengguna_akses_ruangan par
                JOIN master.ruangan r ON r.ID = par.RUANGAN
                JOIN regonline.hfis_ruangan_cokro hrc ON hrc.id_ruangan = r.ID
                WHERE par.PENGGUNA = :pengguna
                  AND par.STATUS = 1
                  AND r.JENIS_KUNJUNGAN = 1
                  AND r.STATUS = 1
                ORDER BY r.DESKRIPSI';

        $rows = $this->db->query($sql, ['pengguna' => $penggunaId]);

        return array_map(
            static fn(array $row): array => [
                'ID' => (string) $row['ID'],
                'DESKRIPSI' => (string) $row['DESKRIPSI'],
            ],
            $rows,
        );
    }

    /**
     * Apakah ruangan termasuk yang boleh diakses pengguna.
     */
    public function userCanAccessRoom(int $penggunaId, string $ruanganId): bool
    {
        foreach ($this->ruanganByUser($penggunaId) as $ruangan) {
            if ($ruangan['ID'] === $ruanganId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Semua jadwal dokter hari ini (HFIS) beserta status poli.
     *
     * @return array<int, array<string, mixed>>
     */
    public function jadwalHariIni(?string $namaHari = null): array
    {
        $namaHari ??= self::namaHariIni();

        $sql = 'SELECT hrc.id,
                       hrc.id_ruangan,
                       hrc.jam_poli_mulai,
                       hrc.jam_poli_selesai,
                       hrc.status_dokter,
                       j.KD_DOKTER,
                       j.NM_DOKTER,
                       j.HARI,
                       j.NM_HARI,
                       j.JAM_MULAI,
                       j.JAM_SELESAI
                FROM regonline.hfis_ruangan_cokro hrc
                JOIN regonline.jadwal_dokter_hfis j ON j.ID = hrc.id
                WHERE j.STATUS = 1
                  AND j.NM_HARI = :hari
                ORDER BY hrc.id_ruangan, j.JAM_MULAI, j.NM_DOKTER';

        $rows = $this->db->query($sql, ['hari' => $namaHari]);
        $result = [];

        foreach ($rows as $row) {
            $jamMulai = self::resolveJam(
                (string) ($row['jam_poli_mulai'] ?? ''),
                (string) ($row['JAM_MULAI'] ?? ''),
            );
            $jamSelesai = self::resolveJam(
                (string) ($row['jam_poli_selesai'] ?? ''),
                (string) ($row['JAM_SELESAI'] ?? ''),
            );

            $result[] = [
                'id' => (int) $row['id'],
                'ruangan_id' => (string) $row['id_ruangan'],
                'dokter_id' => trim((string) ($row['KD_DOKTER'] ?? '')),
                'dokter_nama' => (string) ($row['NM_DOKTER'] ?? '-'),
                'hari' => (int) $row['HARI'],
                'nm_hari' => (string) ($row['NM_HARI'] ?? ''),
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'status_dokter' => (int) ($row['status_dokter'] ?? 1),
            ];
        }

        return $result;
    }

    /**
     * Mapping ruangan_id => setting dokter aktif (prioritas status Sudah Hadir).
     *
     * @return array<string, array<string, mixed>>
     */
    public function settingsFromJadwal(array $jadwal): array
    {
        $settings = [];

        foreach ($jadwal as $item) {
            $rid = (string) $item['ruangan_id'];
            $current = $settings[$rid] ?? null;

            if ($current === null || ($item['status_dokter'] === 2 && $current['status'] !== 2)) {
                $settings[$rid] = self::settingPayload($item);
            }
        }

        return $settings;
    }

    /**
     * Setting dokter aktif untuk satu ruangan, opsional pin ke hfis_id tertentu.
     */
    public function roomSetting(string $ruanganId, int $hfisId = 0, ?string $namaHari = null): ?array
    {
        if ($hfisId > 0) {
            $sql = 'SELECT hrc.id,
                           hrc.id_ruangan,
                           hrc.jam_poli_mulai,
                           hrc.jam_poli_selesai,
                           hrc.status_dokter,
                           j.KD_DOKTER,
                           j.NM_DOKTER,
                           j.HARI,
                           j.NM_HARI,
                           j.JAM_MULAI,
                           j.JAM_SELESAI
                    FROM regonline.hfis_ruangan_cokro hrc
                    JOIN regonline.jadwal_dokter_hfis j ON j.ID = hrc.id
                    WHERE hrc.id = :hfis
                      AND hrc.id_ruangan = :ruangan
                      AND j.STATUS = 1
                    LIMIT 1';

            $row = $this->db->one($sql, ['hfis' => $hfisId, 'ruangan' => $ruanganId]);
        } else {
            $sql = 'SELECT hrc.id,
                           hrc.id_ruangan,
                           hrc.jam_poli_mulai,
                           hrc.jam_poli_selesai,
                           hrc.status_dokter,
                           j.KD_DOKTER,
                           j.NM_DOKTER,
                           j.HARI,
                           j.NM_HARI,
                           j.JAM_MULAI,
                           j.JAM_SELESAI
                    FROM regonline.hfis_ruangan_cokro hrc
                    JOIN regonline.jadwal_dokter_hfis j ON j.ID = hrc.id
                    WHERE hrc.id_ruangan = :ruangan
                      AND j.STATUS = 1
                      AND j.NM_HARI = :hari
                    ORDER BY (CAST(hrc.status_dokter AS UNSIGNED) = 2) DESC,
                             (hrc.jam_poli_mulai <> \'00:00:00\') DESC,
                             hrc.id ASC
                    LIMIT 1';

            $row = $this->db->one($sql, ['ruangan' => $ruanganId, 'hari' => $namaHari ?? self::namaHariIni()]);
        }

        if ($row === null) {
            return null;
        }

        $item = [
            'id' => (int) $row['id'],
            'ruangan_id' => (string) $row['id_ruangan'],
            'dokter_id' => trim((string) ($row['KD_DOKTER'] ?? '')),
            'dokter_nama' => (string) ($row['NM_DOKTER'] ?? '-'),
            'hari' => (int) $row['HARI'],
            'nm_hari' => (string) ($row['NM_HARI'] ?? ''),
            'jam_mulai' => self::resolveJam((string) ($row['jam_poli_mulai'] ?? ''), (string) ($row['JAM_MULAI'] ?? '')),
            'jam_selesai' => self::resolveJam((string) ($row['jam_poli_selesai'] ?? ''), (string) ($row['JAM_SELESAI'] ?? '')),
            'status_dokter' => (int) ($row['status_dokter'] ?? 1),
        ];

        return self::settingPayload($item);
    }

    /**
     * Simpan status/jam dokter ke regonline.hfis_ruangan_cokro.
     */
    public function saveSetting(string $ruanganId, int $hfisId, string $jamMulai, string $jamSelesai, int $status): int
    {
        $jamMulaiSql = self::normalizeJam($jamMulai);
        $jamSelesaiSql = self::normalizeJam($jamSelesai);

        if ($hfisId > 0) {
            return $this->db->execute(
                'UPDATE regonline.hfis_ruangan_cokro
                 SET jam_poli_mulai = :mulai, jam_poli_selesai = :selesai, status_dokter = :status
                 WHERE id = :hfis AND id_ruangan = :ruangan',
                [
                    'mulai' => $jamMulaiSql,
                    'selesai' => $jamSelesaiSql,
                    'status' => $status,
                    'hfis' => $hfisId,
                    'ruangan' => $ruanganId,
                ],
            );
        }

        return $this->db->execute(
            'UPDATE regonline.hfis_ruangan_cokro
             SET jam_poli_mulai = :mulai, jam_poli_selesai = :selesai, status_dokter = :status
             WHERE id_ruangan = :ruangan',
            [
                'mulai' => $jamMulaiSql,
                'selesai' => $jamSelesaiSql,
                'status' => $status,
                'ruangan' => $ruanganId,
            ],
        );
    }

    /**
     * Antrian satu ruangan pada satu tanggal, dipisah belum/selesai dilayani.
     *
     * @return array<int, array<string, mixed>>
     */
    public function queue(string $ruanganId, string $tanggal, string $filter = 'belum'): array
    {
        $sql = 'SELECT ar.ID, ar.RUANGAN, ar.TANGGAL, ar.POS, ar.NOMOR, ar.REF, ar.STATUS,
                       ps.NORM, ps.NAMA,
                       COALESCE(k.STATUS, 1) AS KUNJUNGAN_STATUS,
                       (SELECT COUNT(1) FROM pendaftaran.panggilan_antrian_ruangan par
                          WHERE par.ANTRIAN_RUANGAN = ar.ID) AS CALL_COUNT
                FROM pendaftaran.antrian_ruangan ar
                LEFT JOIN pendaftaran.pendaftaran p ON p.NOMOR = ar.REF
                LEFT JOIN master.pasien ps ON ps.NORM = p.NORM
                LEFT JOIN pendaftaran.kunjungan k ON k.NOPEN = ar.REF AND k.RUANGAN = ar.RUANGAN
                WHERE ar.TANGGAL = :tanggal
                  AND ar.RUANGAN = :ruangan
                  AND ar.JENIS = 1
                  AND ar.STATUS IN (1, 2)
                  AND COALESCE(p.STATUS, 1) <> 0
                ORDER BY ar.NOMOR ASC, ar.ID ASC';

        $rows = $this->db->query($sql, ['tanggal' => $tanggal, 'ruangan' => $ruanganId]);

        $belum = [];
        $selesai = [];

        foreach ($rows as $row) {
            $item = [
                'ID' => (int) $row['ID'],
                'RUANGAN' => (string) $row['RUANGAN'],
                'TANGGAL' => (string) $row['TANGGAL'],
                'POS' => (string) ($row['POS'] ?? ''),
                'NOMOR' => (string) $row['NOMOR'],
                'REF' => (string) ($row['REF'] ?? ''),
                'STATUS' => (int) $row['STATUS'],
                'NORM' => (string) ($row['NORM'] ?? ''),
                'NAMA' => (string) ($row['NAMA'] ?? ''),
                'KUNJUNGAN_STATUS' => (int) $row['KUNJUNGAN_STATUS'],
                'CALL_COUNT' => (int) $row['CALL_COUNT'],
            ];

            if ($item['KUNJUNGAN_STATUS'] === 2) {
                $selesai[] = $item;
            } else {
                $belum[] = $item;
            }
        }

        $queues = match ($filter) {
            'selesai' => $selesai,
            'semua' => array_merge($belum, $selesai),
            default => $belum,
        };

        return [
            'queues' => $queues,
            'counts' => [
                'belum' => count($belum),
                'selesai' => count($selesai),
                'semua' => count($belum) + count($selesai),
            ],
        ];
    }

    /**
     * Panggilan terakhir di satu ruangan pada tanggal tertentu.
     */
    public function latestCall(string $ruanganId, string $tanggal, string $dokterNama = '-'): ?array
    {
        $sql = 'SELECT par.ID, par.ANTRIAN_RUANGAN, ar.RUANGAN, ar.NOMOR, p.NORM, ps.NAMA,
                       (SELECT COUNT(1) FROM pendaftaran.panggilan_antrian_ruangan par2
                          WHERE par2.ANTRIAN_RUANGAN = ar.ID) AS CALL_COUNT
                FROM pendaftaran.panggilan_antrian_ruangan par
                JOIN pendaftaran.antrian_ruangan ar ON ar.ID = par.ANTRIAN_RUANGAN
                LEFT JOIN pendaftaran.pendaftaran p ON p.NOMOR = ar.REF
                LEFT JOIN master.pasien ps ON ps.NORM = p.NORM
                WHERE ar.TANGGAL = :tanggal
                  AND ar.RUANGAN = :ruangan
                  AND ar.JENIS = 1
                ORDER BY par.ID DESC
                LIMIT 1';

        $row = $this->db->one($sql, ['tanggal' => $tanggal, 'ruangan' => $ruanganId]);

        if ($row === null) {
            return null;
        }

        return [
            'ID' => (int) $row['ID'],
            'ANTRIAN_RUANGAN' => (int) $row['ANTRIAN_RUANGAN'],
            'RUANGAN' => (string) $row['RUANGAN'],
            'NOMOR' => (string) $row['NOMOR'],
            'NORM' => (string) ($row['NORM'] ?? ''),
            'NAMA' => (string) ($row['NAMA'] ?? ''),
            'CALL_COUNT' => (int) $row['CALL_COUNT'],
            'DOKTER_NAMA' => $dokterNama,
        ];
    }

    /**
     * Pasien berikutnya yang perlu dipanggil (yang belum pernah dipanggil lebih dulu).
     */
    public function nextInQueue(string $ruanganId, string $tanggal): ?array
    {
        $sql = 'SELECT ar.ID, ar.NOMOR, ps.NAMA,
                       (SELECT COUNT(1) FROM pendaftaran.panggilan_antrian_ruangan par
                          WHERE par.ANTRIAN_RUANGAN = ar.ID) AS CALL_COUNT
                FROM pendaftaran.antrian_ruangan ar
                LEFT JOIN pendaftaran.pendaftaran p ON p.NOMOR = ar.REF
                LEFT JOIN master.pasien ps ON ps.NORM = p.NORM
                LEFT JOIN pendaftaran.kunjungan k ON k.NOPEN = ar.REF AND k.RUANGAN = ar.RUANGAN
                WHERE ar.TANGGAL = :tanggal
                  AND ar.RUANGAN = :ruangan
                  AND ar.JENIS = 1
                  AND ar.STATUS IN (1, 2)
                  AND COALESCE(p.STATUS, 1) <> 0
                  AND COALESCE(k.STATUS, 1) <> 2
                ORDER BY (CALL_COUNT > 0) ASC, ar.NOMOR ASC, ar.ID ASC
                LIMIT 1';

        $row = $this->db->one($sql, ['tanggal' => $tanggal, 'ruangan' => $ruanganId]);

        if ($row === null) {
            return null;
        }

        return [
            'ID' => (int) $row['ID'],
            'NOMOR' => (string) $row['NOMOR'],
            'NAMA' => (string) ($row['NAMA'] ?? ''),
        ];
    }

    /**
     * Masukkan panggilan baru ke tabel panggilan (dibaca Display TV).
     */
    public function enqueueCall(int $antrianId): int
    {
        $this->db->execute(
            'INSERT INTO pendaftaran.panggilan_antrian_ruangan (ANTRIAN_RUANGAN, STATUS) VALUES (:antrian, 1)',
            ['antrian' => $antrianId],
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Tandai panggilan sudah ditampilkan/suara selesai (STATUS = 2).
     */
    public function markCalled(int $panggilanId): int
    {
        return $this->db->execute(
            'UPDATE pendaftaran.panggilan_antrian_ruangan SET STATUS = 2 WHERE ID = :id',
            ['id' => $panggilanId],
        );
    }

    /**
     * Tanggal antrian terakhir yang tersedia (hanya untuk mode dev).
     *
     * @return array<int, array{TANGGAL:string, jml:int}>
     */
    public function availableDates(int $limit = 5): array
    {
        $rows = $this->db->query(
            'SELECT TANGGAL, COUNT(*) AS jml
             FROM pendaftaran.antrian_ruangan
             WHERE JENIS = 1
               AND TANGGAL >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
             GROUP BY TANGGAL
             ORDER BY TANGGAL DESC
             LIMIT ' . max(1, $limit),
        );

        return array_map(
            static fn(array $row): array => [
                'TANGGAL' => (string) $row['TANGGAL'],
                'jml' => (int) $row['jml'],
            ],
            $rows,
        );
    }

    public static function namaHariIni(): string
    {
        return match ((int) date('N')) {
            1 => 'SENIN',
            2 => 'SELASA',
            3 => 'RABU',
            4 => 'KAMIS',
            5 => 'JUMAT',
            6 => 'SABTU',
            7 => 'MINGGU',
            default => 'SENIN',
        };
    }

    private static function settingPayload(array $item): array
    {
        $status = (int) $item['status_dokter'];

        return [
            'hfis_id' => (int) $item['id'],
            'ruangan_id' => (string) $item['ruangan_id'],
            'dokter_id' => (string) $item['dokter_id'],
            'dokter_nama' => (string) $item['dokter_nama'],
            'hari' => $item['hari'],
            'nm_hari' => (string) $item['nm_hari'],
            'jam_mulai' => (string) $item['jam_mulai'],
            'jam_selesai' => (string) $item['jam_selesai'],
            'status' => $status,
            'status_dokter' => $status,
            'status_label' => self::statusLabel($status),
            'status_class' => self::statusClass($status),
        ];
    }

    private static function resolveJam(string $poliJam, string $hfisJam): string
    {
        $jam = trim($poliJam);
        if (($jam === '' || $jam === '00:00:00') && trim($hfisJam) !== '') {
            $jam = trim($hfisJam);
        }

        return substr($jam === '' ? '00:00' : $jam, 0, 5);
    }

    private static function normalizeJam(string $jam): string
    {
        $jam = trim($jam);

        return strlen($jam) === 5 ? $jam . ':00' : $jam;
    }
}
