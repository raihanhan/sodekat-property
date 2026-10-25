<?php

namespace App\Actions\Properties;

use App\Enums\PublicationStatus;
use App\Models\Property;
use LogicException;

class RevertPropertyToDraft
{
    /**
     * Take a published or archived listing back to draft for further editing.
     */
    public function handle(Property $property): void
    {
        if ($property->trashed()) {
            throw new LogicException('A deleted property cannot be reverted to draft.');
        }

        if ($property->publication_status === PublicationStatus::Draft) {
            return;
        }

        $property->publication_status = PublicationStatus::Draft;
        $property->archived_at = null;
        $property->save();
    }
}
