<?php

declare(strict_types=1);

return [
    'bootstrap' => [
        \common\bootstrap\MailerBootstrap::class,
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'vendorPath' => dirname(dirname(__DIR__)) . '/vendor',
    'components' => [
        'hashId' => [
            'class' => 'common\components\HashId',
        ],
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'menuCache' => [
            'class' => \yii\caching\DbCache::class,
            'db' => 'db',
            'cacheTable' => '{{%cache}}',
            'keyPrefix' => 'menu:',
        ],
        'menuService' => [
            'class' => \common\services\MenuService::class,
        ],
        'authManager' => [
            'class' => 'yii\rbac\DbManager',
            // 'defaultRoles' => [''],
            // Uncomment to enable caching and improve authorization speed
            // 'cache' => 'cache',
        ],
        'routeService' => [
            'class' => 'common\services\RouteService',
        ],
    ],
];
