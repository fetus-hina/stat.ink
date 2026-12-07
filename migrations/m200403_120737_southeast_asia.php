<?php

/**
 * @copyright Copyright (C) 2015-2020 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;
use yii\helpers\ArrayHelper;

final class m200403_120737_southeast_asia extends Migration
{
    #[Override]
    public function safeUp()
    {
        $tzGroupId = $this->upTzGroup();
        $regionId = $this->getRegionId();
        $tldIdMap = $this->upCountries();
        $order = 10 * ceil(
            (1 + (int)(new Query())->select('MAX([[order]])')->from('timezone')->scalar()) / 10,
        );
        foreach ($this->getData() as $cctld => $info) {
            foreach ($info['tz'] as $tzIdStr => $tzName) {
                $this->insert('timezone', [
                    'identifier' => $tzIdStr,
                    'name' => $tzName,
                    'order' => $order++,
                    'region_id' => $regionId,
                    'group_id' => $tzGroupId,
                ]);
                $this->insert('timezone_country', [
                    'timezone_id' => $this->key2id('timezone', $tzIdStr, 'identifier'),
                    'country_id' => $tldIdMap[$cctld],
                ]);
            }
        }

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $data = $this->getData();

        $tzIdentifiers = ArrayHelper::toFlatten(array_map(
            static fn (array $info): array => array_keys($info['tz']),
            array_values($data),
        ));

        $tzIds = (new Query())
            ->select('id')
            ->from('timezone')
            ->where(['identifier' => $tzIdentifiers])
            ->column();

        $countryIds = (new Query())
            ->select('id')
            ->from('country')
            ->where(['key' => array_keys($data)])
            ->column();

        $this->delete('timezone_country', ['or',
            ['timezone_id' => $tzIds],
            ['country_id' => $countryIds],
        ]);

        $this->delete('timezone', ['id' => $tzIds]);
        $this->delete('country', ['id' => $countryIds]);
        $this->delete('timezone_group', ['id' => $this->getTzGroupId()]);

        return true;
    }

    private function upTzGroup(): int
    {
        $this->insert('timezone_group', [
            'order' => 11,
            'name' => 'Southeast Asia',
        ]);

        return $this->getTzGroupId();
    }

    private function getTzGroupId(): int
    {
        return $this->key2id('timezone_group', 'Southeast Asia', 'name');
    }

    private function getRegionId(): int
    {
        return $this->key2id('region', 'jp');
    }

    /**
     * @return array<string, int>
     */
    private function upCountries(): array
    {
        $data = $this->getData();
        $this->batchInsert('country', ['key', 'name'], array_map(
            static fn (string $cctld, array $cInfo): array => [$cctld, $cInfo['name']],
            array_keys($data),
            array_values($data),
        ));

        return ArrayHelper::map(
            (new Query())->select('*')->from('country')->where(['key' => array_keys($data)])->all(),
            static fn (array $row): string => TypeHelper::string($row['key']),
            static fn (array $row): int => TypeHelper::int($row['id']),
        );
    }

    /**
     * @return array<string, array{name: string, tz: array<string, string>}>
     */
    private function getData(): array
    {
        return [
            'bn' => [
                'name' => 'Brunei',
                'tz' => [
                    'Asia/Brunei' => 'Brunei',
                ],
            ],
            'kh' => [
                'name' => 'Cambodia',
                'tz' => [
                    'Asia/Phnom_Penh' => 'Cambodia',
                ],
            ],
            'tl' => [
                'name' => 'East Timor',
                'tz' => [
                    'Asia/Dili' => 'East Timor',
                ],
            ],
            'id' => [
                'name' => 'Indonesia',
                'tz' => [
                    'Asia/Jayapura' => 'Indonesia (East)',
                    'Asia/Makassar' => 'Indonesia (Central; Bali)',
                    'Asia/Jakarta' => 'Indonesia (West; Jakarta)',
                ],
            ],
            'la' => [
                'name' => 'Laos',
                'tz' => [
                    'Asia/Vientiane' => 'Laos',
                ],
            ],
            'my' => [
                'name' => 'Malaysia',
                'tz' => [
                    'Asia/Kuala_Lumpur' => 'Malaysia',
                ],
            ],
            'mm' => [
                'name' => 'Myanmar',
                'tz' => [
                    'Asia/Yangon' => 'Myanmar',
                ],
            ],
            'ph' => [
                'name' => 'Philippines',
                'tz' => [
                    'Asia/Manila' => 'Philippines',
                ],
            ],
            'sg' => [
                'name' => 'Singapore',
                'tz' => [
                    'Asia/Singapore' => 'Singapore',
                ],
            ],
            'th' => [
                'name' => 'Thailand',
                'tz' => [
                    'Asia/Bangkok' => 'Thailand',
                ],
            ],
            'vn' => [
                'name' => 'Vietnam',
                'tz' => [
                    'Asia/Ho_Chi_Minh' => 'Vietnam',
                ],
            ],
        ];
    }
}
