<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use Override;
use app\components\helpers\TypeHelper;
use app\models\Special;
use app\models\Subweapon;
use app\models\Weapon;
use app\models\WeaponType;
use yii\base\Model;
use yii\db\ActiveQuery;

final class WeaponGetForm extends Model
{
    public mixed $weapon = null;
    public mixed $type = null;
    public mixed $sub = null;
    public mixed $special = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['weapon'], 'exist',
                'targetClass' => Weapon::class,
                'targetAttribute' => 'key',
            ],
            [['type'], 'exist',
                'targetClass' => WeaponType::class,
                'targetAttribute' => 'key',
            ],
            [['sub'], 'exist',
                'targetClass' => Subweapon::class,
                'targetAttribute' => 'key',
            ],
            [['special'], 'exist',
                'targetClass' => Special::class,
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
        if (!TypeHelper::isBlank($this->weapon)) {
            $query->andWhere(['{{weapon}}.[[key]]' => $this->weapon]);
        }
        if (!TypeHelper::isBlank($this->type)) {
            $query->innerJoinWith('type');
            $query->andWhere(['{{weapon_type}}.[[key]]' => $this->type]);
        }
        if (!TypeHelper::isBlank($this->sub)) {
            $query->innerJoinWith('subweapon');
            $query->andWhere(['{{subweapon}}.[[key]]' => $this->sub]);
        }
        if (!TypeHelper::isBlank($this->special)) {
            $query->innerJoinWith('special');
            $query->andWhere(['{{special}}.[[key]]' => $this->special]);
        }
        return $query;
    }
}
