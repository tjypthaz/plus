<?php

namespace app\assets;

use yii\web\AssetBundle;
use yii\web\YiiAsset;

/**
 * Aset untuk modul Panggil Poli yang disajikan secara lokal agar dapat offline.
 */
class PanggilPoliAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = ['css/tabler.min.css', 'css/panggil-poli.css'];
    public $js = ['js/tabler.min.js'];
    public $depends = [YiiAsset::class];
}
