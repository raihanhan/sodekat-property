<?php

namespace App\Policies;

use App\Models\Amenity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AmenityPolicy extends AdminResourcePolicy
{
    /**
     * Amenities attached to any listing (including soft-deleted ones) are protected
     * by a RESTRICT foreign key; deactivate them instead.
     *
     * @param  Amenity  $model
     */
    public function delete(User $user, Model $model): bool
    {
        return $user->isAdmin() && ! $model->properties()->withTrashed()->exists();
    }

    /**
     * Bulk deletion is not offered because it cannot skip amenities that are in use.
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }
}
