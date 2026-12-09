<?php

namespace App\Http\Controllers;

use App\Domain\Reporting\Services\CsvExportService;
use App\Http\Requests\StoreExportJobRequest;
use App\Models\ExportJob;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Exports/Index', [
            'exports' => $user->exportJobs()->latest()->limit(20)->get(),
            'wallets' => $user->wallets()->orderBy('name')->get(['id', 'name', 'type']),
        ]);
    }

    public function store(StoreExportJobRequest $request, CsvExportService $csvExportService): RedirectResponse
    {
        $validated = $request->validated();

        if (! empty($validated['wallet_id'])) {
            $wallet = Wallet::findOrFail((int) $validated['wallet_id']);
            $this->authorize('view', $wallet);
        }

        $job = $csvExportService->generateTransactionsCsv($request->user(), $validated);

        return back()->with('status', "CSV export ready ({$job->row_count} rows).");
    }

    public function download(ExportJob $exportJob): StreamedResponse
    {
        $this->authorize('view', $exportJob);

        if (! $exportJob->file_path || ! Storage::disk('local')->exists($exportJob->file_path)) {
            abort(404, 'Export file is no longer available.');
        }

        return Storage::disk('local')->download(
            $exportJob->file_path,
            "amarhisab_transactions_{$exportJob->id}.csv",
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    public function destroy(ExportJob $exportJob, CsvExportService $csvExportService): RedirectResponse
    {
        $this->authorize('delete', $exportJob);

        $csvExportService->deleteExport($exportJob);

        return back()->with('status', 'Export deleted.');
    }
}
