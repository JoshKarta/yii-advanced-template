<?php

namespace common\services;

use common\models\MenuItem;
use Yii;
use yii\caching\DbCache;
use yii\helpers\Url;

class MenuService
{
    public function getItems(string $location): array
    {
        $cacheKey = 'menu_items_' . $location;
        /** @var DbCache $menuCache */
        $menuCache = Yii::$app->get('menuCache');
        $records = $menuCache->get($cacheKey);

        if ($records === false) {
            $records = MenuItem::find()
                ->where(['in', 'location', [$location, 'both']])
                ->andWhere(['visible' => 1])
                ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
                ->asArray()
                ->all();

            $menuCache->set($cacheKey, $records, 3600);
        }

        return $this->buildTree($records, null, $location);
    }

    private function buildTree(array $items, $parentId, string $location): array
    {
        $result = [];
        foreach ($items as $item) {
            if ($item['parent_id'] != $parentId || !$item['visible']) {
                continue;
            }

            if (!empty($item['visible_to_roles'])) {
                $allowedRoles = explode(',', $item['visible_to_roles']);
                $userRoles = Yii::$app->user->isGuest
                    ? []
                    : array_keys(Yii::$app->authManager->getRolesByUser(Yii::$app->user->id));
                if (!array_intersect($allowedRoles, $userRoles)) {
                    continue;
                }
            }

            $menuNode = [
                'label' => $item['label'],
                'icon' => $item['icon'] ?: null,
            ];

            if ($item['icon_type']) {
                $menuNode['iconStyle'] = $item['icon_type'];
            }

            if ($item['heading']) {
                $menuNode['header'] = true;
            } else {
                if ($item['url'] == '/') {
                    $menuNode['url'] = Url::home();
                } elseif ($item['url']) {
                    if ($location === 'backend') {
                        $menuNode['url'] = Yii::$app->request->baseUrl . '/index.php?r=' . ltrim($item['url'], '/');
                    } else {
                        $menuNode['url'] = Url::to('/' . ltrim($item['url'], '/'));
                    }
                } else {
                    $menuNode['url'] = '#';
                }

                if ($item['target']) {
                    $menuNode['linkOptions'] = ['target' => $item['target']];
                }
            }

            $children = $this->buildTree($items, $item['id'], $location);
            if (!empty($children)) {
                $menuNode['items'] = $children;
            }

            if ($item['only_developers'] && !Yii::$app->user->can('superadmin')) {
                continue;
            }

            $result[] = $menuNode;
        }

        return $result;
    }
}
