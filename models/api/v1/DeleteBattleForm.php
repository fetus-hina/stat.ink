<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\api\v1;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\validators\NotArrayValidator;
use app\models\Battle;
use app\models\User;
use app\models\openapi\Apikey;
use app\models\openapi\Util;
use yii\base\Model;
use yii\helpers\ArrayHelper;

use function count;
use function filter_var;
use function implode;
use function in_array;
use function is_array;
use function is_scalar;
use function vsprintf;

use const FILTER_VALIDATE_INT;

final class DeleteBattleForm extends Model
{
    use Util;

    // API
    public mixed $apikey = null;
    public mixed $test = null;

    // target
    public mixed $id = null;

    // read-only properties
    /** @var list<array{id: mixed, error: string|null}> */
    public array $deletedIdList = [];
    /** @var list<array{id: mixed, error: string|null}> */
    public array $errorIdList = [];

    #[Override]
    public function rules(): array
    {
        return [
            // id takes a scalar or an array of them
            [['apikey', 'test'], NotArrayValidator::class],
            [['apikey', 'id'], 'required'],
            [['apikey'], 'exist',
                'targetClass' => User::class,
                'targetAttribute' => 'api_key',
            ],
            [['test'], 'in', 'range' => ['validate', 'dry_run']],
            [['id'], 'validateBattleId'],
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

    public function validateBattleId(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }

        $ids = ArrayHelper::getValue($this, $attribute);
        if (is_scalar($ids)) {
            $ids = [$ids];
            Yii::configure($this, [$attribute => $ids]);
        }

        if (!is_array($ids)) {
            $this->addError($attribute, "{$attribute} should be an array of or scalar ID.");
            return;
        }

        if (count($ids) > 100) {
            $this->addError($attribute, 'too many values.');
            return;
        }

        $valueErrors = [];
        foreach ($ids as $id) {
            if (!is_scalar($id)) {
                $this->addError($attribute, "{$attribute} should be an array of or scalar ID.");
                return;
            }
            if (in_array(filter_var($id, FILTER_VALIDATE_INT), [0, false], true)) {
                $valueErrors[] = (string)$id;
            }
        }

        if ($valueErrors !== []) {
            $this->addError($attribute, vsprintf('%s has non-integer value(s): %s', [
                $attribute,
                implode(', ', $valueErrors),
            ]));
            return;
        }
    }

    public function save(): bool
    {
        $this->deletedIdList = [];
        $this->errorIdList = [];

        if ($this->hasErrors()) {
            return false;
        }

        if (($user = User::findOne(['api_key' => $this->apikey])) === null) {
            $this->addError('apikey', 'User does not exist.');
            return false;
        }

        foreach (is_array($this->id) ? $this->id : [] as $id) {
            $battle = Battle::findOne(['id' => (int)TypeHelper::stringOrEmpty($id)]);
            if ($battle === null) {
                $this->errorIdList[] = [
                    'id' => $id,
                    'error' => 'not found',
                ];
                continue;
            }

            if ($battle->user_id !== $user->id) {
                $this->errorIdList[] = [
                    'id' => $id,
                    'error' => 'user not match',
                ];
                continue;
            }

            if ($battle->is_automated) {
                $this->errorIdList[] = [
                    'id' => $id,
                    'error' => 'automated result',
                ];
                continue;
            }

            if (TypeHelper::isBlank($this->test)) {
                $battle->delete();
            }

            $this->deletedIdList[] = [
                'id' => $id,
                'error' => null,
            ];
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc1', 'Delete information'),
            'properties' => [
                'apikey' => static::oapiRef(Apikey::class),
                'id' => [
                    'description' => Yii::t('app-apidoc1', 'ID(s) to be deleted'),
                    'oneOf' => [
                        [
                            'type' => 'integer',
                            'format' => 'int64',
                        ],
                        [
                            'type' => 'array',
                            'items' => [
                                'type' => 'integer',
                                'format' => 'int64',
                            ],
                        ],
                    ],
                ],
                'test' => [
                    'type' => 'string',
                    'description' => implode("\n", [
                        Yii::t('app-apidoc1', 'For testing'),
                        '',
                        static::oapiKeyValueTable(
                            Yii::t('app-apidoc1', 'Action'),
                            'app-apidoc1',
                            [
                                [
                                    'key' => 'validate',
                                    'name' => 'Validate only. Returns simple result.',
                                ],
                                [
                                    'key' => 'dry_run',
                                    'name' => 'Do more action but not to be deleted.',
                                ],
                            ],
                        ),
                    ]),
                    'enum' => [
                        'validate',
                        'dry_run',
                    ],
                ],
            ],
            'example' => [
                'apikey' => 'fw50hytJKRe91FHuL4-K_SnzQ9Fwgwf2t_It3mQSuBU',
                'id' => [42, 100, 101],
                'test' => null,
            ],
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            Apikey::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openapiExample(): array
    {
        return [
        ];
    }
}
