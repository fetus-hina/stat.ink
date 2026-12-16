<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use RuntimeException;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\web\Request as WebRequest;

use function mb_convert_encoding;
use function preg_last_error_msg;
use function preg_replace;
use function trim;

/**
 * This is the model class for table "http_user_agent".
 *
 * @property int $id
 * @property string $user_agent
 *
 * @property UserLoginHistory[] $userLoginHistories
 */
final class HttpUserAgent extends ActiveRecord
{
    public static function findOrCreate(?string $ua = null): ?self
    {
        if ($ua === null) {
            $request = Yii::$app->request;
            $ua = $request instanceof WebRequest ? ($request->userAgent ?? '') : '';
        }

        $ua = (string)mb_convert_encoding($ua, 'UTF-8', 'UTF-8');
        $ua = preg_replace('/[^\x20-\x7e]+/', ' ', $ua) ?? throw new RuntimeException(preg_last_error_msg());
        $ua = preg_replace('/\s+/', ' ', $ua);
        $ua = trim((string)$ua);
        if ($ua === '') {
            return null;
        }

        return Yii::$app->db->transactionEx(static function () use ($ua): ?self {
            if (($model = static::findOne(['user_agent' => $ua])) !== null) {
                return $model;
            }

            $model = Yii::createObject([
                'class' => static::class,
                'user_agent' => $ua,
            ]);
            return $model->save() ? $model : null;
        });
    }

    #[Override]
    public static function tableName(): string
    {
        return 'http_user_agent';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_agent'], 'required'],
            [['user_agent'], 'string'],
            [['user_agent'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_agent' => 'User Agent',
        ];
    }

    /**
     * @return ActiveQuery<UserLoginHistory>
     */
    public function getUserLoginHistories(): ActiveQuery
    {
        return $this->hasMany(UserLoginHistory::class, ['user_agent_id' => 'id']);
    }
}
