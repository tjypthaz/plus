<?php

use app\helpers\MyHelper;
use kartik\icons\Icon;
use kartik\switchinput\SwitchInput;
use yii\bootstrap5\Modal;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\helpers\Url;

$this->title = 'Laporan Detail Pengunjung';
?>
<form method="get" action="">
    <div class="row">
        <div class="col">
            <div class="form-group">
                <label for="">Tanggal Awal</label>
                <input type="date" name="tglAw" value="<?=Yii::$app->request->get('tglAw')?>" class="form-control" required>
            </div>
            <?php
            $listCarabayar = Yii::$app->db_simgos_read
                ->createCommand('SELECT * FROM `master`.`referensi` WHERE JENIS=10 AND `STATUS` = 1')
                ->queryAll();
            $listCarabayar = ArrayHelper::map($listCarabayar, 'ID', 'DESKRIPSI');
            ?>
            <div class="form-group">
                <label for="">Cara Bayar</label>
                <?= Html::dropDownList('caraBayar', Yii::$app->request->get('caraBayar'), $listCarabayar, [
                    'class' => 'form-control',
                    'prompt' => 'Pilih Cara Bayar'
                ])
?>
            </div>
            <div class="form-group">
                <label for="">Nomer RM</label>
                <input type="text" name="noRm" value="<?=Yii::$app->request->get('noRm')?>" class="form-control">
            </div>
        </div>
        <div class="col">
            <div class="form-group">
                <label for="">Tanggal Akhir</label>
                <input type="date" name="tglAk" value="<?=Yii::$app->request->get('tglAk')?>" class="form-control">
            </div>
            <?php
            $listDokter = Yii::$app->db_simgos_read
                ->createCommand('SELECT *
            FROM master.`pegawai` a
            WHERE a.`PROFESI` = 4 AND a.`STATUS` = 1 ORDER BY a.`NAMA` ASC')
                ->queryAll();
            $listDokter = ArrayHelper::map($listDokter, 'NIP', 'NAMA');
            ?>
            <div class="form-group">
                <label for="">Dokter</label>
                <?= Html::dropDownList('dokter', Yii::$app->request->get('dokter'), $listDokter, [
                    'class' => 'form-control',
                    'prompt' => 'Pilih Dokter'
                ])
?>
            </div>
            <div class="form-group">
                <label for="">Nama Pasien</label>
                <input type="text" name="namaPasien" value="<?=Yii::$app->request->get('namaPasien')?>" class="form-control">
            </div>
        </div>
        <div class="col">
            <?php
            $listRuangan = Yii::$app->db_simgos_read
                ->createCommand('SELECT * FROM `master`.`ruangan` WHERE JENIS=5 AND `STATUS` = 1 order by ID asc')
                ->queryAll();
            $listRuangan = ArrayHelper::map($listRuangan, 'ID', 'DESKRIPSI');
            ?>
            <div class="form-group">
                <label for="">Ruangan</label>
                <?= Html::dropDownList('ruangan', Yii::$app->request->get('ruangan'), $listRuangan, [
                    'class' => 'form-control',
                    'prompt' => 'Pilih Ruangan'
                ])
?>
            </div>
            <?php
            $listJenisKunjungan = [
                '1' => 'Rawat Jalan',
                '2' => 'Rawat Inap',
                '3' => 'IGD'
            ];
            ?>
            <div class="form-group">
                <label for="">Jenis Kunjungan</label>
                <?= Html::dropDownList('jenis', Yii::$app->request->get('jenis'), $listJenisKunjungan, [
                    'class' => 'form-control',
                    'prompt' => 'Pilih Jenis Kunjungan'
                ])
?>
            </div>
            <div class="form-group">
                <label for="">Batal Kunjungan</label>
                <?=SwitchInput::widget(['name' => 'isCancel', 'value' => Yii::$app->request->get('isCancel') ? true : false]);?>
            </div>
        </div>
        <div class="col">
            <div class="form-group">
                <label for="">No SEP</label>
                <input type="text" name="noSep" value="<?=Yii::$app->request->get('noSep')?>" class="form-control">
            </div>
            <div class="form-group">
                <label for="">Belum ada SEP</label>
                <?=SwitchInput::widget(['name' => 'isSep', 'value' => Yii::$app->request->get('isSep') ? true : false]);?>
            </div>
        </div>
    </div>
    <div class="row mb-2">
        <div class="col text-right">
            <?=Html::button(Icon::show('search') . ' Cari Data', ['class' => 'btn btn-success','type' => 'submit'])?>
        </div>
    </div>
</form>

<?php
if ($excelData != '[]') {
    $header = [
        'Id Reg',
        'Tgl Daftar',
        'No RM',
        'Nama pasien',
        'Jns Kel',
        'Tgl Lahir',
        'Tujuan',
        'Dokter',
        'Cara Bayar',
        'No SEP',
        'Nomor Rujukan',
        'Tanggal Rujukan',
        'Asal Rujukan',
        'Status Kunjungan',
        'Final Kasir',
        'Kunci Kasir',
        'Nomor Antrian',
        'ICD Diagnosa Utama',
        'Diagnosa Utama',
        'Coding Oleh',
        'ICD Diagnosa Sekunder',
        'User File Combine',
        'Kelas BPJS',
        'Bupel',
        'Jenis Peserta BPJS',
        'Nomor Surkon',
    ];
    $header = htmlspecialchars(Json::encode($header));
    ?>
    <div class="row">
        <div class="col text-right">
            <form action="<?= Url::toRoute(['/site/toexcel'])?>" method="post">
                <input type="hidden" name="<?= Yii::$app->request->csrfParam; ?>" value="<?= Yii::$app->request->csrfToken; ?>" />
                <input type="hidden" name="namaFile" value="Detail Pengunjung">
                <textarea name="excelData" style="display: none;">
            <?=$excelData?>
            </textarea>
                <textarea name="header" style="display: none;">
            <?=$header?>
            </textarea>
                <button type="submit" class="btn btn-warning"><?=Icon::show('download')?> To EXCEL</button>
            </form>
        </div>
    </div>
    <?php
}
?>

<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'columns' => [
        ['class' => 'yii\grid\SerialColumn'],
        [
            'attribute' => 'idReg',
            'value' => function ($index) {
                return $index['idReg'] . '<br>' . $index['tglDaftar'];
            },
            'format' => 'html'
        ],
        [
            'attribute' => 'noRm',
            'value' => function ($index) {
                $color = $index['isBupel'] ? 'success' : 'danger';
                $surkon = $index['noSurkon'] == '' ? 'danger' : 'success';
                return $index['noRm'] . '<br>' .
                    Html::a($index['namaPasien'], Url::to(['/pasien/dashboard','noRm' => $index['noRm']]), ['class' => 'btn btn-success btn-sm']) .
                    "<br><label class='bg-{$color} mt-1 p-1 text-white'>BuPel</label>
                    <label class='bg-" . $surkon . " p-1 text-white'>Surkon</label>";
            },
            'format' => 'raw'
        ],
        [
            'attribute' => 'tujuan',
            'value' => function ($index) {
                return $index['tujuan'] . '<br>' . $index['dokter'] . '<br>Antrian : ' . $index['nomorAntrian'] .
                    '<br>' . $index['noSurkon'];
            },
            'format' => 'html'
        ],
        [
            'attribute' => 'caraBayar',
            'value' => function ($index) {
                return $index['caraBayar'] . '<br>' . $index['noSep'] . '<br>' . $index['kelas'] . '<br>' . $index['jenisPeserta'];
            },
            'format' => 'html'
        ],
        [
            'attribute' => 'nomorRujukan',
            'value' => function ($index) {
                $tanggalRujukanPlus89 = date('Y-m-d', strtotime($index['tanggalRujukan'] . ' +89 days'));
                return Html::a($index['namaFaskes'] . '<br>' . $index['nomorRujukan'] . '<br>' . MyHelper::formatTanggal($index['tanggalRujukan']) . ' sd ' . MyHelper::formatTanggal($tanggalRujukanPlus89), '#', [
                    'class' => 'btn btn-outline-dark btn-sm',
                ]);
            },
            'format' => 'raw'
        ],
        [
            'attribute' => 'icdDiagnosaUtama',
            'label' => 'Kode ICD',
            'value' => function ($index) {
                return $index['icdDiagnosaUtama'] . '<br>' . $index['codingOleh'] . '<br>' . $index['diagnosaSekunder'];
            },
            'format' => 'raw'
        ],
        [
            'attribute' => 'userFile',
            'label' => 'Pembuat File',
            'value' => function ($index) {
                $userFile = $index['userFile'] != '' ? $index['userFile'] : '-';
                $finalKasir = $index['finalKasir'] == '2' ? 'Ya' : 'Tidak';
                $kunciKasir = $index['kunciKasir'] == '1' ? 'Ya' : 'Tidak';
                $bgKunci = $kunciKasir == 'Tidak' ? 'danger' : 'success';
                $bgFinal = $finalKasir == 'Tidak' ? 'danger' : 'success';
                return $userFile . "<br>
                    <label class='bg-" . $bgKunci . " p-1 text-white'>Kunci</label>
                    <label class='bg-" . $bgFinal . " p-1 text-white'>Final</label>";
            },
            'format' => 'raw'
        ],
    ],
    'rowOptions' => function ($model, $key, $index, $grid) {
        if ($model['statusKunjungan'] == '0') {
            return ['style' => 'background-color: #f2dede;']; // Warna merah
        } elseif ($model['statusKunjungan'] == '2') {
            return ['style' => 'background-color: #dff2de;']; // Warna merah
        }
        return [];
    },
    'pager' => [
        'class' => 'yii\bootstrap5\LinkPager'
    ]
]); ?>

<?php
Modal::begin([
    'id' => 'modal',
    'size' => 'modal-lg',
]);
echo "<div id='modalContent'></div>";
Modal::end();
?>

<?php
$js = <<<js
    $('.modalButton').on('click', function () {
        $('#modal').modal('show')
                .find('#modalContent')
                .load($(this).attr('value'));
    });
js;
$this->registerJs($js);
?>
