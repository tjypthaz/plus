<?php

namespace app\modules\panggilpoli\controllers;

use app\components\BaseController;
use app\modules\panggilpoli\models\AntrianPoli;
use DateTimeImmutable;
use DateTimeZone;
use Yii;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\Response;
use yii\web\UnauthorizedHttpException;

class DefaultController extends BaseController
{
    private const METHODS = [
        'init' => 'GET', 'queue' => 'GET', 'display_poll' => 'GET',
        'save_setting' => 'POST', 'call_patient' => 'POST',
        'call_next' => 'POST', 'mark_called' => 'POST',
    ];

    private AntrianPoli $model;
    private array $rooms;
    private bool $writes;
    private DateTimeImmutable $today;

    public function beforeAction($action)
    {
        $response = Yii::$app->response;
        $response->headers->set('Cache-Control', 'private, no-store');
        if ($action->id === 'api') {
            $response->format = Response::FORMAT_JSON;
        }
        if (!empty(Yii::$app->params['localSession'])) {
            throw new ForbiddenHttpException('Data Panggil Poli hanya tersedia dengan sesi SIMGoS asli.');
        }
        if (!parent::beforeAction($action)) {
            return false;
        }
        $userId = filter_var($this->simgosUser['ID'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if (!$userId) {
            throw new UnauthorizedHttpException('Identitas pengguna SIMGoS tidak valid.');
        }
        $this->writes = (Yii::$app->params['panggilPoliAllowWrites'] ?? false) === true;
        $operation = $action->id === 'api' ? Yii::$app->request->get('action') : null;
        if ($action->id === 'api' && (!is_string($operation) || !isset(self::METHODS[$operation]))) {
            throw new BadRequestHttpException('Aksi tidak tersedia.');
        }
        $method = self::METHODS[$operation] ?? 'GET';
        if (Yii::$app->request->method !== $method) {
            $response->headers->set('Allow', $method);
            throw new MethodNotAllowedHttpException('Metode tidak sesuai.');
        }
        if ($method === 'POST' && !$this->writes) {
            throw new ForbiddenHttpException('Panggil Poli dalam mode hanya baca.');
        }

        $this->today = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $this->model = new AntrianPoli(Yii::$app->db_simgos, $this->today);
        if (!$this->model->hasModuleAccess($userId)) {
            throw new ForbiddenHttpException('Anda tidak memiliki akses ke Panggil Poli.');
        }
        $this->rooms = $this->model->roomsForUser($userId);
        return true;
    }

    // Keep SQL and server diagnostics out of the browser even on a debug installation.
    public function runAction($id, $params = [])
    {
        try {
            return parent::runAction($id, $params);
        } catch (HttpException $e) {
            if ($id !== 'api') {
                throw $e;
            }
            Yii::$app->response->statusCode = $e->statusCode;
            return ['success' => false, 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            Yii::error(get_class($e) . ' pada Panggil Poli: ' . $e->getCode(), __METHOD__);
            if ($id !== 'api') {
                throw new HttpException(500, 'Panggil Poli tidak dapat dimuat.');
            }
            Yii::$app->response->statusCode = 500;
            return ['success' => false, 'message' => 'Terjadi kesalahan. Muat ulang untuk memeriksa hasilnya.'];
        }
    }

    private function viewConfig(): array
    {
        return [
            'apiUrl' => Url::to(['/panggil-poli/default/api']),
            'displayUrl' => 'http://194.169.46.193/gos2_plus/web/site/display-antrian-poli',
            'csrfToken' => Yii::$app->request->getCsrfToken(),
            'writes' => $this->writes,
            'date' => $this->today->format('d/m/Y'),
        ];
    }

    public function actionIndex(): string
    {
        return $this->renderPartial('index', ['config' => $this->viewConfig()]);
    }

    public function actionDisplay(): string
    {
        $room = $this->room(Yii::$app->request->get('ruangan'));
        return $this->renderPartial('display', ['config' => $this->viewConfig() + ['room' => $room]]);
    }

    private function room($value): string
    {
        if (!is_string($value) || !preg_match('/^[A-Za-z0-9_-]{1,32}$/D', $value)) {
            throw new BadRequestHttpException('Parameter ruangan tidak valid.');
        }
        if (!isset($this->rooms[$value])) {
            throw new ForbiddenHttpException('Ruangan tidak tersedia untuk pengguna ini.');
        }
        return $value;
    }

    private function identifier($value): string
    {
        if ((!is_string($value) && !is_int($value)) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', (string) $value)) {
            throw new BadRequestHttpException('ID antrean atau panggilan tidak valid.');
        }
        return (string) $value;
    }

    private function hfisId($value): int
    {
        if ((!is_int($value) && !is_string($value)) || !preg_match('/^[1-9][0-9]{0,17}$/D', (string) $value)) {
            throw new BadRequestHttpException('Pilih jadwal dokter yang valid.');
        }
        return (int) $value;
    }

    public function actionApi(): array
    {
        $request = Yii::$app->request;
        $op = $request->get('action');
        $message = '';
        $data = [];
        if ($op === 'init') {
            $data = $this->model->initialData($this->rooms);
        } elseif ($request->isGet) {
            $room = $this->room($request->get('ruangan_id'));
            $hfis = $request->get('hfis_id');
            $data = $op === 'display_poll'
                ? $this->model->display($room, $this->rooms[$room])
                : $this->model->queue($room, $hfis === null ? null : $this->hfisId($hfis));
        } else {
            $input = json_decode($request->getRawBody(), false, 8, JSON_BIGINT_AS_STRING);
            if (!is_object($input)) {
                throw new BadRequestHttpException('Format data tidak valid.');
            }
            $room = $this->room($input->ruangan_id ?? null);
            if ($op === 'mark_called') {
                $this->model->acknowledge($room, $this->identifier($input->panggilan_id ?? null));
                $message = 'Panggilan dikonfirmasi.';
            } else {
                $hfis = $this->hfisId($input->hfis_id ?? null);
                if ($op === 'save_setting') {
                    $start = $input->jam_mulai ?? null;
                    $end = $input->jam_selesai ?? null;
                    $status = $input->status ?? null;
                    $time = '/^(?:[01]\d|2[0-3]):[0-5]\d$/D';
                    if (!is_string($start) || !is_string($end) || !preg_match($time, $start)
                        || !preg_match($time, $end) || $start >= $end || !is_int($status) || $status < 1 || $status > 5) {
                        throw new BadRequestHttpException('Periksa status dan urutan jam praktik.');
                    }
                    $this->model->saveSetting($room, $hfis, $start, $end, $status);
                    $message = 'Pengaturan dokter tersimpan.';
                } else {
                    $id = $op === 'call_next' ? null : $this->identifier($input->antrian_id ?? null);
                    $this->model->callPatient($room, $hfis, $id);
                    $message = 'Panggilan masuk ke antrean display.';
                }
            }
        }
        return ['success' => true, 'data' => $data, 'message' => $message];
    }
}
