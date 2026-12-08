<?php

namespace App\Policies;

use App\Models\ExportJob;
use App\Models\User;

class ExportJobPolicy
{
    public function view(User $authUser, ExportJob $exportJob): bool
    {
        return $authUser->id === $exportJob->user_id;
    }

    public function delete(User $authUser, ExportJob $exportJob): bool
    {
        return $authUser->id === $exportJob->user_id;
    }
}
