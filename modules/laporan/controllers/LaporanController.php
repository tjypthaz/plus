<?php

namespace app\modules\laporan\controllers;

use app\components\BaseController;
use Yii;
use yii\data\ArrayDataProvider;
use yii\helpers\Json;

class LaporanController extends BaseController
{
    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionDetailPengunjung()
    {
        $req    = Yii::$app->request;
        $where  = [];
        $params = [];

        // tanggal: 1 hari jika hanya tglAw, rentang jika tglAk juga diisi
        if ($tglAw = $req->get('tglAw')) {
            $where[]          = 'a.`TANGGAL` BETWEEN :tglAw AND :tglAk';
            $params[':tglAw'] = $tglAw . ' 00:00:00';
            $params[':tglAk'] = ($req->get('tglAk') ?: $tglAw) . ' 23:59:59';
        }

        // filter kesamaan sederhana: nama parameter => kondisi SQL
        $equals = [
            'noRm'      => 'a.`NORM` = :noRm',
            'caraBayar' => 'g.`JENIS` = :caraBayar',
            'ruangan'   => 'c.`RUANGAN` = :ruangan',
            'dokter'    => 'e.`NIP` = :dokter',
            'noSep'     => 'g.`NOMOR` = :noSep',
        ];
        foreach ($equals as $key => $sql) {
            $val = $req->get($key);
            if ($val !== null && $val !== '') {
                $where[]        = $sql;
                $params[":$key"] = $val;
            }
        }

        if ($nama = $req->get('namaPasien')) {
            $where[]         = 'b.`NAMA` LIKE :nama';
            $params[':nama'] = "%$nama%";
        }

        // filter flag
        if ($req->get('isSep') != '') {
            $where[] = "(g.`NOMOR` = '' OR g.`NOMOR` IS NULL)";
        }
        if ($req->get('isCancel') != '') {
            $where[] = 'c.`STATUS` = 0';
        }

        // jenis: 1 = rajal, 2 = ranap, 3 = igd
        $jenis = [
            '1' => 'd.`JENIS_KUNJUNGAN` IN (1,4,5,7)',
            '2' => 'd.`JENIS_KUNJUNGAN` = 3',
            '3' => 'd.`JENIS_KUNJUNGAN` = 2',
        ];
        if (isset($jenis[(string) $req->get('jenis')])) {
            $where[] = $jenis[(string) $req->get('jenis')];
        }

        $data = [];
        if ($where) {
            $data = Yii::$app->db_simgos_read->createCommand("
                SELECT a.`NOMOR` idReg,a.`TANGGAL` tglDaftar,a.`NORM` noRm,b.`NAMA` namaPasien,b.`JENIS_KELAMIN`
                ,DATE(b.`TANGGAL_LAHIR`) tglLahir,d.`DESKRIPSI` tujuan,f.`NAMA` dokter,h.`DESKRIPSI` caraBayar,g.`NOMOR` noSep
                ,i.NOMOR nomorRujukan,DATE(i.TANGGAL) tanggalRujukan,IFNULL(j.`NAMA`,'-') namaFaskes,IFNULL(o.`STATUS`,1) statusKunjungan
                ,r.`STATUS` finalKasir,r.`KUNCI` kunciKasir,k.`NOMOR` nomorAntrian, n.`KODE` icdDiagnosaUtama,l.`STR` diagnosaUtama,p.`NAMA` codingOleh
                ,GROUP_CONCAT(m.`KODE` SEPARATOR ', ') diagnosaSekunder, `berkas_klaim`.getNamaPengguna(g.`NOMOR`) userFile
                ,s.`DESKRIPSI` kelas,t.`ID` isBupel,u.`DESKRIPSI` jenisPeserta,v.`NOMOR_REFERENSI` noSurkon
                FROM `pendaftaran`.`pendaftaran` a
                LEFT JOIN `master`.`pasien` b ON b.`NORM` = a.`NORM`
                LEFT JOIN `pendaftaran`.`tujuan_pasien` c ON c.`NOPEN` = a.`NOMOR`
                LEFT JOIN `master`.`ruangan` d ON d.`ID` = c.`RUANGAN`
                LEFT JOIN `pendaftaran`.`antrian_ruangan` k ON k.`REF` = a.`NOMOR` AND k.`RUANGAN` = c.`RUANGAN`
                LEFT JOIN `master`.`dokter` e ON e.`ID` = c.`DOKTER`
                LEFT JOIN `master`.`pegawai` f ON f.`NIP` = e.`NIP`
                LEFT JOIN `pendaftaran`.`penjamin` g ON g.`NOPEN` = a.`NOMOR`
                LEFT JOIN (SELECT * FROM `master`.`referensi` WHERE JENIS = 10) h ON h.ID = g.`JENIS`
                LEFT JOIN `pendaftaran`.`surat_rujukan_pasien` i ON i.`ID` = a.`RUJUKAN`
                LEFT JOIN `master`.`ppk` j ON j.`ID` = i.`PPK`
                LEFT JOIN `medicalrecord`.`diagnosa` n ON n.`NOPEN` = a.`NOMOR` AND n.`INA_GROUPER` = 0 AND n.`STATUS` = 1 AND n.`UTAMA` = 1
                LEFT JOIN `master`.`mrconso` l ON l.`CODE` = n.`KODE` AND l.`VERSION` != 6
                LEFT JOIN `medicalrecord`.`diagnosa` m ON m.`NOPEN` = a.`NOMOR` AND m.`INA_GROUPER` = 0 AND m.`STATUS` = 1 AND m.`UTAMA` = 2
                LEFT JOIN `pendaftaran`.`kunjungan` o ON o.`NOPEN` = a.`NOMOR` AND o.`RUANGAN` = c.`RUANGAN`
                LEFT JOIN `aplikasi`.`pengguna` p ON p.`ID` = n.`OLEH`
                LEFT JOIN `pembayaran`.`tagihan_pendaftaran` q ON q.`PENDAFTARAN` = a.`NOMOR` AND q.`UTAMA` = 1
                LEFT JOIN `pembayaran`.`tagihan` r ON r.`ID` = q.`TAGIHAN` AND r.`REF` = a.`NORM`
                LEFT JOIN (SELECT * FROM `master`.`referensi` WHERE JENIS = 19) s ON s.ID = g.`KELAS`
                LEFT JOIN `document-storage`.`document` t ON t.`REFERENCE_ID` = o.`NOMOR` AND t.`DOCUMENT_DIRECTORY_ID` = 13
                LEFT JOIN `master`.`jenis_peserta_penjamin` u ON u.`ID` = g.`JENIS_PESERTA` AND g.`JENIS` = u.`JENIS`
                LEFT JOIN `medicalrecord`.`jadwal_kontrol` v ON v.`KUNJUNGAN` = o.`NOMOR` AND o.`STATUS` > 0
                WHERE a.`STATUS` != 0 AND i.`STATUS` != 0 AND " . implode(' AND ', $where) . '
                GROUP BY a.`NOMOR`
            ')->bindValues($params)->queryAll();
        }

        $excelData = htmlspecialchars(Json::encode($data));
        $provider = new ArrayDataProvider([
            'allModels' => $data,
            'pagination' => [
                'pageSize' => 20,
            ],
            'sort' => [
                'attributes' => [
                    'noRm','namaPasien','tglDaftar','tujuan','dokter',
                    'caraBayar','nomorRujukan','icdDiagnosaUtama','userFile'
                ],
            ],
        ]);

        return $this->render('detail-pengunjung', [
            'dataProvider' => $provider,
            'excelData' => $excelData
        ]);
    }
}
