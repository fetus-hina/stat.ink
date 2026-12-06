<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use RuntimeException;
use Yii;
use app\components\validators\IdnToPunycodeFilterValidator;
use yii\base\Model;

use function is_scalar;
use function preg_last_error_msg;
use function preg_replace;
use function trim;

final class BattleForm extends Model
{
    /**
     * @var int|string|null
     */
    public mixed $lobby_id = null;
    /**
     * @var int|string|null
     */
    public mixed $rule_id = null;
    /**
     * @var int|string|null
     */
    public mixed $map_id = null;
    /**
     * @var int|string|null
     */
    public mixed $weapon_id = null;
    /**
     * @var string|null
     */
    public mixed $link_url = null;
    /**
     * @var string|null
     */
    public mixed $note = null;
    /**
     * @var string|null
     */
    public mixed $private_note = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['lobby_id', 'rule_id', 'map_id', 'weapon_id', 'link_url', 'note', 'private_note'], 'filter',
                'filter' => static function (mixed $value): mixed {
                    // The values other than scalars (an array, for example) are left to the validators
                    if (!is_scalar($value) && $value !== null) {
                        return $value;
                    }

                    $value = trim((string)$value);
                    return $value === '' ? null : $value;
                },
            ],
            // Checked before the exist validators, which pass the value to the database as it is
            [['lobby_id', 'rule_id', 'map_id', 'weapon_id'], 'integer', 'min' => 1],
            // The IDs are INTEGER columns. The upper bound is another rule, which is skipped after an error
            // of the rule above, as NumberValidator also compares a value that is not a number with it.
            [['lobby_id', 'rule_id', 'map_id', 'weapon_id'], 'integer', 'max' => 0x7fffffff],
            [['lobby_id'], 'exist',
                'targetClass' => Lobby::class,
                'targetAttribute' => 'id',
            ],
            [['rule_id'], 'exist',
                'targetClass' => Rule::class,
                'targetAttribute' => 'id',
            ],
            [['map_id'], 'exist',
                'targetClass' => Map::class,
                'targetAttribute' => 'id',
            ],
            [['weapon_id'], 'exist',
                'targetClass' => Weapon::class,
                'targetAttribute' => 'id',
            ],
            [['link_url'], 'url', 'enableIDN' => true],
            [['link_url'], IdnToPunycodeFilterValidator::class],
            [['note', 'private_note'], 'string'],
            [['link_url', 'note', 'private_note'], 'filter', 'filter' => static function (mixed $value): mixed {
                // The values other than scalars are left as they are, which the validators above reject
                if (!is_scalar($value) && $value !== null) {
                    return $value;
                }

                $value = (string)$value;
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
            'lobby_id' => Yii::t('app', 'Lobby'),
            'rule_id' => Yii::t('app', 'Mode'),
            'map_id' => Yii::t('app', 'Stage'),
            'weapon_id' => Yii::t('app', 'Weapon'),
            'link_url' => Yii::t('app', 'URL related to this battle'),
            'note' => Yii::t('app', 'Note (public)'),
            'private_note' => Yii::t('app', 'Note (private)'),
        ];
    }
}
