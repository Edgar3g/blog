<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Entity\Setting;
use App\Domain\Enum\Locale;
use App\Repository\Contract\SettingRepositoryInterface;

final class SettingService
{
    /** @var list<string> */
    public const array ALLOWED_DATE_FORMATS = ['d M Y', 'Y-m-d', 'd/m/Y'];

    /** @var array<string, Setting>|null */
    private ?array $cache = null;

    public function __construct(private readonly SettingRepositoryInterface $settings)
    {
    }

    public function invalidateCache(): void
    {
        $this->cache = null;
    }

    /**
     * @return array<string, Setting>
     */
    public function all(): array
    {
        if ($this->cache === null) {
            $this->cache = $this->settings->findAll();
        }

        return $this->cache;
    }

    public function get(string $key, string $default = ''): string
    {
        $all = $this->all();

        return isset($all[$key]) ? $all[$key]->value : $default;
    }

    public function getInt(string $key, int $default = 0): int
    {
        $all = $this->all();

        return isset($all[$key]) ? $all[$key]->asInt() : $default;
    }

    public function getBool(string $key, bool $default = false): bool
    {
        $all = $this->all();

        return isset($all[$key]) ? $all[$key]->asBool() : $default;
    }

    public function postsPerPage(): int
    {
        return max(1, min(50, $this->getInt('posts_per_page', 9)));
    }

    public function dateFormat(): string
    {
        $format = trim($this->get('date_format', 'd M Y'));

        return in_array($format, self::ALLOWED_DATE_FORMATS, true) ? $format : 'd M Y';
    }

