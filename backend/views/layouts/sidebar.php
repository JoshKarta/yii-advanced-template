<?php

use common\models\User;
use common\services\MenuService;
use yii\helpers\Url;

$appId = Yii::$app->id;
$currentLocation = ($appId === 'app-backend') ? 'backend' : 'frontend';
/** @var MenuService $menuService */
$menuService = Yii::$app->get('menuService');
$menuItems = $menuService->getItems($currentLocation);

$currentRoute = Yii::$app->request->get('r', 'site/index');

function setActiveRecursive(&$items, $currentRoute)
{
    foreach ($items as &$item) {
        if (isset($item['url']) && is_string($item['url'])) {
            parse_str(parse_url($item['url'], PHP_URL_QUERY) ?: '', $params);
            $itemRoute = $params['r'] ?? null;

            if ($item['url'] == Url::home()) {
                $homeRoute = Yii::$app->request->get('r', 'site/index');
                if ($homeRoute == 'site/index' && Yii::$app->request->url == Url::home()) {
                    $item['active'] = true;
                }
            } elseif ($itemRoute && $itemRoute == $currentRoute) {
                $item['active'] = true;
            }
        }

        if (isset($item['items'])) {
            setActiveRecursive($item['items'], $currentRoute);
        }
    }
}

setActiveRecursive($menuItems, $currentRoute);
?>

<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="brand-link">
        <span class="brand-text font-weight-light"><?= Yii::$app->params['systemName'] ?></span>
    </div>

    <div class="sidebar">
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="info text-center w-100">
                <span class="d-block text-white fw-bold"><?= User::getCurrentDisplayName() ?></span>
            </div>
        </div>

        <nav class="mt-2">
            <?php
            echo \hail812\adminlte\widgets\Menu::widget([
                'items' => $menuItems,
                'activateItems' => false,
            ]);
            ?>
        </nav>
    </div>
</aside>