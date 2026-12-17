<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v2;

use DateInterval;
use DateTimeImmutable;
use Generator;
use LogicException;
use NoDiscard;
use Override;
use RuntimeException;
use Stringable;
use Throwable;
use Yii;
use app\components\behaviors\FixAttributesBehavior;
use app\components\behaviors\SplatnetNumberBehavior;
use app\components\behaviors\TrimAttributesBehavior;
use app\components\helpers\CriticalSection;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\Resource;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\Now;
use app\components\validators\NotArrayValidator;
use app\models\Ability2;
use app\models\Agent;
use app\models\AgentAttribute;
use app\models\Battle2;
use app\models\Battle2Splatnet;
use app\models\BattleDeathReason2;
use app\models\BattleEvents2;
use app\models\BattleImage2;
use app\models\BattleImageType;
use app\models\BattlePlayer2;
use app\models\DeathReason2;
use app\models\FestTitle;
use app\models\GearConfiguration2;
use app\models\GearConfigurationSecondary2;
use app\models\Lobby2;
use app\models\Map2;
use app\models\Mode2;
use app\models\Rank2;
use app\models\Rule2;
use app\models\ShiftyMap2;
use app\models\SpecialBattle2;
use app\models\Species2;
use app\models\Splatfest2Theme;
use app\models\TeamNickname2;
use app\models\Weapon2;
use stdClass;
use yii\base\InvalidArgumentException;
use yii\base\Model;
use yii\behaviors\AttributeBehavior;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;
use yii\web\UploadedFile;

use function array_diff;
use function array_filter;
use function array_keys;
use function array_values;
use function asort;
use function base64_encode;
use function count;
use function file_get_contents;
use function filter_var;
use function floatval;
use function floor;
use function get_object_vars;
use function hash_hmac;
use function http_build_query;
use function imagecreatefromstring;
use function in_array;
use function intval;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_object;
use function is_scalar;
use function is_string;
use function mb_check_encoding;
use function preg_last_error_msg;
use function preg_replace;
use function rtrim;
use function sprintf;
use function strtolower;
use function trim;
use function usort;
use function vsprintf;

use const ARRAY_FILTER_USE_KEY;
use const FILTER_VALIDATE_FLOAT;
use const FILTER_VALIDATE_INT;
use const JSON_FORCE_OBJECT;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * @property-read bool $isTest
 */
final class PostBattleForm extends Model
{
    public const int SAME_BATTLE_THRESHOLD_TIME = 86400;

    public mixed $test = null;

    public mixed $splatnet_number = null;
    public mixed $uuid = null;
    public mixed $lobby = null;
    public mixed $mode = null;
    public mixed $rule = null;
    public mixed $stage = null;
    public mixed $weapon = null;
    public mixed $result = null;
    public mixed $knock_out = null;
    public mixed $rank_in_team = null;
    public mixed $kill = null;
    public mixed $death = null;
    public mixed $kill_or_assist = null;
    public mixed $special = null;
    public mixed $max_kill_combo = null;
    public mixed $max_kill_streak = null;
    public mixed $level = null;
    public mixed $level_after = null;
    public mixed $star_rank = null;
    public mixed $rank = null;
    public mixed $rank_exp = null;
    public mixed $rank_after = null;
    public mixed $rank_exp_after = null;
    public mixed $x_power = null;
    public mixed $x_power_after = null;
    public mixed $estimate_x_power = null;
    public mixed $my_point = null;
    public mixed $estimate_gachi_power = null;
    public mixed $my_team_estimate_league_point = null;
    public mixed $his_team_estimate_league_point = null;
    public mixed $league_point = null;
    public mixed $my_team_point = null;
    public mixed $his_team_point = null;
    public mixed $my_team_percent = null;
    public mixed $his_team_percent = null;
    public mixed $my_team_count = null;
    public mixed $his_team_count = null;
    public mixed $my_team_id = null;
    public mixed $his_team_id = null;
    public mixed $species = null;
    public mixed $gender = null;
    public mixed $fest_title = null;
    public mixed $fest_exp = null;
    public mixed $fest_title_after = null;
    public mixed $fest_exp_after = null;
    public mixed $fest_power = null;
    public mixed $my_team_estimate_fest_power = null;
    public mixed $his_team_estimate_fest_power = null;
    public mixed $my_team_fest_theme = null;
    public mixed $his_team_fest_theme = null;
    public mixed $my_team_nickname = null;
    public mixed $his_team_nickname = null;
    public mixed $special_battle = null;
    public mixed $clout = null;
    public mixed $total_clout = null;
    public mixed $total_clout_after = null;
    public mixed $my_team_win_streak = null;
    public mixed $his_team_win_streak = null;
    public mixed $synergy_bonus = null;
    /**
     * @var mixed The request value, which the validation replaces with a PostGearsForm
     */
    public mixed $gears = null;
    /**
     * @var mixed The request value, which the validation replaces with a list of PostBattlePlayerForm
     */
    public mixed $players = null;
    public mixed $death_reasons = null;
    public mixed $events = null;
    public mixed $splatnet_json = null;
    public mixed $automated = null;
    public mixed $link_url = null;
    public mixed $note = null;
    public mixed $private_note = null;
    public mixed $agent = null;
    public mixed $agent_version = null;
    public mixed $agent_custom = null;
    public mixed $agent_variables = null;
    public mixed $freshness = null;
    public mixed $start_at = null;
    public mixed $end_at = null;