    /**
     * @return array<string, mixed>
     */
    public function publicViewData(): array
    {
        $siteName = trim($this->get('site_name', 'Nosso Blog'));
        $heroBadge = trim($this->get('hero_badge'));
        $heroTitle = trim($this->get('hero_title'));
        $heroSubtitle = trim($this->get('hero_subtitle'));
        $defaultLocale = Locale::tryFromInput($this->get('default_locale', 'en'))?->value ?? 'en';

        return [
            'siteName' => $siteName !== '' ? $siteName : 'Nosso Blog',
            'heroBadge' => $heroBadge !== '' ? $heroBadge : null,
            'heroTitle' => $heroTitle !== '' ? $heroTitle : null,
            'heroSubtitle' => $heroSubtitle !== '' ? $heroSubtitle : null,
            'footerText' => trim($this->get('footer_text')),
            'defaultLocale' => $defaultLocale,
            'dateFormat' => $this->dateFormat(),
            'showRibbons' => $this->getBool('show_ribbons', true),
            'commentsEnabled' => $this->getBool('comments_enabled', true),
            'registrationEnabled' => $this->getBool('registration_enabled', true),
            'seoDescription' => trim($this->get('seo_description')),
            'seoOgImage' => trim($this->get('seo_og_image')),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function formValues(): array
    {
        return [
            'site_name' => $this->get('site_name', 'Nosso Blog'),
            'hero_badge' => $this->get('hero_badge', ''),
            'hero_title' => $this->get('hero_title', ''),
            'hero_subtitle' => $this->get('hero_subtitle', ''),
            'footer_text' => $this->get('footer_text', ''),
            'default_locale' => Locale::tryFromInput($this->get('default_locale', 'en'))?->value ?? 'en',
            'date_format' => $this->dateFormat(),
            'posts_per_page' => (string) $this->postsPerPage(),
            'show_ribbons' => $this->getBool('show_ribbons', true) ? '1' : '0',
            'comments_enabled' => $this->getBool('comments_enabled', true) ? '1' : '0',
            'comments_auto_approve' => $this->getBool('comments_auto_approve', false) ? '1' : '0',
            'registration_enabled' => $this->getBool('registration_enabled', true) ? '1' : '0',
            'seo_description' => $this->get('seo_description', ''),
            'seo_og_image' => $this->get('seo_og_image', ''),
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{errors: array<string, string>}
     */
    public function updateMany(array $input): array
    {
        $errors = [];

        $siteName = is_string($input['site_name'] ?? null) ? trim($input['site_name']) : '';
        if ($siteName === '' || mb_strlen($siteName) > 120) {
            $errors['site_name'] = 'admin.settings.error_site_name_required';
        }

        $heroBadge = is_string($input['hero_badge'] ?? null) ? trim($input['hero_badge']) : '';
        if (mb_strlen($heroBadge) > 80) {
            $errors['hero_badge'] = 'admin.settings.error_hero_badge_length';
        }

        $heroTitle = is_string($input['hero_title'] ?? null) ? trim($input['hero_title']) : '';
        if (mb_strlen($heroTitle) > 160) {
            $errors['hero_title'] = 'admin.settings.error_hero_title_length';
        }

        $heroSubtitle = is_string($input['hero_subtitle'] ?? null) ? trim($input['hero_subtitle']) : '';
        if (mb_strlen($heroSubtitle) > 500) {
            $errors['hero_subtitle'] = 'admin.settings.error_hero_subtitle_length';
        }

        $footerText = is_string($input['footer_text'] ?? null) ? trim($input['footer_text']) : '';
        if (mb_strlen($footerText) > 255) {
            $errors['footer_text'] = 'admin.settings.error_footer_text_length';
        }

        $rawLocale = is_string($input['default_locale'] ?? null) ? trim($input['default_locale']) : '';
        $defaultLocale = Locale::tryFromInput($rawLocale);
        if ($defaultLocale === null) {
            $errors['default_locale'] = 'admin.settings.error_default_locale_invalid';
        }

        $dateFormat = is_string($input['date_format'] ?? null) ? trim($input['date_format']) : '';
        if (!in_array($dateFormat, self::ALLOWED_DATE_FORMATS, true)) {
            $errors['date_format'] = 'admin.settings.error_date_format_invalid';
        }

        $rawPerPage = is_scalar($input['posts_per_page'] ?? null) ? trim((string) $input['posts_per_page']) : '';
        $postsPerPage = filter_var($rawPerPage, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 50],
        ]);
        if ($postsPerPage === false) {
            $errors['posts_per_page'] = 'admin.settings.error_posts_per_page_range';
        }

        $showRibbons = $this->normalizeBoolString($input['show_ribbons'] ?? null);
        $commentsEnabled = $this->normalizeBoolString($input['comments_enabled'] ?? null);
        $commentsAutoApprove = $this->normalizeBoolString($input['comments_auto_approve'] ?? null);
        $registrationEnabled = $this->normalizeBoolString($input['registration_enabled'] ?? null);

        $seoDescription = is_string($input['seo_description'] ?? null) ? trim($input['seo_description']) : '';
        if (mb_strlen($seoDescription) > 320) {
            $errors['seo_description'] = 'admin.settings.error_seo_description_length';
        }

        $seoOgImage = is_string($input['seo_og_image'] ?? null) ? trim($input['seo_og_image']) : '';
        if ($seoOgImage !== '' && (strlen($seoOgImage) > 500 || !$this->isValidMediaUrl($seoOgImage))) {
            $errors['seo_og_image'] = 'admin.settings.error_seo_og_image_invalid';
        }

        if ($errors !== []) {
            return ['errors' => $errors];
        }

        $this->settings->upsertMany([
            ['key' => 'site_name', 'value' => $siteName, 'type' => 'string'],
            ['key' => 'hero_badge', 'value' => $heroBadge, 'type' => 'string'],
            ['key' => 'hero_title', 'value' => $heroTitle, 'type' => 'string'],
            ['key' => 'hero_subtitle', 'value' => $heroSubtitle, 'type' => 'string'],
            ['key' => 'footer_text', 'value' => $footerText, 'type' => 'string'],
            ['key' => 'default_locale', 'value' => $defaultLocale->value, 'type' => 'string'],
            ['key' => 'date_format', 'value' => $dateFormat, 'type' => 'string'],
            ['key' => 'posts_per_page', 'value' => (string) $postsPerPage, 'type' => 'integer'],
            ['key' => 'show_ribbons', 'value' => $showRibbons, 'type' => 'boolean'],
            ['key' => 'comments_enabled', 'value' => $commentsEnabled, 'type' => 'boolean'],
            ['key' => 'comments_auto_approve', 'value' => $commentsAutoApprove, 'type' => 'boolean'],
            ['key' => 'registration_enabled', 'value' => $registrationEnabled, 'type' => 'boolean'],
            ['key' => 'seo_description', 'value' => $seoDescription, 'type' => 'text'],
            ['key' => 'seo_og_image', 'value' => $seoOgImage, 'type' => 'string'],
        ]);

        $this->invalidateCache();

        return ['errors' => []];
    }

    private function normalizeBoolString(mixed $value): string
    {
        return (is_scalar($value) && in_array((string) $value, ['1', 'on', 'true', 'yes'], true)) ? '1' : '0';
    }

    private function isValidMediaUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        if (str_starts_with($url, '/')) {
            return !str_starts_with($url, '//')
                && !str_contains($url, '\\')
                && !str_contains($url, '..');
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true);
    }
}
