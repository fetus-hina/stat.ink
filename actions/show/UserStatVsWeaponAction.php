<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use Override;
use Yii;
use app\actions\show\userStatVsWeapon\VersusRow;
use app\components\helpers\TypeHelper;
use app\models\BattleFilterForm;
use app\models\DeathReason;
use app\models\User;
use yii\db\Query;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function implode;
use function sprintf;
use function uasort;

final class UserStatVsWeaponAction extends BaseAction
{
    use UserStatFilterTrait;

    public User $user;
    public BattleFilterForm $filter;

    #[Override]
    public function init(): void
    {
        parent::init();

        $request = Yii::$app->getRequest();
        $user = User::findOne(['screen_name' => $request->get('screen_name')]);
        if ($user === null) {
            throw new NotFoundHttpException(Yii::t('app-show', 'Could not find user'));
        }
        $this->user = $user;

        $this->filter = new BattleFilterForm();
        $this->filter->load(Yii::$app->request->getQueryParams());
        $this->filter->screen_name = $this->user->screen_name;
        $this->filter->validate();
    }

    #[Override]
    public function run(): string
    {
        return Yii::$app->db->transaction(
            function (): string {
                $this->createTemporaryTables();
                $data = $this->queryVersus();
                foreach ($this->queryDeath() as $key => $death) {
                    // A numeric key has become an int as an array key
                    $key = (string)$key;

                    // The deaths by a weapon go to its row, and the name of the death reason wins
                    $row = $data[$key] ??= new VersusRow($key, $death['name']);
                    $row->weapon_name = $death['name'];
                    $row->deaths = $death['deaths'];
                }
                foreach ($data as $row) {
                    $row->updateRates();
                }
                uasort($data, VersusRow::compare(...));

                return $this->controller->render('user-stat-vs-weapon', [
                    'user' => $this->user,
                    'filter' => $this->filter,
                    'data' => $data,
                ]);
            },
        );
    }

    protected function createTemporaryTables(): void
    {
        $this->createTemporaryTableDeathData();
        $this->createTemporaryTableBattle();
    }

    protected function createTemporaryTableDeathData(): void
    {
        $db = Yii::$app->db;
        $db->createCommand(sprintf(
            'CREATE TEMPORARY TABLE tmp_death_data (%s) ON COMMIT DROP',
            implode(', ', [
                'battle_id BIGINT NOT NULL PRIMARY KEY',
                'death BIGINT NOT NULL',
            ]),
        ))->execute();

        $db->createCommand(sprintf(
            'INSERT INTO tmp_death_data (battle_id, death) %s',
            new Query()
                ->select([
                    'battle_id' => 'battle.id',
                    'death' => 'SUM(battle_death_reason.count)',
                ])
                ->from('battle')
                ->innerJoin('battle_death_reason', 'battle.id = battle_death_reason.battle_id')
                ->andWhere(['battle.user_id' => $this->user->id])
                ->groupBy('battle.id')
                ->createCommand()
                ->rawSql,
        ))->execute();
    }

    protected function createTemporaryTableBattle(): void
    {
        $db = Yii::$app->db;
        $db->createCommand(sprintf(
            'CREATE TEMPORARY TABLE tmp_battle (%s) ON COMMIT DROP',
            implode(', ', [
                'battle_id BIGINT NOT NULL PRIMARY KEY',
            ]),
        ))->execute();

        $query = new Query()
            ->distinct()
            ->select([
                'battle_id' => '{{battle}}.[[id]]',
            ])
            ->from('battle')
            ->innerJoin('battle_player', implode(' AND ', [
                '{{battle}}.[[id]] = {{battle_player}}.[[battle_id]]',
                '{{battle_player}}.[[is_me]] = TRUE',
            ]))
            ->leftJoin('tmp_death_data', '{{battle}}.[[id]] = {{tmp_death_data}}.[[battle_id]]')
            ->andWhere(['and',
                ['{{battle}}.[[user_id]]' => $this->user->id],
                ['not', ['{{battle}}.[[is_win]]' => null]],
                ['or',
                    ['{{battle}}.[[death]]' => 0],
                    ['not', ['{{tmp_death_data}}.[[battle_id]]' => null]],
                ],
            ]);
        if (!$this->filter->hasErrors()) {
            $query
                ->leftJoin('rule', '{{battle}}.[[rule_id]] = {{rule}}.[[id]]')
                ->leftJoin('game_mode', '{{rule}}.[[mode_id]] = {{game_mode}}.[[id]]')
                ->leftJoin('lobby', '{{battle}}.[[lobby_id]] = {{lobby}}.[[id]]')
                ->leftJoin('map', '{{battle}}.[[map_id]] = {{map}}.[[id]]')
                ->leftJoin('weapon', '{{battle}}.[[weapon_id]] = {{weapon}}.[[id]]')
                ->leftJoin('weapon_type', '{{weapon}}.[[type_id]] = {{weapon_type}}.[[id]]')
                ->leftJoin('subweapon', '{{weapon}}.[[subweapon_id]] = {{subweapon}}.[[id]]')
                ->leftJoin('special', '{{weapon}}.[[special_id]] = {{special}}.[[id]]')
                ->leftJoin('rank', '{{battle}}.[[rank_id]] = {{rank}}.[[id]]')
                ->leftJoin('rank_group', '{{rank}}.[[group_id]] = {{rank_group}}.[[id]]');
            $this->filter($query, $this->filter);
        }

        $db->createCommand(sprintf(
            'INSERT INTO tmp_battle (battle_id) %s',
            $query->createCommand()->rawSql,
        ))->execute();
    }

