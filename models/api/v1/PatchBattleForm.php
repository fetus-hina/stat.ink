<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use Override;
use RuntimeException;
use app\components\helpers\TypeHelper;
use app\components\validators\NotArrayValidator;
use app\models\Battle;
use app\models\User;
use yii\base\Model;
use yii\db\ActiveQuery;
use yii\helpers\ArrayHelper;
use yii\web\ServerErrorHttpException;

use function array_keys;
use function preg_last_error_msg;
use function preg_replace;
use function trim;

use const PHP_INT_MAX;

final class PatchBattleForm extends Model
{
    public const string DELETE_MARK = '<<DELETE>>';

    // API
    public mixed $apikey = null;
    public mixed $test = null;

    public mixed $id = null;
    public mixed $link_url = null;
    public mixed $note = null;
    public mixed $private_note = null;

    #[Override]
    public function rules(): array
    {
        return [
            // Every attribute takes a scalar
            [array_keys($this->attributes), NotArrayValidator::class],
            [['apikey', 'id', 'link_url', 'note', 'private_note'], 'trim'],

            [['apikey', 'id'], 'required'],
            [['apikey'], 'exist',
                'targetClass' => User::class,
                'targetAttribute' => 'api_key',
            ],
            [['test'], 'in', 'range' => ['validate', 'dry_run']],
            [['id'], 'integer', 'min' => 1, 'max' => PHP_INT_MAX],
            [['id'], 'exist',
                'targetClass' => Battle::class,
                // ExistValidator prefixes the column with the table name itself
                'targetAttribute' => 'id',
                'filter' => function (ActiveQuery $query): void {
                    $query->innerJoinWith('user');
                    $query->andWhere(['{{user}}.[[api_key]]' => $this->apikey]);
                },
                'message' => 'Battle ID does not exist.',
            ],

            [['link_url'], 'url',
                'when' => static fn (self $model, string $attr): bool => ArrayHelper::getValue($model, $attr) !== static::DELETE_MARK,
            ],
            [['link_url'], 'safe',
                'when' => static fn (self $model, string $attr): bool => ArrayHelper::getValue($model, $attr) === static::DELETE_MARK,
            ],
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

    public function save(): Battle
    {
        $battle = Battle::find()
            ->innerJoinWith('user')
            ->andWhere([
                '{{battle}}.[[id]]' => $this->id,
                '{{user}}.[[api_key]]' => $this->apikey,
            ])
            ->orderBy(null)
            ->limit(1)
            ->one();
        if ($battle === null) {
            throw new ServerErrorHttpException();
        }

        if (!TypeHelper::isBlank($this->link_url)) {
            $battle->link_url = $this->link_url === static::DELETE_MARK
                ? null
                : TypeHelper::stringOrNull($this->link_url);
        }

        $keys = ['note', 'private_note'];
        foreach ($keys as $key) {
            if (!TypeHelper::isBlank($this->$key)) {
                $battle->$key = $this->$key === static::DELETE_MARK
                    ? null
                    : TypeHelper::stringOrNull($this->$key);
            }
        }

        if ($battle->dirtyAttributes !== [] && $this->test !== 'dry_run') {
            if (!$battle->save()) {
                throw new ServerErrorHttpException();
            }
        }

        return $battle;
    }
}
