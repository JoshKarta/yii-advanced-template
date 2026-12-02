<?php

use yii\db\Migration;
use yii\db\Query;

class m261202_124849_seed_frontend_navigation extends Migration
{
    public function safeUp(): void
    {
        $hasFrontendItems = (new Query())
            ->from('{{%menu_item}}')
            ->where(['in', 'location', ['frontend', 'both']])
            ->exists($this->db);

        if ($hasFrontendItems) {
            return;
        }

        $this->batchInsert('{{%menu_item}}', [
            'label',
            'url',
            'location',
            'sort_order',
            'heading',
            'visible',
            'only_developers',
        ], [
            ['Home', '/', 'frontend', 1, 0, 1, 0],
            ['About', 'site/about', 'frontend', 2, 0, 1, 0],
            ['Contact', 'site/contact', 'frontend', 3, 0, 1, 0],
            ['Aanvragen', 'site/forms', 'frontend', 4, 0, 1, 0],
            ['Status', 'site/check-status', 'frontend', 5, 0, 1, 0],
            ['Backoffice', '/backoffice', 'frontend', 6, 0, 1, 0],
        ]);
    }

    public function safeDown(): void
    {
        foreach ([
            ['Home', '/'],
            ['About', 'site/about'],
            ['Contact', 'site/contact'],
            ['Aanvragen', 'site/forms'],
            ['Status', 'site/check-status'],
            ['Backoffice', '/backoffice'],
        ] as $item) {
            $this->delete('{{%menu_item}}', [
                'label' => $item[0],
                'url' => $item[1],
                'location' => 'frontend',
            ]);
        }
    }
}