    /**
     * @return array<string, VersusRow>
     */
    protected function queryVersus(): array
    {
        $db = Yii::$app->db;
        $ret = [];
        $query = new Query()
            ->select([
                'weapon_key' => 'MAX({{weapon}}.[[key]])',
                'weapon_name' => 'MAX({{weapon}}.[[name]])',
                'sub_key' => 'MAX({{subweapon}}.[[key]])',
                'sub_name' => 'MAX({{subweapon}}.[[name]])',
                'special_key' => 'MAX({{special}}.[[key]])',
                'special_name' => 'MAX({{special}}.[[name]])',
                'battles' => 'COUNT(*)',
                'wins' => 'SUM(CASE WHEN {{battle}}.[[is_win]] THEN 1 ELSE 0 END)',
            ])
            ->from('tmp_battle')
            ->innerJoin(
                'battle_player',
                '{{tmp_battle}}.[[battle_id]] = {{battle_player}}.[[battle_id]]',
            )
            ->innerJoin('weapon', '{{battle_player}}.[[weapon_id]] = {{weapon}}.[[id]]')
            ->innerJoin('subweapon', '{{weapon}}.[[subweapon_id]] = {{subweapon}}.[[id]]')
            ->innerJoin('special', '{{weapon}}.[[special_id]] = {{special}}.[[id]]')
            ->innerJoin('battle', '{{tmp_battle}}.[[battle_id]] = {{battle}}.[[id]]')
            ->andWhere('{{battle_player}}.[[is_my_team]] = FALSE')
            ->groupBy('{{battle_player}}.[[weapon_id]]');
        foreach ($query->createCommand($db)->queryAll() as $row) {
            $row = TypeHelper::array($row);
            $battles = TypeHelper::int($row['battles']);
            $wins = TypeHelper::int($row['wins']);
            $subName = TypeHelper::string($row['sub_name']);
            $specialName = TypeHelper::string($row['special_name']);

            $weapon = new VersusRow(
                TypeHelper::string($row['weapon_key']),
                Yii::t('app-weapon', TypeHelper::string($row['weapon_name'])),
                $subName,
                $specialName,
            );
            $weapon->battles = $battles;
            $weapon->wins = $wins;
            $ret[$weapon->weapon_key] = $weapon;

            // The sub weapons and special weapons sum up the weapons that have them
            foreach (
                [
                    [TypeHelper::string($row['sub_key']), Yii::t('app-subweapon', $subName)],
                    [TypeHelper::string($row['special_key']), Yii::t('app-special', $specialName)],
                ] as [$key, $name]
            ) {
                $group = $ret[$key] ??= new VersusRow($key, $name);
                $group->battles = ($group->battles ?? 0) + $battles;
                $group->wins = ($group->wins ?? 0) + $wins;
            }
        }
        return $ret;
    }

    /**
     * The deaths by each reason, with its translated name
     *
     * @return array<string, array{name: string, deaths: int}>
     */
    protected function queryDeath(): array
    {
        $names = [];
        foreach (DeathReason::find()->with('type')->all() as $obj) {
            $names[$obj->key] = $obj->getTranslatedName();
        }

        $db = Yii::$app->db;
        $ret = [];
        $query = new Query()
            ->select([
                'weapon_key' => 'MAX({{death_reason}}.[[key]])',
                'deaths' => 'SUM({{battle_death_reason}}.[[count]])',
            ])
            ->from('tmp_battle')
            ->innerJoin(
                'battle_death_reason',
                '{{tmp_battle}}.[[battle_id]] = {{battle_death_reason}}.[[battle_id]]',
            )
            ->innerJoin(
                'death_reason',
                '{{battle_death_reason}}.[[reason_id]] = {{death_reason}}.[[id]]',
            )
            ->groupBy('{{battle_death_reason}}.[[reason_id]]');
        foreach ($query->createCommand($db)->queryAll() as $row) {
            $row = TypeHelper::array($row);
            $key = TypeHelper::string($row['weapon_key']);
            $ret[$key] = [
                'name' => $names[$key] ?? $key,
                'deaths' => TypeHelper::int($row['deaths']),
            ];
        }
        return $ret;
    }
}
