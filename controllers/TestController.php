<?php

namespace app\controllers;

use app\components\BaseController;
use app\components\SimgosAuth;
use app\components\SimgosUser;

class TestController extends BaseController
{
    public function actionIndex()
    {
        $simgosUser = new SimgosUser();
        // Array ( [ID] => 12 [NAME] => BINAR CIPTA ANGGARA [LGN] => 199011272020121002 )
        print_r($simgosUser->getData());
        exit;
    }
}
