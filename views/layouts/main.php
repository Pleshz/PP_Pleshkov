<?php
/** @var yii\web\View $this */
/** @var string $content */

use app\assets\AppAsset;
use yii\helpers\Html;
use yii\helpers\Url;

AppAsset::register($this);

$this->registerCsrfMetaTags();
$this->registerMetaTag(['charset' => Yii::$app->charset], 'charset');
$this->registerMetaTag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1']);

$user = Yii::$app->user->identity;
$route = Yii::$app->controller->route;

if ($user->isWorker()) {
    // Упрощённое меню для сотрудника: только свои инструменты, доступные для запроса и история
    $navItems = [
        ['group' => 'Основное'],
        ['label' => 'Мои инструменты', 'url' => ['/site/my-tools'],   'ico' => '🧰', 'match' => 'site/my-tools'],
        ['label' => 'Доступный инструмент', 'url' => ['/tool/index'], 'ico' => '🛠', 'match' => 'tool/'],
        ['label' => 'История пользования', 'url' => ['/site/my-history'], 'ico' => '🕘', 'match' => 'site/my-history'],
    ];
} else {
    $navItems = [
        ['group' => 'Основное'],
        ['label' => 'Главная',          'url' => ['/site/index'],          'ico' => '📊', 'match' => 'site/index'],
        ['label' => 'Инструмент',       'url' => ['/tool/index'],          'ico' => '🛠', 'match' => 'tool/'],
        ['label' => 'Выдачи',           'url' => ['/tool-usage/index'],    'ico' => '📦', 'match' => 'tool-usage/'],
        ['label' => 'Рекомендации',     'url' => ['/recommendation/index'],'ico' => '⚠️',  'match' => 'recommendation/'],
        ['group' => 'Справочники', 'admin_only' => true],
        ['label' => 'Категории',        'url' => ['/tool-category/index'], 'ico' => '🏷', 'match' => 'tool-category/', 'admin_only' => true],
        ['label' => 'Цеха',             'url' => ['/workshop/index'],      'ico' => '🏭', 'match' => 'workshop/',      'admin_only' => true],
        ['label' => 'Обслуживание',     'url' => ['/tool-maintenance/index'],'ico' => '🔧','match' => 'tool-maintenance/'],
        ['group' => 'Администрирование', 'admin_only' => true],
        ['label' => 'Пользователи',     'url' => ['/user/index'],          'ico' => '👥', 'match' => 'user/',          'admin_only' => true],
        ['group' => 'Экспорт'],
        ['label' => 'Инструмент (XLSX)','url' => ['/export/tools-xlsx'],   'ico' => '📗'],
        ['label' => 'Выдачи (XLSX)',    'url' => ['/export/usages-xlsx'],  'ico' => '📗'],
        ['label' => 'Инструмент (PDF)', 'url' => ['/export/tools-pdf'],    'ico' => '📕'],
        ['label' => 'Выдачи (PDF)',     'url' => ['/export/usages-pdf'],   'ico' => '📕'],
    ];
}
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <title><?= Html::encode($this->title ?: Yii::$app->name) ?></title>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>

<div class="app-wrap">
    <aside class="sidebar">
        <div class="brand">
            <img class="logo" src="<?= Url::to('@web/img/logo2.png') ?>" alt="">
        </div>
        <nav>
            <?php foreach ($navItems as $item):
                if (isset($item['admin_only']) && !$user->isAdmin()) continue;
                if (isset($item['hide_worker']) && $user->isWorker()) continue;
                if (isset($item['group'])):
                    echo '<div class="nav-section">' . Html::encode($item['group']) . '</div>';
                    continue;
                endif;
                $active = !empty($item['match']) && str_starts_with($route, rtrim($item['match'], '/'));
                $cls = 'nav-link' . ($active ? ' active' : '');
            ?>
                <a class="<?= $cls ?>" href="<?= Url::to($item['url']) ?>">
                    <span class="ico"><?= $item['ico'] ?></span>
                    <span><?= Html::encode($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <h1 class="page-title"><?= Html::encode($this->title ?: '—') ?></h1>
            <div class="user-menu">
                <div class="user-info">
                    <b><?= Html::encode($user->name) ?></b>
                    <small><?= Html::encode($user->getRoleLabel()) ?><?= $user->workshop ? ' • ' . Html::encode($user->workshop->name) : '' ?></small>
                </div>
                <div class="user-avatar"><?= mb_substr($user->name, 0, 1) ?></div>
                <a class="btn btn-sm" href="<?= Url::to(['/user/profile']) ?>">Профиль</a>
                <?= Html::beginForm(['/site/logout']) ?>
                <?= Html::submitButton('Выход', ['class' => 'btn btn-sm']) ?>
                <?= Html::endForm() ?>
            </div>
        </header>

        <main class="content">
            <?php foreach (['success', 'error', 'warning'] as $fl):
                $msg = Yii::$app->session->getFlash($fl);
                if ($msg): ?>
                <div class="alert alert-<?= $fl === 'error' ? 'danger' : $fl ?>"><?= Html::encode($msg) ?></div>
                <?php endif; endforeach; ?>
            <?= $content ?>
        </main>
    </div>
</div>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
