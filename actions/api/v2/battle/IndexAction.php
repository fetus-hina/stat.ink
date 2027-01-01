<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2\battle;

use Yii;
use app\components\helpers\TypeHelper;
use app\enums\HttpStatus;
use app\models\ApiV2BattleListForm;
use app\models\ApiV2UserBattleListForm;
use app\models\Battle2;
use app\models\User;
use yii\base\Action;
use yii\web\UnauthorizedHttpException;

use function array_map;
use function array_values;

use const SORT_ASC;
use const SORT_DESC;

final class IndexAction extends Action
{
    /**
     * Lists the battles of the authenticated user instead of those of "screen_name"
     */
    public bool $isAuthMode = false;

    /**
     * @return array<string, string[]>|list<int>|list<array<string, mixed>>
     */
    public function run(): array
    {
        return $this->isAuthMode ? $this->runWithAuth() : $this->runWithoutAuth();
    }

    /**
     * @return array<string, string[]>|list<int>|list<array<string, mixed>>
     */
    private function runWithoutAuth(): array
    {
        $req = Yii::$app->request;
        $params = [
            'screen_name' => $req->get('screen_name'),
            'only' => $req->get('only'),
            'newer_than' => $req->get('newer_than'),
            'older_than' => $req->get('older_than'),
            'order' => $req->get('order'),
            'count' => $req->get('count'),
        ];
        $model = ApiV2BattleListForm::validateData($params);
        if ($model->hasErrors()) {
            $res = Yii::$app->response;
            $res->format = 'json';
            $res->statusCode = HttpStatus::BadRequest->value;
            return $model->getErrors();
        }
        return $this->createList(
            !TypeHelper::isBlank($model->screen_name)
                ? User::findOne(['screen_name' => $model->screen_name])
                : null,
            $model,
            $req->get('format') === 'pretty' ? 'pretty' : null,
        );
    }

    /**
     * @return array<string, string[]>|list<int>|list<array<string, mixed>>
     */
    private function runWithAuth(): array
    {
        if (Yii::$app->user->identity === null) {
            $res = Yii::$app->response;
            $res->format = 'json';
            throw new UnauthorizedHttpException('Your request was made with invalid credentials.');
        }

        $req = Yii::$app->request;
        $params = [
            'only' => $req->get('only'),
            'newer_than' => $req->get('newer_than'),
            'older_than' => $req->get('older_than'),
            'order' => $req->get('order'),
            'count' => $req->get('count'),
        ];
        $model = ApiV2UserBattleListForm::validateData($params);
        if ($model->hasErrors()) {
            $res = Yii::$app->response;
            $res->format = 'json';
            $res->statusCode = HttpStatus::BadRequest->value;
            return $model->getErrors();
        }
        return $this->createList(
            TypeHelper::instanceOf(Yii::$app->user->identity, User::class),
            $model,
            $req->get('format') === 'pretty' ? 'pretty' : null,
        );
    }

    /**
     * @return list<int>|list<array<string, mixed>>
     */
    private function createList(?User $user, ApiV2BattleListForm|ApiV2UserBattleListForm $model, ?string $format = null): array
    {
        $query = Battle2::find()
            ->orderBy(['battle2.id' => SORT_DESC])
            ->limit(10);

        if ($model->only === 'splatnet_number') {
            $query
                ->andWhere(['not', ['{{battle2}}.[[splatnet_number]]' => null]])
                ->orderBy(['{{battle2}}.[[splatnet_number]]' => SORT_DESC]);
        } else {
            $query->withFreshness()
                ->with([
                    'agent',
                    'agentGameVersion',
                    'battleDeathReasons',
                    'battleImageGear',
                    'battleImageJudge',
                    'battleImageResult',
                    'battlePlayers',
                    'battlePlayers.festTitle',
                    'battlePlayers.festTitle.festTitleGenders',
                    'battlePlayers.gender',
                    'battlePlayers.rank',
                    'battlePlayers.rank.group',
                    'battlePlayers.weapon',
                    'battlePlayers.weapon.canonical',
                    'battlePlayers.weapon.mainReference',
                    'battlePlayers.weapon.special',
                    'battlePlayers.weapon.subweapon',
                    'battlePlayers.weapon.type',
                    'battlePlayers.weapon.type.category',
                    'env',
                    'events',
                    'festTitle',
                    'festTitle.festTitleGenders',
                    'festTitleAfter',
                    'festTitleAfter.festTitleGenders',
                    'freshnessModel',
                    'gender',
                    'hisTeamFestTheme',
                    'lobby',
                    'map',
                    'mode',
                    'myTeamFestTheme',
                    'rank',
                    'rank.group',
                    'rankAfter',
                    'rankAfter.group',
                    'rule',
                    'species',
                    'splatnetJson',
                    'user',
                    'user.env',
                    'user.userStat',
                    'user.userStat2',
                    'version',
                    'weapon',
                    'weapon.special',
                    'weapon.subweapon',
                    'weapon.type',
                    'weapon.type.category',
                ]);

            foreach (['headgear', 'clothing', 'shoes'] as $_) {
                $query->with([
                    $_,
                    "{$_}.primaryAbility",
                    "{$_}.secondaries",
                    "{$_}.secondaries.ability",
                ]);
            }
        }

        if ($user !== null) {
            $query->andWhere(['{{battle2}}.[[user_id]]' => $user->id]);
        }
        if (!TypeHelper::isBlank($model->newer_than)) {
            $query->andWhere(['>', '{{battle2}}.[[id]]', (int)$model->newer_than]);
        }
        if (!TypeHelper::isBlank($model->older_than)) {
            $query->andWhere(['<', '{{battle2}}.[[id]]', (int)$model->older_than]);
        }
        if (!TypeHelper::isBlank($model->order)) {
            switch ($model->order) {
                case 'asc':
                case 'desc':
                default:
                    $query->orderBy(['id' => ($model->order === 'asc' ? SORT_ASC : SORT_DESC)]);
                    break;

                case 'splatnet_asc':
                case 'splatnet_desc':
                    $direction = $model->order === 'splatnet_asc' ? SORT_ASC : SORT_DESC;
                    $query
                        ->andWhere(['not', ['{{battle2}}.[[splatnet_number]]' => null]])
                        ->orderBy(['{{battle2}}.[[splatnet_number]]' => $direction]);
                    break;
            }
        }
        if (!TypeHelper::isBlank($model->count)) {
            $query->limit((int)$model->count);
        }
        $res = Yii::$app->response;
        $res->format = $format === 'pretty' ? 'json' : 'compact-json';
        if ($model->only === 'splatnet_number') {
            $query->select(['splatnet_number'])->asArray();
            $result = [];
            foreach ($query->each(100) as $row) {
                $result[] = TypeHelper::int(TypeHelper::array($row)['splatnet_number']);
            }
            return $result;
        } else {
            return array_values(array_map(
                static fn ($model): array => $model->toJsonArray(['events', 'splatnet_json']),
                $query->all(),
            ));
        }
    }
}
