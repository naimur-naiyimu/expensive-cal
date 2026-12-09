<?php

namespace App\Console\Commands;

use App\Domain\Reporting\Services\CsvExportService;
use App\Models\ExportJob;
use Illuminate\Console\Command;

class CleanupExpiredExportsCommand extends Command
{
    protected $signature = 'pfm:cleanup-expired-exports';

    protected $description = 'Delete expired CSV export files and jobs';

    public function handle(CsvExportService $csvExportService): int
    {
        $expired = ExportJob::whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($expired as $job) {
            $csvExportService->deleteExport($job);
            $count++;
        }

        $this->info("Cleaned up {$count} expired export job(s).");

        return self::SUCCESS;
    }
}
