<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v2;

use Override;
use app\components\behaviors\SplatnetNumberBehavior;
use app\components\helpers\TypeHelper;
use app\components\validators\NotArrayValidator;
use app\models\Ability2;
use app\models\Gear2;
use app\models\GearType;
use yii\base\Model;
use yii\db\Query;
use yii\helpers\ArrayHelper;

use function count;
use function is_array;
use function is_scalar;
use function sprintf;

abstract class BaseGearForm extends Model
{
    public mixed $gear = null;
    public mixed $primary_ability = null;
    public mixed $secondary_abilities = null;

    // subclass should return one of "headgear", "clothing" or "shoes".
    abstract public function getType(): string;

    #[Override]
    public function behaviors(): array
    {
        $type = GearType::findOne(['key' => $this->getType()]);

        return [
            [
                'class' => SplatnetNumberBehavior::class,
                'attribute' => 'gear',
                'tableName' => '{{gear2}}',
                'modifier' => static function (Query $query) use ($type): void {
                    $query->andWhere(['type_id' => $type?->id]);
                },
            ],
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['gear', 'primary_ability'], NotArrayValidator::class],
            [['gear'], 'exist',
                'targetClass' => Gear2::class,
                'targetAttribute' => 'key',
                'message' => 'Unknown key-string "{value}"',
            ],
            [['gear'], 'validateGearType'],
            [['primary_ability'], 'exist',
                'targetClass' => Ability2::class,
                'targetAttribute' => 'key',
                'message' => 'Unknown key-string "{value}"',
            ],
            [['secondary_abilities'], 'validateSecondaryAbilities'],
        ];
    }

    // ギアが明示されたときに、装着部位が正しいかを検証する
    // （アタマのギアがクツについていないか）
    public function validateGearType(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }
        if (($loaded = $this->getGearModel()) === null) {
            return;
        }
        if ($loaded->type->key !== $this->getType()) {
            $this->addError($attribute, sprintf(
                'Gear type mismatch. input=%s, require=%s',
                $loaded->type->key,
                $this->getType(),
            ));
        }
    }

    // サブのギアパワーを検証する。
    // 配列で0～3要素の Ability2::key になっていなければならない
    // ただし、nullは許容する(null=locked)
    public function validateSecondaryAbilities(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }
        $values = ArrayHelper::getValue($this, $attribute);
        if (!is_array($values)) {
            $this->addError($attribute, "{$attribute} must be an array of key-string.");
            return;
        }
        if (count($values) > 3) {
            $this->addError($attribute, "{$attribute} must be contain 0-3 values, " . count($values) . ' given.');
            return;
        }
        foreach ($values as $i => $value) {
            if ($value !== null && !is_scalar($value)) {
                $this->addError($attribute, "[{$i}] must be a key-string.");
                continue;
            }

            $value = (string)$value;
            if ($value === '') {
                continue;
            }
            $ability = Ability2::findOne(['key' => $value]);
            if ($ability === null) {
                $this->addError($attribute, "[{$i}] {$value} is invalid key-string.");
            }
        }
    }

    private Gear2|false|null $gearModel = false;

    public function getGearModel(): ?Gear2
    {
        if ($this->gearModel === false) {
            $this->gearModel = TypeHelper::isBlank($this->gear)
                ? null
                : Gear2::findOne(['key' => TypeHelper::stringOrNull($this->gear) ?? '']);
        }
        return $this->gearModel;
    }
}
