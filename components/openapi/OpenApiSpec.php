<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\openapi;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use yii\base\Component;
use yii\helpers\Json;
use yii\helpers\Url;

use function array_filter;
use function in_array;
use function ksort;
use function rtrim;
use function substr;
use function vsprintf;

use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

final class OpenApiSpec extends Component
{
    public string $openapi = '3.0.2';
    public ?string $title = null; // should be set
    /**
     * @var array<string, mixed>|null
     */
    public ?array $info = null;
    /**
     * @var array<array<string, string>>|null
     */
    public ?array $servers = null;
    /**
     * @var array<string, mixed>|null
     */
    public ?array $paths = null;
    /**
     * @var array<string, string|null>
     */
    private array $tags = [];
    /**
     * @var string[]
     */
    private array $securitySchemes = [];
    /**
     * @var string[]
     */
    private array $schemas = [];

    #[Override]
    public function init(): void
    {
        parent::init();

        if (($this->info ?? []) === []) {
            $this->info = [
                'title' => (string)$this->title,
                'version' => '1.0.0',
                'contact' => [
                    'name' => Yii::$app->name,
                    'url' => 'https://github.com/fetus-hina/stat.ink',
                ],
                'license' => [
                    'name' => 'CC-BY 4.0',
                    'url' => vsprintf('https://creativecommons.org/licenses/by/4.0/deed.%s', [
                        substr(Yii::$app->language, 0, 2),
                    ]),
                ],
            ];
        }

        if (($this->servers ?? []) === []) {
            $this->servers = [
                [
                    'url' => rtrim(Url::to('/', true), '/'),
                    'description' => 'production',
                ],
                [
                    'url' => 'https://test.stat.ink',
                    'description' => 'staging',
                ],
            ];
        }
    }

    public function renderJson(): string
    {
        $json = [
            'openapi' => $this->openapi,
            'info' => $this->info,
            'servers' => $this->servers,
            'paths' => $this->paths,
            'components' => array_filter([
                'securitySchemes' => $this->renderSecuritySchemes(),
                'schemas' => $this->renderSchemas(),
            ], static fn (mixed $v): bool => !TypeHelper::isBlankOrEmptyArray($v)),
            'tags' => $this->renderTags(),
        ];
        return Json::encode(
            $json,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function renderSecuritySchemes(): array
    {
        $result = [];
        foreach ($this->securitySchemes as $className) {
            $refName = TypeHelper::string($className::oapiSecName());
            $result[$refName] = $className::oapiSecurity();
        }
        return $result;
    }

    public function registerSecurityScheme(string $className): void
    {
        if (!in_array($className, $this->securitySchemes, true)) {
            $this->securitySchemes[] = $className;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function renderSchemas(): array
    {
        $result = [];
        foreach ($this->schemas as $className) {
            $refName = TypeHelper::string($className::oapiRefName());
            $result[$refName] = $className::openApiSchema();
        }
        return $result;
    }

    public function registerSchema(string $className): void
    {
        foreach (TypeHelper::array($className::openApiDepends()) as $depClass) {
            $this->registerSchema(TypeHelper::string($depClass));
        }

        if (!in_array($className, $this->schemas, true)) {
            $this->schemas[] = $className;
        }
    }

    /**
     * @return list<array<string, string>>
     */
    protected function renderTags(): array
    {
        $tags = $this->tags;
        ksort($tags);

        $result = [];
        foreach ($tags as $key => $description) {
            $result[] = array_filter([
                'name' => $key,
                'description' => $description,
            ], static fn (mixed $v): bool => !TypeHelper::isBlank($v));
        }
        return $result;
    }

    public function registerTag(string $key, ?string $description = null): void
    {
        if (!isset($this->tags[$key])) {
            $this->tags[$key] = $description;
        }
    }
}
