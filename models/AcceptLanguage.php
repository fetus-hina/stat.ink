<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\AcceptLanguageQuery;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\StringHelper;

use function array_find;
use function chr;
use function preg_match;
use function str_replace;
use function strcmp;
use function strlen;
use function strtolower;

/**
 * This is the model class for table "accept_language".
 *
 * @property int $id
 * @property string $rule
 * @property int $language_id
 *
 * @property Language $language
 */
final class AcceptLanguage extends ActiveRecord
{
    #[Override]
    public static function find(): AcceptLanguageQuery
    {
        return new AcceptLanguageQuery(static::class);
    }

    public static function findMatched(string $test): ?self
    {
        return array_find(
            static::find()->all(),
            static fn (self $self): bool => $self->isMatch($test),
        );
    }

    #[Override]
    public static function tableName(): string
    {
        return 'accept_language';
    }

    public static function compare(self $a, self $b): int
    {
        $ruleA = $a->rule;
        $ruleB = $b->rule;

        if ($ruleA === '*' || $ruleB === '*') {
            return $ruleA === '*' ? 1 : -1;
        }

        return strlen($ruleB) - strlen($ruleA)
            ?: strcmp(str_replace('*', chr(0), $ruleA), str_replace('*', chr(0), $ruleB));
    }

    public function isMatch(string $test): bool
    {
        $test = strtolower($test);

        if (preg_match('/^([a-z]+)\*$/', $this->rule, $match) === 1) { // "ja*" form
            // test it as "ja or ja-*"
            return ($test === $match[1]) || StringHelper::matchWildcard($match[1] . '-*', $test);
        }

        return StringHelper::matchWildcard($this->rule, $test);
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['rule', 'language_id'], 'required'],
            [['language_id'], 'default', 'value' => null],
            [['language_id'], 'integer'],
            [['rule'], 'string', 'max' => 17],
            [['rule'], 'unique'],
            [['language_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Language::class,
                'targetAttribute' => ['language_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'rule' => 'Rule',
            'language_id' => 'Language ID',
        ];
    }

    /**
     * @return ActiveQuery<Language>
     */
    public function getLanguage(): ActiveQuery
    {
        return $this->hasOne(Language::class, ['id' => 'language_id']);
    }
}
