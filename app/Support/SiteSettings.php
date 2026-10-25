<?php

namespace App\Support;

use App\Enums\SiteSettingKey;
use App\Models\SiteSetting;

/**
 * Read access to the whitelisted website settings, loaded once per request.
 * Values are public website content only; see App\Enums\SiteSettingKey.
 */
class SiteSettings
{
    /**
     * @var array<string, mixed>|null
     */
    private ?array $values = null;

    public function get(SiteSettingKey $key, ?string $default = null): ?string
    {
        $value = $this->values()[$key->value] ?? null;

        return is_string($value) && trim($value) !== '' ? $value : $default;
    }

    /**
     * Contact and profile details shared with every public page.
     *
     * @return array{tagline: string, whatsapp: string|null, phone: string|null, email: string|null, address: string|null, officeHours: string|null, social: array<string, string>}
     */
    public function publicProfile(): array
    {
        $social = array_filter([
            'instagram' => $this->get(SiteSettingKey::InstagramUrl),
            'facebook' => $this->get(SiteSettingKey::FacebookUrl),
            'tiktok' => $this->get(SiteSettingKey::TiktokUrl),
            'youtube' => $this->get(SiteSettingKey::YoutubeUrl),
        ], fn (?string $url): bool => $url !== null && str_starts_with($url, 'https://'));

        $whatsapp = $this->get(SiteSettingKey::ContactWhatsapp);

        return [
            'tagline' => $this->get(SiteSettingKey::Tagline, 'Temukan properti yang tepat untuk Anda'),
            'whatsapp' => WhatsApp::isValidNumber($whatsapp) ? $whatsapp : null,
            'phone' => $this->get(SiteSettingKey::ContactPhone),
            'email' => $this->get(SiteSettingKey::ContactEmail),
            'address' => $this->get(SiteSettingKey::OfficeAddress),
            'officeHours' => $this->get(SiteSettingKey::OfficeHours),
            'social' => $social,
        ];
    }

    /**
     * Drop the loaded values so the next read sees changes saved in this process.
     */
    public function flush(): void
    {
        $this->values = null;
    }

    /**
     * @return array<string, mixed>
     */
    private function values(): array
    {
        return $this->values ??= SiteSetting::query()
            ->get(['key', 'value'])
            ->mapWithKeys(fn (SiteSetting $setting): array => [$setting->key->value => $setting->value])
            ->all();
    }
}
