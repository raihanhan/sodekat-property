<?php

namespace App\Actions\Properties;

use App\Enums\PublicationStatus;
use App\Models\Property;
use LogicException;

class ArchiveProperty
{
    /**
     * Withdraw a published listing from the public site while keeping its record.
     */
    public function handle(Property $property): void
    {
        if ($property->publication_status !== PublicationStatus::Published) {
            throw new LogicException('Only published properties can be archived.');
        }

        $property->publication_status = PublicationStatus::Archived;
        $property->archived_at = now();
        $property->save();
    }
}
