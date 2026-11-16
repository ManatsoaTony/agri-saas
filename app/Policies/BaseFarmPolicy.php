<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class BaseFarmPolicy
{
    public function viewAny(User $user): bool { return $user->farm_id !== null; }

    public function view(User $user, Model $model): bool { return $user->farm_id === $model->farm_id; }

    public function create(User $user): bool { return $user->isManager(); }

    public function update(User $user, Model $model): bool
    {
        return $user->farm_id === $model->farm_id && $user->isManager();
    }

    public function delete(User $user, Model $model): bool { return $this->update($user, $model); }
}
