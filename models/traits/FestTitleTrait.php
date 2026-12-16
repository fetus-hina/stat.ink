<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\FestTitle;
use app\models\FestTitleGender;
use app\models\Gender;
use yii\db\ActiveQuery;

use const SORT_ASC;

/**
 * Implements what gii does not generate for FestTitle
 */
#[InjectTo([FestTitle::class])]
trait FestTitleTrait
{
    /**
     * All the gendered names of the titles, by the title ID and the gender ID
     *
     * @var array<int, array<int, FestTitleGender>>|null
     */
    private static ?array $festTitleGenderCache = null;

    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()->with('festTitleGenders');
    }

    public function getName(?Gender $gender = null): string
    {
        // 性別不明なとき
        if ($gender === null) {
            return $this->name;
        }
        if (($festTitleGender = $this->getFestTitleGender($gender)) === null) {
            return $this->name;
        }
        return $festTitleGender->name;
    }

    private function getFestTitleGender(Gender $gender): ?FestTitleGender
    {
        // フェスの称号は全件とっても大した件数ではないので全部取得してキャッシュする
        if (self::$festTitleGenderCache === null) {
            $cache = [];
            $models = FestTitleGender::find()->orderBy(['title_id' => SORT_ASC, 'gender_id' => SORT_ASC])->all();
            foreach ($models as $model) {
                $cache[$model->title_id][$model->gender_id] = $model;
            }
            self::$festTitleGenderCache = $cache;
        }
        return self::$festTitleGenderCache[$this->id][$gender->id] ?? null;
    }
}
