<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\TimestampBehavior;
use app\models\traits\OstatusPubsubhubbubTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "ostatus_pubsubhubbub".
 *
 * @property int $id
 * @property int $topic
 * @property string $callback
 * @property-read string|null $lease_until
 * @property-write string|ExpressionInterface|null $lease_until
 * @property string|null $secret
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property User $topic0
 */
final class OstatusPubsubhubbub extends ActiveRecord
{
    use OstatusPubsubhubbubTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'ostatus_pubsubhubbub';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['lease_until', 'secret'], 'default', 'value' => null],
            [['topic', 'callback'], 'required'],
            [['topic'], 'default', 'value' => null],
            [['topic'], 'integer'],
            [['lease_until', 'created_at', 'updated_at'], 'safe'],
            [['callback'], 'string', 'max' => 255],
            [['secret'], 'string', 'max' => 200],
            [['topic'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['topic' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'topic' => 'Topic',
            'callback' => 'Callback',
            'lease_until' => 'Lease Until',
            'secret' => 'Secret',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getTopic0(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'topic']);
    }
}
