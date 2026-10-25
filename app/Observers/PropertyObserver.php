<?php

namespace App\Observers;

use App\Enums\TransactionType;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PropertyObserver
{
    public function creating(Property $property): void
    {
        if (blank($property->slug)) {
            $property->slug = Property::uniqueSlug($property->title);
        }

        $property->created_by_id ??= $this->currentUserId();
        $property->updated_by_id ??= $this->currentUserId();
    }

    public function updating(Property $property): void
    {
        $property->updated_by_id = $this->currentUserId() ?? $property->updated_by_id;
    }

    /**
     * A sale listing never carries a rent period, whichever form or code path saved it.
     */
    public function saving(Property $property): void
    {
        if ($property->transaction_type === TransactionType::Sale) {
            $property->rent_period = null;
        }
    }

    private function currentUserId(): ?int
    {
        $user = Auth::user();

        return $user instanceof User ? $user->id : null;
    }
}
