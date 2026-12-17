<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Throwable;
use Yii;
use app\attributes\CustomQuery;
use app\attributes\ExternalRules;
use app\attributes\InjectTo;
use app\components\ability\Effect;
use app\components\ability\effect\Base as AbilityEffect;
use app\components\helpers\BattleHelper;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\Differ;
use app\components\helpers\KillRatio;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\DeleteResult;
use app\components\helpers\db\Now;
use app\models\Ability;
use app\models\Battle;
use app\models\Battle2;
use app\models\BattleDeathReason;
use app\models\BattleEditHistory;
use app\models\BattleEvents;
use app\models\BattleImage;
use app\models\BattleImageType;
use app\models\BattlePlayer;
use app\models\DeathReason;
use app\models\Rule;
use app\models\SplatoonVersion;
use app\models\TurfwarWinBonus;
use app\models\UserStat;
use app\models\UserWeapon;
use app\models\WeaponAttack;
use app\models\query\BattleQuery;
use stdClass;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Json;

use function array_keys;
use function is_array;
use function is_object;
use function is_string;
use function json_decode;
use function ksort;
use function sprintf;
use function str_replace;
use function trim;
use function ucwords;

use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const SORT_STRING;

/**
 * Implements what gii does not generate for Battle
 *
 * @property-read BattlePlayer[] $sortedBattlePlayers
 * @property SplatoonVersion|null $splatoonVersion
 * @property-read BattleImage|null $battleImageGear
 * @property-read BattleImage|null $battleImageJudge
 * @property-read BattleImage|null $battleImageResult
 * @property-read BattleEvents|null $battleEvents
 * @property-read string|null $events
 * @property-read AbilityEffect|null $abilityEffects
 * @property-read stdClass $gearAbilities
 * @property-read BattlePlayer[] $hisTeamPlayers
 * @property-read int|null $inked
 * @property-read bool $isGachi
 * @property-read bool $isMeaningful
 * @property-read BattlePlayer[] $myTeamPlayers
 * @property-read Battle|null $nextBattle
 * @property-read Battle|null $previousBattle
 * @property-read WeaponAttack|null $weaponAttack
 * @property-read array<string, mixed> $extraData
 * @property-read float|int|null $kill_rate
 */
#[InjectTo([Battle::class])]
#[CustomQuery(BattleQuery::class)]
#[ExternalRules(ExternalRules::APPEND, 'formatRules')]
trait BattleTrait
{
    public bool $skipSaveHistory = false;

    public static function getTotalRoughCount(): int|false
    {
        $list = [
            self::getRoughCount(...),
            Battle2::getRoughCount(...),
        ];
        $total = 0;
        foreach ($list as $callback) {
            $tmp = $callback();
            if ($tmp === null) {
                return false;
            }
            $total += $tmp;
        }
        return $total;
    }

    #[Override]
    public function __get($attr): mixed
    {
        return match ($attr) {
            'kill_rate' => $this->getKillRate(),
            default => parent::__get($attr),
        };
    }

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->on(ActiveRecord::EVENT_BEFORE_INSERT, $this->setKillRatio(...));
        $this->on(ActiveRecord::EVENT_BEFORE_UPDATE, $this->setKillRatio(...));

        $this->on(ActiveRecord::EVENT_BEFORE_VALIDATE, $this->setPeriod(...));
        $this->on(ActiveRecord::EVENT_BEFORE_VALIDATE, $this->setBonus(...));

        $this->on(ActiveRecord::EVENT_BEFORE_INSERT, $this->setSplatoonVersion(...));

        $this->on(ActiveRecord::EVENT_BEFORE_INSERT, $this->updateUserWeapon(...));
        $this->on(ActiveRecord::EVENT_BEFORE_UPDATE, $this->updateUserWeapon(...));

