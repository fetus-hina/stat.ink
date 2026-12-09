<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\enums\PasskeyAaguidSource;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

use function array_column;

/**
 * This is the model class for table "passkey_aaguid".
 *
 * @property string $aaguid
 * @property string $name
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 * @property string $source
 *
 * @property PasskeyAaguidIcon[] $passkeyAaguidIcons
 */
final class PasskeyAaguid extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'passkey_aaguid';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['source'], 'default', 'value' => PasskeyAaguidSource::Community->value],
            [['aaguid', 'name', 'created_at', 'updated_at'], 'required'],
            [['aaguid', 'name'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['source'], 'string', 'max' => 16],
            [['source'], 'in',
                'range' => array_column(PasskeyAaguidSource::cases(), 'value'),
            ],
            [['aaguid'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'aaguid' => 'Aaguid',
            'name' => 'Name',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'source' => 'Source',
        ];
    }

    public function getPasskeyAaguidIcons(): ActiveQuery
    {
        return $this->hasMany(PasskeyAaguidIcon::class, ['aaguid' => 'aaguid']);
    }
}
