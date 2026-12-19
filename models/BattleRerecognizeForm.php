<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\IntegerRange;
use yii\base\Model;
use yii\helpers\ArrayHelper;

use function array_find;
use function array_keys;
use function array_merge;
use function count;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function printf;
use function sprintf;

use const JSON_THROW_ON_ERROR;

final class BattleRerecognizeForm extends Model
{
    /**
     * @var int|string|null
     */
    public mixed $id = null;
    /**
     * @var array<int|string, array<string, mixed>>|null
     */
    public mixed $players = null;
    /**
     * @var string|null
     */
    public mixed $agent = null;
    /**
     * @var string|null
     */
    public mixed $agent_version = null;
    /**
     * @var int|string|null
     */
    public mixed $recognition_at = null;

    private bool $playersChanged = false;

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'players'], 'required'],
            [['id'], 'integer'],
            // The upper bound is another rule, skipped after an error of the rule above
            [['id'], 'integer', 'max' => IntegerRange::BIGINT_MAX],
            [['id'], 'exist',
                'targetClass' => Battle::class,
                'targetAttribute' => 'id',
            ],
            [['players'], 'validateArrayOfPlayers'],
            [['agent', 'agent_version'], 'string'],
            [['recognition_at'], 'integer'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'players' => 'Players',
        ];
    }

    public function validateArrayOfPlayers(string $attr, mixed $params): void
    {
        $value = ArrayHelper::getValue($this, $attr);
        if (!is_array($value)) {
            $this->addError($attr, "{$attr} should be array");
            return;
        }

        if ($value === [] || count($value) > 8) {
            $this->addError($attr, "{$attr} size error");
            return;
        }

        foreach ($value as $i => $row) {
            if (!is_array($row)) {
                $this->addError($attr, "{$attr}.{$i} is not an object");
                return;
            }

            $form = new BattleRerecognizePlayerForm();
            $form->setAttributes(TypeHelper::stringKeyed($row));
            if (!$form->validate()) {
                foreach ($form->getFirstErrors() as $k => $v) {
                    $this->addError("{$attr}", "{$attr}.{$i} => {$k} : {$v}");
                }
                return;
            }
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMyData(): ?array
    {
        return array_find(
            $this->players ?? [],
            static fn (array $p): bool => $p['is_me'] === 'yes' && $p['team'] === 'my',
        );
    }

    public function getBattle(): ?Battle
    {
        return Battle::findOne(['id' => $this->id]);
    }

    public function save(): bool
    {
        return $this->savePlayers() && $this->saveBattle();
    }

    protected function saveBattle(): bool
    {
        $my = new BattleRerecognizePlayerForm();
        $my->attributes = $this->getMyData() ?? [];
        $weapon = $my->weaponModel;
        $rank = !TypeHelper::isBlank($my->rank) ? Rank::findOne(['key' => $my->rank]) : null;

        if (($battle = $this->getBattle()) === null) {
            return false;
        }

        $battle->skipSaveHistory = true;
        $battle->attributes = [
            'weapon_id' => $weapon->id ?? null,
            'level' => $my->level,
            'rank_id' => $rank->id ?? null,
            'rank_in_team' => $my->rank_in_team,
            'kill' => $my->kill,
            'death' => $my->death,
            'my_point' => $my->point,
        ];

        if ($battle->dirtyAttributes === [] && !$this->playersChanged) {
            return true;
        }

        // ua_variables of Splatoon 1 holds a JSON string in the jsonb column, so it is read and written as mixed
        $uaVariables = $battle->getAttribute('ua_variables');
        $uaVariables = is_string($uaVariables) ? json_decode($uaVariables, true) : $uaVariables;
        $battle->setAttribute('ua_variables', json_encode(
            array_merge(
                is_array($uaVariables) ? $uaVariables : [],
                [
                    'rerecognized_agent' => sprintf(
                        '%s/%s',
                        TypeHelper::nonEmptyStringOrNull($this->agent) ?? 'unknown',
                        TypeHelper::nonEmptyStringOrNull($this->agent_version) ?? 'unknown',
                    ),
                    'rerecognized_at' => DateTimeFormatter::unixTimeToString(TypeHelper::int($this->recognition_at)),
                ],
            ),
            JSON_THROW_ON_ERROR,
        ));

        foreach (array_keys($battle->dirtyAttributes) as $k) {
            if ($k === 'weapon_id') {
                printf(
                    "[%s] %s = %s(%s) -> %s(%s)\n",
                    $this->id,
                    $k,
                    Weapon::findOne(['id' => $battle->getOldAttribute($k)])->key ?? null,
                    TypeHelper::stringOrNull($battle->getOldAttribute($k)) ?? '',
                    Weapon::findOne(['id' => $battle->$k])->key ?? null,
                    TypeHelper::stringOrEmpty($battle->$k),
                );
            } else {
                printf(
                    "[%s]  %s = %s -> %s\n",
                    $this->id,
                    $k,
                    TypeHelper::stringOrNull($battle->getOldAttribute($k)) ?? '',
                    TypeHelper::stringOrEmpty(ArrayHelper::getValue($battle, $k)),
                );
            }
        }

        return $battle->save();
    }

    protected function savePlayers(): bool
    {
        $players = $this->players ?? [];
        if (count($players) !== 8) {
            $count = BattlePlayer::find()->where(['battle_id' => $this->id])->count();
            if (count($players) !== (int)$count) {
                BattlePlayer::deleteAll([
                    'battle_id' => $this->id,
                ]);
            }
        }

        foreach ($players as $i => $player) {
            $form = new BattleRerecognizePlayerForm();
            $form->attributes = $player;

            $weapon = !TypeHelper::isBlank($form->weapon) ? Weapon::findOne(['key' => $form->weapon]) : null;
            $rank = !TypeHelper::isBlank($form->rank) ? Rank::findOne(['key' => $form->rank]) : null;
            $model = BattlePlayer::findOne([
                'battle_id' => $this->id,
                'is_my_team' => $form->team === 'my',
                'rank_in_team' => $form->rank_in_team,
            ]) ?? new BattlePlayer();
            $model->attributes = [
                'battle_id' => $this->id,
                'is_my_team' => $form->team === 'my',
                'is_me' => $form->is_me === 'yes',
                'weapon_id' => $weapon->id ?? null,
                'rank_id' => $rank->id ?? null,
                'level' => $form->level,
                'rank_in_team' => $form->rank_in_team,
                'kill' => $form->kill,
                'death' => $form->death,
                'point' => $form->point,
            ];

            if ($model->dirtyAttributes === []) {
                continue;
            }

            foreach (array_keys($model->dirtyAttributes) as $k) {
                if ($k === 'weapon_id') {
                    printf(
                        "<%s:%s> %s = %s(%s) -> %s(%s)\n",
                        $this->id,
                        $i,
                        $k,
                        Weapon::findOne(['id' => $model->getOldAttribute($k)])->key ?? null,
                        TypeHelper::stringOrNull($model->getOldAttribute($k)) ?? '',
                        Weapon::findOne(['id' => $model->$k])->key ?? null,
                        TypeHelper::stringOrEmpty($model->$k),
                    );
                } else {
                    printf(
                        "<%s:%s> %s = %s -> %s\n",
                        $this->id,
                        $i,
                        $k,
                        TypeHelper::stringOrNull($model->getOldAttribute($k)) ?? '',
                        TypeHelper::stringOrEmpty(ArrayHelper::getValue($model, $k)),
                    );
                }
            }
            if (!$model->save()) {
                return false;
            }
            $this->playersChanged = true;
        }
        return true;
    }
}
