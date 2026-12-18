<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeImmutable;
use Yii;
use app\attributes\InjectTo;
use app\components\formatters\api\DecimalApiFormatter;
use app\components\helpers\BattleHelper;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\Gender;
use app\models\Salmon2;
use app\models\SalmonBoss2;
use app\models\SalmonBossAppearance2;
use app\models\SalmonFailReason2;
use app\models\SalmonMainWeapon2;
use app\models\SalmonMap2;
use app\models\SalmonPlayer2;
use app\models\SalmonPlayerBossKill2;
use app\models\SalmonTitle2;
use app\models\SalmonWaterLevel2;
use app\models\SalmonWave2;
use app\models\Special2;
use app\models\Species2;
use app\models\openapi\DateTime;
use app\models\openapi\PermanentID;
use app\models\openapi\UserForSalmon2;
use app\models\openapi\Util;
use app\models\openapi\Uuid;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;

use function array_merge;
use function implode;

use const SORT_ASC;

/**
 * Represents Salmon2 in the API responses and the API document
 */
#[InjectTo([Salmon2::class])]
trait Salmon2JsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        $isCleared = $this->clear_waves === null ? null : ($this->clear_waves >= 3);
        $gender = null;
        if (($myData = $this->getMyData()) !== null) {
            $gender = $myData->gender;
        }

        return [
            'id' => (int)$this->id,
            'uuid' => $this->uuid,
            'splatnet_number' => (int)$this->splatnet_number,
            'url' => Url::to(['salmon/view',
                'screen_name' => $this->user->screen_name,
                'id' => $this->id,
            ], true),
            'api_endpoint' => Url::to(['api-v2-salmon/view',
                'id' => $this->id,
            ], true),
            'user' => $this->user->toSalmonJsonArray(),
            'stage' => $this->stage_id !== null ? $this->stage?->toJsonArray() : null,
            'is_cleared' => $isCleared,
            'fail_reason' => $isCleared === false && $this->fail_reason_id !== null
                ? $this->failReason?->toJsonArray()
                : null,
            'clear_waves' => $this->clear_waves,
            'danger_rate' => DecimalApiFormatter::toJson($this->danger_rate),
            'quota' => $this->getQuota(),
            'title' => $this->title_before_id !== null ? $this->titleBefore?->toJsonArray($gender) : null,
            'title_exp' => $this->title_before_exp,
            'title_after' => $this->title_after_id !== null ? $this->titleAfter?->toJsonArray($gender) : null,
            'title_exp_after' => $this->title_after_exp,
            'boss_appearances' => $this->getBossAppearancesMap(),
            'waves' => $this->getWavesMap(),
            'my_data' => $myData !== null ? $myData->toJsonArray() : null,
            'teammates' => $this->getTeammatesMap(),
            'agent' => [
                'name' => $this->agent !== null ? $this->agent->name : null,
                'version' => $this->agent !== null ? $this->agent->version : null,
            ],
            'automated' => $this->is_automated === true,
            'note' => (string)$this->note !== '' ? $this->note : null,
            'link_url' => (string)$this->link_url !== '' ? $this->link_url : null,
            'shift_start_at' => $this->shift_period !== null
                ? DateTimeFormatter::unixTimeToJsonTime(
                    BattleHelper::periodToRange2($this->shift_period)[0],
                )
                : null,
            'start_at' => DateTimeFormatter::dateTimeToJsonTime(DateTimeHelper::parse($this->start_at)),
            'end_at' => DateTimeFormatter::dateTimeToJsonTime(DateTimeHelper::parse($this->end_at)),
            'register_at' => DateTimeFormatter::dateTimeToJsonTime(new DateTimeImmutable($this->created_at)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Salmon Run results'),
            'properties' => [
                'id' => static::oapiRef(PermanentID::class),
                'uuid' => static::oapiRef(Uuid::class),
                'splatnet_number' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 1,
                    'description' => Yii::t('app-apidoc2', 'Shift number in SplatNet 2'),
                    'nullable' => true,
                ],
                'url' => [
                    'type' => 'string',
                    'format' => 'uri',
                    'description' => Yii::t('app-apidoc2', 'Public URL'),
                ],
                'api_endpoint' => [
                    'type' => 'string',
                    'format' => 'uri',
                    'description' => Yii::t('app-apidoc2', 'URL for API call'),
                ],
                'user' => static::oapiRef(UserForSalmon2::class),
                'stage' => array_merge(SalmonMap2::openApiSchema(), [
                    'nullable' => true,
                ]),
                'is_cleared' => [
                    'type' => 'boolean',
                    'nullable' => true,
                    'description' => implode("\n", [
                        Html::encode(Yii::t('app-apidoc2', 'Is player cleared the shift?')),
                        '',
                        static::oapiKeyValueTable(
                            '',
                            'app-apidoc2',
                            [
                                [
                                    'k' => 'true',
                                    'v' => 'Cleared the shift',
                                ],
                                [
                                    'k' => 'false',
                                    'v' => 'Failed the shift',
                                ],
                                [
                                    'k' => 'null',
                                    'v' => 'Unknown result',
                                ],
                            ],
                            'k',
                            'v',
                            Html::encode(Yii::t('app-apidoc2', 'Value')),
                        ),
                    ]),
                ],
                'fail_reason' => static::oapiRef(SalmonFailReason2::class),
                'clear_waves' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'maximum' => 3,
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'Number of cleared waves. 3 if cleared, 0 if failed in wave 1.',
                    ),
                ],
                'danger_rate' => [
                    'type' => 'number',
                    'format' => 'float',
                    'minimum' => 0.0,
                    'maximum' => 200.0,
                    'multipleOf' => 0.1,
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'Hazard Level, 200.0 = "Hazard Level MAX!!"',
                    ),
                ],
                'quota' => [
                    'type' => 'array',
                    'minItems' => 3,
                    'maxItems' => 3,
                    'nullable' => true,
                    'items' => [
                        'type' => 'integer',
                        'format' => 'int32',
                        'minimum' => 1,
                        'maximum' => 25,
                    ],
                    'description' => Yii::t('app-apidoc2', 'Quotas calculated by Hazard Level'),
                ],
                'title' => array_merge(SalmonTitle2::openApiSchema(), [
                    'description' => Yii::t('app-apidoc2', 'Title (before the shift)'),
                    'nullable' => true,
                ]),
                'title_exp' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'maximum' => 999,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Title points (before the shift)'),
                ],
                'title_after' => array_merge(SalmonTitle2::openApiSchema(), [
                    'description' => Yii::t('app-apidoc2', 'Title (after the shift)'),
                    'nullable' => true,
                ]),
                'title_exp_after' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'maximum' => 999,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Title points (before the shift)'),
                ],
                'boss_appearances' => [
                    'type' => 'array',
                    'items' => static::oapiRef(SalmonBossAppearance2::class),
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'How many bosses appearances'),
                ],
                'waves' => [
                    'type' => 'array',
                    'items' => static::oapiRef(SalmonWave2::class),
                    'minItems' => 1,
                    'maxItems' => 3,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Wave informations'),
                ],
                'my_data' => array_merge(SalmonPlayer2::openApiSchema(), [
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'A play data of this post owner'),
                ]),
                'teammates' => [
                    'type' => 'array',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Teammates\' play data'),
                    'items' => static::oapiRef(SalmonPlayer2::class),
                    'minItems' => 1,
                    'maxItems' => 3,
                ],
                'agent' => [
                    'type' => 'object',
                    'description' => Yii::t('app-apidoc2', 'User agent information'),
                    'properties' => [
                        'name' => [
                            'type' => 'string',
                            'nullable' => true,
                            'description' => Yii::t('app-apidoc2', 'Name of the user agent'),
                        ],
                        'version' => [
                            'type' => 'string',
                            'nullable' => true,
                            'description' => Yii::t('app-apidoc2', 'Version of the user agent'),
                        ],
                    ],
                ],
                'automated' => [
                    'type' => 'boolean',
                    'nullable' => false,
                    'description' => Yii::t('app-apidoc2', 'Is the post with automated process?'),
                ],
                'note' => [
                    'type' => 'string',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'User note'),
                ],
                'link_url' => [
                    'type' => 'string',
                    'format' => 'uri',
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'URL that related to this post. (e.g., YouTube video)',
                    ),
                ],
                'shift_start_at' => array_merge(DateTime::openApiSchema(), [
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'Which rotation (play window, schedule)',
                    ),
                ]),
                'start_at' => array_merge(DateTime::openApiSchema(), [
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Start time of this shift'),
                ]),
                'end_at' => array_merge(DateTime::openApiSchema(), [
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'End time of this shift'),
                ]),
                'register_at' => array_merge(DateTime::openApiSchema(), [
                    'nullable' => false,
                    'description' => Yii::t('app-apidoc2', 'Posted time'),
                ]),
            ],
            'example' => [],
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            SalmonBossAppearance2::class,
            SalmonFailReason2::class,
            SalmonPlayer2::class,
            SalmonPlayerBossKill2::class,
            SalmonWave2::class,
            PermanentID::class,
            UserForSalmon2::class,
            Uuid::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openapiExample(): array
    {
        $girl = TypeHelper::instanceOf(Gender::findOne(['id' => 2]), Gender::class);
        $title = TypeHelper::instanceOf(
            SalmonTitle2::findOne(['key' => 'profreshional']),
            SalmonTitle2::class,
        )->toJsonArray($girl);
        $bosses = ArrayHelper::map(
            SalmonBoss2::find()->orderBy(['key' => SORT_ASC])->all(),
            'key',
            static fn (SalmonBoss2 $boss): array => $boss->toJsonArray(),
        );
        $bossAppearances = [
            'drizzler' => 6,
            'flyfish' => 7,
            'maws' => 6,
            'scrapper' => 3,
            'steel_eel' => 4,
            'steelhead' => 5,
            'stinger' => 5,
        ];
        $bossStats = [];
        foreach ($bosses as $key => $boss) {
            if (isset($bossAppearances[$key])) {
                $bossStats[$key] = [
                    'boss' => $boss,
                    'count' => $bossAppearances[$key],
                ];
            }
        }
        $weapons = ArrayHelper::map(
            SalmonMainWeapon2::find()
                ->andWhere(['key' => ['splatroller', 'wakaba', 'explosher', 'hydra']])
                ->all(),
            'key',
            static fn (SalmonMainWeapon2 $weapon): array => $weapon->toJsonArray(),
        );

        return [
            'id' => 137857,
            'uuid' => '4c705dd6-7a22-5f04-865d-d87413b0970d',
            'splatnet_number' => 5436,
            'url' => Url::to(['salmon/view', 'screen_name' => 'fetus_hina', 'id' => 137857], true),
            'api_endpoint' => Url::to(['api-v2-salmon/view', 'id' => 137857], true),
            // user
            'stage' => TypeHelper::instanceOf(
                SalmonMap2::findOne(['key' => 'tokishirazu']),
                SalmonMap2::class,
            )->toJsonArray(),
            'is_cleared' => false,
            'fail_reason' => TypeHelper::instanceOf(
                SalmonFailReason2::findOne(['key' => 'wipe_out']),
                SalmonFailReason2::class,
            )->toJsonArray(),
            'clear_waves' => 1,
            'danger_rate' => '174.2',
            'quota' => [18, 20, 22],
            'title' => $title,
            'title_exp' => 410,
            'title_after' => $title,
            'title_exp_after' => 405,
            'boss_appearances' => $bossStats,
            'waves' => [
                [
                    'known_occurrence' => null,
                    'water_level' => TypeHelper::instanceOf(
                        SalmonWaterLevel2::findOne(['key' => 'high']),
                        SalmonWaterLevel2::class,
                    )->toJsonArray(),
                    'golden_egg_quota' => 18,
                    'golden_egg_appearances' => 45,
                    'golden_egg_delivered' => 24,
                    'power_egg_collected' => 846,
                ],
                [
                    'known_occurrence' => null,
                    'water_level' => TypeHelper::instanceOf(
                        SalmonWaterLevel2::findOne(['key' => 'normal']),
                        SalmonWaterLevel2::class,
                    )->toJsonArray(),
                    'golden_egg_quota' => 20,
                    'golden_egg_appearances' => 33,
                    'golden_egg_delivered' => 19,
                    'power_egg_collected' => 681,
                ],
            ],
            'my_data' => [
                'splatnet_id' => '3f6fb10a91b0c551',
                'name' => 'HINA',
                'special' => TypeHelper::instanceOf(
                    Special2::findOne(['key' => 'presser']),
                    Special2::class,
                )->toJsonArray(),
                'rescue' => 3,
                'death' => 3,
                'golden_egg_delivered' => 13,
                'power_egg_collected' => 318,
                'species' => TypeHelper::instanceOf(
                    Species2::findOne(['key' => 'inkling']),
                    Species2::class,
                )->toJsonArray(),
                'gender' => $girl->toJsonArray(),
                'special_uses' => [0, 1],
                'weapons' => [
                    $weapons['wakaba'],
                    $weapons['hydra'],
                ],
                'boss_kills' => [
                    [
                        'boss' => $bosses['stinger'],
                        'count' => 1,
                    ],
                    [
                        'boss' => $bosses['maws'],
                        'count' => 2,
                    ],
                ],
            ],
            'teammates' => null,
            'agent' => [
                'name' => 'splatnet2statink',
                'version' => '1.5.3',
            ],
            'automated' => true,
            'note' => null,
            'link_url' => null,
            'shift_start_at' => DateTimeFormatter::unixTimeToJsonTime(1573106400),
            'start_at' => DateTimeFormatter::unixTimeToJsonTime(1573151096),
            'end_at' => null,
            'register_at' => DateTimeFormatter::unixTimeToJsonTime(1573153689),
        ];
    }
}
