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
use app\components\helpers\TypeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function is_array;
use function preg_last_error_msg;
use function preg_match;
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

    /**
     * @var array<mixed>|null
     */
    private ?array $termCache = null;
    /**
     * @var array<mixed>|null
     */
    private ?array $queryTermCache = null;

    /**
     * @return array<mixed>|null
     */
    private function splitTerm(): ?array
    {
        if ($this->termCache === null) {
            $this->termCache = $this->splitTermImpl($this->term);
        }
        return $this->termCache;
    }

    /**
     * @return array<mixed>|null
     */
    private function splitQueryTerm(): ?array
    {
        if ($this->queryTermCache === null) {
            $this->queryTermCache = $this->splitTermImpl($this->query_term);
        }
        return $this->queryTermCache;
    }

    /**
     * @return array<mixed>|null
     */
    private function splitTermImpl(mixed $term): ?array
    {
        // 将来ネイティブに range に対応が入ればたぶんこうなるんじゃないかな…
        if (is_array($term)) {
            return $term;
        } elseif (preg_match('/^[\[(](.*?)\s*,\s*(.*?)[)\]]$/', trim(TypeHelper::stringOrNull($term) ?? ''), $match) === 1) {
            return [
                new DateTimeImmutable(trim($match[1], ' "\'')),
                new DateTimeImmutable(trim($match[2], ' "\'')),
            ];
        }
        return null;
    }

    public function getBeginTime(): DateTimeImmutable
    {
        return TypeHelper::instanceOf($this->splitTerm()[0] ?? null, DateTimeImmutable::class);
    }

    public function getEndTime(): DateTimeImmutable
    {
        return TypeHelper::instanceOf($this->splitTerm()[1] ?? null, DateTimeImmutable::class);
    }

    public function getQueryBeginTime(): DateTimeImmutable
    {
        return TypeHelper::instanceOf($this->splitQueryTerm()[0] ?? null, DateTimeImmutable::class);
    }

    public function getQueryEndTime(): DateTimeImmutable
    {
        return TypeHelper::instanceOf($this->splitQueryTerm()[1] ?? null, DateTimeImmutable::class);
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

    public function getRegions(): ActiveQuery
    {
        return $this->hasMany(Region2::class, ['id' => 'region_id'])
            ->viaTable('splatfest2_region', ['fest_id' => 'id']);
    }

    public function getSplatfest2Regions(): ActiveQuery
    {
        return $this->hasMany(Splatfest2Region::class, ['fest_id' => 'id']);
    }
}
