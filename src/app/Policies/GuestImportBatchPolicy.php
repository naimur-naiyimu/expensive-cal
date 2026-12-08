<?php

namespace App\Policies;

use App\Models\GuestImportBatch;
use App\Models\User;

class GuestImportBatchPolicy
{
    public function view(User $authUser, GuestImportBatch $batch): bool
    {
        return $authUser->id === $batch->user_id;
    }
}
