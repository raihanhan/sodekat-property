<?php

namespace App\Policies;

use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PropertyImagePolicy extends AdminResourcePolicy
{
    /**
     * @param  PropertyImage  $model
     */
    public function update(User $user, Model $model): bool
    {
        return $user->isAdmin() && ! $model->property?->trashed();
    }

    /**
     * @param  PropertyImage  $model
     */
    public function delete(User $user, Model $model): bool
    {
        return $user->isAdmin() && ! $model->property?->trashed();
    }

    /**
     * Images are deleted one by one so the cover and last-image rules apply to each.
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }
}
