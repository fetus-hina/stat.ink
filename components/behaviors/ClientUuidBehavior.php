<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use app\components\helpers\TypeHelper;
use jp3cki\uuid\Uuid;
use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\base\Model;
use yii\behaviors\AttributeBehavior;
use yii\helpers\ArrayHelper;

use function is_scalar;
use function preg_match;
use function strtolower;
use function trim;

/**
 * Turns the ID that a client gives to a battle into a UUID before the validation
 */
final class ClientUuidBehavior extends AttributeBehavior
{
    public string $attribute = 'client_uuid';

    /**
     * The namespace of the name-based UUIDs, for the IDs that are not UUIDs
     */
    public string $namespace = '';

    /**
     * Returns a UUID as it is, in lower case; a name-based UUID for another ID, and a random one without an ID
     */
    public static function createUuid(mixed $value, string $namespace): string
    {
        if (!is_scalar($value)) {
            return Uuid::v4()->formatAsString();
        }

        $value = trim((string)$value);
        if ($value === '') {
            return Uuid::v4()->formatAsString();
        }

        if (preg_match('/^\{?[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\}?$/i', $value) === 1) {
            return strtolower(trim($value, '{}'));
        }

        return Uuid::v5($namespace, $value)->formatAsString();
    }

    /**
     * @throws InvalidConfigException if the namespace is not given
     */
    #[Override]
    public function init(): void
    {
        parent::init();

        if ($this->namespace === '') {
            throw new InvalidConfigException('The namespace of ClientUuidBehavior is not given');
        }

        $this->attributes = [
            Model::EVENT_BEFORE_VALIDATE => [$this->attribute],
        ];
    }

    #[Override]
    protected function getValue($event): string
    {
        $owner = TypeHelper::instanceOf($this->owner, Component::class);
        return self::createUuid(ArrayHelper::getValue($owner, $this->attribute), $this->namespace);
    }
}
