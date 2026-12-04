<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2;

use Generator;
use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\Gear2;
use app\models\Language;
use app\models\api\v2\GearGetForm;
use yii\db\ActiveQuery;
use yii\web\ViewAction as BaseAction;

use function array_map;
use function array_values;
use function preg_match;
use function sprintf;

use const SORT_ASC;

final class GearAction extends BaseAction
{
    /**
     * @return array<mixed>
     */
    #[Override]
    public function run(): array
    {
        $response = Yii::$app->getResponse();
        $response->format = 'json';

        $form = new GearGetForm();
        $form->load(Yii::$app->getRequest()->get(), '');
        if (!$form->validate()) {
            $response->statusCode = 400;
            return [
                'error' => $form->getErrors(),
            ];
        }

        $query = Gear2::find()
            ->innerJoinWith([
                'type',
                'brand',
            ])
            ->with([
                'ability',
                'brand.strength',
                'brand.weakness',
            ])
            ->orderBy([
                '{{gear2}}.[[type_id]]' => SORT_ASC,
                '{{gear2}}.[[key]]' => SORT_ASC,
            ]);
        $form->filterQuery($query);

        switch (TypeHelper::stringOrNull(Yii::$app->request->get('format')) ?? '') {
            case 'csv':
                $response->format = 'csv';
                return $this->formatCsv($query);

            default:
                return $this->formatJson($query);
        }
    }

    /**
     * @param ActiveQuery<Gear2> $query
     * @return array<array<string, mixed>>
     */
    protected function formatJson(ActiveQuery $query): array
    {
        return array_map(
            static fn (Gear2 $gear): array => $gear->toJsonArray(),
            $query->all(),
        );
    }

    /**
     * @param ActiveQuery<Gear2> $query
     * @return array<string, mixed>
     */
    protected function formatCsv(ActiveQuery $query): array
    {
        $resp = Yii::$app->response;

        $type = TypeHelper::stringOrNull(Yii::$app->request->get('type')) ?? '';
        $resp->setDownloadHeaders(
            preg_match('/^[a-z]+$/', $type)
                ? "statink-gear2-{$type}.csv"
                : 'statink-gear2.csv',
            'text/csv; charset=UTF-8',
        );
        return [
            'separator' => ',',
            'inputCharset' => Yii::$app->charset,
            'outputCharset' => 'UTF-8',
            'appendBOM' => true,
            'rows' => $this->formatCsvRows($query),
        ];
    }

    /**
     * @param ActiveQuery<Gear2> $query
     * @return Generator<int, array<int, mixed>, mixed, void>
     */
    protected function formatCsvRows(ActiveQuery $query): Generator
    {
        $langs = array_values(array_map(
            TypeHelper::string(...),
            Language::find()
                ->standard()
                ->orderBy(['lang' => SORT_ASC])
                ->asArray()
                ->select(['lang'])
                ->column(),
        ));
        yield [
            'type',
            'brand',
            'key',
            'splatnet',
            'primary_ability',
            ...array_map(
                static fn (string $lang): string => sprintf('[%s]', $lang),
                $langs,
            ),
        ];
        $i18n = Yii::$app->i18n;
        foreach ($query->all() as $gear) {
            yield [
                $gear->type->key,
                $gear->brand->key,
                $gear->key,
                $gear->splatnet,
                $gear->ability->key ?? '',
                ...array_map(
                    static fn (string $lang): string => $i18n->translate('app-gear2', $gear->name, [], $lang),
                    $langs,
                ),
            ];
        }
    }
}
