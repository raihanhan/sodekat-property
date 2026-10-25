<?php

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PropertyPolicy extends AdminResourcePolicy
{
    /**
     * @param  Property  $model
     */
    public function update(User $user, Model $model): bool
    {
        return $user->isAdmin() && ! $model->trashed();
    }

    /**
     * @param  Property  $model
     */
    public function delete(User $user, Model $model): bool
    {
        return $user->isAdmin() && ! $model->trashed();
    }

    /**
     * @param  Property  $model
     */
    public function restore(User $user, Model $model): bool
    {
        return $user->isAdmin() && $model->trashed();
    }

    /**
     * Permanent deletion is only offered for listings already in the trash.
     *
     * @param  Property  $model
     */
    public function forceDelete(User $user, Model $model): bool
    {
        return $user->isAdmin() && $model->trashed();
    }

    public function publish(User $user, Property $property): bool
    {
        return $user->isAdmin()
            && ! $property->trashed()
            && $property->publication_status !== PublicationStatus::Published;
    }

    public function archive(User $user, Property $property): bool
    {
        return $user->isAdmin()
            && ! $property->trashed()
            && $property->publication_status === PublicationStatus::Published;
    }

    public function revertToDraft(User $user, Property $property): bool
    {
        return $user->isAdmin()
            && ! $property->trashed()
            && $property->publication_status !== PublicationStatus::Draft;
    }
}
