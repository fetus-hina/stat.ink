<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use DateInterval;
use DateTimeImmutable;
use Generator;
use LogicException;
use NoDiscard;
use Override;
use RuntimeException;
use Stringable;
use Yii;
use app\components\helpers\CriticalSection;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\Resource;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\Now;
use app\components\validators\NotArrayValidator;
use app\models\Ability;
use app\models\AgentAttribute;
use app\models\Battle;
use app\models\BattleDeathReason;
use app\models\BattleEvents;
use app\models\BattleImage;
use app\models\BattleImageType;
use app\models\BattlePlayer;
use app\models\DeathReason;
use app\models\FestTitle;
use app\models\GearConfiguration;
use app\models\GearConfigurationSecondary;
use app\models\IkalogRequirement;
use app\models\Lobby;
use app\models\Map;
use app\models\Rank;
use app\models\Rule;
use app\models\SplatoonVersion;
use app\models\User;
use app\models\Weapon;
use stdClass;
use yii\base\Model;
use yii\helpers\ArrayHelper;
use yii\web\UploadedFile;

use function array_diff;
use function array_keys;
use function array_map;
use function array_values;
use function base64_encode;
use function count;
use function explode;
use function file_get_contents;
use function filter_var;
use function get_object_vars;
use function hash_hmac;
use function imagecreatefromstring;
use function implode;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_object;
use function is_scalar;
use function is_string;
use function json_encode;
use function ltrim;
use function mb_check_encoding;
use function preg_last_error_msg;
use function preg_match;
use function preg_replace;
use function rtrim;
use function sprintf;
use function strtolower;
use function substr;
use function trim;
use function usort;
use function version_compare;

use const FILTER_VALIDATE_FLOAT;
use const FILTER_VALIDATE_INT;
use const JSON_FORCE_OBJECT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const SORT_DESC;

/**
 * @property-read bool $isTest
 * @property-read User|null $user
 */
final class PostBattleForm extends Model
{
    public const int SAME_BATTLE_THRESHOLD_TIME = 86400;

    private const array ARRAY_ATTRIBUTES = [
        'agent_variables',
        'death_reasons',
        'events',
        'gears',
        'his_team_color',
        'my_team_color',
        'players',
    ];

    // API
    public mixed $apikey = null;
    public mixed $test = null;
    // common
    public mixed $lobby = null;
    public mixed $rule = null;
    public mixed $map = null;
    public mixed $weapon = null;
    public mixed $rank = null;
    public mixed $rank_after = null;
    public mixed $rank_exp = null;
    public mixed $rank_exp_after = null;
    public mixed $level = null;
    public mixed $level_after = null;
    public mixed $cash = null;
    public mixed $cash_after = null;
    public mixed $result = null;
    public mixed $rank_in_team = null;
    public mixed $kill = null;
    public mixed $death = null;
    public mixed $death_reasons = null;
    public mixed $gender = null;
    public mixed $fest_title = null;
    public mixed $fest_title_after = null;
    public mixed $fest_exp = null;
    public mixed $fest_exp_after = null;
    public mixed $fest_power = null;
    public mixed $my_team_power = null;
    public mixed $his_team_power = null;
    public mixed $my_team_color = null;
    public mixed $his_team_color = null;
    /** @var UploadedFile|string|null */
    public mixed $image_judge = null;
    /** @var UploadedFile|string|null */
    public mixed $image_result = null;
    /** @var UploadedFile|string|null */
    public mixed $image_gear = null;
    public mixed $start_at = null;
    public mixed $end_at = null;
    public mixed $my_point = null;
    public mixed $my_team_final_point = null;
    public mixed $his_team_final_point = null;
    public mixed $my_team_final_percent = null;
    public mixed $his_team_final_percent = null;
    public mixed $knock_out = null;
    public mixed $my_team_count = null;
    public mixed $his_team_count = null;
    public mixed $players = null;
    public mixed $gears = null;
    public mixed $events = null;
    public mixed $automated = null;
    public mixed $link_url = null;
    public mixed $note = null;
    public mixed $private_note = null;
    public mixed $agent = null;
    public mixed $agent_version = null;
    public mixed $agent_custom = null;
    public mixed $agent_variables = null;
    public mixed $agent_game_version = null;
    public mixed $agent_game_version_date = null;
    public mixed $uuid = null;
    public mixed $max_kill_combo = null;
    public mixed $max_kill_streak = null;

