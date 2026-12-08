<?php

namespace App\Domain\Reporting\Services;

use App\Domain\Ledger\Services\AuditLogger;
use App\Models\ExportJob;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CsvExportService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public static function sanitizeCell(mixed $value): string
    {
        $str = (string) ($value ?? '');

        if ($str === '') {
            return '';
        }

        if (preg_match('/^[\t\r ]*[=+\-@]|^[\t\r]/', $str) === 1) {
            return "'" . $str;
        }

        return $str;
    }

    public function generateTransactionsCsv(User $user, array $filters = []): ExportJob
    {
        $rows = Transaction::query()
            ->with(['wallet:id,name,type', 'category:id,name,type'])
            ->where('user_id', $user->id)
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['wallet_id'] ?? null, fn ($q, $walletId) => $q->where('wallet_id', (int) $walletId))
            ->when($filters['date_from'] ?? null, fn ($q, $from) => $q->whereDate('occurred_at', '>=', $from))
            ->when($filters['date_to'] ?? null, fn ($q, $to) => $q->whereDate('occurred_at', '<=', $to))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get();

        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, ['Date (UTC)', 'Type', 'Amount (BDT)', 'Wallet', 'Category', 'Note']);

        foreach ($rows as $tx) {
            fputcsv($handle, [
                self::sanitizeCell($tx->occurred_at?->format('Y-m-d H:i:s')),
                self::sanitizeCell($tx->type),
                self::sanitizeCell((string) $tx->amount),
                self::sanitizeCell($tx->wallet?->name ?? ''),
                self::sanitizeCell($tx->category?->name ?? ''),
                self::sanitizeCell($tx->note ?? ''),
            ]);
        }

        rewind($handle);
        $csvContent = stream_get_contents($handle);
        fclose($handle);

        $filePath = sprintf('exports/%d/transactions_%s_%s.csv', $user->id, now()->format('Ymd_His'), Str::random(8));
        Storage::disk('local')->put($filePath, $csvContent !== false ? $csvContent : '');

        return DB::transaction(function () use ($user, $filters, $filePath, $rows): ExportJob {
            $job = ExportJob::create([
                'user_id' => $user->id,
                'format' => 'csv',
                'filters' => $filters,
                'status' => 'completed',
                'file_path' => $filePath,
                'row_count' => $rows->count(),
                'expires_at' => now()->addHours(24),
            ]);

            $this->auditLogger->log($user, 'export', $job->id, 'created', [
                'format' => 'csv',
                'row_count' => $rows->count(),
            ]);

            return $job;
        });
    }

    public function deleteExport(ExportJob $exportJob): void
    {
        if ($exportJob->file_path && Storage::disk('local')->exists($exportJob->file_path)) {
            Storage::disk('local')->delete($exportJob->file_path);
        }

        $exportJob->delete();
    }
}
