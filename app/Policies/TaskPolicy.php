<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model (RACI access control).
     */
    public function view(User $user, Task $task): bool
    {
        // User can view if they are:
        // R (Responsible), C (Consulted), A (Accountable), I (Informed), or Creator
        return $user->id === $task->responsible_id
            || $user->id === $task->consulted_id
            || $user->id === $task->accountable_id
            || $user->id === $task->created_by
            || ($task->informed_user_ids && in_array($user->id, $task->informed_user_ids));
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Task $task): bool
    {
        // Only responsible, accountable, or creator can update
        return $user->id === $task->responsible_id
            || $user->id === $task->accountable_id
            || $user->id === $task->created_by;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Task $task): bool
    {
        // Only responsible user can delete
        return $user->id === $task->responsible_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Task $task): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Task $task): bool
    {
        return false;
    }
}
