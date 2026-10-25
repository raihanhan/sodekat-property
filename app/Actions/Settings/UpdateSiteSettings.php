<?php

namespace App\Actions\Settings;

use App\Enums\SiteSettingKey;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;

class UpdateSiteSettings
{
    /**
     * Save whitelisted settings; empty values remove the stored row so the
     * public site falls back to its neutral defaults.
     *
     * @param  array<string, mixed>  $values  Keyed by SiteSettingKey values.
     */
    public function handle(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach (SiteSettingKey::cases() as $key) {
                if (! array_key_exists($key->value, $values)) {
                    continue;
                }

                $value = is_string($values[$key->value]) ? trim($values[$key->value]) : null;

                if ($value === null || $value === '') {
                    SiteSetting::query()->where('key', $key)->delete();

                    continue;
                }

                SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });
    }
}
