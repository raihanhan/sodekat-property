<?php

namespace App\Actions\Properties;

use App\Enums\PublicationStatus;
use App\Exceptions\PropertyRuleException;
use App\Models\Property;
use LogicException;

class PublishProperty
{
    /**
     * Make a draft or archived listing publicly visible.
     *
     * published_at records the first publication and is kept on later re-publication.
     * A listing needs a cover image before it can be published.
     */
    public function handle(Property $property): void
    {
        if ($property->trashed()) {
            throw new LogicException('A deleted property cannot be published.');
        }

        if ($property->publication_status === PublicationStatus::Published) {
            return;
        }

        if (! $property->coverImage()->exists()) {
            throw new PropertyRuleException('Tambahkan minimal satu foto sebelum mempublikasikan listing.');
        }

        $property->publication_status = PublicationStatus::Published;
        $property->published_at ??= now();
        $property->archived_at = null;
        $property->save();
    }
}
