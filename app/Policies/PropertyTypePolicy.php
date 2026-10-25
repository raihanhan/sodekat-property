<?php

namespace App\Policies;

use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PropertyTypePolicy extends AdminResourcePolicy
{
    /**
     * Records referenced by any listing (including soft-deleted ones) are protected
     * by a RESTRICT foreign key; deactivate them instead.
     *
     * @param  PropertyType  $model
     */
    public function delete(User $user, Model $model): bool
    {
        return $user->isAdmin() && ! $model->properties()->withTrashed()->exists();
    }

    /**
     * Bulk deletion is not offered because it cannot skip records that are in use.
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }
}
