<?php

/** @var yii\web\View $this */
/** @var string $content */

use app\assets\TablerAsset;
use app\components\SimgosUser;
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

$simgosUser = new SimgosUser();
$userName = $simgosUser->getDisplayName();
$userInitials = $userName === null ? '?' : $simgosUser->getInitials();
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
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row align-items-center">
                    <div class="col">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb breadcrumb-alternate">
                                <?php foreach ($menu as $item): ?>
                                    <li class="breadcrumb-item<?= $menuRoute === $item['route'] ? ' active' : '' ?>">
                                        <?php if ($menuRoute === $item['route']): ?>
                                            <?= Html::encode($item['label']) ?>
                                        <?php else: ?>
                                            <a href="<?= Url::to(['/' . $item['route']]) ?>"><?= Html::encode($item['label']) ?></a>
                                        <?php endif ?>
                                    </li>
                                <?php endforeach ?>
                            </ol>
                        </nav>
                        <h1 class="page-title"><?= Html::encode($this->title) ?></h1>
                    </div>
                    <div class="col-auto d-print-none">
                        <?php if ($userName !== null): ?>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm bg-primary-lt" aria-hidden="true"><?= Html::encode($userInitials) ?></span>
                                <div class="lh-sm">
                                    <div class="fw-bold"><?= Html::encode($userName) ?></div>
                                    <div class="text-secondary small">Login SIMGoS</div>
                                </div>
                            </div>
                        <?php endif ?>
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
