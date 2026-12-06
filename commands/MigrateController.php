<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use Override;
use app\components\helpers\TypeHelper;
use yii\base\InvalidConfigException;
use yii\console\controllers\MigrateController as BaseController;

use function array_keys;
use function array_merge;
use function implode;
use function is_string;
use function sprintf;

final class MigrateController extends BaseController
{
    #[Override]
    public $templateFile = '@app/views/migration/default_migration.php';
    /**
     * @var string|bool|null The template of the migration: a key of $generatorTemplateFiles, or "default"
     */
    public string|bool|null $template = null;

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->setUpGenerateTemplateFiles();
    }

    protected function setUpGenerateTemplateFiles(): void
    {
        $prefix = '@app/views/migration';
        $files = [
            'gear2' => "{$prefix}/gear2_migration.php",
            'map2' => "{$prefix}/map2_migration.php",
            'salmon-weapon2' => "{$prefix}/salmon_weapon2_migration.php",
            'stage2' => "{$prefix}/map2_migration.php",
            'version2' => "{$prefix}/version2_migration.php",
            'version3' => "{$prefix}/version3_migration.php",
            'weapon2' => "{$prefix}/weapon2_migration.php",
            'weapon3' => "{$prefix}/weapon3_migration.php",
        ];

        foreach ($files as $key => $file) {
            if (!isset($this->generatorTemplateFiles[$key])) {
                $this->generatorTemplateFiles[$key] = $file;
            }
        }
    }

    #[Override]
    public function options($actionID): array
    {
        return array_merge(
            parent::options($actionID),
            $actionID === 'create' ? ['template'] : [],
        );
    }

    /**
     * @param array<string, mixed> $params
     */
    #[Override]
    protected function generateMigrationSourceCode($params): string
    {
        $template = $this->template;
        if ($template !== 'default') {
            if (!is_string($template) || !isset($this->generatorTemplateFiles[$template])) {
                throw new InvalidConfigException(sprintf(
                    'You must specify --template={%s,default}',
                    implode(',', array_keys($this->generatorTemplateFiles)),
                ));
            }

            $this->templateFile = TypeHelper::string($this->generatorTemplateFiles[$template]);
        }

        return parent::generateMigrationSourceCode($params);
    }
}
