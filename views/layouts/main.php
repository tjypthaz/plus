<?php

/** @var yii\web\View $this */
/** @var string $content */

use app\assets\TablerAsset;
use yii\bootstrap5\Alert;
use yii\bootstrap5\Html;
use yii\helpers\Url;

TablerAsset::register($this);
$this->registerCsrfMetaTags();

$menu = [
    ['label' => 'Beranda', 'route' => 'site/index'],
    ['label' => 'Kontak', 'route' => 'site/contact'],
    ['label' => 'Panggil Poli', 'route' => 'panggil-poli/default/index'],
];

$currentRoute = (string) (Yii::$app->controller->route ?? '');
$isPanggilPoli = str_starts_with($currentRoute, 'panggil-poli/');
$menuRoute = $isPanggilPoli ? 'panggil-poli/default/index' : $currentRoute;
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>
<div class="page layout-fluid">
    <div class="page-wrapper">
        <div class="page-header">
            <div class="container-xl">
                <div class="row align-items-center">
                    <div class="col">
                        <h1 class="page-title"><?= Html::encode($this->title) ?></h1>
                    </div>
                </div>
            </div>
        </div>
        <main class="page-body">
            <div class="container-xl">
                <?php foreach (Yii::$app->session->getAllFlashes() as $type => $messages): ?>
                    <?php foreach ((array) $messages as $message): ?>
                        <?= Alert::widget([
                            'options' => ['class' => ['alert-' . ($type === 'error' ? 'danger' : $type)]],
                            'body' => Html::encode($message),
                        ]) ?>
                    <?php endforeach ?>
                <?php endforeach ?>
                <?= $content ?>
            </div>
        </main>
    </div>
</div>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
