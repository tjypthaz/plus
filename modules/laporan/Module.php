<?php

namespace app\modules\laporan;

use yii\base\Module as BaseModule;

class Module extends BaseModule
{
    /**
     * {@inheritdoc}
     */
    public $controllerNamespace = 'app\modules\laporan\controllers';
    public $layout = '@app/views/layouts/main_sidebar';

    /**
     * Menu sidebar satu tingkat yang dirender oleh layout main_sidebar.
     *
     * Setiap item: label, icon (Font Awesome solid), url berupa route
     * /module/controller/action. Layout cukup membacanya lewat $module->sidebarItems.
     *
     * @var array<int, array{label:string, icon:string, route:string}>
     */
    public array $sidebarItems = [
        [
            'label' => 'Menu Utama',
            'icon' => 'home',
            'route' => '/site',
        ],
        [
            'label' => 'Dashboard',
            'icon' => 'tachometer-alt',
            'route' => '/laporan/laporan/index',
        ],
        [
            'label' => 'Detail Pengunjung',
            'icon' => 'chart-bar',
            'route' => '/laporan/laporan/detail-pengunjung',
        ],
    ];

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        // custom initialization code goes here
    }
}
