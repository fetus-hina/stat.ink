<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\web\HttpErrorTrait;
use app\models\Rule2;
use app\models\SplatoonVersionGroup2;
use app\models\StatWeapon2Tier;
use yii\web\ViewAction;

use function preg_match;
use function substr;

use const SORT_ASC;
use const SORT_DESC;

final class Weapons2TierAction extends ViewAction
{
    use HttpErrorTrait;

    /**
     * @var array{version: string, month: string, rule: string}
     */
    public array $input;

    #[Override]
    public function init(): void
    {
        parent::init();

        $request = Yii::$app->request;
        $this->input = [
            'version' => TypeHelper::stringOrNull($request->get('version')) ?? '',
            'month' => TypeHelper::stringOrNull($request->get('month')) ?? '',
            'rule' => TypeHelper::stringOrNull($request->get('rule')) ?? '',
        ];
    }

    #[Override]
    public function run(): ?string
    {
        // redirect to default page if input is empty
        if ($this->input['version'] === '' || $this->input['month'] === '' || $this->input['rule'] === '') {
            $rule = null;
            foreach ([$this->input['rule'], 'area'] as $ruleKey) {
                if ($ruleKey !== '') {
                    if (($rule = Rule2::findOne(['key' => (string)$ruleKey])) !== null) {
                        break;
                    }
                }
            }

            $latest = StatWeapon2Tier::find()
                ->thresholded()
                ->andWhere(['rule_id' => $rule->id ?? null])
                ->orderBy(['id' => SORT_DESC])
                ->limit(1)
                ->one();
            if ($latest === null) {
                self::error404();
            }

            $this->controller->redirect(['entire/weapons2-tier',
                'version' => $latest->versionGroup->tag,
                'month' => substr($latest->month, 0, 7), // "YYYY-MM"-DD
                'rule' => 'area',
            ]);
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}$/', $this->input['month']) !== 1) {
            self::error404();
        }

        $rule = Rule2::find()
            ->andWhere(['key' => (string)$this->input['rule']])
            ->andWhere(['<>', 'key', 'nawabari'])
            ->limit(1)
            ->one();
        if ($rule === null) {
            self::error404();
        }

        $vGroup = SplatoonVersionGroup2::find()
            ->andWhere(['tag' => (string)$this->input['version']])
            ->limit(1)
            ->one();
        if ($vGroup === null) {
            self::error404();
        }

        $data = StatWeapon2Tier::find()
            ->thresholded()
            ->andWhere([
                'version_group_id' => $vGroup->id,
                'month' => $this->input['month'] . '-01',
                'rule_id' => $rule->id,
            ])
            ->orderBy(['id' => SORT_ASC])
            ->with([
                'weapon',
                'weapon.subweapon',
                'weapon.special',
            ])
            ->all();
        if ($data === []) {
            self::error404();
        }

        return $this->controller->render('weapons2-tier', [
            'data' => $data,
            'versionGroup' => $vGroup,
            'month' => $this->input['month'],
            'rule' => $rule,
            'rules' => $this->getRules($vGroup),
            'versions' => StatWeapon2Tier::getDateVersionPatterns($rule),
        ]);
    }

    /**
     * @return array<string, array{name: string, enabled: bool}>
     */
    private function getRules(SplatoonVersionGroup2 $version): array
    {
        return Rule2::getSortedAll('gachi', null, fn (Rule2 $rule): array => [
            'name' => $rule->name,
            'enabled' => StatWeapon2Tier::find()
                    ->thresholded()
                    ->andWhere([
                        'version_group_id' => $version->id,
                        'month' => $this->input['month'] . '-01',
                        'rule_id' => $rule->id,
                    ])
                    ->limit(1)
                    ->exists(),
        ]);
    }
}