    #[Override]
    public function rules(): array
    {
        return [
            [
                array_values(array_diff(array_keys($this->attributes), self::ARRAY_ATTRIBUTES)),
                NotArrayValidator::class,
            ],
            [['apikey'], 'required'],
            [['apikey'], 'exist',
                'targetClass' => User::class,
                'targetAttribute' => 'api_key',
            ],
            [['test'], 'in', 'range' => ['validate', 'dry_run']],
            [['lobby'], 'exist',
                'targetClass' => Lobby::class,
                'targetAttribute' => 'key',
            ],
            [['rule'], 'exist',
                'targetClass' => Rule::class,
                'targetAttribute' => 'key',
            ],
            [['map'], 'exist',
                'targetClass' => Map::class,
                'targetAttribute' => 'key',
            ],
            [['weapon'], 'exist',
                'targetClass' => Weapon::class,
                'targetAttribute' => 'key',
            ],
            [['rank', 'rank_after'], 'exist',
                'targetClass' => Rank::class,
                'targetAttribute' => 'key',
            ],
            [['rank_exp', 'rank_exp_after'], 'integer', 'min' => 0, 'max' => 99],
            [['level', 'level_after'], 'integer', 'min' => 1, 'max' => 50],
            [['result'], 'boolean', 'trueValue' => 'win', 'falseValue' => 'lose'],
            [['cash', 'cash_after'], 'integer', 'min' => 0, 'max' => 9999999],
            [['rank_in_team'], 'integer', 'min' => 1, 'max' => 4],
            [['kill', 'death'], 'integer', 'min' => 0],
            [['death_reasons'], 'validateDeathReasons'],
            [['gender'], 'in', 'range' => [ 'boy', 'girl']],
            [['fest_title', 'fest_title_after'], 'filter', 'filter' => 'strtolower'],
            // Workaround for https://github.com/hasegaw/IkaLog/commit/c9500c3b54ffe70ba97d49b4167e19c95fee1194
            // And compatibility for https://github.com/fetus-hina/stat.ink/issues/44
            [['fest_title', 'fest_title_after'], 'filter',
                'filter' => static fn ($a): mixed => match ($a) {
                    'campion' => 'champion',
                    'friend' => 'fiend',
                    default => $a,
                },
            ],
            [['fest_title', 'fest_title_after'], 'exist',
                'targetClass' => FestTitle::class,
                'targetAttribute' => 'key',
            ],
            [['fest_exp', 'fest_exp_after'], 'integer', 'min' => 0, 'max' => 99],
            [['my_team_power', 'his_team_power', 'fest_power'], 'integer'],
            [['my_team_color', 'his_team_color'], 'validateTeamColor'],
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
            [['start_at', 'end_at'], 'integer'],
            [['agent'], 'string', 'max' => 64],
            [['agent_version'], 'string', 'max' => 255],
            [['agent', 'agent_version'], 'required',
                'when' => fn ($model, $attr): bool => TypeHelper::stringOrEmpty($this->agent) !== '' ||
                    TypeHelper::stringOrEmpty($this->agent_version) !== '',
            ],
            [['agent_custom'], 'string'],
            [['agent', 'agent_version', 'agent_custom'], 'validateStrictUTF8'],
            [['uuid'], 'string', 'max' => 64],
            [['automated'], 'boolean', 'trueValue' => 'yes', 'falseValue' => 'no'],
            [['automated'], 'estimateAutomatedAgent', 'skipOnEmpty' => false],
            [['my_point'], 'integer', 'min' => 0],
            [['my_team_final_point', 'his_team_final_point'], 'integer', 'min' => 0],
            [['my_team_final_percent', 'his_team_final_percent'], 'number',
                'min' => 0.0, 'max' => 100.0,
            ],
            [['knock_out'], 'boolean', 'trueValue' => 'yes', 'falseValue' => 'no'],
            [['my_team_count', 'his_team_count'], 'integer', 'min' => 0, 'max' => 100],
            [['link_url'], 'url'],
            [['note', 'private_note'], 'string'],
            [['note', 'private_note'], 'filter', 'filter' => static function (mixed $value): ?string {
                $value = TypeHelper::stringOrEmpty($value);
                $value = preg_replace('/\x0d\x0a|\x0d|\x0a/', "\n", $value)
                    ?? throw new RuntimeException(preg_last_error_msg());
                $value = preg_replace('/(?:\x0d\x0a|\x0d|\x0a){3,}/', "\n\n", $value)
                    ?? throw new RuntimeException(preg_last_error_msg());
                $value = trim($value);
                return $value === '' ? null : $value;
            },
            ],
            [['players'], 'validatePlayers'],
            [['gears'], 'validateGears'],
            [['events'], 'validateEvents'],
            [['agent_variables'], 'validateAgentVariables'],
            [['agent_game_version'], 'validateAndFixAgentGameVersion'],
            [['agent_game_version_date'], 'validateAndFixAgentGameVersionDate'],
            [['max_kill_combo', 'max_kill_streak'], 'integer', 'min' => 0],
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

    public function getSameBattle(): ?Battle
    {
        if (trim(TypeHelper::stringOrEmpty($this->uuid)) === '') {
            return null;
        }
        if (($user = $this->getUser()) === null) {
            return null;
        }
        $threshold = DateTimeHelper::utcNow()
            ->sub(new DateInterval(sprintf('PT%dS', static::SAME_BATTLE_THRESHOLD_TIME)));
        return Battle::find()
            ->where(['and',
                [
                    'user_id' => $user->id,
                    'client_uuid' => $this->uuid,
                ],
                ['>=', 'at', $threshold->format('Y-m-d H:i:sP')],
            ])
            ->orderBy(['{{battle}}.[[id]]' => SORT_DESC])
            ->limit(1)
            ->one();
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
            $newValue = new PostBattlePlayerForm();
            $newValue->attributes = InputValueHelper::attributesOf($oldValue);
            if (!$newValue->validate()) {
                $this->addError("{$attribute}.{$i}", $newValue->getErrors());
            }
            $newValues[] = $newValue;
        }
        Yii::configure($this, [$attribute => $newValues]);
    }

    public function validateGears(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }

        $form = new PostGearsForm();
        $form->load(InputValueHelper::attributesOf(ArrayHelper::getValue($this, $attribute)), '');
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

    public function validateEvents(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }

        $input = ArrayHelper::getValue($this, $attribute);
        if (!is_array($input)) {
            $this->addError($attribute, "{$attribute} must be an array.");
            return;
        }

        if (count($input) === 0) {
            return;
        }

        $newValues = [];
        foreach ($input as $value) {
            if (is_array($value)) {
                $value = (object)$value;
            }
            if (!$value instanceof stdClass || !isset($value->at) || !isset($value->type)) {
                continue;
            }
            $value->at = filter_var($value->at, FILTER_VALIDATE_FLOAT);
            if ($value->at === false) {
                continue;
            }
            $newValues[] = $value;
        }
        usort($newValues, static fn (stdClass $a, stdClass $b): int => $a->at <=> $b->at);
        Yii::configure($this, [$attribute => $newValues]);
    }

