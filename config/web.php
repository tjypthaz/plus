<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'plus',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'modules' => [
        'panggil-poli' => [
            'class' => \app\modules\panggilpoli\Module::class,
        ],
        'laporan' => [
            'class' => \app\modules\laporan\Module::class,
        ],
    ],
    'container' => [
        'singletons' => [
            \yii\mail\MailerInterface::class => [
                'class' => \yii\symfonymailer\Mailer::class,
                // send all mails to a file by default.
                'useFileTransport' => true,
                'viewPath' => '@app/mail',
            ],
        ],
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'session' => ['name' => 'GOS2SESSID'],
        'assetManager' => [
            'bundles' => [
                'yii\bootstrap5\BootstrapAsset' => ['sourcePath' => null, 'css' => []],
                'yii\bootstrap5\BootstrapPluginAsset' => ['sourcePath' => null, 'js' => []],
            ],
        ],
        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => 'pwptnhuT99vTpmfRPZgaZYYnpghkDWzt',
        ],
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'user' => [
            'identityClass' => \app\models\User::class,
            'enableAutoLogin' => true,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => \yii\mail\MailerInterface::class,
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'db_simgos' => [
            'class' => 'yii\db\Connection',
            'dsn' => 'mysql:host=' . $params['simgosDb']['hostname'] . ';dbname=' . $params['simgosDb']['database'],
            'username' => $params['simgosDb']['username'],
            'password' => $params['simgosDb']['password'],
            'charset' => 'utf8',
        ],
        'db_simgos_read' => [
            'class' => 'yii\db\Connection',
            'dsn' => 'mysql:host=194.169.46.66;dbname=' . $params['simgosDb']['database'],
            'username' => $params['simgosDb']['username'],
            'password' => $params['simgosDb']['password'],
            'charset' => 'utf8',
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'panggil-poli/display' => 'panggil-poli/default/display',
                'panggil-poli/api' => 'panggil-poli/default/api',
                'panggil-poli' => 'panggil-poli/default/index',
                'laporan' => 'laporan/laporan/index',
            ],
        ],
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => \yii\gii\Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;
