<?php

namespace app\controllers;

use app\components\BaseController;
use app\components\SimgosAuth;

class TestController extends BaseController
{
    public function actionIndex()
    {
        $this->simgosUser = SimgosAuth::user();

        print_r($this->simgosUser);
        exit;
    }
}
