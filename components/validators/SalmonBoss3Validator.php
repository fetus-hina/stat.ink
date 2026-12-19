<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\validators;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\SalmonBoss3;
use app\models\SalmonBoss3Alias;
use app\models\api\v3\postSalmon\BossForm;
use yii\helpers\ArrayHelper;
use yii\validators\Validator;

use function array_shift;
use function in_array;
use function is_array;
use function vsprintf;

final class SalmonBoss3Validator extends Validator
{
    #[Override]
    public function init(): void
    {
        parent::init();
        if ($this->message === null) {
            $this->message = Yii::t('yii', '{attribute} is invalid.');
        }
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function validateAttribute($model, $attribute): void
    {
        $errors = $this->validateValueImpl(ArrayHelper::getValue($model, $attribute));
        if ($errors === []) {
            return;
        }

        foreach ($errors as $error) {
            $this->addError($model, $attribute, $error);
        }
    }

    /**
     * @inheritdoc
     * @return array{string, array<string, mixed>}|null
     */
    #[Override]
    protected function validateValue($value): ?array
    {
        $errors = $this->validateValueImpl($value);
        if ($errors === []) {
            return null;
        }

        return [array_shift($errors), []];
    }

    /**
     * @return string[]
     */
    private function validateValueImpl(mixed $value): array
    {
        if (
            $value === null ||
            (is_array($value) && $value === []) // empty array
        ) {
            return [];
        }

        if (!is_array($value)) {
            return ['{attribute} is invalid. (must be map<string, struct>)'];
        }

        $exists = [];

        foreach ($value as $k => $v) {
            // {"bosses": {"bakudan": null}} のような null の指定を無視する
            if ($v === null) {
                continue;
            }

            if (!is_array($v) || !ArrayHelper::isAssociative($v)) {
                return ['{attribute} is invalid. (must be map<string, struct>)'];
            }

            $boss = self::getBossByKey((string)$k);
            if ($boss === null) {
                return ["{attribute} is invalid. unknown boss \"{$k}\""];
            }

            if (in_array($boss->key, $exists, true)) {
                return [
                    vsprintf('{attribute} is invalid. duplicate entry for %s', [
                        $boss->name,
                    ]),
                ];
            }
            $exists[] = $boss->key;

            $subForm = Yii::createObject(BossForm::class);
            $subForm->setAttributes(TypeHelper::stringKeyed($v));
            if (!$subForm->validate()) {
                foreach ($subForm->getFirstErrors() as $subKey => $subError) {
                    return [
                        vsprintf('{attribute}.%s.%s is invalid. %s', [
                            $k,
                            $subKey,
                            $subError,
                        ]),
                    ];
                }
            }
        }

        return [];
    }

    private static function getBossByKey(string $key): ?SalmonBoss3
    {
        $model = SalmonBoss3::find()
            ->andWhere(['key' => $key])
            ->limit(1)
            ->one();
        if ($model !== null) {
            return $model;
        }

        $model = SalmonBoss3Alias::find()
            ->andWhere(['key' => $key])
            ->limit(1)
            ->one();
        if ($model !== null) {
            return $model->salmonid;
        }

        return null;
    }
}
