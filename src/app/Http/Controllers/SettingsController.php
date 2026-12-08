<?php

namespace App\Http\Controllers;

use App\Domain\Identity\Services\SettingsService;
use App\Http\Requests\UpdateSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(Request $request, SettingsService $settingsService): Response
    {
        $settings = $settingsService->getOrCreateForUser($request->user());
        $this->authorize('view', $settings);

        return Inertia::render('Settings/Edit', [
            'settings' => $settings,
            'status' => session('status'),
        ]);
    }

    public function update(UpdateSettingsRequest $request, SettingsService $settingsService): RedirectResponse
    {
        $settings = $settingsService->getOrCreateForUser($request->user());
        $this->authorize('update', $settings);

        $settingsService->updateSettings($request->user(), $request->validated());

        return back()->with('status', 'Preferences updated.');
    }
}