    public function validateTeamColor(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }
        $value = ArrayHelper::getValue($this, $attribute);
        if (!is_array($value)) {
            $this->addError($attribute, "{$attribute} must be a map.");
            return;
        }
        $subForm = new TeamColorForm();
        $subForm->attributes = InputValueHelper::attributesOf($value);
        if (!$subForm->validate()) {
            foreach ($subForm->getErrors() as $k => $v) {
                foreach ($v as $v2) {
                    $this->addError($attribute, "{$k}: {$v2}");
                }
            }
            return;
        }
        Yii::configure($this, [$attribute => $subForm->attributes]);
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

    public function validateStrictUTF8(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }

        if (mb_check_encoding(TypeHelper::stringOrEmpty(ArrayHelper::getValue($this, $attribute)), 'UTF-8')) {
            return;
        }

        $this->addError($attribute, 'Invalid UTF-8 sequence given.');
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
                        $v = json_encode($v);
                        if ($v === false) {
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

    public function validateAndFixAgentGameVersion(string $attr, mixed $params): void
    {
        if ($this->hasErrors($attr)) {
            return;
        }

        $value = ArrayHelper::getValue($this, $attr);
        if (is_string($value)) {
            if (preg_match('/^v?([0-9.]+)/', trim($value), $match) === 1) {
                $version = SplatoonVersion::find()
                    ->andWhere(['or',
                        ['tag' => $match[1]],
                        ['name' => $match[1]],
                    ])
                    ->one();
                if ($version !== null) {
                    Yii::configure($this, [$attr => $version->tag]);
                    return;
                }
            }
        }
        Yii::configure($this, [$attr => null]);
    }

    public function validateAndFixAgentGameVersionDate(string $attr, mixed $params): void
    {
        if ($this->hasErrors($attr)) {
            return;
        }

        $value = ArrayHelper::getValue($this, $attr);
        if (is_string($value)) {
            $value = trim($value);
            if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1) {
                return;
            }
        }
        Yii::configure($this, [$attr => null]);
    }

