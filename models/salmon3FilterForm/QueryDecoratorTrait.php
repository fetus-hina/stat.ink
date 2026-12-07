<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\salmon3FilterForm;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Throwable;
use Yii;
use app\enums\SalmonLobbyFilter3;
use app\enums\SalmonResultFilter3;
use app\models\BigrunMap3;
use app\models\SalmonMap3;
use yii\db\ActiveQuery;

use function is_string;
use function trim;

trait QueryDecoratorTrait
{
    public function decorateQuery(ActiveQuery $query): void
    {
        if ($this->hasErrors()) {
            Yii::warning('This form has errors', __METHOD__);
            $query->andWhere('1 <> 1'); // make no results
            return;
        }

        $this->decorateLobbyFilter($query, $this->lobby);
        $this->decorateMapFilter($query, $this->map);
        $this->decorateResultFilter($query, $this->result);
        $this->decorateTermFilter($query, $this->term);
    }

    private function decorateLobbyFilter(ActiveQuery $query, ?string $key): void
    {
        $key = trim((string)$key);
        if ($key === '') {
            return;
        }

        $query->andWhere(match (SalmonLobbyFilter3::tryFrom($key)) {
            SalmonLobbyFilter3::BigRun => [
                '{{%salmon3}}.[[is_big_run]]' => true,
                '{{%salmon3}}.[[is_private]]' => false,
            ],
            SalmonLobbyFilter3::EggstraWork => [
                '{{%salmon3}}.[[is_eggstra_work]]' => true,
                '{{%salmon3}}.[[is_private]]' => false,
            ],
            SalmonLobbyFilter3::Normal => [
                '{{%salmon3}}.[[is_big_run]]' => false,
                '{{%salmon3}}.[[is_eggstra_work]]' => false,
                '{{%salmon3}}.[[is_private]]' => false,
            ],
            SalmonLobbyFilter3::NotPrivate => ['{{%salmon3}}.[[is_private]]' => false],
            SalmonLobbyFilter3::Private => ['{{%salmon3}}.[[is_private]]' => true],
            null => '1 <> 1',
        });
    }

    private function decorateMapFilter(ActiveQuery $query, ?string $key): void
    {
        $key = trim((string)$key);
        if ($key === '') {
            return;
        }

        $salmonMap = SalmonMap3::find()
            ->andWhere(['key' => $key])
            ->cache(600)
            ->limit(1)
            ->one();
        if ($salmonMap !== null) {
            $query->andWhere(['{{%salmon3}}.[[stage_id]]' => $salmonMap->id]);
            return;
        }

        $map = BigrunMap3::find()
            ->andWhere(['key' => $key])
            ->cache(600)
            ->limit(1)
            ->one();
        if ($map !== null) {
            $query->andWhere(['{{%salmon3}}.[[big_stage_id]]' => $map->id]);
            return;
        }

        $query->andWhere('1 <> 1');
    }

    private function decorateResultFilter(ActiveQuery $query, ?string $key): void
    {
        $key = trim((string)$key);
        if ($key === '') {
            return;
        }

        $query->andWhere(match (SalmonResultFilter3::tryFrom($key)) {
            SalmonResultFilter3::Cleared => ['or',
                [
                    '{{%salmon3}}.[[clear_waves]]' => 3, // no-eggstra
                    '{{%salmon3}}.[[is_eggstra_work]]' => false,
                ],
                [
                    '{{%salmon3}}.[[clear_waves]]' => 5,
                    '{{%salmon3}}.[[is_eggstra_work]]' => true,
                ],
            ],
            SalmonResultFilter3::ClearedKingAppear => ['and',
                [
                    '{{%salmon3}}.[[clear_waves]]' => 3, // no-eggstra
                    '{{%salmon3}}.[[is_eggstra_work]]' => false,
                ],
                ['not', ['{{%salmon3}}.[[king_salmonid_id]]' => null]],
            ],
            SalmonResultFilter3::ClearedKingDefeat => ['and',
                [
                    '{{%salmon3}}.[[clear_extra]]' => true,
                    '{{%salmon3}}.[[clear_waves]]' => 3, // no-eggstra
                    '{{%salmon3}}.[[is_eggstra_work]]' => false,
                ],
                ['not', ['{{%salmon3}}.[[king_salmonid_id]]' => null]],
            ],
            SalmonResultFilter3::ClearedKingFailed => ['and',
                [
                    '{{%salmon3}}.[[clear_extra]]' => false,
                    '{{%salmon3}}.[[clear_waves]]' => 3, // no-eggstra
                    '{{%salmon3}}.[[is_eggstra_work]]' => false,
                ],
                ['not', ['{{%salmon3}}.[[king_salmonid_id]]' => null]],
            ],
            SalmonResultFilter3::Failed => ['or',
                ['and',
                    ['{{%salmon3}}.[[is_eggstra_work]]' => false],
                    ['<', '{{%salmon3}}.[[clear_waves]]', 3], // no eggstra
                ],
                ['and',
                    ['{{%salmon3}}.[[is_eggstra_work]]' => true],
                    ['<', '{{%salmon3}}.[[clear_waves]]', 5],
                ],
            ],
            SalmonResultFilter3::FailedW1 => ['{{%salmon3}}.[[clear_waves]]' => 0],
            SalmonResultFilter3::FailedW2 => ['{{%salmon3}}.[[clear_waves]]' => 1],
            SalmonResultFilter3::FailedW3 => ['{{%salmon3}}.[[clear_waves]]' => 2],
            SalmonResultFilter3::FailedW4 => [
                '{{%salmon3}}.[[clear_waves]]' => 3, // eggstra, failed in W4
                '{{%salmon3}}.[[is_eggstra_work]]' => true,
            ],
            SalmonResultFilter3::FailedW5 => [
                '{{%salmon3}}.[[clear_waves]]' => 4, // eggstra, failed in W5
                '{{%salmon3}}.[[is_eggstra_work]]' => true,
            ],
            null => '1 <> 1',
        });
    }

    private function decorateTermFilter(ActiveQuery $query, ?string $key): void
    {
        $key = trim((string)$key);
        if ($key === '') {
            return;
        }

        match ($key) {
            'term' => $this->decorateSpecifiedTerm($query),
            default => $query->andWhere('1 <> 1'),
        };
    }

    private function decorateSpecifiedTerm(ActiveQuery $query): void
    {
        $from = self::normalizeTermDatetime($this->term_from);
        $to = self::normalizeTermDatetime($this->term_to);
        if ($from === null || $to === null) {
            $query->andWhere('1 <> 1');
            return;
        }

        $query->andWhere(
            ['between',
                '{{%salmon3}}.[[start_at]]',
                $from->format(DateTimeInterface::ATOM),
                $to->format(DateTimeInterface::ATOM),
            ],
        );
    }

    private function normalizeTermDatetime(mixed $value): ?DateTimeInterface
    {
        if (!is_string($value)) {
            return null;
        }

        try {
            $tz = new DateTimeZone(Yii::$app->timeZone);
            return new DateTimeImmutable($value, $tz)->setTimezone($tz);
        } catch (Throwable $e) {
            return null;
        }
    }
}
