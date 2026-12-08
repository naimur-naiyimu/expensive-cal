<?php

namespace App\Domain\Identity\Services;

use App\Models\ExportJob;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AccountDeletionService
{
    public function deleteAccount(User $user): void
    {
        $exportPaths = ExportJob::where('user_id', $user->id)
            ->whereNotNull('file_path')
            ->pluck('file_path')
            ->all();

        DB::transaction(function () use ($user): void {
            // Delete child ledger records before wallets/categories to satisfy ON DELETE RESTRICT FKs
            Transaction::withTrashed()->where('user_id', $user->id)->forceDelete();
            Transfer::withTrashed()->where('user_id', $user->id)->forceDelete();
            $user->balanceAdjustments()->delete();
            $user->recurrenceRules()->delete();
            $user->budgetNotifications()->delete();
            $user->budgets()->delete();
            $user->wallets()->delete();
            $user->categories()->delete();
            $user->guestImportBatches()->delete();
            $user->exportJobs()->delete();
            $user->auditEvents()->delete();
            $user->settings()->delete();

            $user->delete();
        });

        foreach ($exportPaths as $path) {
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }
    }
}
