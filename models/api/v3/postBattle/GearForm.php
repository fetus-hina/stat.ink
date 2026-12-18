<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v3\postBattle;

use LogicException;
use Override;
use Yii;
use app\components\behaviors\TrimAttributesBehavior;
use app\components\helpers\CriticalSection;
use app\components\helpers\GearConfiguration3Fingerprint;
use app\components\helpers\TypeHelper;
use app\components\validators\ArrayValidator;
use app\components\validators\KeyValidator;
use app\models\Ability3;
use app\models\GearConfiguration3;
use app\models\GearConfigurationSecondary3;
use yii\base\Model;
use yii\db\Connection;

use function array_keys;
use function array_map;
use function array_values;
use function is_array;
use function is_string;

final class GearForm extends Model
{
    public mixed $primary_ability = null;
    public mixed $secondary_abilities = null;

    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => TrimAttributesBehavior::class,
                'targets' => array_keys($this->attributes),
            ],
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['primary_ability'], 'string'],
            [['primary_ability'], KeyValidator::class,
                'modelClass' => Ability3::class,
            ],

            [['secondary_abilities'], ArrayValidator::class,
                'message' => '{attribute} must be an array',
                'rule' => Yii::createObject([
                    'class' => KeyValidator::class,
                    'modelClass' => Ability3::class,
                ]),
                'max' => 3,
            ],
        ];
    }

    public function save(): ?GearConfiguration3
    {
        if (!$this->validate()) {
            return null;
        }

        $fingerprint = $this->calcFingerprint();
        if ($fingerprint === '') {
            return null;
        }

        return $this->findOrCreateConfiguration($fingerprint);
    }

    private function calcFingerprint(): string
    {
        return GearConfiguration3Fingerprint::calc(
            null,
            !TypeHelper::isBlank($this->primary_ability) ? $this->findAbility($this->primary_ability) : null,
            array_map(
                fn (mixed $key): ?Ability3 => $this->findAbility($key),
                array_values($this->getSecondaryAbilities()),
            ),
        );
    }

    /**
     * @return array<mixed>
     */
    private function getSecondaryAbilities(): array
    {
        // Omitted (null) is the same as no secondary abilities
        return is_array($this->secondary_abilities) ? $this->secondary_abilities : [];
    }

    private function findAbility(mixed $key): ?Ability3
    {
        return !is_string($key)
            ? null
            : Ability3::find()
                ->andWhere(['key' => $key])
                ->limit(1)
                ->one();
    }

    private function findOrCreateConfiguration(string $fingerprint): ?GearConfiguration3
    {
        $model = $this->findByFingerprint($fingerprint);
        if ($model !== null) {
            return $model;
        }

        $lock = CriticalSection::lock(__METHOD__, 60);
        try {
            $model = $this->findByFingerprint($fingerprint);
            if ($model !== null) {
                return $model;
            }

            return Yii::$app->db->transaction(
                function (Connection $db) use ($fingerprint): ?GearConfiguration3 {
                    $model = Yii::createObject([
                        'class' => GearConfiguration3::class,
                        'fingerprint' => $fingerprint,
                        'ability_id' => (($ability = $this->findAbility($this->primary_ability)) !== null)
                            ? $ability->id
                            : null,
                    ]);
                    if (!$model->save()) {
                        $this->addError('_system', 'Failed to store the gear configuration. Try again.');
                        ($db->transaction ?? throw new LogicException('No active transaction'))
                            ->rollBack();
                        return null;
                    }

                    foreach ($this->getSecondaryAbilities() as $key) {
                        $model2 = Yii::createObject([
                            'class' => GearConfigurationSecondary3::class,
                            'config_id' => $model->id,
                            'ability_id' => (($ability = $this->findAbility($key)) !== null)
                                ? $ability->id
                                : null,
                        ]);

                        if (!$model2->save()) {
                            $this->addError('_system', 'Failed to store the gear configuration. Try again.');
                            ($db->transaction ?? throw new LogicException('No active transaction'))
                                ->rollBack();
                            return null;
                        }
                    }

                    return $model;
                },
            );
        } finally {
            unset($lock);
        }
    }

    private function findByFingerprint(string $fingerprint): ?GearConfiguration3
    {
        return GearConfiguration3::find()
            ->andWhere(['fingerprint' => $fingerprint])
            ->limit(1)
            ->one();
    }
}
