<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\components\Version;
use app\components\helpers\TypeHelper;
use app\models\Agent;
use app\models\AgentAttribute;
use app\models\IkalogVersion;
use yii\db\ActiveQuery;

use function in_array;
use function preg_match;
use function rawurlencode;
use function sprintf;
use function trim;

/**
 * Implements what gii does not generate for Agent
 *
 * @property AgentAttribute|null $agentAttribute
 * @property-read string|null $productUrl
 * @property-read string|null $versionUrl
 * @property-read bool $isIkaLog
 */
#[InjectTo([Agent::class])]
trait AgentTrait
{
    /**
     * @return ActiveQuery<AgentAttribute>
     */
    public function getAgentAttribute(): ActiveQuery
    {
        return $this->hasOne(AgentAttribute::class, ['name' => 'name']);
    }

    public function getIsAutomatedByDefault(): bool
    {
        $attr = $this->agentAttribute;
        return $attr !== null && $attr->is_automated;
    }

    public function getProductUrl(): ?string
    {
        if (($attr = $this->agentAttribute) === null) {
            return null;
        }
        if (trim((string)$attr->link_url) === '') {
            return null;
        }
        return Yii::t('app-link', $attr->link_url ?? '');
    }

    public function getVersionUrl(): ?string
    {
        if ($this->getIsIkalog() && preg_match('/^[0-9a-f]{7,}/', $this->version, $match) === 1) {
            $ikalog = IkalogVersion::findOneByRevision($match[0]);
            if ($ikalog !== null) {
                return sprintf(
                    'https://github.com/hasegaw/IkaLog/tree/%s',
                    rawurlencode($ikalog->revision),
                );
            }
        }
        if ($this->getIsStatinkWeb()) {
            if (preg_match('/\(([0-9a-f]{7,}\b)/', $this->version, $match) === 1) {
                $version = Version::getFullHash($match[1]);
                if (!TypeHelper::isBlank($version)) {
                    return sprintf(
                        'https://github.com/fetus-hina/stat.ink/tree/%s',
                        rawurlencode($version),
                    );
                }
            }
        }
        return null;
    }

    public function getIsIkaRec(): bool
    {
        return in_array($this->name, [
            'IkaRec',
            'IkaRecord',
            'IkaRec-en',
        ], true);
    }

    public function getIsIkalog(): bool
    {
        return $this->name === 'IkaLog' || $this->name === 'TakoLog';
    }

    public function getIsStatinkWeb(): bool
    {
        return $this->name === 'stat.ink web client';
    }

    public function getIsOldIkalogAsAtTheTime(mixed $t = null): bool
    {
        return false;
    }
}