        $this->on(ActiveRecord::EVENT_AFTER_INSERT, $this->updateUserStat(...));
        $this->on(ActiveRecord::EVENT_AFTER_UPDATE, $this->updateUserStat(...));
        $this->on(ActiveRecord::EVENT_AFTER_DELETE, $this->updateUserStat(...));

        $this->on(ActiveRecord::EVENT_BEFORE_UPDATE, $this->saveEditHistory(...));
        $this->on(ActiveRecord::EVENT_BEFORE_DELETE, $this->saveDeleteHistory(...));
    }

    public function getWeaponAttack(): ?WeaponAttack
    {
        $weapon = $this->weapon;
        $version = $this->splatoonVersion;
        return $weapon !== null && $version !== null
            ? WeaponAttack::findByWeaponAndVersion($weapon, $version)
            : null;
    }

    /**
     * The players in the order of their IDs, with their weapons and ranks
     *
     * @return ActiveQuery<BattlePlayer>
     */
    public function getSortedBattlePlayers(): ActiveQuery
    {
        return $this->getBattlePlayers()
            ->with(['weapon', 'weapon.type', 'weapon.subweapon', 'weapon.special', 'rank'])
            ->orderBy('{{battle_player}}.[[id]] ASC');
    }

    /**
     * @return ActiveQuery<BattlePlayer>
     */
    public function getMyTeamPlayers(): ActiveQuery
    {
        return $this->getSortedBattlePlayers()
            ->andWhere(['{{battle_player}}.[[is_my_team]]' => true]);
    }

    /**
     * @return ActiveQuery<BattlePlayer>
     */
    public function getHisTeamPlayers(): ActiveQuery
    {
        return $this->getSortedBattlePlayers()
            ->andWhere(['{{battle_player}}.[[is_my_team]]' => false]);
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getBattleImageJudge(): ActiveQuery
    {
        return $this->hasOne(BattleImage::class, ['battle_id' => 'id'])
            ->andWhere(['type_id' => BattleImageType::ID_JUDGE]);
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getBattleImageResult(): ActiveQuery
    {
        return $this->hasOne(BattleImage::class, ['battle_id' => 'id'])
            ->andWhere(['type_id' => BattleImageType::ID_RESULT]);
    }

    /**
     * @return ActiveQuery<BattleImage>
     */
    public function getBattleImageGear(): ActiveQuery
    {
        return $this->hasOne(BattleImage::class, ['battle_id' => 'id'])
            ->andWhere(['type_id' => BattleImageType::ID_GEAR]);
    }

    /**
     * @return ActiveQuery<BattleEvents>
     */
    public function getBattleEvents(): ActiveQuery
    {
        return $this->hasOne(BattleEvents::class, ['id' => 'id']);
    }

    public function getEvents(): ?string
    {
        $model = $this->battleEvents;
        return $model !== null ? $model->events : null;
    }

    /**
     * @return ActiveQuery<SplatoonVersion>
     */
    public function getSplatoonVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion::class, ['id' => 'version_id']);
    }

    public function getIsNawabari(): bool
    {
        return $this->getIsThisGameMode('regular');
    }

    public function getIsGachi(): bool
    {
        return $this->getIsThisGameMode('gachi');
    }

    private function getIsThisGameMode(string $key): bool
    {
        if ($this->rule !== null) {
            return $this->rule->mode->key === $key;
        }
        return false;
    }

    public function getIsMeaningful(): bool
    {
        $props = [
            'rule_id', 'map_id', 'weapon_id', 'is_win', 'rank_in_team', 'kill', 'death',
        ];
        foreach ($props as $prop) {
            if ($this->$prop !== null) {
                return true;
            }
        }
        return false;
    }

    public function getInked(): ?int
    {
        if (
            $this->my_point === null ||
                $this->is_win === null ||
                $this->bonus === null ||
                $this->rule === null ||
                $this->rule->key !== 'nawabari'
        ) {
            return null;
        }
        return $this->is_win
            ? $this->my_point - $this->bonus->bonus
            : $this->my_point;
    }

    /**
     * @return ActiveQuery<static>
     */
    public function getPreviousBattle(): ActiveQuery
    {
        return $this->hasOne(static::class, ['user_id' => 'user_id'])
            ->andWhere(['<', '{{battle}}.[[id]]', $this->id])
            ->orderBy('{{battle}}.[[id]] DESC')
            ->limit(1);
    }

    /**
     * @return ActiveQuery<static>
     */
    public function getNextBattle(): ActiveQuery
    {
        return $this->hasOne(static::class, ['user_id' => 'user_id'])
            ->andWhere(['>', '{{battle}}.[[id]]', $this->id])
            ->orderBy('{{battle}}.[[id]] ASC')
            ->limit(1);
    }

    public function setPeriod(): void
    {
        // 開始時間があれば開始時間から15秒(適当)引いた値を使うを使う。
        // 終了時間があれば終了時間から3分30秒(適当)引いた値を仕方ないので使う。
        // どっちもなければ登録時間から3分45秒(適当)引いた値を仕方ないので使う。
        $onSale = new DateTimeImmutable('2015-05-28 00:00:00+09:00');
        $now = DateTimeHelper::now();

        $time = $now->getTimestamp();
        $candidates = [
            [$this->start_at, 15],
            [$this->end_at, 180 + 30],
            [$this->at, 180 + 45],
        ];
        foreach ($candidates as [$value, $offset]) {
            // Read them as mixed: they may be a Now expression before insert
            $t = is_string($value) ? DateTimeHelper::parse($value) : null;
            if ($t !== null && $t >= $onSale && $t <= $now) {
                $time = $t->getTimestamp() - $offset;
                break;
            }
        }
        $this->period = BattleHelper::calcPeriod($time);
    }

    public function setBonus(): void
    {
        $this->bonus_id = null;
        if ($this->rule_id === null) {
            return;
        }
        if (($rule = Rule::findOne(['id' => $this->rule_id])) === null) {
            return;
        }
        if ($rule->key !== 'nawabari') {
            return;
        }
        if (($bonus = TurfwarWinBonus::find()->current()->one()) === null) {
            return;
        }
        $this->bonus_id = $bonus->id;
    }

    public function setKillRatio(): void
    {
        if ($this->kill === null || $this->death === null) {
            $this->kill_ratio = null;
            return;
        }
        if ((int)$this->death === 0) {
            $this->kill_ratio = (int)$this->kill === 0 ? 1.00 : KillRatio::INFINITY;
            return;
        }
        $this->kill_ratio = sprintf('%.2f', $this->kill / $this->death);
    }

    public function setSplatoonVersion(): void
    {
        if ($this->version_id !== null) {
            return;
        }
        $time = (function (): ?DateTimeImmutable {
            if (is_string($this->end_at) && trim($this->end_at) !== '') {
                return DateTimeHelper::parse($this->end_at);
            }
            if (is_string($this->at) && trim($this->at) !== '') {
                return DateTimeHelper::parse($this->at);
            }
            return null;
        })();
        $version = SplatoonVersion::findCurrentVersion($time);
        $this->version_id = $version !== null ? $version->id : null;
    }

    public function updateUserStat(): void
    {
        if (($stat = UserStat::findOne(['user_id' => $this->user_id])) === null) {
            $stat = new UserStat();
            $stat->user_id = $this->user_id;
        }
        $stat->createCurrentData();
        $stat->save();
    }

    public function updateUserWeapon(): bool
    {
        $dirty = $this->getDirtyAttributes();
        if (!isset($dirty['weapon_id'])) {
            return true;
        }
        if (!$this->getIsNewRecord()) {
            if (($oldWeaponId = $this->oldAttributes['weapon_id']) !== null) {
                $old = UserWeapon::findOne([
                    'user_id' => $this->user_id,
                    'weapon_id' => $oldWeaponId,
                ]);
                if ($old !== null) {
                    if ($old->count <= 1) {
                        if (!DeleteResult::isDeleted($old->delete())) {
                            return false;
                        }
                    } else {
                        $old->count--;
                        if (!$old->save()) {
                            return false;
                        }
                    }
                }
            }
        }
        if ($this->weapon_id !== null) {
            $new = UserWeapon::findOne([
                'user_id' => $this->user_id,
                'weapon_id' => $this->weapon_id,
            ]);
            if ($new !== null) {
                $new->count++;
            } else {
                $new = new UserWeapon();
                $new->attributes = [
                    'user_id' => $this->user_id,
                    'weapon_id' => $this->weapon_id,
                    'count' => 1,
                ];
            }
            if (!$new->save()) {
                return false;
            }
        }

        return true;
    }

    #[Override]
    public function beforeDelete(): bool
    {
        if (!parent::beforeDelete()) {
            return false;
        }
        foreach ($this->battleImages as $img) {
            if (!DeleteResult::isDeleted($img->delete())) {
                return false;
            }
        }
        BattleDeathReason::deleteAll([
            'battle_id' => $this->id,
        ]);
        BattlePlayer::deleteAll([
            'battle_id' => $this->id,
        ]);
        if ($this->weapon_id !== null) {
            $userWeapon = UserWeapon::findOne([
                'user_id' => $this->user_id,
                'weapon_id' => $this->weapon_id,
            ]);
            if ($userWeapon !== null) {
                if ($userWeapon->count <= 1) {
                    if (!DeleteResult::isDeleted($userWeapon->delete())) {
                        return false;
                    }
                } else {
                    $userWeapon->count--;
                    if (!$userWeapon->save()) {
                        return false;
                    }
                }
            }
        }
        return true;
    }

    /**
     * @return string[]
     */
    public function toIkaLogCsv(): array
    {
        // https://github.com/hasegaw/IkaLog/blob/b2e3f3f1315719ad42837ffdb2362680ae09a5dc/ikalog/outputs/csv.py#L130
        // t_unix, t_str, map, rule, won

        // t_str = t.strftime("%Y,%m,%d,%H,%M")
        // t_str を埋め込むときはそれぞれ別フィールドになるようにする（"" でくくって一つにしたりしない）
        $t = new DateTimeImmutable($this->end_at ?? $this->at)
            ->setTimezone(new DateTimeZone(Yii::$app->timeZone));
        return [
            (string)$t->getTimestamp(),
            $t->format('Y'),
            $t->format('m'),
            $t->format('d'),
            $t->format('H'),
            $t->format('i'),
            $this->map !== null ? Yii::t('app-map', $this->map->name) : '?',
            $this->rule !== null ? Yii::t('app-rule', $this->rule->name) : '?',
            $this->is_win === true
                ? '勝ち'
                : ($this->is_win === false ? '負け' : '不明'),
        ];
    }

    /**
     * @return array<string, string|null>
     */
    public function getDeathReasonNamesFromEvents(): array
    {
        try {
            if ($this->events === null || $this->events === '') {
                return [];
            }
            $events = Json::decode($this->events, false);
            if (!is_array($events) || $events === []) {
                return [];
            }

            // ["key" => null] のデータを一回構築する
            // 後でこの key を取得して理由名取得に回す
            $ret = [];
            foreach ($events as $event) {
                if (is_array($event)) {
                    $event = (object)$event;
                }
                if (
                    is_object($event) &&
                    isset($event->type) &&
                    $event->type === 'dead' &&
                    isset($event->reason) &&
                    is_string($event->reason)
                ) {
                    $ret[$event->reason] = null;
                }
            }
            if ($ret === []) {
                return [];
            }

            // null だった理由名を埋める
            $reasons = DeathReason::find()
                ->with('type')
                ->andWhere(['key' => array_keys($ret)])
                ->all();
            foreach ($reasons as $reason) {
                $ret[$reason->key] = $reason->getTranslatedName();
            }
            return $ret;
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getGearAbilities(): stdClass
    {
        $gears = [
            $this->headgear,
            $this->clothing,
            $this->shoes,
        ];

        $init = static fn (Ability $ability): stdClass => (object)[
            'name' => Yii::t('app-ability', $ability->name),
            'count' => (object)[
                'main' => 0,
                'sub' => 0,
            ],
        ];

        $ret = [];
        foreach ($gears as $gear) {
            if ($gear === null) {
                continue;
            }
            if ($gear->primaryAbility !== null) {
                if (($key = $gear->primaryAbility->key) !== '') {
                    if (!isset($ret[$key])) {
                        $ret[$key] = $init($gear->primaryAbility);
                    }
                    ++$ret[$key]->count->main;
                }
            }
            if ($gear->secondaries !== []) {
                foreach ($gear->secondaries as $secondary) {
                    if ($secondary->ability !== null) {
                        if (($key = $secondary->ability->key) !== '') {
                            if (!isset($ret[$key])) {
                                $ret[$key] = $init($secondary->ability);
                            }
                            ++$ret[$key]->count->sub;
                        }
                    }
                }
            }
        }

        return (object)$ret;
    }

    public function getHasAbilities(): bool
    {
        return $this->headgear !== null && $this->clothing !== null && $this->shoes !== null;
    }

    public function getAbilityEffects(): ?AbilityEffect
    {
        if (!$this->getHasAbilities()) {
            return null;
        }
        return Effect::factory($this);
    }

    /**
     * @return array<string, mixed>
     */
    public function getExtraData(): array
    {
        // A JSON string in the jsonb column, or the decoded array
        $json = $this->getAttribute('ua_variables');
        if (TypeHelper::isBlank($json)) {
            return [];
        }

        return (static function () use ($json): array {
            $decoded = is_string($json) ? json_decode($json, true) : $json;
            if (!is_array($decoded)) {
                return [];
            }

            $ret = [];
            foreach ($decoded as $key => $value) {
                $key = str_replace('_', ' ', (string)$key);
                $key = ucwords($key);
                $ret[$key] = $value;
            }
            ksort($ret, SORT_STRING);
            return $ret;
        })();
    }

    public function getKillRate(): int|float|null
    {
        if ($this->kill === null || $this->death === null || $this->kill + $this->death === 0) {
            return null;
        }
        return $this->kill / ($this->kill + $this->death);
    }

    public function saveEditHistory(): bool
    {
        if ($this->skipSaveHistory) {
            return true;
        }

        if ($this->dirtyAttributes === []) {
            return true;
        }

        if (($before = static::findOne(['id' => $this->id])) === null) {
            return true;
        }

        return $this->saveEditHistoryImpl(
            Json::encode($before->toJsonArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            Json::encode($this->toJsonArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
    }

    public function saveDeleteHistory(): bool
    {
        if ($this->skipSaveHistory) {
            return true;
        }

        return $this->saveEditHistoryImpl(
            Json::encode(['id' => $this->id], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            Json::encode(['_id' => 'deleted'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
    }

    protected function saveEditHistoryImpl(string $jsonBefore, string $jsonAfter): bool
    {
        try {
            $diff = Differ::diff($jsonBefore, $jsonAfter);
            if ($diff === null || $diff === '') {
                return true;
            }

            $edit = new BattleEditHistory();
            $edit->battle_id = $this->id;
            $edit->diff = $diff;
            $edit->at = new Now();
            return !!$edit->save();
        } catch (Throwable $e) {
            return false;
        }
    }

    public function getCreatedAt(): int
    {
        return new DateTimeImmutable($this->at)->getTimestamp();
    }

    /**
     * @return list<array<mixed>>
     */
    private function formatRules(): array
    {
        return [
            [['my_team_color_rgb', 'his_team_color_rgb'], 'string', 'min' => 6],
            [['link_url'], 'url'],
            [['max_kill_combo', 'max_kill_streak'], 'integer', 'min' => 0],
        ];
    }
}
