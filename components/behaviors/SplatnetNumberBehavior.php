<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Closure;
use Override;
use Yii;
use app\components\helpers\TypeHelper;
use yii\base\Behavior;
use yii\base\Model;
use yii\db\Query;
use yii\helpers\ArrayHelper;

use function filter_var;
use function is_scalar;
use function str_starts_with;
use function strlen;
use function substr;
use function trim;

use const FILTER_VALIDATE_INT;

final class SplatnetNumberBehavior extends Behavior
{
    public string $trigger = Model::EVENT_BEFORE_VALIDATE;

    public string $attribute; // e.g. "weapon" for $model->weapon
    public string $prefix = '#';
    public string $tableName; // '{{weapon2}}'
    public string $tableAttribute = '[[splatnet]]';
    public string $keyAttribute = '[[key]]';

    /**
     * @var (Closure(Query): void)|null
     */
    public ?Closure $modifier = null; // function (Query $query) : void {}
    /**
     * The key to set when no row has the number, or a closure that returns it
     *
     * @var (Closure(int): ?string)|string|null
     */
    public Closure|string|null $notFound = null;

    /**
     * @return array<string, callable|string>
     */
    #[Override]
    public function events(): array
    {
        return [
            $this->trigger => $this->doExec(...),
        ];
    }

    public function doExec(): void
    {
        $owner = TypeHelper::instanceOf($this->owner, Model::class);
        $attrName = $this->attribute;
        $value = ArrayHelper::getValue($owner, $attrName);
        if (!is_scalar($value)) {
            // Empty, or not a key; the validation rules report it
            return;
        }

        $value = trim((string)$value);

        if ($value === '') {
            return;
        }

        if (!str_starts_with($value, $this->prefix)) {
            return;
        }

        $value = substr($value, strlen($this->prefix));
        $value = filter_var($value, FILTER_VALIDATE_INT);
        if ($value === false) {
            return;
        }

        $query = new Query()
            ->select([
                'key' => "{$this->tableName}.{$this->keyAttribute}",
            ])
            ->from($this->tableName)
            ->andWhere([
                "{$this->tableName}.{$this->tableAttribute}" => $value,
            ])
            ->limit(1);
        if ($this->modifier !== null) {
            ($this->modifier)($query);
        }

        $key = $query->scalar();
        if (TypeHelper::isBlank($key)) {
            $key = $this->notFound instanceof Closure
                ? ($this->notFound)($value)
                : $this->notFound;
        }

        Yii::configure($owner, [$attrName => $key]);
    }
}
