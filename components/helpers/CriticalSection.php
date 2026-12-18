<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use NoDiscard;
use Override;
use Yii;
use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\mutex\Mutex;

use function vsprintf;

final class CriticalSection extends Component
{
    public ?string $name = null;
    public int $timeout = 0;
    public Mutex $mutex;

    /**
     * @return Resource<string>
     */
    #[NoDiscard('the returned Resource undoes its work when it is dropped')]
    public static function lock(
        string $name,
        int $timeout = 0,
        ?Mutex $mutex = null,
    ): Resource {
        $config = [
            'class' => static::class,
            'name' => $name,
            'timeout' => $timeout,
        ];
        if ($mutex !== null) {
            $config['mutex'] = $mutex;
        }

        return Yii::createObject($config)->enter();
    }

    #[Override]
    public function init(): void
    {
        parent::init();

        if (!isset($this->mutex)) {
            $this->mutex = Yii::$app->mutex;
        }
    }

    /**
     * @return Resource<string>
     */
    #[NoDiscard('the returned Resource undoes its work when it is dropped')]
    public function enter(): Resource
    {
        if (TypeHelper::isBlank($this->name)) {
            throw new InvalidConfigException('$mutex->name does not specified.');
        }

        if ($this->timeout < 0) {
            throw new InvalidConfigException('$mutex->timeout is now negative value.');
        }

        Yii::debug(__METHOD__ . '(): Entering a critical section that named ' . $this->name);
        Yii::beginProfile(__METHOD__ . ', acquire');
        $status = $this->mutex->acquire($this->name, $this->timeout);
        Yii::endProfile(__METHOD__ . ', acquire');
        if (!$status) {
            Yii::warning(
                vsprintf('%s(): Resource is busy, could not enter to a critical section that named %s', [
                    __METHOD__,
                    $this->name,
                ]),
            );

            throw new CriticalSectionBusyException('Resource is busy.');
        }

        Yii::debug(__METHOD__ . '(): Entered to a critical section that named ' . $this->name);
        return new Resource($this->name, function ($name): void {
            $this->mutex->release($name);
            Yii::debug(__METHOD__ . '(): Leave from a critical section that named ' . $name);
        });
    }
}
