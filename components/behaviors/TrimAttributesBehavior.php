<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use ArrayAccess;
use Override;
use Traversable;
use yii\base\Behavior;
use yii\base\Model;

use function array_map;
use function is_array;
use function is_bool;
use function is_scalar;
use function trim;

/**
 * @extends Behavior<Model>
 */
class TrimAttributesBehavior extends Behavior
{
    /**
     * @var array<array-key, mixed>
     */
    public $targets = [];

    /**
     * @var bool
     */
    public $recursive;

    /**
     * @return void
     */
    #[Override]
    public function init()
    {
        parent::init();

        if ($this->recursive !== false) {
            $this->recursive = true;
        }
    }

    /**
     * @inheritdoc
     * @return array<string, callable|string>
     */
    #[Override]
    public function events(): array
    {
        return [
            Model::EVENT_BEFORE_VALIDATE => $this->trim(...),
        ];
    }

    public function trim(): void
    {
        foreach ($this->targets as $attrName) {
            $this->owner->{$attrName} = $this->doTrim($this->owner->{$attrName});
        }
    }

    protected function doTrim(mixed $value): mixed
    {
        if ($value === null || is_bool($value)) {
            return $value;
        }

        if (is_scalar($value)) {
            $value = trim((string)$value);
            return $value === '' ? null : $value;
        }

        if (!$this->recursive) {
            return $value;
        }

        if (is_array($value)) {
            return array_map($this->doTrim(...), $value);
        }

        if ($value instanceof Traversable && $value instanceof ArrayAccess) {
            foreach ($value as $k => $v) {
                $value[$k] = $this->doTrim($v);
            }
        }

        return $value;
    }
}
