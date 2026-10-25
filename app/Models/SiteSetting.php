<?php

namespace App\Models;

use App\Enums\SiteSettingKey;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Public website content only. The enum cast rejects keys outside the
 * SiteSettingKey whitelist, so secrets cannot be stored by accident.
 *
 * @property int $id
 * @property SiteSettingKey $key
 * @property mixed $value
 */
#[Fillable(['key', 'value'])]
class SiteSetting extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => app(SiteSettings::class)->flush());
        static::deleted(fn () => app(SiteSettings::class)->flush());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => SiteSettingKey::class,
            'value' => 'json',
        ];
    }
}