    public function getUser(): ?User
    {
        return User::findOne(['api_key' => $this->apikey]);
    }

    public function getIsTest(): bool
    {
        return !TypeHelper::isBlank($this->test);
    }

    public function toBattle(): Battle
    {
        if (($user = $this->getUser()) === null) {
            throw new RuntimeException('The user is not found');
        }

        $o = new Battle();
        $o->user_id = $user->id;
        $o->env_id = $user->env_id;
        $o->lobby_id = !TypeHelper::isBlank($this->lobby)
            ? TypeHelper::instanceOf(Lobby::findOne(['key' => $this->lobby]), Lobby::class)->id
            : null;
        $o->rule_id = !TypeHelper::isBlank($this->rule)
            ? TypeHelper::instanceOf(Rule::findOne(['key' => $this->rule]), Rule::class)->id
            : null;
        $o->map_id = !TypeHelper::isBlank($this->map) ? TypeHelper::instanceOf(Map::findOne(['key' => $this->map]), Map::class)->id : null;
        $o->weapon_id = !TypeHelper::isBlank($this->weapon)
            ? TypeHelper::instanceOf(Weapon::findOne(['key' => $this->weapon]), Weapon::class)->id
            : null;
        $o->level = !TypeHelper::isBlank($this->level) ? (int)TypeHelper::stringOrEmpty($this->level) : null;
        $o->level_after = !TypeHelper::isBlank($this->level_after) ? (int)TypeHelper::stringOrEmpty($this->level_after) : null;
        $o->rank_id = !TypeHelper::isBlank($this->rank)
            ? TypeHelper::instanceOf(Rank::findOne(['key' => $this->rank]), Rank::class)->id
            : null;
        $o->rank_after_id = !TypeHelper::isBlank($this->rank_after)
            ? TypeHelper::instanceOf(Rank::findOne(['key' => $this->rank_after]), Rank::class)->id
            : null;
        $o->rank_exp = InputValueHelper::optionalInt($this->rank_exp);
        $o->rank_exp_after = InputValueHelper::optionalInt($this->rank_exp_after);
        $o->cash = InputValueHelper::optionalInt($this->cash);
        $o->cash_after = InputValueHelper::optionalInt($this->cash_after);
        $o->is_win = $this->result === 'win' ? true : ($this->result === 'lose' ? false : null);
        $o->rank_in_team = !TypeHelper::isBlank($this->rank_in_team) ? (int)TypeHelper::stringOrEmpty($this->rank_in_team) : null;
        $o->kill = InputValueHelper::optionalInt($this->kill);
        $o->death = InputValueHelper::optionalInt($this->death);
        $o->gender_id = $this->gender === 'boy' ? 1 : ($this->gender === 'girl' ? 2 : null);
        $o->fest_title_id = !TypeHelper::isBlank($this->fest_title)
            ? TypeHelper::instanceOf(FestTitle::findOne(['key' => $this->fest_title]), FestTitle::class)->id
            : null;
        $o->fest_title_after_id = !TypeHelper::isBlank($this->fest_title_after)
            ? TypeHelper::instanceOf(FestTitle::findOne(['key' => $this->fest_title_after]), FestTitle::class)->id
            : null;
        $o->fest_exp = InputValueHelper::optionalInt($this->fest_exp);
        $o->fest_exp_after = InputValueHelper::optionalInt($this->fest_exp_after);
        $o->fest_power = InputValueHelper::optionalInt($this->fest_power);
        $o->my_team_power = InputValueHelper::optionalInt($this->my_team_power);
        $o->his_team_power = InputValueHelper::optionalInt($this->his_team_power);
        $o->my_team_color_hue = InputValueHelper::teamColorHue($this->my_team_color);
        $o->my_team_color_rgb = InputValueHelper::teamColorRgb($this->my_team_color);
        $o->his_team_color_hue = InputValueHelper::teamColorHue($this->his_team_color);
        $o->his_team_color_rgb = InputValueHelper::teamColorRgb($this->his_team_color);
        $o->start_at = !TypeHelper::isBlank($this->start_at)
            ? DateTimeImmutable::createFromTimestamp((int)TypeHelper::stringOrEmpty($this->start_at))->format('Y-m-d H:i:sP')
            : null;
        $o->end_at = !TypeHelper::isBlank($this->end_at)
            ? DateTimeImmutable::createFromTimestamp((int)TypeHelper::stringOrEmpty($this->end_at))->format('Y-m-d H:i:sP')
            : new Now();
        $o->agent_id = null;
        $o->ua_custom = InputValueHelper::optionalString($this->agent_custom);
        // ua_variables of Splatoon 1 holds a JSON string in the jsonb column, which the readers decode
        $o->setAttribute(
            'ua_variables',
            !TypeHelper::isBlankOrEmptyArray($this->agent_variables)
                ? json_encode($this->agent_variables, JSON_FORCE_OBJECT | JSON_THROW_ON_ERROR)
                : null,
        );
        $o->agent_game_version_id = !TypeHelper::isBlank($this->agent_game_version)
            ? (SplatoonVersion::findOne(['tag' => $this->agent_game_version])->id ?? null)
            : null;
        $o->agent_game_version_date = !TypeHelper::isBlank($this->agent_game_version_date)
            ? TypeHelper::stringOrNull($this->agent_game_version_date)
            : null;
        $o->client_uuid = InputValueHelper::optionalString($this->uuid);
        $o->at = new Now();
        $o->is_automated = ($this->automated === 'yes');
        $o->link_url = InputValueHelper::optionalString($this->link_url);
        $o->note = TypeHelper::stringOrNull($this->note);
        $o->private_note = TypeHelper::stringOrNull($this->private_note);

        $o->my_point = InputValueHelper::optionalInt($this->my_point);
        $o->my_team_final_point = InputValueHelper::optionalInt($this->my_team_final_point);
        $o->his_team_final_point = InputValueHelper::optionalInt($this->his_team_final_point);
        $o->my_team_final_percent = InputValueHelper::optionalPercent($this->my_team_final_percent);
        $o->his_team_final_percent = InputValueHelper::optionalPercent($this->his_team_final_percent);
        $o->is_knock_out = $this->knock_out === 'yes' ? true : ($this->knock_out === 'no' ? false : null);
        $o->my_team_count = InputValueHelper::optionalInt($this->my_team_count);
        $o->his_team_count = InputValueHelper::optionalInt($this->his_team_count);
        $o->max_kill_combo = InputValueHelper::optionalInt($this->max_kill_combo);
        $o->max_kill_streak = InputValueHelper::optionalInt($this->max_kill_streak);

        $o->use_for_entire = $this->getIsUsableForEntireStats();

        if (!TypeHelper::isBlankOrEmptyArray($this->gears)) {
            $o->headgear_id = $this->processGear('headgear');
            $o->clothing_id = $this->processGear('clothing');
            $o->shoes_id = $this->processGear('shoes');
        }

        if ($this->getIsTest()) {
            $now = DateTimeHelper::utcNow()->format('Y-m-d H:i:sP');
            $o->id = 0;
            foreach ($o->attributes as $k => $v) {
                if ($v instanceof Now) {
                    Yii::configure($o, [$k => $now]);
                }
            }
        }

        return $o;
    }

