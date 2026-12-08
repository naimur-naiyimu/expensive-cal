<?php

use App\Domain\Reporting\Services\CsvExportService;
use App\Models\ExportJob;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('responses include security hardening headers', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('cleanup expired exports command removes expired files and keeps active exports', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $csvService = app(CsvExportService::class);

    $expiredJob = $csvService->generateTransactionsCsv($user);
    $expiredJob->forceFill(['expires_at' => now()->subMinute()])->save();

    $activeJob = $csvService->generateTransactionsCsv($user);
    $activeJob->forceFill(['expires_at' => now()->addHours(12)])->save();

    $this->artisan('pfm:cleanup-expired-exports')->assertExitCode(0);

    expect(ExportJob::find($expiredJob->id))->toBeNull()
        ->and(Storage::disk('local')->exists($expiredJob->file_path))->toBeFalse()
        ->and(ExportJob::find($activeJob->id))->not->toBeNull()
        ->and(Storage::disk('local')->exists($activeJob->file_path))->toBeTrue();
});
