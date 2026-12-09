<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Services\GuestMigrationService;
use App\Http\Requests\StoreGuestImportRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuestImportController extends Controller
{
    public function index(Request $request): Response
    {
        $batches = $request->user()
            ->guestImportBatches()
            ->latest()
            ->limit(10)
            ->get();

        return Inertia::render('GuestImport/Index', [
            'batches' => $batches,
        ]);
    }

    public function store(StoreGuestImportRequest $request, GuestMigrationService $migrationService): RedirectResponse
    {
        $result = $migrationService->importBatch($request->user(), $request->validated());

        $batch = $result['batch'];
        $msg = $result['replayed']
            ? 'Guest data was already imported earlier (no duplicates created).'
            : sprintf(
                'Imported %d wallet(s), %d transaction(s), and %d transfer(s).',
                $batch->wallets_imported,
                $batch->transactions_imported,
                $batch->transfers_imported
            );

        return back()->with('status', $msg);
    }
}
