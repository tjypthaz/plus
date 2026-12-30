<?php

namespace app\assets;

use yii\web\AssetBundle;
use yii\web\YiiAsset;

class TablerAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = ['css/tabler.min.css'];
    // tabler.min.js sudah berisi JS Bootstrap 5
    public $js = ['js/tabler.min.js'];
    public $depends = [
        YiiAsset::class,
    ];
}
