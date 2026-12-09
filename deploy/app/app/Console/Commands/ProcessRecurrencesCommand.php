<?php

namespace App\Console\Commands;

use App\Domain\Planning\Services\RecurringGenerationService;
use Illuminate\Console\Command;

class ProcessRecurrencesCommand extends Command
{
    protected $signature = 'pfm:process-recurrences';

    protected $description = 'Generate duplicate-safe due recurring income and expense transactions';

    public function handle(RecurringGenerationService $service): int
    {
        $result = $service->processDueRules();

        $this->info(sprintf(
            'Processed %d rule(s); generated %d transaction(s).',
            $result['rules_checked'],
            $result['transactions_generated']
        ));

        return self::SUCCESS;
    }
}
