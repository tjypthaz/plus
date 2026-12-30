<?php

declare(strict_types=1);

namespace app\modules\panggilpoli\controllers;

use app\components\BaseController;
use app\components\SimgosDb;
use app\modules\panggilpoli\models\AntrianPoli;
use DateTimeImmutable;
use Throwable;
use Yii;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Panel pemanggilan poli serta endpoint JSON-nya.
 *
 * Semua action mewarisi BaseController sehingga setiap request wajib
 * membawa sesi SIMGoS yang valid.
 */
class DefaultController extends BaseController
{
    private ?AntrianPoli $antrianPoli = null;
    private ?SimgosDb $simgosDb = null;

    public function behaviors(): array
    {
        return array_merge(parent::behaviors(), [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['GET'],
                    'init' => ['GET'],
                    'queue' => ['GET'],
                    'save-setting' => ['POST'],
                    'call-patient' => ['POST'],
                    'call-next' => ['POST'],
                ],
            ],
        ]);
    }

    /**
     * Panel petugas: setting dokter poli, status antrian, dan tombol panggil.
     */
    public function actionIndex(): string
    {
        $dbAvailable = $this->db()->isAvailable();
        $ruangans = [];
        $dbError = null;

        if ($dbAvailable) {
            try {
                $ruangans = $this->model()->ruanganByUser($this->userId());
            } catch (Throwable $e) {
                Yii::error($e, __METHOD__);
                $dbError = 'Data poli belum dapat dimuat dari SIMGoS. Periksa koneksi database SIMGoS.';
            }
        } else {
            $dbError = 'Database SIMGoS tidak dapat dihubungi. Atur koneksi di config/params.php (simgosDb) atau variabel GOS_DB_*.';
        }

        return $this->render('index', [
            'user' => $this->simgosUser,
            'ruangans' => $ruangans,
            'dbAvailable' => $dbAvailable,
            'dbError' => $dbError,
        ]);
    }

    /**
     * Data awal panel: ruangan yang diizinkan, jadwal dokter hari ini, dan setting.
     */
    public function actionInit(): array
    {
        $model = $this->model();
        $ruangans = $model->ruanganByUser($this->userId());
        $roomIds = array_column($ruangans, 'ID');
        $jadwal = array_values(array_filter(
            $model->jadwalHariIni(),
            static fn (array $item): bool => in_array($item['ruangan_id'], $roomIds, true),
        ));

        return $this->json([
            'data' => [
                'mode' => 'mysql',
                'tanggal' => date('Y-m-d'),
                'user' => [
                    'ID' => $this->userId(),
                    'NAME' => (string) ($this->simgosUser['NAME'] ?? ''),
                ],
                'ruangans' => $ruangans,
                'hfis_schedules' => $jadwal,
                'settings' => $model->settingsFromJadwal($jadwal),
            ],
        ]);
    }

    /**
     * Simpan jam dan status dokter poli.
     */
    public function actionSaveSetting(): array
    {
        $input = $this->postData();
        $ruanganId = $this->requiredString($input, 'ruangan_id', 64);
        $hfisId = $this->intValue($input, 'hfis_id', 0);
        $jamMulai = $this->jamValue($input, 'jam_mulai');
        $jamSelesai = $this->jamValue($input, 'jam_selesai');
        $status = $this->intValue($input, 'status', 0);

        if (!isset(AntrianPoli::STATUS_LABELS[$status])) {
            throw new BadRequestHttpException('Status dokter tidak valid (1 sampai 5).');
        }

        $this->assertCanAccessRoom($ruanganId);

        $model = $this->model();
        $setting = $model->roomSetting($ruanganId, $hfisId);
        if ($setting === null) {
            throw new NotFoundHttpException('Jadwal dokter HFIS untuk poli ini tidak ditemukan.');
        }

        $model->saveSetting($ruanganId, $hfisId, $jamMulai, $jamSelesai, $status);

        return $this->json([
            'message' => 'Status dokter berhasil disimpan: ' . AntrianPoli::statusLabel($status),
            'data' => array_merge($setting, [
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'status' => $status,
                'status_dokter' => $status,
                'status_label' => AntrianPoli::statusLabel($status),
                'status_class' => AntrianPoli::statusClass($status),
            ]),
        ]);
    }

    /**
     * Daftar antrian satu poli beserta panggilan terakhir.
     */
    public function actionQueue(): array
    {
        $ruanganId = $this->queryString('ruangan_id', 64);
        $filter = $this->queryString('filter', 16, 'belum');
        if (!in_array($filter, ['belum', 'selesai', 'semua'], true)) {
            $filter = 'belum';
        }

        $this->assertCanAccessRoom($ruanganId);

        $model = $this->model();
        $tanggal = $this->queueDate();
        $setting = $model->roomSetting($ruanganId, $this->queryInt('hfis_id'));
        $queue = $model->queue($ruanganId, $tanggal, $filter);

        return $this->json([
            'data' => [
                'setting' => $setting,
                'queues' => $queue['queues'],
                'counts' => $queue['counts'],
                'latest_call' => $model->latestCall($ruanganId, $tanggal, (string) ($setting['dokter_nama'] ?? '-')),
            ],
        ]);
    }

    /**
     * Panggil satu pasien tertentu.
     */
    public function actionCallPatient(): array
    {
        $input = $this->postData();
        $antrianId = $this->intValue($input, 'antrian_id', 0);
        $ruanganId = $this->requiredString($input, 'ruangan_id', 64);
        $hfisId = $this->intValue($input, 'hfis_id', 0);

        if ($antrianId < 1) {
            throw new BadRequestHttpException('ID antrian tidak valid.');
        }

        $this->assertCanAccessRoom($ruanganId);
        $this->assertDoctorPresent($ruanganId, $hfisId);

        $model = $this->model();
        $tanggal = $this->queueDate();
        $queue = $model->queue($ruanganId, $tanggal, 'semua');
        $found = false;
        foreach ($queue['queues'] as $item) {
            if ((int) $item['ID'] === $antrianId) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            throw new NotFoundHttpException('Antrian tidak ditemukan pada poli dan tanggal ini.');
        }

        $model->enqueueCall($antrianId);

        return $this->json(['message' => 'Panggilan masuk ke antrean Display TV.']);
    }

    /**
     * Panggil pasien berikutnya yang belum dilayani.
     */
    public function actionCallNext(): array
    {
        $input = $this->postData();
        $ruanganId = $this->requiredString($input, 'ruangan_id', 64);
        $hfisId = $this->intValue($input, 'hfis_id', 0);

        $this->assertCanAccessRoom($ruanganId);
        $this->assertDoctorPresent($ruanganId, $hfisId);

        $model = $this->model();
        $next = $model->nextInQueue($ruanganId, $this->queueDate());
        if ($next === null) {
            throw new NotFoundHttpException('Tidak ada pasien belum dilayani pada tanggal ini.');
        }

        $model->enqueueCall((int) $next['ID']);

        return $this->json([
            'message' => sprintf(
                'Memanggil berikutnya: %s (%s)',
                $next['NAMA'] !== '' ? $next['NAMA'] : $next['NOMOR'],
                $next['NOMOR'],
            ),
        ]);
    }

    private function json(array $data, int $status = 200): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->response->statusCode = $status;

        return array_merge(['success' => true], $data);
    }

    private function model(): AntrianPoli
    {
        return $this->antrianPoli ??= new AntrianPoli($this->db());
    }

    private function db(): SimgosDb
    {
        return $this->simgosDb ??= Yii::createObject(SimgosDb::class);
    }

    private function userId(): int
    {
        return (int) ($this->simgosUser['ID'] ?? 0);
    }

    private function assertCanAccessRoom(string $ruanganId): void
    {
        if (!$this->model()->userCanAccessRoom($this->userId(), $ruanganId)) {
            throw new ForbiddenHttpException('Anda tidak memiliki akses ke poli tersebut.');
        }
    }

    private function assertDoctorPresent(string $ruanganId, int $hfisId): void
    {
        $setting = $this->model()->roomSetting($ruanganId, $hfisId);
        if ($setting === null || (int) $setting['status_dokter'] !== 2) {
            throw new BadRequestHttpException(
                'GAGAL MEMANGGIL! Status dokter harus "Sudah Hadir" sebelum memanggil pasien.',
            );
        }
    }

    private function queueDate(): string
    {
        $date = (string) Yii::$app->request->get('tanggal', date('Y-m-d'));
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed instanceof DateTimeImmutable || $parsed->format('Y-m-d') !== $date) {
            throw new BadRequestHttpException('Format tanggal harus YYYY-MM-DD.');
        }

        return $date;
    }

    private function queryString(string $name, int $maxLength, string $default = ''): string
    {
        $value = Yii::$app->request->get($name, $default);
        if (!is_scalar($value)) {
            throw new BadRequestHttpException('Parameter ' . $name . ' tidak valid.');
        }

        $result = trim((string) $value);
        if ($result === '' || mb_strlen($result) > $maxLength) {
            throw new BadRequestHttpException('Parameter ' . $name . ' tidak valid.');
        }

        return $result;
    }

    private function queryInt(string $name): int
    {
        $value = Yii::$app->request->get($name, 0);
        if (!is_scalar($value) || !preg_match('/^\d+$/', (string) $value)) {
            throw new BadRequestHttpException('Parameter ' . $name . ' tidak valid.');
        }

        return (int) $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function postData(): array
    {
        $data = Yii::$app->request->getBodyParams();
        if (!is_array($data)) {
            throw new BadRequestHttpException('Payload request tidak valid.');
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function requiredString(array $data, string $key, int $maxLength): string
    {
        $value = $data[$key] ?? null;
        if (!is_scalar($value)) {
            throw new BadRequestHttpException('Parameter ' . $key . ' wajib diisi.');
        }

        $result = trim((string) $value);
        if ($result === '' || mb_strlen($result) > $maxLength) {
            throw new BadRequestHttpException('Parameter ' . $key . ' tidak valid.');
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function intValue(array $data, string $key, int $default): int
    {
        $value = $data[$key] ?? $default;
        if (!is_scalar($value) || !preg_match('/^\d+$/', (string) $value)) {
            throw new BadRequestHttpException('Parameter ' . $key . ' tidak valid.');
        }

        return (int) $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function jamValue(array $data, string $key): string
    {
        $value = $this->requiredString($data, $key, 5);
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value)) {
            throw new BadRequestHttpException('Format ' . $key . ' harus HH:MM.');
        }

        return $value;
    }
}
