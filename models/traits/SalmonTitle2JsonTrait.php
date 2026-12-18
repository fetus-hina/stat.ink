<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\components\helpers\Translator;
use app\models\Gender;
use app\models\SalmonTitle2;
use app\models\openapi\Name;
use app\models\openapi\SplatNet2ID;
use app\models\openapi\Util;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_merge;
use function array_values;

use const SORT_ASC;

/**
 * Represents SalmonTitle2 in the API responses and the API document
 */
#[InjectTo([SalmonTitle2::class])]
trait SalmonTitle2JsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(?Gender $gender = null): array
    {
        $text = $this->name;
        if ($gender !== null) {
            if ($gender->id === 1) {
                $text = "{boy}{$text}";
            } else {
                $text = "{girl}{$text}";
            }
        }

        return [
            'key' => $this->key,
            'splatnet' => $this->splatnet,
            'name' => Translator::translateToAll('app-salmon-title2', $text, [
                'boy' => '',
                'girl' => '',
            ]),
            'generic_name' => Translator::translateToAll('app-salmon-title2', $this->name),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::find()
            ->orderBy(['id' => SORT_ASC])
            ->all();

        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Salmon Run title information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc2', 'Title'),
                        'app-salmon-title2',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'splatnet' => static::oapiRef(SplatNet2ID::class),
                'name' => array_merge(Name::openApiSchema(), [
                    'description' => Yii::t('app-apidoc2', 'Salmon Run title (consider gender)'),
                ]),
                'generic_name' => array_merge(Name::openApiSchema(), [
                    'description' => Yii::t(
                        'app-apidoc2',
                        'Salmon Run title (doesn\'t consider gender)',
                    ),
                ]),
            ],
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            SplatNet2ID::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        return array_values(array_map(
            static fn (self $model): array => $model->toJsonArray(),
            static::find()
                ->orderBy(['id' => SORT_ASC])
                ->all(),
        ));
    }
}
