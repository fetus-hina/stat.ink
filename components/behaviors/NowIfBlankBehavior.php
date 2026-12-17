<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\Now;
use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\behaviors\AttributeBehavior;
use yii\db\BaseActiveRecord;
use yii\helpers\ArrayHelper;

/**
 * Fills an attribute with the request time on insert, when it is null or an empty string
 *
 * Another value, such as a Now expression already set when the insert is tried again, is kept.
 */
final class NowIfBlankBehavior extends AttributeBehavior
{
    public string $attribute = '';

    /**
     * @throws InvalidConfigException if the attribute is not given
     */
    #[Override]
    public function init(): void
    {
        parent::init();

        if ($this->attribute === '') {
            throw new InvalidConfigException('The attribute of NowIfBlankBehavior is not given');
        }

        $this->attributes = [
            BaseActiveRecord::EVENT_BEFORE_INSERT => [$this->attribute],
        ];
    }

    #[Override]
    protected function getValue($event): mixed
    {
        $owner = TypeHelper::instanceOf($this->owner, Component::class);
        $value = ArrayHelper::getValue($owner, $this->attribute);
        return $value === null || $value === '' ? new Now() : $value;
    }
}