    /** @var UploadedFile|string|null */
    public mixed $image_judge = null;
    /** @var UploadedFile|string|null */
    public mixed $image_result = null;
    /** @var UploadedFile|string|null */
    public mixed $image_gear = null;

    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => TrimAttributesBehavior::class,
                'targets' => array_keys($this->attributes),
            ],
            [
                'class' => SplatnetNumberBehavior::class,
                'attribute' => 'stage',
                'tableName' => '{{map2}}',
            ],
            [
                'class' => SplatnetNumberBehavior::class,
                'attribute' => 'weapon',
                'tableName' => '{{weapon2}}',
            ],
            [
                'class' => FixAttributesBehavior::class,
                'attributes' => [
                    'stage' => [
                        'combu' => 'kombu', // issue #219
                    ],
                    'weapon' => [
                        'manueuver' => 'maneuver', // issue #221
                        'manueuver_collabo' => 'maneuver_collabo', // issue #221
                        'publo_hue' => 'pablo_hue', // issue #301
                    ],
                    'fest_title' => [
                        'friend' => 'fiend',
                    ],
                    'fest_title_after' => [
                        'friend' => 'fiend',
                    ],
                    'species' => [
                        'inklings' => 'inkling',
                        'octolings' => 'octoling',
                    ],
                    'lobby' => [
                        'fest_pro' => 'standard',
                    ],
                ],
            ],
            [
                'class' => AttributeBehavior::class,
                'preserveNonEmptyValues' => true,
                'attributes' => [
                    Model::EVENT_BEFORE_VALIDATE => 'freshness',
                ],
                'value' => function ($event): mixed {
                    // preserveNonEmptyValues calls it only when empty($this->freshness), 0 included
                    try {
                        if (TypeHelper::isBlank($this->splatnet_json)) {
                            return null;
                        }

                        if (is_object($this->splatnet_json)) {
                            $json = $this->splatnet_json;
                        } elseif (is_array($this->splatnet_json)) {
                            $json = $this->splatnet_json;
                        } elseif (is_string($this->splatnet_json)) {
                            $json = Json::decode($this->splatnet_json);
                        } else {
                            return null;
                        }

                        $value = filter_var(
                            is_array($json) || is_object($json)
                                ? ArrayHelper::getValue($json, 'win_meter', null)
                                : null,
                            FILTER_VALIDATE_FLOAT,
                        );
                        if (is_float($value) && (0 <= $value && $value <= 99.9)) {
                            return $value;
                        }
                    } catch (Throwable $e) {
                    }
                    return null;
                },
            ],
        ];
    }

    /**
     * Attributes that take an array; every other attribute takes a scalar (or an uploaded file)
     */
    private const array ARRAY_ATTRIBUTES = [
        'agent_variables',
        'death_reasons',
        'events',
        'gears',
        'players',
        'splatnet_json',
    ];

    #[Override]
    public function rules(): array
    {
        return [
            [
                array_values(array_diff(array_keys($this->attributes), self::ARRAY_ATTRIBUTES)),
                NotArrayValidator::class,
            ],
            [['mode'], 'default',
                'value' => static function (self $model, string $attribute): ?string {
                    if (TypeHelper::isBlank($model->rule)) {
                        return null;
                    }
                    if (($rule = Rule2::findOne(['key' => $model->rule])) === null) {
                        return null;
                    }
                    if (count($rule->modes) !== 1) {
                        return null;
                    }
                    return $rule->modes[0]->key;
                },
            ],
            [['test'], 'in',
                'range' => ['no', 'validate', 'dry_run'],
            ],
            [['lobby'], 'exist',
                'targetClass' => Lobby2::class,
                'targetAttribute' => 'key',
            ],
            [['mode'], 'exist',
                'targetClass' => Mode2::class,
                'targetAttribute' => 'key',
            ],
            [['rule'], 'exist',
                'targetClass' => Rule2::class,
                'targetAttribute' => 'key',
            ],
            [['stage'], 'exist',
                'targetClass' => Map2::class,
                'targetAttribute' => 'key',
            ],
            [['weapon'], 'exist',
                'targetClass' => Weapon2::class,
                'targetAttribute' => 'key',
            ],
            [['level', 'level_after'], 'integer', 'min' => 1, 'max' => 99],
            [['star_rank'], 'integer'],
            [['rank', 'rank_after'], 'exist',
                'targetClass' => Rank2::class,
                'targetAttribute' => 'key',
            ],
            [['rank_exp', 'rank_exp_after'], 'integer', 'min' => 0, 'max' => 50],
            [['result'], 'boolean', 'trueValue' => 'win', 'falseValue' => 'lose'],
            [['knock_out'], 'boolean', 'trueValue' => 'yes', 'falseValue' => 'no'],
            [['rank_in_team'], 'integer', 'min' => 1, 'max' => 4],
            [['kill', 'death', 'max_kill_combo', 'max_kill_streak'], 'integer', 'min' => 0],
            [['kill_or_assist', 'special'], 'integer', 'min' => 0],
            [['start_at', 'end_at'], 'integer', 'min' => 0],
            [['agent'], 'string', 'max' => 64],
            [['agent_version'], 'string', 'max' => 255],
            [['agent', 'agent_version'], 'required',
                'when' => fn ($model, $attr): bool => TypeHelper::stringOrEmpty($this->agent) !== '' || TypeHelper::stringOrEmpty($this->agent_version) !== '',
            ],
            [['agent_custom'], 'string'],
            [['uuid'], 'string', 'max' => 64],
            [['automated'], 'boolean', 'trueValue' => 'yes', 'falseValue' => 'no'],
            [['automated'], 'filter',
                'filter' => function ($value): string {
                    if ($value === 'yes' || $value === 'no') {
                        return $value;
                    }
                    $agent = strtolower(TypeHelper::stringOrEmpty($this->agent));
                    if (in_array($agent, ['ikalog', 'squidtracks', 'splatnet2statink'], true)) {
                        return 'yes';
                    }
                    if (!TypeHelper::isBlankOrEmptyArray($this->splatnet_json)) {
                        try {
                            $json = is_string($this->splatnet_json)
                                ? Json::decode($this->splatnet_json)
                                : $this->splatnet_json;
                            if (is_array($json)) {
                                return isset($json['battle_number']) ? 'yes' : 'no';
                            } elseif ($json instanceof stdClass) {
                                return isset($json->battle_number) ? 'yes' : 'no';
                            }
                        } catch (Throwable $e) {
                        }
                    }
                    return 'no';
                },
            ],
            [['my_point'], 'integer', 'min' => 0],
            [['my_team_point', 'his_team_point'], 'integer', 'min' => 0],
            [['my_team_percent', 'his_team_percent'], 'number',
                'min' => 0.0,
                'max' => 100.0,
            ],
            [['my_team_count', 'his_team_count'], 'integer', 'min' => 0, 'max' => 100],
            [['species'], 'exist', 'skipOnError' => true,
                'targetClass' => Species2::class,
                'targetAttribute' => 'key',
            ],
            [['gender'], 'in', 'range' => ['boy', 'girl']],
            [['fest_title', 'fest_title_after'], 'string'],
            [['fest_title', 'fest_title_after'], 'exist', 'skipOnError' => true,
                'targetClass' => FestTitle::class,
                'targetAttribute' => 'key',
            ],
            [['fest_exp', 'fest_exp_after'], 'integer', 'min' => 0, 'max' => 999],
            [['my_team_fest_theme', 'his_team_fest_theme'], 'string'],
            [['my_team_nickname', 'his_team_nickname'], 'string'],
            [['clout', 'total_clout', 'total_clout_after'], 'integer', 'min' => 0],
            [['my_team_win_streak', 'his_team_win_streak'], 'integer', 'min' => 0],
            [['synergy_bonus'], 'number', 'min' => 1.0, 'max' => 9.9],
            [['special_battle'], 'string'],
            [['special_battle'], 'exist', 'skipOnError' => true,
                'targetClass' => SpecialBattle2::class,
                'targetAttribute' => 'key',
            ],
            [['gears'], 'validateGears'],
            [['players'], 'validatePlayers'],
            [['death_reasons'], 'validateDeathReasons'],
            [['events'], 'validateEvents'],
            [['link_url'], 'url'],
            [['note', 'private_note'], 'string'],
            [['note', 'private_note'], 'filter',
                'filter' => static function ($value): ?string {
                    $value = TypeHelper::stringOrEmpty($value);
                    $value = preg_replace('/\x0d\x0a|\x0d|\x0a/', "\n", $value)
                        ?? throw new RuntimeException(preg_last_error_msg());
                    $value = preg_replace('/(?:\x0d\x0a|\x0d|\x0a){3,}/', "\n\n", $value)
                        ?? throw new RuntimeException(preg_last_error_msg());
                    $value = trim($value);
                    return $value === '' ? null : $value;
                },
            ],
            [['agent_variables'], 'validateAgentVariables'],
            [['image_judge', 'image_result', 'image_gear'], 'safe'],
            [['image_judge', 'image_result', 'image_gear'], 'file',
                'maxSize' => 3 * 1024 * 1024,
                'when' => static fn (self $model, string $attr): bool => !is_string(ArrayHelper::getValue($model, $attr)),
            ],
            [['image_judge', 'image_result', 'image_gear'], 'validateImageFile',
                'when' => static fn (self $model, string $attr): bool => !is_string(ArrayHelper::getValue($model, $attr)),
            ],
            [['image_judge', 'image_result', 'image_gear'], 'validateImageString',
                'when' => static fn (self $model, string $attr): bool => is_string(ArrayHelper::getValue($model, $attr)),
            ],
            [['map'], 'safe'],
            [['splatnet_number'], 'integer', 'min' => 1],
            [['my_team_id', 'his_team_id'], 'string', 'max' => 16],
            [['splatnet_json'], 'validateJson'],
            [['estimate_gachi_power', 'my_team_estimate_league_point', 'his_team_estimate_league_point'], 'integer',
                'min' => 0,
            ],
            [['league_point'], 'number', 'min' => 0],
            [['fest_power'], 'number', 'min' => 0],
            [['my_team_estimate_fest_power', 'his_team_estimate_fest_power'], 'integer', 'min' => 0],
            [['x_power', 'x_power_after'], 'number', 'min' => 0],
            [['estimate_x_power'], 'integer', 'min' => 0],
            [['freshness'], 'number', 'min' => 0.0, 'max' => 99.9],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
        ];
    }

    public function getSameBattle(): ?Battle2
    {
        if (trim(TypeHelper::stringOrEmpty($this->uuid)) === '') {
            return null;
        }
        if (($user = Yii::$app->user->identity) === null) {
            return null;
        }
        $threshold = DateTimeHelper::utcNow()
            ->sub(new DateInterval(sprintf('PT%dS', static::SAME_BATTLE_THRESHOLD_TIME)));
        return Battle2::find()
            ->where(['and',
                [
                    'user_id' => $user->id,
                    'client_uuid' => Battle2::createClientUuid($this->uuid),
                ],
                ['>=', 'created_at', $threshold->format('Y-m-d H:i:sP')],
            ])
            ->limit(1)
            ->one();
    }

    public function getIsTest(): bool
    {
        $value = TypeHelper::stringOrEmpty($this->test);
        return $value !== '' && $value !== 'no';
    }

    public function setMap(mixed $key): self
    {
        $this->stage = $key;
        return $this;
    }

    public function getMap(): mixed
    {
        return $this->stage;
    }

    public function resolveStage(): ?Map2
    {
        if ($this->stage === null) {
            return null;
        }

        if (($map = Map2::findOne(['key' => TypeHelper::stringOrEmpty($this->stage)])) === null) {
            return null;
        }

        if ($map->key !== 'mystery') {
            return $map;
        }

        // ミステリーゾーンが指定されていれば、期間からどのレイアウトか特定できるかもしれない
        $time = !TypeHelper::isBlank($this->start_at)
            ? new DateTimeImmutable('@' . (int)TypeHelper::stringOrEmpty($this->start_at))
            : (!TypeHelper::isBlank($this->end_at)
                ? new DateTimeImmutable('@' . (int)TypeHelper::stringOrEmpty($this->end_at))->sub(new DateInterval('PT3M'))
                : new DateTimeImmutable()->sub(new DateInterval('PT3M15S'))
            );
        $mapping = ShiftyMap2::find()
            ->andWhere(vsprintf('(%s @> %d::integer)', [
                Yii::$app->db->quoteColumnName('period_range'),
                (int)floor($time->getTimestamp() / 7200),
            ]))
            ->limit(1)
            ->one();
        if ($mapping !== null) {
            return $mapping->map;
        }

        return $map;
    }

    public function toBattle(): Battle2
    {
        // The values are validated scalars, which convert as they are
        $intval = static fn (mixed $value): ?int => match (true) {
            $value === null => null,
            is_int($value), is_float($value), is_bool($value) => intval($value),
            default => intval(TypeHelper::stringOrEmpty($value), 10),
        };
        $floatval = static fn (mixed $value): ?float => match (true) {
            $value === null => null,
            is_int($value), is_float($value), is_bool($value) => floatval($value),
            default => floatval(TypeHelper::stringOrEmpty($value)),
        };
        $datetime = static function (mixed $value) use ($intval): ?string {
            $value = $intval($value);
            return $value === null ? null : DateTimeFormatter::unixTimeToString($value);
        };
        $key2id = static function (mixed $key, string $class): ?int {
            if ($key === null) {
                return null;
            }
            $obj = $class::findOne(['key' => $key]);
            return $obj instanceof ActiveRecord ? TypeHelper::intOrNull($obj->getAttribute('id')) : null;
        };
        $festTheme = static function (mixed $name): ?int {
            $name = trim(TypeHelper::stringOrEmpty($name));
            if ($name === '') {
                return null;
            }
            $theme = Splatfest2Theme::findOrCreate($name);
            return $theme !== null ? $theme->id : null;
        };
        $nickname = static function (mixed $name): ?int {
            $name = trim(TypeHelper::stringOrEmpty($name));
            if ($name === '') {
                return null;
            }
            $model = TeamNickname2::findOrCreate($name);
            return $model !== null ? $model->id : null;
        };
        $map = $this->resolveStage();
        if (($user = Yii::$app->user->identity) === null) {
            throw new RuntimeException('The user is not logged in');
        }

        $battle = Yii::createObject(['class' => Battle2::class]);
        $battle->user_id = $user->id;
        $battle->env_id = $user->env_id;
        $battle->client_uuid = TypeHelper::stringOrEmpty($this->uuid); // converted by Battle2 (empty: random UUID)
        $battle->splatnet_number = $intval($this->splatnet_number);
        $battle->lobby_id = $key2id($this->lobby, Lobby2::class);
        $battle->mode_id = $key2id($this->mode, Mode2::class);
        $battle->rule_id = $key2id($this->rule, Rule2::class);
        $battle->map_id = $map !== null ? $map->id : null;
        $battle->weapon_id = $key2id($this->weapon, Weapon2::class);
        $battle->is_win = match (TypeHelper::stringOrEmpty($this->result)) {
            'win' => true,
            'lose' => false,
            default => null,
        };
        $battle->is_knockout = match (TypeHelper::stringOrEmpty($this->knock_out)) {
            'yes' => true,
            'no' => false,
            default => null,
        };
        $battle->rank_in_team = $intval($this->rank_in_team);
        $battle->kill = $intval($this->kill);
        $battle->death = $intval($this->death);
        $battle->kill_or_assist = $intval($this->kill_or_assist);
        $battle->special = $intval($this->special);
        $battle->max_kill_combo = $intval($this->max_kill_combo);
        $battle->max_kill_streak = $intval($this->max_kill_streak);
        $battle->level = $intval($this->level);
        $battle->level_after = $intval($this->level_after);
        $battle->star_rank = $intval($this->star_rank);
        $battle->rank_id = $key2id($this->rank, Rank2::class);
        $battle->rank_exp = $intval($this->rank_exp);
        $battle->rank_after_id = $key2id($this->rank_after, Rank2::class);
        $battle->rank_after_exp = $intval($this->rank_exp_after);
        $battle->x_power = $floatval($this->x_power);
        $battle->x_power_after = $floatval($this->x_power_after);
        $battle->estimate_x_power = $intval($this->estimate_x_power);
        $battle->my_point = $intval($this->my_point);
        $battle->my_team_point = $intval($this->my_team_point);
        $battle->his_team_point = $intval($this->his_team_point);
        $battle->my_team_percent = $floatval($this->my_team_percent);
        $battle->his_team_percent = $floatval($this->his_team_percent);
        $battle->my_team_count = $intval($this->my_team_count);
        $battle->his_team_count = $intval($this->his_team_count);
        $battle->my_team_id = TypeHelper::stringOrNull($this->my_team_id);
        $battle->his_team_id = TypeHelper::stringOrNull($this->his_team_id);
        $battle->species_id = $key2id($this->species, Species2::class);
        $battle->gender_id = match (trim(TypeHelper::stringOrEmpty($this->gender))) {
            'boy' => 1,
            'girl' => 2,
            default => null,
        };
        $battle->fest_title_id = $key2id($this->fest_title, FestTitle::class);
        $battle->fest_exp = $intval($this->fest_exp);
        $battle->fest_title_after_id = $key2id($this->fest_title_after, FestTitle::class);
        $battle->fest_exp_after = $intval($this->fest_exp_after);
        $battle->fest_power = $floatval($this->fest_power);
        $battle->my_team_estimate_fest_power = $intval($this->my_team_estimate_fest_power);
        $battle->his_team_estimate_fest_power = $intval($this->his_team_estimate_fest_power);
        $battle->my_team_fest_theme_id = $festTheme($this->my_team_fest_theme);
        $battle->his_team_fest_theme_id = $festTheme($this->his_team_fest_theme);
        $battle->my_team_nickname_id = $nickname($this->my_team_nickname);
        $battle->his_team_nickname_id = $nickname($this->his_team_nickname);
        $battle->clout = $intval($this->clout);
        $battle->total_clout = $intval($this->total_clout);
        $battle->total_clout_after = $intval($this->total_clout_after);
        $battle->my_team_win_streak = $intval($this->my_team_win_streak);
        $battle->his_team_win_streak = $intval($this->his_team_win_streak);
        $battle->synergy_bonus = $floatval($this->synergy_bonus);
        $battle->special_battle_id = $key2id($this->special_battle, SpecialBattle2::class);
        $battle->estimate_gachi_power = $intval($this->estimate_gachi_power);
        $battle->my_team_estimate_league_point = $intval($this->my_team_estimate_league_point);
        $battle->his_team_estimate_league_point = $intval($this->his_team_estimate_league_point);
        $battle->league_point = $floatval($this->league_point);
        $battle->is_automated = ($this->automated === 'yes');
        $battle->link_url = TypeHelper::stringOrNull($this->link_url);
        $battle->note = TypeHelper::stringOrNull($this->note);
        $battle->private_note = TypeHelper::stringOrNull($this->private_note);
        $battle->freshness = $floatval($this->freshness);
        $battle->has_disconnect = $this->getHasDisconnect();
        $battle->agent_id = $this->getAgentId($this->agent, $this->agent_version);
        $battle->ua_custom = TypeHelper::stringOrNull($this->agent_custom);
        // The battles keep the JSON as a string in the jsonb column
        $battle->setAttribute(
            'ua_variables',
            !TypeHelper::isBlankOrEmptyArray($this->agent_variables)
                ? Json::encode(
                    $this->agent_variables,
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT,
                )
                : null,
        );
        $battle->start_at = $datetime($this->start_at);
        $battle->end_at = $datetime($this->end_at);
        $battle->use_for_entire = $this->getIsUsableForEntireStats();
        if (!TypeHelper::isBlankOrEmptyArray($this->gears)) {
            $battle->headgear_id = $this->processGear('headgear');
            $battle->clothing_id = $this->processGear('clothing');
            $battle->shoes_id = $this->processGear('shoes');
        }
        if ($this->getIsTest()) {
            $now = DateTimeHelper::utcNow()->format('Y-m-d H:i:sP');
            $battle->id = 0;
            foreach ($battle->attributes as $k => $v) {
                if ($v instanceof Now) {
                    Yii::configure($battle, [$k => $now]);
                }
            }
        }
        return $battle;
    }

    public function toEvents(Battle2 $battle): ?BattleEvents2
    {
        if (TypeHelper::isBlankOrEmptyArray($this->events)) {
            return null;
        }
        return Yii::createObject([
            'class' => BattleEvents2::class,
            'id' => $battle->id,
            'events' => Json::encode($this->events),
        ]);
    }

    /**
     * @return Generator<int, BattleDeathReason2, mixed, void>
     */
    public function toDeathReasons(Battle2 $battle): Generator
    {
        if (is_array($this->death_reasons) || $this->death_reasons instanceof stdClass) {
            $unknownCount = 0;
            foreach ((array)$this->death_reasons as $key => $count) {
                $reason = DeathReason2::findOne(['key' => $key]);
                // The counts are read as validateDeathReasons() checked them (true is 1)
                if ($key === 'unknown' || $reason === null) {
                    $unknownCount += (int)filter_var($count, FILTER_VALIDATE_INT);
                } else {
                    yield Yii::createObject([
                        'class' => BattleDeathReason2::class,
                        'battle_id' => $battle->id,
                        'reason_id' => $reason->id,
                        'count' => (int)filter_var($count, FILTER_VALIDATE_INT),
                    ]);
                }
            }
            if ($unknownCount > 0) {
                $reason = DeathReason2::findOne(['key' => 'unknown']);
                if ($reason !== null) {
                    yield Yii::createObject([
                        'class' => BattleDeathReason2::class,
                        'battle_id' => $battle->id,
                        'reason_id' => $reason->id,
                        'count' => $unknownCount,
                    ]);
                }
            }
        }
    }

    public function toSplatnetJson(Battle2 $battle): ?Battle2Splatnet
    {
        if (TypeHelper::isBlankOrEmptyArray($this->splatnet_json)) {
            return null;
        }
        $splatnet = new Battle2Splatnet(['id' => $battle->id]);
        // Validated as a JSON string, and turned into an object after the validation
        $splatnet->setAttribute('json', Json::encode($this->splatnet_json));
        return $splatnet;
    }

    /**
     * @return Generator<int, BattlePlayer2, mixed, void>
     */
    public function toPlayers(Battle2 $battle): Generator
    {
        if (is_array($this->players) && $this->players !== []) {
            foreach ($this->players as $form) {
                if (!$form instanceof PostBattlePlayerForm) {
                    throw new LogicException('Logic error: assert: instanceof PostBattlePlayerForm');
                }

                $weapon = TypeHelper::isBlank($form->weapon)
                    ? null
                    : Weapon2::findOne(['key' => $form->weapon]);

                $rank = TypeHelper::isBlank($form->rank)
                    ? null
                    : Rank2::findOne(['key' => $form->rank]);

                $species = TypeHelper::isBlank($form->species)
                    ? null
                    : Species2::findOne(['key' => $form->species]);

                $gender = match ($form->gender) {
                    'boy' => 1,
                    'girl' => 2,
                    default => null,
                };

                $festTitle = TypeHelper::isBlank($form->fest_title)
                    ? null
                    : FestTitle::findOne(['key' => $form->fest_title]);

                $top500 = match (trim(TypeHelper::stringOrEmpty($form->top_500))) {
                    'yes' => true,
                    'no' => false,
                    default => null,
                };

                yield Yii::createObject([
                    'class' => BattlePlayer2::class,
                    'battle_id' => $battle->id,
                    'is_my_team' => $form->team === 'my',
                    'is_me' => $form->is_me === 'yes',
                    'weapon_id' => $weapon->id ?? null,
                    'level' => $form->level,
                    'star_rank' => $form->star_rank,
                    'rank_id' => $rank->id ?? null,
                    'rank_in_team' => $form->rank_in_team,
                    'kill' => $form->kill,
                    'death' => $form->death,
                    'kill_or_assist' => $form->kill_or_assist,
                    'special' => $form->special,
                    'point' => $form->point,
                    'my_kill' => $form->my_kill,
                    'name' => $form->name,
                    'species_id' => $species->id ?? null,
                    'gender_id' => $gender,
                    'fest_title_id' => $festTitle->id ?? null,
                    'splatnet_id' => $form->splatnet_id,
                    'top_500' => $top500,
                ]);
            }
        }
    }

    public function toImageJudge(Battle2 $battle): ?BattleImage2
    {
        return $this->toImage($battle, BattleImageType::ID_JUDGE, 'image_judge');
    }

    public function toImageResult(Battle2 $battle): ?BattleImage2
    {
        return $this->toImage($battle, BattleImageType::ID_RESULT, 'image_result');
    }

    public function toImageGear(Battle2 $battle): ?BattleImage2
    {
        return $this->toImage($battle, BattleImageType::ID_GEAR, 'image_gear');
    }

    /**
     * @param 'image_judge'|'image_result'|'image_gear' $attr
     */
    protected function toImage(Battle2 $battle, int $imageTypeId, string $attr): ?BattleImage2
    {
        if ($this->getIsTest()) {
            return null;
        }
        if (!$this->$attr instanceof UploadedFile && TypeHelper::isBlank($this->$attr)) {
            return null;
        }
        return Yii::createObject([
            'class' => BattleImage2::class,
            'battle_id' => $battle->id,
            'type_id' => $imageTypeId,
            'filename' => BattleImage2::generateFilename(),
            'bucket_id' => 1,
        ]);
    }

    public function estimateAutomatedAgent(): void
    {
        if ($this->hasErrors()) {
            return;
        }
        if ($this->automated === 'yes' || $this->automated === 'no') {
            return;
        }

        $this->automated = 'no';
        if (!TypeHelper::isBlank($this->agent)) {
            $attr = AgentAttribute::findOne(['name' => TypeHelper::stringOrEmpty($this->agent)]);
            if ($attr !== null && $attr->is_automated) {
                $this->automated = 'yes';
            }
        }
    }

    protected function processGear(string $key): ?int
    {
        if ($this->getIsTest() || !($this->gears instanceof PostGearsForm)) {
            return null;
        }

        $gearForm = ArrayHelper::getValue($this->gears, $key);
        if (!($gearForm instanceof BaseGearForm)) {
            return null;
        }

        $gearModel = $gearForm->getGearModel(); // may null
        $primaryAbility = !TypeHelper::isBlank($gearForm->primary_ability)
            ? Ability2::findOne(['key' => $gearForm->primary_ability])
            : null;
        $secondaryAbilityIdList = [];
        if (is_array($gearForm->secondary_abilities)) {
            foreach ($gearForm->secondary_abilities as $aKey) {
                if (TypeHelper::isBlank($aKey)) {
                    $secondaryAbilityIdList[] = null;
                } else {
                    if (($a = Ability2::findOne(['key' => $aKey])) !== null) {
                        $secondaryAbilityIdList[] = (int)$a->id;
                    }
                }
            }
        }
        $fingerPrint = GearConfiguration2::generateFingerPrint(
            $gearModel !== null ? $gearModel->id : null,
            $primaryAbility !== null ? $primaryAbility->id : null,
            $secondaryAbilityIdList,
        );

        $lock = CriticalSection::lock(__METHOD__, 60);
        try {
            $config = GearConfiguration2::findOne(['finger_print' => $fingerPrint]);
            if ($config === null) {
                $config = Yii::createObject([
                    'class' => GearConfiguration2::class,
                    'finger_print' => $fingerPrint,
                    'gear_id' => $gearModel !== null ? $gearModel->id : null,
                    'primary_ability_id' => $primaryAbility !== null ? $primaryAbility->id : null,
                ]);
                if (!$config->save()) {
                    throw new RuntimeException('Could not save gear_counfiguration2');
                }

                foreach ($secondaryAbilityIdList as $aId) {
                    $sub = Yii::createObject([
                        'class' => GearConfigurationSecondary2::class,
                        'config_id' => $config->id,
                        'ability_id' => $aId,
                    ]);
                    if (!$sub->save()) {
                        throw new RuntimeException('Could not save gear_configuration_secondary2');
                    }
                }
            }

            return (int)$config->id;
        } finally {
            unset($lock);
        }
    }

    public function getIsUsableForEntireStats(): bool
    {
        if ($this->automated !== 'yes') {
            return false;
        }

        $startAt = filter_var($this->start_at, FILTER_VALIDATE_INT);
        if ($startAt === false) {
            return false;
        }
        return $startAt >= DateTimeHelper::requestTime() - 86400;
    }

    public function getCriticalSectionName(): string
    {
        if (($user = Yii::$app->user->identity) === null) {
            throw new RuntimeException('The user is not logged in');
        }

        $values = [
            'class' => self::class,
            'version' => 2,
            'user' => $user->id,
        ];
        asort($values);
        return rtrim(
            base64_encode(
                hash_hmac(
                    'sha256',
                    http_build_query($values, '', '&'),
                    Yii::getAlias('@app'),
                    true,
                ),
            ),
            '=',
        );
    }

    /**
     * @return Resource<string>|false
     */
    #[NoDiscard('the returned Resource undoes its work when it is dropped')]
    public function acquireLock(int $timeout = 60): Resource|false
    {
        try {
            return CriticalSection::lock($this->getCriticalSectionName(), $timeout);
        } catch (RuntimeException $e) {
            return false;
        }
    }

    public function validateEvents(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }

        $events = ArrayHelper::getValue($this, $attribute);
        if (!is_array($events)) {
            if (TypeHelper::isBlank($events)) {
                Yii::configure($this, [$attribute => null]);
            } else {
                $this->addError($attribute, "{$attribute} must be an array.");
            }
            return;
        }

        if (count($events) === 0) {
            return;
        }

        $newValues = [];
        foreach ($events as $value) {
            if (is_array($value)) {
                $value = (object)$value;
            }
            if (!is_object($value) || !isset($value->at) || !isset($value->type)) {
                continue;
            }
            $value->at = filter_var($value->at, FILTER_VALIDATE_FLOAT);
            if ($value->at === false) {
                continue;
            }
            $newValues[] = $value;
        }
        usort($newValues, static fn ($a, $b): int => $a->at <=> $b->at);
        Yii::configure($this, [$attribute => $newValues]);
    }

    public function validateAgentVariables(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }
        $value = ArrayHelper::getValue($this, $attribute);
        if (TypeHelper::isBlank($value)) {
            Yii::configure($this, [$attribute => null]);
            return;
        }
        if (is_array($value)) {
            if (count($value) === 0) {
                Yii::configure($this, [$attribute => null]);
                return;
            }
            $value = (object)$value;
        }
        if (is_object($value) && ($value instanceof stdClass)) {
            $newValue = new stdClass();
            foreach (get_object_vars($value) as $k => $v) {
                $k = (string)$k;
                if (!mb_check_encoding($k, 'UTF-8')) {
                    $this->addError($attribute, 'Invalid UTF-8 sequence in KEY');
                    return;
                }
                if (!is_string($v)) {
                    if (is_int($v) || is_float($v)) {
                        $v = (string)$v;
                    } elseif (is_bool($v)) {
                        $v = $v ? 'true' : 'false';
                    } elseif ($v instanceof Stringable) {
                        $v = (string)$v;
                    } else {
                        try {
                            $v = Json::encode($v);
                        } catch (InvalidArgumentException) {
                            $this->addError($attribute, 'Invalid UTF-8 sequence in VALUE (key=' . $k . ')');
                            return;
                        }
                    }
                }
                if (!mb_check_encoding($v, 'UTF-8')) {
                    $this->addError($attribute, 'Invalid UTF-8 sequence in VALUE (key=' . $k . ')');
                    return;
                }
                $newValue->$k = $v;
            }
            Yii::configure($this, [$attribute => $newValue]);
        } else {
            $this->addError($attribute, 'Invalid format: ' . $attribute);
        }
    }

    public function validateGears(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }

        $form = new PostGearsForm();
        $input = ArrayHelper::getValue($this, $attribute);
        $form->load(is_array($input) ? $input : [], '');
        if (!$form->validate()) {
            foreach ($form->getErrors() as $key => $values) {
                foreach ($values as $value) {
                    $this->addError($attribute, "{$key}::{$value}");
                }
            }
            return;
        }
        Yii::configure($this, [$attribute => $form]);
    }

    public function validatePlayers(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }

        $value = ArrayHelper::getValue($this, $attribute);
        if (!is_array($value)) {
            $this->addError($attribute, "{$attribute} must be an array.");
            return;
        }

        if (count($value) === 0) {
            return;
        }

        if (count($value) < 2 || count($value) > 8) {
            $this->addError($attribute, "{$attribute} must be contain 2-8 elements.");
            return;
        }

        $newValues = [];
        foreach ($value as $i => $oldValue) {
            $newValue = Yii::createObject(['class' => PostBattlePlayerForm::class]);
            // setAttributes() ignores a non-array value and keys that are not attribute names
            $newValue->attributes = is_array($oldValue)
                ? array_filter($oldValue, is_string(...), ARRAY_FILTER_USE_KEY)
                : [];
            if (!$newValue->validate()) {
                $this->addError("{$attribute}.{$i}", $newValue->getErrors());
            }
            $newValues[] = $newValue;
        }
        Yii::configure($this, [$attribute => $newValues]);
    }

    public function validateDeathReasons(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }
        $value = ArrayHelper::getValue($this, $attribute);
        if (TypeHelper::isBlank($value)) {
            Yii::configure($this, [$attribute => []]);
            return;
        }
        if (!is_array($value) && !$value instanceof stdClass) {
            $this->addError($attribute, "{$attribute} should be a map.");
            return;
        }
        foreach ((array)$value as $k => $v) {
            $tmp = filter_var($v, FILTER_VALIDATE_INT);
            if ($tmp === false || $tmp < 1 || $tmp > 99) {
                $this->addError(
                    $attribute,
                    is_scalar($v)
                        ? "Value of {$attribute}[{$k}] (= {$v}) looks broken."
                        : "Value of {$attribute}[{$k}] looks broken.",
                );
            }
        }
    }

    public function validateImageFile(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }
        $value = ArrayHelper::getValue($this, $attribute);
        if (!($value instanceof UploadedFile)) {
            // 先に file バリデータを通すのでここは絶対通らないはず
            $this->addError($attribute, '[BUG?] $attributes is not an instance of UploadedFile');
            return;
        }
        $this->validateImageStringImpl(
            file_get_contents($value->tempName, false, null),
            $attribute,
        );
    }

    public function validateImageString(string $attribute, mixed $params): void
    {
        $value = ArrayHelper::getValue($this, $attribute);
        $this->validateImageStringImpl(is_string($value) ? $value : false, $attribute);
    }

    private function validateImageStringImpl(string|false $binary, string $attribute): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- broken image data warns; the result tells it
        if ($binary === false || @imagecreatefromstring($binary) === false) {
            $this->addError($attribute, 'Could not decode binary that contained an image data.');
            return;
        }
    }

    public function validateJson(string $attr, mixed $params): void
    {
        if ($this->hasErrors($attr)) {
            return;
        }

        $input = ArrayHelper::getValue($this, $attr);
        if (is_string($input)) {
            try {
                $value = Json::decode($input);
                Yii::configure($this, [$attr => $value]);
            } catch (InvalidArgumentException $e) {
                $this->addError($attr, TypeHelper::string(Json::$jsonErrorMessages['JSON_ERROR_STATE_MISMATCH']));
            }
        }
    }

    private function getAgentId(mixed $name, mixed $version): ?int
    {
        $name = trim(TypeHelper::stringOrEmpty($name));
        $version = trim(TypeHelper::stringOrEmpty($version));
        if ($name === '' || $version === '') {
            return null;
        }
        $model = Agent::findOne([
            'name' => $name,
            'version' => $version,
        ]);
        if ($model !== null) {
            return (int)$model->id;
        }
        $model = Yii::createObject([
            'class' => Agent::class,
            'name' => $name,
            'version' => $version,
        ]);
        if (!$model->save()) {
            return null;
        }
        return (int)$model->id;
    }

    private function getHasDisconnect(): bool
    {
        if (is_array($this->players) && $this->players !== []) {
            foreach ($this->players as $form) {
                if (
                    $form instanceof PostBattlePlayerForm &&
                    $form->point < 1 &&
                    !TypeHelper::isBlank($form->point)
                ) {
                    return true;
                }
            }
        }
        return false;
    }
}
