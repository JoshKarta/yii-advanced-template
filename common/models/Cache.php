<?php

namespace common\models;

use Yii;

/**
 * This is the model class for table "cache".
 *
 * @property string $id
 * @property int|null $expire
 * @property resource|null $data
 */
class Cache extends \yii\db\ActiveRecord
{


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'cache';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['expire', 'data'], 'default', 'value' => null],
            [['id'], 'required'],
            [['expire'], 'integer'],
            [['data'], 'string'],
            [['id'], 'string', 'max' => 128],
            [['id'], 'unique'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'expire' => 'Expire',
            'data' => 'Data',
        ];
    }

}
