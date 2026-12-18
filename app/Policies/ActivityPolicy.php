<?php

namespace App\Policies;

use App\Models\User;

class ActivityPolicy extends BaseFarmPolicy
{
    public function create(User $user): bool
    {
        return $user->farm_id !== null;
    }
}
