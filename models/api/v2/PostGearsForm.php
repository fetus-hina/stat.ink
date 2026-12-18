<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v2;

use Override;
use Yii;
use yii\base\Model;
use yii\helpers\ArrayHelper;

use function is_array;

final class PostGearsForm extends Model
{
    /**
     * @var mixed The request value, which the validation replaces with a PostHeadgearForm
     */
    public mixed $headgear = null;
    /**
     * @var mixed The request value, which the validation replaces with a PostClothingForm
     */
    public mixed $clothing = null;
    /**
     * @var mixed The request value, which the validation replaces with a PostShoesForm
     */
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
        $input = ArrayHelper::getValue($this, $attribute);
        $form->load(is_array($input) ? $input : [], '');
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
