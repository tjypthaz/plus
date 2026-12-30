<?php
namespace app\components;

use yii\web\Controller;
use yii\web\UnauthorizedHttpException;

class BaseController extends Controller
{
    protected ?array $simgosUser = null;

    public function beforeAction($action)
    {
        $this->simgosUser = SimgosAuth::user(); // dicek setiap request
        if ($this->simgosUser === null) {
            throw new UnauthorizedHttpException('Silakan login di SIMGOS.');
        }
        return parent::beforeAction($action);
    }
}
