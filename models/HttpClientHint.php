<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use LogicException;
use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\ch\SfItem;
use app\models\ch\SfList;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\Json;
use yii\web\HeaderCollection;
use yii\web\Request as WebRequest;

use function base64_encode;
use function hash;
use function is_bool;
use function is_string;
use function ksort;
use function preg_match;
use function rtrim;

use const SORT_STRING;

/**
 * This is the model class for table "http_client_hint".
 *
 * @property int $id
 * @property string $hash
 * @property array<string, string> $value
 *
 * @property UserLoginHistory[] $userLoginHistories
 */
final class HttpClientHint extends ActiveRecord
{
    /**
     * @param array<string, mixed>|null $data
     */
    public static function findOrCreate(?array $data = null): ?self
    {
        if ($data === null) {
            $data = static::createDataFromHeaders();
        }

        if (($data ?? []) === []) {
            return null;
        }
        ksort($data, SORT_STRING);

        $json = [];
        foreach ($data as $k => $v) {
            $json[$k] = TypeHelper::stringOrNull($v) ?? '';
        }
        $jsonStr = Json::encode($json);
        $hash = rtrim(base64_encode(hash('sha3-256', $jsonStr, true)), '=');

        return Yii::$app->db->transactionEx(static function () use ($json, $hash): ?self {
            if (($model = static::findOne(['hash' => $hash])) !== null) {
                return $model;
            }

            // The array, which the jsonb column stores as an object; a string would be stored as a
            // JSON string
            $model = Yii::createObject([
                'class' => static::class,
                'hash' => $hash,
                'value' => $json,
            ]);
            return $model->save() ? $model : null;
        });
    }

    #[Override]
    public static function tableName(): string
    {
        return 'http_client_hint';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['hash', 'value'], 'required'],
            [['value'], 'safe'],
            [['hash'], 'string', 'max' => 43],
            [['hash'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'hash' => 'Hash',
            'value' => 'Value',
        ];
    }

    /**
     * @return ActiveQuery<UserLoginHistory>
     */
    public function getUserLoginHistories(): ActiveQuery
    {
        return $this->hasMany(UserLoginHistory::class, ['client_hint_id' => 'id']);
    }

    /**
     * @return array<string, SfItem|SfList>|null
     */
    public static function createDataFromHeaders(?HeaderCollection $headers = null): ?array
    {
        if ($headers === null) {
            $request = Yii::$app->getRequest();
            if (!$request instanceof WebRequest) {
                return null;
            }

            $headers = $request->getHeaders();
        }

        $results = [];
        foreach (self::getSupportedHeaders() as $key => $type) {
            if ($headers->has($key)) {
                $value = self::convertHeaderValue((string)$headers->get($key), $type);
                if ($value !== null) {
                    $results[$key] = $value;
                }
            }
        }

        return $results !== [] ? $results : null;
    }

    private static function convertHeaderValue(string $value, string $type): SfItem|SfList|null
    {
        if ($type === 'list') {
            if (($list = SfList::create($value)) === null) {
                return null;
            }

            if ($list->items === []) {
                return null;
            }

            foreach ($list->items as $item) {
                if (
                    !is_string($item->value) ||
                    preg_match('/\A[\x20-\x7e]+\z/', $item->value) !== 1
                ) {
                    return null;
                }
            }

            return $list;
        }

        if (($item = SfItem::create($value)) === null) {
            return null;
        }

        switch ($type) {
            case 'string':
                if (
                    !is_string($item->value) ||
                    preg_match('/\A[\x20-\x7e]+\z/', $item->value) !== 1
                ) {
                    return null;
                }
                return $item;

            case 'boolean':
                return is_bool($item->value) ? $item : null;

            default:
                throw new LogicException('BUG');
        }
    }

    /**
     * @return array<string, string>
     */
    private static function getSupportedHeaders(): array
    {
        return [
            'sec-ch-ua' => 'list',
            'sec-ch-ua-arch' => 'string',
            'sec-ch-ua-full-version' => 'string',
            'sec-ch-ua-mobile' => 'boolean',
            'sec-ch-ua-model' => 'string',
            'sec-ch-ua-platform' => 'string',
            'sec-ch-ua-platform-version' => 'string',
        ];
    }
}
