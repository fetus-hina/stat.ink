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
use yii\base\Model;
use yii\helpers\ArrayHelper;

use function is_array;

final class GearsForm extends Model
{
    use TypeHelperTrait;

    public mixed $headgear = null;
    public mixed $clothing = null;
    public mixed $shoes = null;

    public ?GearForm $headgearForm = null;
    public ?GearForm $clothingForm = null;
    public ?GearForm $shoesForm = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['headgear', 'clothing', 'shoes'], 'validateGear'],
        ];
    }

    public function validateGear(string $attribute): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }

        $data = ArrayHelper::getValue($this, $attribute);
        if ($data === null || $data === '') {
            return;
        }

        if (!is_array($data)) {
            $this->addError($attribute, "{$attribute} is invalid");
            return;
        }

        $form = Yii::createObject(GearForm::class);
        $form->attributes = self::attributesVal($data);
        if ($form->validate()) {
            switch ($attribute) {
                case 'headgear':
                    $this->headgearForm = $form;
                    break;

                case 'clothing':
                    $this->clothingForm = $form;
                    break;

                case 'shoes':
                    $this->shoesForm = $form;
                    break;

                default:
                    throw new LogicException();
            }
            return;
        }

        foreach ($form->getErrors() as $key => $values) {
            foreach ($values as $value) {
                $this->addError($attribute, "{$key} {$value}");
            }
        }
    }
}
