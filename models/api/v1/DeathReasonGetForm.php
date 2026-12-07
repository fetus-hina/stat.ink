<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use Override;
use app\components\helpers\TypeHelper;
use app\models\DeathReasonType;
use yii\base\Model;
use yii\db\ActiveQuery;

final class DeathReasonGetForm extends Model
{
    public mixed $type = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['type'], 'exist',
                'targetClass' => DeathReasonType::class,
                'targetAttribute' => 'key',
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
        ];
    }

    public function filterQuery(ActiveQuery $query): ActiveQuery
    {
        if (!TypeHelper::isBlank($this->type)) {
            $query->innerJoinWith('type');
            $query->andWhere(['{{death_reason_type}}.[[key]]' => $this->type]);
        }
        return $query;
    }
}
