<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use Override;
use Yii;
use app\models\Battle;
use app\models\BattleDeleteForm;
use app\models\BattleForm;
use app\models\GameMode;
use app\models\Lobby;
use app\models\Map;
use app\models\Rule;
use app\models\Weapon;
use app\models\WeaponType;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

use function asort;

final class EditBattleAction extends BaseAction
{
    private ?Battle $battle = null;

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->battle = null;
        if (($user = Yii::$app->user->identity) !== null) {
            $this->battle = Battle::findOne([
                'id' => Yii::$app->request->get('battle'),
                'user_id' => $user->id,
            ]);
        }
    }

    public function getIsEditable(): bool
    {
        return $this->battle !== null;
    }

    #[Override]
    public function run(): ?string
    {
        if (($battle = $this->battle) === null) {
            throw new ServerErrorHttpException();
        }

        $form = new BattleForm();
        $del = new BattleDeleteForm();
        if (Yii::$app->request->isPost) {
            $params = Yii::$app->request->getBodyParamsAsArray();
            $form->load($params);
            $del->load($params);

            if (Yii::$app->request->post('_action') === 'delete') {
                if ($del->validate()) {
                    $deleted = Yii::$app->db->transactionEx(
                        static fn (): bool => (int)$battle->delete() > 0,
                    );
                    if ($deleted) {
                        $this->controller->redirect([
                            'show/user',
                            'screen_name' => $battle->user->screen_name,
                        ]);
                        return null;
                    }
                }
            } else {
                if ($form->validate()) {
                    $battle->attributes = $form->attributes;
                    if ($battle->save()) {
                        $this->controller->redirect([
                            'show/battle',
                            'screen_name' => $battle->user->screen_name,
                            'battle' => $battle->id,
                        ]);
                        return null;
                    }
                }
            }
        } else {
            $form->attributes = $battle->attributes;
        }
        return $this->controller->render('edit-battle', [
            'user' => $battle->user,
            'battle' => $battle,
            'form' => $form,
            'delete' => $del,
            'lobbies' => $this->makeLobbies(),
            'rules' => $this->makeRules(),
            'maps' => $this->makeMaps(),
            'weapons' => $this->makeWeapons(),
        ]);
    }

    /**
     * @return array<string|int, string>
     */
    private function makeLobbies(): array
    {
        $ret = ['' => Yii::t('app', 'Unknown')];
        foreach (Lobby::find()->orderBy('[[id]] ASC')->all() as $model) {
            $ret[$model->id] = Yii::t('app-rule', $model->name);
        }
        return $ret;
    }

    /**
     * @return array<string, string|array<int, string>>
     */
    private function makeRules(): array
    {
        $ret = ['' => Yii::t('app', 'Unknown')];
        $gameModes = GameMode::find()->orderBy('[[id]] ASC')->all();
        foreach ($gameModes as $gameMode) {
            $gameModeText = Yii::t('app-rule', $gameMode->name); // "ナワバリバトル"
            $rules = Rule::find()
                ->andWhere(['mode_id' => $gameMode->id])
                ->orderBy('[[id]] ASC')
                ->all();
            $mode = [];
            foreach ($rules as $rule) {
                $mode[$rule->id] = Yii::t('app-rule', $rule->name);
            }
            asort($mode);
            $ret[$gameModeText] = $mode;
        }
        return $ret;
    }

    /**
     * @return array<string|int, string>
     */
    private function makeMaps(): array
    {
        $ret = [];
        foreach (Map::find()->all() as $map) {
            $ret[$map->id] = Yii::t('app-map', $map->name);
        }
        asort($ret);
        return self::arrayMerge(
            ['' => Yii::t('app', 'Unknown')],
            $ret,
        );
    }

    /**
     * @return array<string, string|array<int, string>>
     */
    private function makeWeapons(): array
    {
        $ret = [];
        $types = WeaponType::find()->orderBy('[[id]] ASC')->all();
        foreach ($types as $type) {
            $typeName = Yii::t('app-weapon', $type->name);

            $tmp = [];
            $weapons = Weapon::find()->andWhere(['type_id' => $type->id])->all();
            foreach ($weapons as $weapon) {
                $tmp[$weapon->id] = Yii::t('app-weapon', $weapon->name);
            }
            asort($tmp);
            $ret[$typeName] = $tmp;
        }
        return self::arrayMerge(
            ['' => Yii::t('app', 'Unknown')],
            $ret,
        );
    }

    /**
     * @template TKey of array-key
     * @template TValue
     * @param array<TKey, TValue> ...$arrays
     * @return array<TKey, TValue>
     */
    private static function arrayMerge(array ...$arrays): array
    {
        $ret = [];
        foreach ($arrays as $a) {
            foreach ($a as $k => $v) {
                $ret[$k] = $v;
            }
        }

        return $ret;
    }
}
