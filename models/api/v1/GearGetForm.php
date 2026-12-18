<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use Override;
use app\components\helpers\TypeHelper;
use app\models\Ability;
use app\models\Brand;
use app\models\GearType;
use yii\base\Model;
use yii\db\ActiveQuery;

final class GearGetForm extends Model
{
    public mixed $type = null;
    public mixed $brand = null;
    public mixed $ability = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['type'], 'exist',
                'targetClass' => GearType::class,
                'targetAttribute' => 'key',
            ],
            [['brand'], 'exist',
                'targetClass' => Brand::class,
                'targetAttribute' => 'key',
            ],
            [['ability'], 'exist',
                'targetClass' => Ability::class,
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
            $query
                ->innerJoinWith('type')
                ->andWhere(['{{gear_type}}.[[key]]' => $this->type]);
        }
        if (!TypeHelper::isBlank($this->brand)) {
            $query
                ->innerJoinWith('brand')
                ->andWhere(['{{brand}}.[[key]]' => $this->brand]);
        }
        if (!TypeHelper::isBlank($this->ability)) {
            $query
                ->innerJoinWith('ability')
                ->andWhere(['{{ability}}.[[key]]' => $this->ability]);
        }
        return $query;
    }
}
