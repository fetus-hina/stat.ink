<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use RuntimeException;
use Yii;
use app\components\helpers\TypeHelper;
use yii\base\Widget;
use yii\bootstrap\BootstrapAsset;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\i18n\Formatter;

use function is_array;
use function preg_last_error_msg;
use function preg_replace;
use function trim;

final class Label extends Widget
{
    /**
     * @var string|array<mixed>|null
     */
    public string|array|null $link = null;
    /**
     * @var string|array<mixed>
     */
    public string|array $format = 'text';
    public mixed $content = null;
    public ?string $color = 'default';
    /**
     * @var array<string, mixed>
     */
    public array $options = [];
    public Formatter $formatter;

    #[Override]
    public function init(): void
    {
        parent::init();

        if (!isset($this->formatter)) {
            $this->formatter = Yii::$app->formatter;
        }
    }

    #[Override]
    public function run(): string
    {
        BootstrapAsset::register($this->view);

        $options = $this->options;
        $tag = ArrayHelper::remove($options, 'tag');

        if (!isset($options['id'])) {
            $options['id'] = $this->getId();
        }

        $class = $options['class'] ?? null;
        if (is_array($class)) {
            $class[] = 'label';
            $class[] = "label-{$this->color}";
        } else {
            $class = trim(preg_replace(
                '/\s+/',
                ' ',
                TypeHelper::stringOrEmpty($class) . " label label-{$this->color}",
            ) ?? throw new RuntimeException(preg_last_error_msg()));
        }
        $options['class'] = $class;

        if (!TypeHelper::isBlankOrEmptyArray($this->link)) {
            return Html::a(
                TypeHelper::stringOrEmpty($this->formatter->format($this->content, $this->format)),
                $this->link,
                $options,
            );
        } else {
            return Html::tag(
                TypeHelper::nonEmptyStringOrNull(TypeHelper::stringOrNull($tag)) ?? 'span',
                TypeHelper::stringOrEmpty($this->formatter->format($this->content, $this->format)),
                $options,
            );
        }
    }
}