    public function toEvents(Battle $battle): ?BattleEvents
    {
        if (TypeHelper::isBlankOrEmptyArray($this->events)) {
            return null;
        }
        $o = new BattleEvents();
        $o->id = $battle->id;
        $o->events = json_encode($this->events, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return $o;
    }

    /**
     * @return Generator<int, BattleDeathReason, mixed, void>
     */
    public function toDeathReasons(Battle $battle): Generator
    {
        if (is_array($this->death_reasons) || $this->death_reasons instanceof stdClass) {
            $unknownCount = 0;
            foreach ((array)$this->death_reasons as $key => $count) {
                $reason = DeathReason::findOne(['key' => $key]);
                // The counts are read as validateDeathReasons() checked them (true is 1)
                if ($key === 'unknown' || $reason === null) {
                    $unknownCount += (int)filter_var($count, FILTER_VALIDATE_INT);
                } else {
                    $o = new BattleDeathReason();
                    $o->battle_id = $battle->id;
                    $o->reason_id = $reason->id;
                    $o->count = (int)filter_var($count, FILTER_VALIDATE_INT);
                    yield $o;
                }
            }
            if ($unknownCount > 0) {
                $reason = DeathReason::findOne(['key' => 'unknown']);
                if ($reason !== null) {
                    $o = new BattleDeathReason();
                    $o->battle_id = $battle->id;
                    $o->reason_id = $reason->id;
                    $o->count = $unknownCount;
                    yield $o;
                }
            }
        }
    }

    /**
     * @return Generator<int, BattlePlayer, mixed, void>
     */
    public function toPlayers(Battle $battle): Generator
    {
        if (is_array($this->players) && $this->players !== []) {
            foreach ($this->players as $form) {
                if (!$form instanceof PostBattlePlayerForm) {
                    throw new LogicException('Logic error: assert: instanceof PostBattlePlayerForm');
                }

                $weapon = TypeHelper::isBlank($form->weapon)
                    ? null
                    : Weapon::findOne(['key' => $form->weapon]);

                $rank = TypeHelper::isBlank($form->rank)
                    ? null
                    : Rank::findOne(['key' => $form->rank]);

                $player = new BattlePlayer();
                $player->attributes = [
                    'battle_id' => $battle->id,
                    'is_my_team' => $form->team === 'my',
                    'is_me' => $form->is_me === 'yes',
                    'weapon_id' => $weapon !== null ? $weapon->id : null,
                    'rank_id' => $rank !== null ? $rank->id : null,
                    'level' => InputValueHelper::optionalInt($form->level),
                    'rank_in_team' => InputValueHelper::optionalInt($form->rank_in_team),
                    'kill' => InputValueHelper::optionalInt($form->kill),
                    'death' => InputValueHelper::optionalInt($form->death),
                    'point' => InputValueHelper::optionalInt($form->point),
                    'my_kill' => InputValueHelper::optionalInt($form->my_kill),
                ];
                yield $player;
            }
        }
    }

    public function toImageJudge(Battle $battle): ?BattleImage
    {
        return $this->toImage($battle, BattleImageType::ID_JUDGE, 'image_judge');
    }

    public function toImageResult(Battle $battle): ?BattleImage
    {
        return $this->toImage($battle, BattleImageType::ID_RESULT, 'image_result');
    }

    public function toImageGear(Battle $battle): ?BattleImage
    {
        return $this->toImage($battle, BattleImageType::ID_GEAR, 'image_gear');
    }

    /**
     * @param 'image_judge'|'image_result'|'image_gear' $attr
     */
    protected function toImage(Battle $battle, int $imageTypeId, string $attr): ?BattleImage
    {
        if ($this->getIsTest()) {
            return null;
        }
        if (!$this->$attr instanceof UploadedFile && TypeHelper::isBlank($this->$attr)) {
            return null;
        }
        $o = new BattleImage();
        $o->battle_id = $battle->id;
        $o->type_id = $imageTypeId;
        $o->filename = BattleImage::generateFilename();
        $o->bucket_id = 1;
        return $o;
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

    /**
     * @param 'headgear'|'clothing'|'shoes' $key
     */
    protected function processGear(string $key): ?int
    {
        if ($this->getIsTest() || !($this->gears instanceof PostGearsForm)) {
            return null;
        }

        $gearForm = $this->gears->$key;
        if (!($gearForm instanceof BaseGearForm)) {
            return null;
        }

        $gearModel = $gearForm->getGearModel(); // may null
        $primaryAbility = !TypeHelper::isBlank($gearForm->primary_ability)
            ? Ability::findOne(['key' => $gearForm->primary_ability])
            : null;
        $secondaryAbilityIdList = [];
        if (is_array($gearForm->secondary_abilities)) {
            foreach ($gearForm->secondary_abilities as $aKey) {
                if (TypeHelper::isBlank($aKey)) {
                    $secondaryAbilityIdList[] = null;
                } else {
                    if (($a = Ability::findOne(['key' => $aKey])) !== null) {
                        $secondaryAbilityIdList[] = $a->id;
                    }
                }
            }
        }
        $fingerPrint = GearConfiguration::generateFingerPrint(
            $gearModel !== null ? $gearModel->id : null,
            $primaryAbility !== null ? $primaryAbility->id : null,
            $secondaryAbilityIdList,
        );

        $lock = CriticalSection::lock(__METHOD__, 60);
        try {
            $config = GearConfiguration::findOne(['finger_print' => $fingerPrint]);
            if ($config === null) {
                $config = new GearConfiguration();
                $config->finger_print = $fingerPrint;
                $config->gear_id = $gearModel !== null ? $gearModel->id : null;
                $config->primary_ability_id = $primaryAbility !== null ? $primaryAbility->id : null;
                if (!$config->save()) {
                    throw new RuntimeException('Could not save gear_counfiguration');
                }

                foreach ($secondaryAbilityIdList as $aId) {
                    $sub = new GearConfigurationSecondary();
                    $sub->config_id = $config->id;
                    $sub->ability_id = $aId;
                    if (!$sub->save()) {
                        throw new RuntimeException('Could not save gear_configuration_secondary');
                    }
                }
            }

            return $config->id;
        } finally {
            unset($lock);
        }
    }

    public function getIsUsableForEntireStats(): bool
    {
        if ($this->automated !== 'yes') {
            return false;
        }

        // IkaLog 以外で automated が yes のものは使えることにする
        if (strtolower(substr(TypeHelper::stringOrEmpty($this->agent), 0, 6)) !== 'ikalog') {
            return true;
        }

        // stat.ink の要求する最小IkaLogバージョンを取得
        $ikalogReq = IkalogRequirement::find()
            ->andWhere(['<=', '[[from]]', new Now()])
            ->orderBy('[[from]] DESC')
            ->limit(1)
            ->one();
        if ($ikalogReq === null) {
            // 最小IkaLogバージョンの定義がなければokと見なす
            return true;
        }

        // IkaLog では統計に利用するためには agent_game_version_date が必須になりました
        if (trim(TypeHelper::stringOrEmpty($this->agent_game_version_date)) === '') {
            return false;
        }

        // "2016-06-08_00" => "2016.6.8.0" のような文字列に game_version_date を変換する
        // "." 区切りにするのはバージョン比較は version_compare に喰わせると楽だから
        //
        // 1. とりあえず数字以外を "." に置き換えて
        // 2. "." で分割して配列を作って
        // 3. 各要素の左側の "0" を取り去って
        // 4. 取り去った結果空文字列になる可能性があるのでそのときに "0" にするために int 経由して（黒魔術）
        // 5. "." で再結合する
        $fConvertVersionDate = static fn ($version_date): string => implode(
            '.',
            array_map(
                static fn ($a): string => (string)(int)ltrim($a, '0'),
                explode(
                    '.',
                    trim(preg_replace('/[^0-9]+/', '.', trim(TypeHelper::stringOrEmpty($version_date)))
                        ?? throw new RuntimeException(preg_last_error_msg())),
                ),
            ),
        );

        return (bool)version_compare(
            $fConvertVersionDate($this->agent_game_version_date),
            $fConvertVersionDate($ikalogReq->version_date),
            '>=',
        );
    }

    public function getCriticalSectionName(): string
    {
        return rtrim(
            base64_encode(
                hash_hmac('sha256', TypeHelper::stringOrEmpty($this->apikey), self::class, true),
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
}
