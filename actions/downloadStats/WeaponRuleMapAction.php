<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\downloadStats;

use Generator;
use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\web\CsvResponseFormatter;
use app\models\Charset;
use yii\db\Query;

use function implode;
use function is_string;
use function ord;
use function sprintf;

final class WeaponRuleMapAction extends BaseAction
{
    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function run(): array
    {
        $lang = $this->config?->lang;
        if (is_string($lang) && $lang !== '') {
            Yii::$app->language = $lang;
        }

        $charsetName = $this->config?->charset;
        $charset = Charset::findOne([
            'php_name' => is_string($charsetName) && $charsetName !== '' ? $charsetName : 'UTF-8',
        ]);

        // tsv and bom passed the boolean validator, which compares them loosely with '1' and '0'
        $isTsv = (int)($this->config->tsv ?? '0') === 1;

        $resp = Yii::$app->response;
        $resp->setDownloadHeaders(
            $isTsv ? 'weapon-rule-map.tsv' : 'weapon-rule-map.csv',
            sprintf(
                '%s; charset=%s',
                $isTsv ? 'text/tab-separated-values' : 'text/csv',
                $charset->http_name ?? 'UTF-8',
            ),
            false,
            null,
        );
        $resp->format = 'csv';
        return [
            'separator' => $isTsv
                    ? CsvResponseFormatter::SEPARATOR_TSV
                    : CsvResponseFormatter::SEPARATOR_CSV,
            'inputCharset' => 'UTF-8',
            'outputCharset' => $charset->php_name ?? 'UTF-8',
            'substituteCharacter' => $charset->substitute ?? ord('?'),
            'appendBOM' => (int)($this->config->bom ?? '0') === 1,
            'rows' => $this->generateData(),
        ];
    }

    /**
     * @return Generator<int, array<int, mixed>>
     */
    public function generateData(): Generator
    {
        $query = new Query()
            ->select([
                'weapon' => 'MAX({{weapon}}.[[key]])',
                'rule' => 'MAX({{rule}}.[[key]])',
                'map' => 'MAX({{map}}.[[key]])',
                'battle' => 'SUM({{stat_weapon_kd_win_rate}}.[[battle_count]])',
                'win' => 'SUM({{stat_weapon_kd_win_rate}}.[[win_count]])',
                'kill' => 'SUM({{stat_weapon_kd_win_rate}}.[[kill]])',
                'death' => 'SUM({{stat_weapon_kd_win_rate}}.[[death]])',
            ])
            ->from('stat_weapon_kd_win_rate')
            ->innerJoin('weapon', '{{stat_weapon_kd_win_rate}}.[[weapon_id]] = {{weapon}}.[[id]]')
            ->innerJoin('rule', '{{stat_weapon_kd_win_rate}}.[[rule_id]] = {{rule}}.[[id]]')
            ->innerJoin('map', '{{stat_weapon_kd_win_rate}}.[[map_id]] = {{map}}.[[id]]')
            ->groupBy([
                '{{stat_weapon_kd_win_rate}}.[[weapon_id]]',
                '{{stat_weapon_kd_win_rate}}.[[rule_id]]',
                '{{stat_weapon_kd_win_rate}}.[[map_id]]',
            ])
            ->having(['>', 'SUM({{stat_weapon_kd_win_rate}}.[[battle_count]])', 0])
            ->orderBy(implode(', ', [
                '{{stat_weapon_kd_win_rate}}.[[weapon_id]]',
                '{{stat_weapon_kd_win_rate}}.[[rule_id]]',
                '{{stat_weapon_kd_win_rate}}.[[map_id]]',
            ]));
        $dict = [
            'weapon' => $this->getWeapons(),
            'rule' => $this->getRules(),
            'map' => $this->getMaps(),
        ];

        // header
        yield [
            '# weapon(key)',
            'weapon(name)',
            'mode(key)',
            'mode(name)',
            'stage(key)',
            'stage(name)',
            'battles',
            'win',
            'win rate',
            // 'avg kill',
            // 'avg death',
        ];

        foreach ($query->createCommand()->queryAll() as $row) {
            $weapon = TypeHelper::string($row['weapon']);
            $rule = TypeHelper::string($row['rule']);
            $map = TypeHelper::string($row['map']);
            $battles = TypeHelper::int($row['battle']);
            $wins = TypeHelper::int($row['win']);
            yield [
                $weapon,
                $dict['weapon'][$weapon] ?? '',
                $rule,
                $dict['rule'][$rule] ?? '',
                $map,
                $dict['map'][$map] ?? '',
                (string)$battles,
                (string)$wins,
                sprintf('%.6f', $wins / $battles),
                // sprintf('%.4f', (int)$row['kill'] / (int)$row['battle']),
                // sprintf('%.4f', (int)$row['death'] / (int)$row['battle']),
            ];
        }
    }
}
