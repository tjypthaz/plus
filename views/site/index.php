<?php

/** @var yii\web\View $this */

use app\components\SimgosUser;
use kartik\icons\Icon;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

$this->title = 'Menu Utama';
$this->registerCssFile('@web/css/menu.css');

$simgosUser = new SimgosUser();
$menuPlus = Yii::$app->db_simgos->createCommand("
    SELECT a.*
    FROM `aplikasi`.`modules` a
    LEFT JOIN aplikasi.`group_pengguna_akses_module` b ON b.`STATUS` = 1 AND b.`MODUL` = a.`ID`
    LEFT JOIN `aplikasi`.`pengguna_akses` c ON c.`GROUP_PENGGUNA_AKSES_MODULE` = b.`ID`
    WHERE a.`STATUS` = 1 AND a.`LEVEL` = 3 AND a.`ID` LIKE '8030%' AND c.`PENGGUNA` = :pengguna
")->bindValue(':pengguna',$simgosUser->getData()['ID'])->queryAll();

$menus = [];
if ($menuPlus) {
    foreach ($menuPlus as $menu) {
        $menus[] = [
            'id' => $menu['ID'],
           'label' => $menu['NAMA'],
           'desc' => $menu['DESKRIPSI'],
           'icon' => $menu['ICON_CLS'],
           'color' => 'teal',
           'route' => [Json::decode($menu['CONFIG'])['url']],
           'enabled' => true,
        ];
    }
}

?>
<div class="page-body">
    <div class="container-xl">
        <div class="menu-grid">
            <?php foreach ($menus as $menu): ?>
                <?php
                $isEnabled = (bool) $menu['enabled'];
                $boxClasses = ['menu-box'];
                if (!$isEnabled) {
                    $boxClasses[] = 'menu-box-disabled';
                }
                $iconClasses = 'menu-icon menu-icon-' . Html::encode($menu['color']);
                ?>
                <?= Html::a(
                    '<span class="' . $iconClasses . '" aria-hidden="true">'
                    . Icon::show(Html::encode($menu['icon'])) . '</span>'
                    . '<span class="menu-label">' . Html::encode($menu['label']) . '</span>'
                    . '<span class="menu-desc">' . Html::encode($menu['desc']) . '</span>',
                    $menu['route'],
                    [
                        'class' => $boxClasses,
                        'title' => $menu['label'],
                        'aria-disabled' => $isEnabled ? null : 'true',
                        'tabindex' => $isEnabled ? null : '-1',
                    ],
                ) ?>
            <?php endforeach ?>
        </div>
    </div>
</div>
<?php
