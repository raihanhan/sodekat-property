<?php

namespace App\Support;

use App\Enums\SiteSettingKey;
use Illuminate\Support\Str;

/**
 * Builds the public-safe SEO props each public page renders into <head>.
 * Only data that is already shown on the page goes into metadata.
 */
class Seo
{
    private const string DEFAULT_DESCRIPTION = 'Telusuri properti yang dijual dan disewakan, lengkap dengan harga, luas, lokasi, dan kontak yang jelas.';

    public function __construct(private SiteSettings $settings) {}

    /**
     * @return array{title: string, description: string, canonical: string, robots: string, type: string, image: string|null}
     */
    public function page(string $title, ?string $description, string $canonical, bool $indexable = true, ?string $image = null, string $type = 'website'): array
    {
        return [
            'title' => $title,
            'description' => self::excerpt($description ?? $this->settings->get(SiteSettingKey::DefaultSeoDescription, self::DEFAULT_DESCRIPTION) ?? self::DEFAULT_DESCRIPTION),
            'canonical' => $canonical,
            // "follow" keeps links crawlable even on pages that should not be indexed.
            'robots' => $indexable ? 'index, follow' : 'noindex, follow',
            'type' => $type,
            'image' => $image,
        ];
    }

    /**
     * Plain-text excerpt suitable for a meta description.
     */
    public static function excerpt(string $text, int $limit = 155): string
    {
        $plain = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));

        return Str::limit($plain, $limit, '…', preserveWords: true);
    }
}
