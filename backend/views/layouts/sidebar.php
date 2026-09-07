<?php

use common\models\MenuItem;
use yii\helpers\Url;
use yii\helpers\ArrayHelper;

// Detect current application (backend or frontend)
$appId = Yii::$app->id;
$currentLocation = ($appId === 'app-backend') ? 'backend' : 'frontend';

// Cache key for raw menu items (without role filtering)
$cacheKey = 'menu_raw_items_' . $currentLocation;

// Check if user is logged in
$isGuest = Yii::$app->user->isGuest;
$isAdmin = !$isGuest && Yii::$app->user->can('admin');

/**
 * Recursively build the nested menu tree with role filtering.
 */
function buildMenuTree($items, $parentId = null, $currentLocation = null, $isAdmin = false)
{
    $result = [];
    foreach ($items as $item) {
        if ($item->parent_id == $parentId) {
            // Skip invisible items
            if (!$item->visible) {
                continue;
            }

            // Role‑based visibility (skip if user lacks required roles and is not admin)
            if (!$isAdmin && !empty($item->visible_to_roles)) {
                $allowedRoles = explode(',', $item->visible_to_roles);
                $userRoles = array_keys(Yii::$app->authManager->getRolesByUser(Yii::$app->user->id));
                if (!array_intersect($allowedRoles, $userRoles)) {
                    continue;
                }
            }

            $menuNode = [
                'label' => $item->label,
                'icon' => $item->icon ?: null,
            ];

            // Apply icon style if provided
            if ($item->icon_type) {
                $menuNode['iconStyle'] = $item->icon_type;
            }

            if ($item->heading) {
                $menuNode['header'] = true;
            } else {
                // Generate the proper URL for the current application context
                if ($item->url == '/') {
                    $menuNode['url'] = Url::home();
                } elseif ($item->url) {
                    if ($currentLocation == 'backend') {
                        $menuNode['url'] = Yii::$app->request->baseUrl . '/index.php?r=' . ltrim($item->url, '/');
                    } else {
                        $menuNode['url'] = Url::to('/' . ltrim($item->url, '/'));
                    }
                } else {
                    $menuNode['url'] = '#';
                }

                if ($item->target) {
                    $menuNode['linkOptions'] = ['target' => $item->target];
                }
            }

            // Recursively fetch children
            $children = buildMenuTree($items, $item->id, $currentLocation, $isAdmin);
            if (!empty($children)) {
                $menuNode['items'] = $children;
            }

            // Developer‑only items: only show if user has admin permission
            if ($item->only_developers && !Yii::$app->user->can('admin')) {
                continue;
            }

            $result[] = $menuNode;
        }
    }
    return $result;
}

// Try to fetch raw menu items from cache
$rawItems = Yii::$app->cache->get($cacheKey);

if ($rawItems === false) {
    $rawItems = MenuItem::find()
        ->where(['in', 'location', [$currentLocation, 'both']])
        ->andWhere(['visible' => 1])
        ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
        ->all();
    // Cache for 1 hour (or longer)
    Yii::$app->cache->set($cacheKey, $rawItems, 3600);
}

// Build the menu tree with role filtering for the current user
$menuItems = buildMenuTree($rawItems, null, $currentLocation, $isAdmin);

// --- MANUALLY SET ACTIVE STATE ---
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
    <!-- Brand Logo -->
    <a href="index3.html" class="brand-link">
        <img src="<?= $assetDir ?>/img/AdminLTELogo.png" alt="AdminLTE Logo" class="brand-image img-circle elevation-3"
            style="opacity: .8">
        <span class="brand-text font-weight-light">AdminLTE 3</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel -->
        <!-- <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <img src="<?= $assetDir ?>/img/user2-160x160.jpg" class="img-circle elevation-2" alt="User Image">
            </div>
            <div class="info">
                <a href="#" class="d-block"><?= !$isGuest ? Yii::$app->user->identity->username : 'Guest' ?></a>
            </div>
        </div> -->

        <!-- Sidebar Menu -->
        <nav class="mt-3">
            <?php
            echo \hail812\adminlte\widgets\Menu::widget([
                'items' => $menuItems,
                'activateItems' => false, // Manual activation
            ]);
            ?>
        </nav>
    </div>
</aside>