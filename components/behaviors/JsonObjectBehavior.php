<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use Throwable;
use Yii;
use app\components\helpers\TypeHelper;
use yii\base\Behavior;
use yii\base\Model;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;

use function is_array;
use function is_object;
use function is_string;

/**
 * Turns the attributes into JSON objects after a validation without errors, so that they are saved as objects
 *
 * The value that is not an object, nor an associative array, nor a JSON object is turned into null.
 *
 * @extends Behavior<Model>
 */
final class JsonObjectBehavior extends Behavior
{
    /**
     * @var list<string>
     */
    public array $attributes = [];

    /**
     * Returns an object as it is, an associative array or a JSON object as an object, and null for any other value
     */
    public static function toObject(mixed $value): ?object
    {
        if (is_object($value)) {
            return $value;
        }

        if (is_array($value)) {
            return ArrayHelper::isAssociative($value) ? (object)$value : null;
        }

        if (!is_string($value)) {
            return null;
        }

        try {
            $decoded = Json::decode($value, false);
            return is_object($decoded) ? $decoded : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function events(): array
    {
        return [
            Model::EVENT_AFTER_VALIDATE => 'convertAttributes',
        ];
    }

    public function convertAttributes(): void
    {
        $owner = TypeHelper::instanceOf($this->owner, Model::class);
        if ($owner->hasErrors()) {
            return;
        }

        foreach ($this->attributes as $attribute) {
            Yii::configure($owner, [$attribute => self::toObject(ArrayHelper::getValue($owner, $attribute))]);
        }
    }
}
