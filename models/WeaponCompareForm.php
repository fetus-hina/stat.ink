<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\validators\WeaponKeyValidator;
use yii\base\InvalidArgumentException;
use yii\base\Model;
use yii\helpers\ArrayHelper;

use function array_map;
use function preg_match;
use function range;
use function sprintf;
use function trim;

/**
 * @property string|null $weapon1
 * @property string|null $weapon2
 * @property string|null $weapon3
 * @property string|null $weapon4
 * @property string|null $weapon5
 * @property string|null $weapon6
 * @property string|null $weapon7
 * @property string|null $weapon8
 * @property string|null $weapon9
 * @property string|null $weapon10
 * @property string|null $weapon11
 * @property string|null $weapon12
 * @property string|null $weapon13
 * @property string|null $weapon14
 * @property string|null $weapon15
 * @property string|null $weapon16
 * @property string|null $weapon17
 * @property string|null $weapon18
 * @property string|null $weapon19
 * @property string|null $weapon20
 * @property string|null $rule1
 * @property string|null $rule2
 * @property string|null $rule3
 * @property string|null $rule4
 * @property string|null $rule5
 * @property string|null $rule6
 * @property string|null $rule7
 * @property string|null $rule8
 * @property string|null $rule9
 * @property string|null $rule10
 * @property string|null $rule11
 * @property string|null $rule12
 * @property string|null $rule13
 * @property string|null $rule14
 * @property string|null $rule15
 * @property string|null $rule16
 * @property string|null $rule17
 * @property string|null $rule18
 * @property string|null $rule19
 * @property string|null $rule20
 */
final class WeaponCompareForm extends Model
{
    public const int NUMBER = 20;

    /**
     * @var array<string, mixed>
     */
    private array $attributes = [];

    public function hasAttribute(string $name): bool
    {
        if (preg_match('/^(?:weapon|rule)(\d+)$/', $name, $match) !== 1) {
            return false;
        }
        return $match[1] >= 1 && $match[1] <= static::NUMBER;
    }

    public function getAttribute(string $name): mixed
    {
        if (!$this->hasAttribute($name)) {
            throw new InvalidArgumentException(static::class . ' has no attribute named "' . $name . '".');
        }
        return $this->attributes[$name] ?? null;
    }

    public function setAttribute(string $name, mixed $value): self
    {
        if (!$this->hasAttribute($name)) {
            throw new InvalidArgumentException(static::class . ' has no attribute named "' . $name . '".');
        }
        $this->attributes[$name] = $value;
        return $this;
    }

    #[Override]
    public function __get($name): mixed
    {
        if ($this->hasAttribute($name)) {
            return $this->getAttribute($name);
        } else {
            return parent::__get($name);
        }
    }

    #[Override]
    public function __set($name, $value): void
    {
        if ($this->hasAttribute($name)) {
            $this->setAttribute($name, $value);
        } else {
            parent::__set($name, $value);
        }
    }

    #[Override]
    public function __isset($name): bool
    {
        if ($this->hasAttribute($name)) {
            return $this->getAttribute($name) !== null;
        } else {
            return parent::__isset($name);
        }
    }

    #[Override]
    public function __unset($name): void
    {
        if ($this->hasAttribute($name)) {
            $this->setAttribute($name, null);
        } else {
            parent::__unset($name);
        }
    }

    #[Override]
    public function formName(): string
    {
        return 'cmp';
    }

    #[Override]
    public function rules(): array
    {
        $weapons = array_map(static fn ($i): string => "weapon{$i}", range(1, static::NUMBER));
        $rules = array_map(static fn ($i): string => "rule{$i}", range(1, static::NUMBER));
        return [
            [$weapons, WeaponKeyValidator::class],
            [$rules, 'safe',
                'when' => static fn (self $model, string $attribute): bool => ArrayHelper::getValue($model, $attribute) === '@gachi',
            ],
            [$rules, 'exist',
                'targetClass' => Rule::class,
                'targetAttribute' => 'key',
                'when' => static fn (self $model, string $attribute): bool => ArrayHelper::getValue($model, $attribute) !== '@gachi',
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        $ret = [];
        foreach (range(1, static::NUMBER) as $i) {
            $ret["weapon{$i}"] = Yii::t('app', 'Weapon') . ' ' . $i;
            $ret["rule{$i}"] = Yii::t('app', 'Rule') . ' ' . $i;
        }
        return $ret;
    }

    /**
     * @return array<string, mixed>
     */
    public function toQueryParams(string|false $formName = false): array
    {
        if ($formName === false) {
            $formName = $this->formName();
        }

        $ret = [];
        $index = 1;
        $push = static function (string $key, mixed $value) use ($formName, &$ret): void {
            if ($formName !== '') {
                $key = sprintf('%s[%s]', $formName, $key);
            }
            $ret[$key] = $value;
        };

        foreach (range(1, static::NUMBER) as $i) {
            $weaponKey = "weapon{$i}";
            $ruleKey = "rule{$i}";
            if (trim(TypeHelper::stringOrEmpty($this->$weaponKey)) !== '') {
                $push("weapon{$index}", $this->$weaponKey);
                if (trim(TypeHelper::stringOrEmpty($this->$ruleKey)) !== '') {
                    $push("rule{$index}", $this->$ruleKey);
                }
                ++$index;
            }
        }

        return $ret;
    }
}
