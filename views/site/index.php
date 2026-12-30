<?php

/** @var yii\web\View $this */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Menu Utama';

$this->registerCssFile('@web/css/tabler-icons/tabler-icons-local.min.css');
$this->registerCssFile('@web/css/menu.css');

/**
 * Daftar menu berbentuk kotak berikon.
 *
 * @var array<int, array{label:string, desc:string, icon:string, color:string, route:array<string, mixed>|string, enabled:bool}>
 */
$menus = [
    [
        'label' => 'tes',
        'desc' => 'Tes',
        'icon' => 'ti-speakerphone',
        'color' => 'teal',
        'route' => ['/test'],
        'enabled' => true,
    ],
    [
        'label' => 'Tentang',
        'desc' => 'Informasi aplikasi & versi',
        'icon' => 'ti-info-circle',
        'color' => 'gray',
        'route' => ['/site/about'],
        'enabled' => true,
    ],
];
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
                    '<span class="' . $iconClasses . '" aria-hidden="true"><i class="ti ' . Html::encode($menu['icon']) . '"></i></span>'
                    . '<span class="menu-label">' . Html::encode($menu['label']) . '</span>'
                    . '<span class="menu-desc">' . Html::encode($menu['desc']) . '</span>',
                    $isEnabled ? $menu['route'] : '#',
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
