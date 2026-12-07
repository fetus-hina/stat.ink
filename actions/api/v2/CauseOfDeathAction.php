<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2;

use Generator;
use Yii;
use app\enums\CauseOfDeathFormat;
use app\models\DeathReason2;
use yii\base\Action;
use yii\web\Response;

use function array_keys;
use function array_map;
use function implode;
use function vsprintf;

use const SORT_ASC;

final class CauseOfDeathAction extends Action
{
    public function run(string $format = CauseOfDeathFormat::Default->value): Response
    {
        // An unknown format falls back to the default one
        $format = CauseOfDeathFormat::tryFrom($format) ?? CauseOfDeathFormat::Default;

        $response = Yii::$app->response;
        $response->format = 'json';

        $json = [];
        foreach ($this->getAll() as $model) {
            $json[$model->key] = $this->toJson($model, $format);
        }
        $response->data = $json;

        return $response;
    }

    /**
     * @phpstan-return Generator<DeathReason2>
     */
    private function getAll(): Generator
    {
        $typeOrderList = [
            'main',
            'sub',
            'special',
            'hoko',
            'gadget',
            'oob',
        ];

        $db = Yii::$app->db;
        $typeOrder = vsprintf('(CASE %s ELSE %d END)', [
            implode(' ', array_map(
                static fn (int $index, string $typeKey): string => vsprintf('WHEN %s.%s = %s THEN %d', [
                    $db->quoteTableName('death_reason_type2'),
                    $db->quoteColumnName('key'),
                    $db->quoteValue($typeKey),
                    $index + 1,
                ]),
                array_keys($typeOrderList),
                $typeOrderList,
            )),
            0x7fffffff,
        ]);

        $query = DeathReason2::find()
            ->joinWith(['type'], true)
            ->with([
                'special',
                'subweapon',
                'weapon',
            ])
            ->orderBy([
                $typeOrder => SORT_ASC,
                'key' => SORT_ASC,
            ]);
        foreach ($query->each() as $model) {
            yield $model;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function toJson(DeathReason2 $model, CauseOfDeathFormat $format): array
    {
        return match ($format) {
            CauseOfDeathFormat::Default => $this->toDefaultJson($model),
            CauseOfDeathFormat::Reduced => $this->toReducedJson($model),
            CauseOfDeathFormat::Ikalog => $this->toIkalogJson($model),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function toDefaultJson(DeathReason2 $model): array
    {
        $results = [
            'key' => $model->key,
            'type' => null,
            'related_to' => null,
            'name' => $model->getTranslatedNameList(),
        ];

        if ($model->type !== null) {
            $results['type'] = $model->type->key;
            switch ($model->type->key) {
                case 'main':
                    if ($model->weapon !== null) {
                        $results['related_to'] = $model->weapon->key;
                    }
                    break;

                case 'sub':
                    if ($model->subweapon !== null) {
                        $results['related_to'] = $model->subweapon->key;
                    }
                    break;

                case 'special':
                    if ($model->special !== null) {
                        $results['related_to'] = $model->special->key;
                    }
                    break;
            }
        }

        return $results;
    }

    /**
     * @return array<string, mixed>
     */
    private function toReducedJson(DeathReason2 $model): array
    {
        return [
            'key' => $model->key,
            'name' => [
                'ja_JP' => $model->getTranslatedName('ja-JP'),
                'en_US' => $model->name,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function toIkalogJson(DeathReason2 $model): array
    {
        return [
            'ja' => $model->getTranslatedName('ja-JP'),
            'en' => $model->name,
        ];
    }
}
