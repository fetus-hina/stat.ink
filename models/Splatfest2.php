<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use RuntimeException;
use app\components\helpers\db\TimestampRange;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function preg_last_error_msg;
use function preg_replace;
use function strtolower;
use function substr;
use function trim;
use function vsprintf;

/**
 * This is the model class for table "splatfest2".
 *
 * @property int $id
 * @property string $name_a
 * @property string $name_b
 * @property string $term
 * @property string $query_term
 *
 * @property Region2[] $regions
 * @property Splatfest2Region[] $splatfest2Regions
 *
 * @property-read DateTimeImmutable $beginTime
 * @property-read DateTimeImmutable $endTime
 * @property-read DateTimeImmutable $queryBeginTime
 * @property-read DateTimeImmutable $queryEndTime
 * @property-read string $permaID
 */
final class Splatfest2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatfest2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['name_a', 'name_b', 'term', 'query_term'], 'required'],
            [['term', 'query_term'], 'string'],
            [['name_a', 'name_b'], 'string', 'max' => 63],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name_a' => 'Name A',
            'name_b' => 'Name B',
            'term' => 'Term',
            'query_term' => 'Query Term',
        ];
    }

    private ?TimestampRange $termCache = null;
    private ?TimestampRange $queryTermCache = null;

    public function getBeginTime(): DateTimeImmutable
    {
        return $this->term()->lower;
    }

    public function getEndTime(): DateTimeImmutable
    {
        return $this->term()->upper;
    }

    public function getQueryBeginTime(): DateTimeImmutable
    {
        return $this->queryTerm()->lower;
    }

    public function getQueryEndTime(): DateTimeImmutable
    {
        return $this->queryTerm()->upper;
    }

    public function getPermaID(): string
    {
        return vsprintf('fest-%s-%s-%s', [
            $this->beginTime->setTimezone(new DateTimeZone('Etc/UTC'))->format('Y.m.d'),
            substr(preg_replace('/[^\w]+/', '_', $this->name_a |> strtolower(...) |> trim(...))
                ?? throw new RuntimeException(preg_last_error_msg()), 0, 15),
            substr(preg_replace('/[^\w]+/', '_', $this->name_b |> strtolower(...) |> trim(...))
                ?? throw new RuntimeException(preg_last_error_msg()), 0, 15),
        ]);
    }

    private function term(): TimestampRange
    {
        return $this->termCache ??= TimestampRange::fromPgsql($this->term);
    }

    private function queryTerm(): TimestampRange
    {
        return $this->queryTermCache ??= TimestampRange::fromPgsql($this->query_term);
    }

    /**
     * @return ActiveQuery<Region2>
     */
    public function getRegions(): ActiveQuery
    {
        return $this->hasMany(Region2::class, ['id' => 'region_id'])
            ->viaTable('splatfest2_region', ['fest_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Splatfest2Region>
     */
    public function getSplatfest2Regions(): ActiveQuery
    {
        return $this->hasMany(Splatfest2Region::class, ['fest_id' => 'id']);
    }
}
