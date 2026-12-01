<?php

declare(strict_types=1);

namespace App\Core;

use App\Domain\Enum\Locale;
use DateTimeInterface;
use IntlDateFormatter;
use RuntimeException;
use Throwable;

final class ViewRenderer
{
    /** @var array<string, mixed> */
    private array $shared = [];

    public function __construct(
        private readonly string $templatesPath,
        private readonly Translator $translator,
        private readonly Csrf $csrf,
    ) {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], ?string $layout = 'layouts/public'): string
    {
        $content = $this->renderFile($this->resolveTemplatePath($template), $data);

        if ($layout === null) {
            return $content;
        }

        $layoutData = array_merge($data, ['content' => $content]);
        return $this->renderFile($this->resolveTemplatePath($layout), $layoutData);
    }

    /** @param array<string, mixed> $data */
    public function partial(string $template, array $data = []): string
    {
        return $this->renderFile($this->resolveTemplatePath($template), $data);
    }

    public function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string, string|int|float> $params */
    public function t(string $key, array $params = []): string
    {
        return $this->translator->translate($key, $params);
    }

    public function csrfField(): string
    {
        return '<input type="hidden" name="_token" value="' . $this->e($this->csrf->token()) . '">';
    }

    public function csrfToken(): string
    {
        return $this->csrf->token();
    }

    public function locale(): Locale
    {
        return $this->translator->locale();
    }

    public function formatDate(DateTimeInterface $date, int $dateStyle = IntlDateFormatter::MEDIUM): string
    {
        return $this->translator->formatDate($date, $dateStyle);
    }

    private function resolveTemplatePath(string $template): string
    {
        $normalized = str_replace('\\', '/', trim($template, '/'));
        if ($normalized === '' || str_contains($normalized, '..')) {
            throw new RuntimeException(sprintf('Invalid template name "%s".', $template));
        }

        $filePath = rtrim($this->templatesPath, '/\\') . DIRECTORY_SEPARATOR . $normalized . '.php';
        if (!is_file($filePath)) {
            throw new RuntimeException(sprintf('Template "%s" was not found.', $template));
        }

        return $filePath;
    }

    /** @param array<string, mixed> $_viewData */
    private function renderFile(string $_viewFilePath, array $_viewData): string
    {
        $_mergedData = array_merge($this->shared, $_viewData);

        ob_start();
        try {
            extract($_mergedData, EXTR_SKIP);
            include $_viewFilePath;
            return (string) ob_get_clean();
        } catch (Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $e;
        }
    }
}
