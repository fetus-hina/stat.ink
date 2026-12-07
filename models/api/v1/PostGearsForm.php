<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use Override;
use Yii;
use yii\base\Model;
use yii\helpers\ArrayHelper;

final class PostGearsForm extends Model
{
    public mixed $headgear = null;
    public mixed $clothing = null;
    public mixed $shoes = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['headgear'], 'validateHeadgear'],
            [['clothing'], 'validateClothing'],
            [['shoes'], 'validateShoes'],
        ];
    }

    public function validateHeadgear(string $attribute, mixed $params): void
    {
        $this->validateGear(PostHeadgearForm::class, $attribute);
    }

    public function validateClothing(string $attribute, mixed $params): void
    {
        $this->validateGear(PostClothingForm::class, $attribute);
    }

    public function validateShoes(string $attribute, mixed $params): void
    {
        $this->validateGear(PostShoesForm::class, $attribute);
    }

    /**
     * @param class-string<BaseGearForm> $klass
     */
    private function validateGear(string $klass, string $attribute): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }
        $form = new $klass();
        $form->load(InputValueHelper::attributesOf(ArrayHelper::getValue($this, $attribute)), '');
        if ($form->validate()) {
            Yii::configure($this, [$attribute => $form]);
            return;
        }
        foreach ($form->getErrors() as $key => $values) {
            foreach ($values as $value) {
                $this->addError($attribute, "{$key} {$value}");
            }
        }
    }
}
