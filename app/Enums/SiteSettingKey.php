<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Whitelist of editable website settings. Only public website content belongs
 * here: never add keys for passwords, API keys, or other secrets.
 */
enum SiteSettingKey: string implements HasLabel
{
    case Tagline = 'tagline';
    case HeroTitle = 'hero_title';
    case HeroSubtitle = 'hero_subtitle';
    case AboutContent = 'about_content';
    case ContactPhone = 'contact_phone';
    case ContactWhatsapp = 'contact_whatsapp';
    case ContactEmail = 'contact_email';
    case OfficeAddress = 'office_address';
    case OfficeHours = 'office_hours';
    case InstagramUrl = 'instagram_url';
    case FacebookUrl = 'facebook_url';
    case TiktokUrl = 'tiktok_url';
    case YoutubeUrl = 'youtube_url';
    case DefaultSeoDescription = 'default_seo_description';

    public function getLabel(): string
    {
        return match ($this) {
            self::Tagline => 'Tagline',
            self::HeroTitle => 'Judul hero',
            self::HeroSubtitle => 'Subjudul hero',
            self::AboutContent => 'Konten halaman Tentang',
            self::ContactPhone => 'Telepon kantor',
            self::ContactWhatsapp => 'WhatsApp default',
            self::ContactEmail => 'Email kantor',
            self::OfficeAddress => 'Alamat kantor',
            self::OfficeHours => 'Jam operasional',
            self::InstagramUrl => 'URL Instagram',
            self::FacebookUrl => 'URL Facebook',
            self::TiktokUrl => 'URL TikTok',
            self::YoutubeUrl => 'URL YouTube',
            self::DefaultSeoDescription => 'Deskripsi SEO default',
        };
    }
}
