<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * An institution sees and acts only on its own projects. Which status allows
 * which action is checked where the action happens (409), not here (403).
 */
class ProjectPolicy
{
    private function ownsProject(User $user, Project $project): bool
    {
        return $user->institution !== null
            && $user->institution->id === $project->institution_id;
    }

    public function view(User $user, Project $project): bool
    {
        return $this->ownsProject($user, $project);
    }

    public function update(User $user, Project $project): bool
    {
        return $this->ownsProject($user, $project);
    }
}
