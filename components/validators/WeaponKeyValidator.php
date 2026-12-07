<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\validators;

use Override;
use Yii;
use app\components\helpers\PrefixedKey;
use app\components\helpers\TypeHelper;
use app\models\Special;
use app\models\Subweapon;
use app\models\Weapon;
use app\models\WeaponType;
use yii\validators\Validator;

use function substr;

final class WeaponKeyValidator extends Validator
{
    public const string PREFIX_WEAPON_GROUP = PrefixedKey::WEAPON_TYPE;
    public const string PREFIX_MAIN_WEAPON = PrefixedKey::MAIN_WEAPON;
    public const string PREFIX_SUB_WEAPON = PrefixedKey::SUB_WEAPON;
    public const string PREFIX_SPECIAL_WEAPON = PrefixedKey::SPECIAL_WEAPON;

    public bool $enableWeaponGroup = true;
    public bool $enableMainWeapon = true;
    public bool $enableSubWeapon = true;
    public bool $enableSpecialWeapon = true;

    #[Override]
    public function init(): void
    {
        parent::init();
        if ($this->message === null) {
            $this->message = Yii::t('yii', '{attribute} is invalid.');
        }
    }

    /**
     * @return array{string, array<string, mixed>}|null
     */
    #[Override]
    protected function validateValue($value): ?array
    {
        if ($this->validateValueImpl($value)) {
            return null;
        }
        return [TypeHelper::string($this->message), []];
    }

    private function validateValueImpl(mixed $value): bool
    {
        $value = TypeHelper::stringOrNull($value);
        if ($value === null) {
            return false;
        }

        return match (substr($value, 0, 1)) {
            static::PREFIX_WEAPON_GROUP => $this->enableWeaponGroup &&
                ((int)(WeaponType::find()
                    ->where(['key' => substr($value, 1)])
                    ->count()) === 1),
            static::PREFIX_MAIN_WEAPON => $this->enableMainWeapon &&
                ((int)(Weapon::find()
                    ->where(['and',
                        ['key' => substr($value, 1)],
                        '[[id]] = [[main_group_id]]',
                    ])
                    ->count()) === 1),
            static::PREFIX_SUB_WEAPON => $this->enableSubWeapon &&
                ((int)(Subweapon::find()
                    ->where(['key' => substr($value, 1)])
                    ->count()) === 1),
            static::PREFIX_SPECIAL_WEAPON => $this->enableSpecialWeapon &&
                ((int)(Special::find()
                    ->where(['key' => substr($value, 1)])
                    ->count()) === 1),
            default => (int)(Weapon::find()
                ->where(['key' => $value])
                ->count()) === 1,
        };
    }
}
