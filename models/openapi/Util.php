<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\openapi;

use Closure;
use ParagonIE\ConstantTime\Base32;
use Yii;
use app\components\helpers\TypeHelper;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

use function array_map;
use function basename;
use function count;
use function hash;
use function implode;
use function is_array;
use function is_object;
use function str_replace;
use function substr;
use function trim;
use function vsprintf;

use const DIRECTORY_SEPARATOR;

trait Util
{
    /** @return array<string, string> */
    public static function oapiRef(?string $className = null): array
    {
        $className = $className ?? static::class;
        return [
            '$ref' => vsprintf('#/components/schemas/%s', [
                TypeHelper::string($className::oapiRefName()),
            ]),
        ];
    }

    public static function oapiRefName(): string
    {
        $fqcn = static::class;
        $baseName = basename(str_replace('\\', DIRECTORY_SEPARATOR, $fqcn));
        $hash = substr(
            Base32::encodeUnpadded(
                hash('sha256', $fqcn, true),
            ),
            0,
            4,
        );
        return '__' . $hash . '__' . $baseName;
    }

    /**
     * @param string[] $enumValues
     * @return array<string, mixed>
     */
    public static function oapiKey(
        ?string $additionalDescription = null,
        ?array $enumValues = null,
        bool $replaceDescription = false,
    ): array {
        $result = [
            'type' => 'string',
            'pattern' => '^[a-z0-9_]+$',
            'description' => $replaceDescription && $additionalDescription !== null
                ? (string)$additionalDescription
                : trim(implode("\n", [
                    Yii::t('app-apidoc1', 'Identification string for use with other API'),
                    '',
                    (string)$additionalDescription,
                ])),
        ];
        if ($enumValues) {
            $result['enum'] = $enumValues;
        }
        return $result;
    }

    /**
     * @param string|Closure $category
     * @param array<mixed> $items
     * @param string|Closure|null $keyColumn
     * @param string|string[]|null $splatnetKeys
     */
    public static function oapiKeyValueTable(
        string $valueLabel,
        /* string|Closure */ $category,
        array $items,
        /* ?string|Closure */ $keyColumn = 'key',
        ?string $valueColumn = 'name',
        ?string $keyLabelHtml = null,
        /* null|string|array */ $splatnetKeys = null,
    ): ?string {
        if (!$items) {
            return null;
        }

        if ($keyColumn === null) {
            $keyColumn = 'key';
        }

        if ($valueColumn === null) {
            $valueColumn = 'name';
        }

        if ($keyLabelHtml === null) {
            $keyLabelHtml = Html::tag('code', Html::encode('key'));
        }

        $splatnetKeys = $splatnetKeys ? (array)$splatnetKeys : [];

        $keys = [];
        $values = [];
        $splatnetValues = [];
        foreach ($items as $item) {
            // A key is required; fail instead of rendering an empty cell (e.g. a misspelled column name)
            $keys[] = TypeHelper::string(self::oapiColumn($item, $keyColumn));
            $values[] = Yii::t(
                TypeHelper::string($category instanceof Closure ? $category($item) : $category),
                TypeHelper::stringOrEmpty(self::oapiColumn($item, $valueColumn)),
            );
            $splatnetValues[] = array_map(
                static fn (string $key): string => TypeHelper::stringOrEmpty(self::oapiColumn($item, $key)),
                $splatnetKeys,
            );
        }

        return Html::tag('table', implode('', [
            self::oapiKeyValueTableThead($keyLabelHtml, $valueLabel, $splatnetKeys),
            self::oapiKeyValueTableTbody($keys, $values, $splatnetValues),
        ]));
    }

    /**
     * Returns the value of the column, as ArrayHelper::getColumn() reads it
     */
    private static function oapiColumn(mixed $item, string|Closure $column): mixed
    {
        return match (true) {
            $column instanceof Closure => $column($item, null),
            is_array($item) || is_object($item) => ArrayHelper::getValue($item, $column),
            default => null,
        };
    }

    /** @param string[] $splatnetKeys */
    private static function oapiKeyValueTableThead(
        string $keyLabelHtml,
        string $valueLabel,
        array $splatnetKeys,
    ): string {
        return Html::tag('thead', Html::tag('tr', implode('', [
            Html::tag('th', $keyLabelHtml),
            Html::tag('th', Html::encode($valueLabel)),
            $splatnetKeys
                ? Html::tag(
                    'th',
                    Html::encode(Yii::t('app-apidoc2', 'SplatNet specified ID')),
                    ['colspan' => (string)count($splatnetKeys)],
                )
                : '',
        ])));
    }

    /**
     * @param string[] $keys
     * @param string[] $values
     * @param string[][] $splatnetValues
     */
    private static function oapiKeyValueTableTbody(
        array $keys,
        array $values,
        array $splatnetValues,
    ): string {
        return Html::tag('tbody', implode('', array_map(
            static fn (string $key, string $value, array $splatnetValues): string => Html::tag('tr', implode('', [
                Html::tag('td', Html::tag('code', Html::encode($key))),
                Html::tag('td', Html::encode($value)),
                implode('', array_map(
                    static fn (string $value): string => Html::tag(
                        'td',
                        $value === '' ? '' : Html::tag('code', Html::encode($value)),
                    ),
                    $splatnetValues,
                )),
            ])),
            $keys,
            $values,
            $splatnetValues,
        )));
    }
}
